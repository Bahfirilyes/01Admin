<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppShortcutTest extends TestCase
{
    use RefreshDatabase;

    public function test_couper_le_robot_depuis_la_vue_d_ensemble(): void
    {
        config(['products.fidelite.url' => 'http://fidelite.test', 'products.fidelite.token' => 't']);
        Http::fake([
            'fidelite.test/api/admin/whatsapp' => Http::response(['message' => 'Robot WhatsApp coupé : vous répondez vous-même.', 'configured' => true, 'paused' => true, 'conversations_today' => 2]),
            '*' => Http::response([], 500),
        ]);

        $this->actingAs(User::factory()->create())
            ->from('/')->post('/p/fidelite/whatsapp', ['paused' => 1])
            ->assertRedirect('/')->assertSessionHas('status', 'Robot WhatsApp coupé : vous répondez vous-même.');

        Http::assertSent(fn ($r) => $r->method() === 'PUT' && $r['paused'] === true && $r->hasHeader('Authorization', 'Bearer t'));
    }

    public function test_bouton_sur_la_vue_d_ensemble(): void
    {
        config(['products' => ['fidelite' => ['url' => 'http://fidelite.test', 'token' => 't'] + config('products.fidelite')]]);
        Http::fake([
            'fidelite.test/api/admin/whatsapp' => Http::response(['configured' => true, 'paused' => false, 'conversations_today' => 3]),
            'fidelite.test/api/admin/meta' => Http::response(['product' => ['account' => 'commerce', 'accounts' => 'commerces']]),
            'fidelite.test/api/admin/accounts*' => Http::response(['counts' => ['all' => 0, 'expiring' => 0, 'expired' => 0, 'suspended' => 0], 'data' => []]),
        ]);

        $this->actingAs(User::factory()->create())->get('/')
            ->assertOk()->assertSee('Robot WhatsApp')->assertSee('Je réponds moi-même (couper le robot)')->assertSee('3 conversation(s)');
    }

    public function test_bouton_offre_speciale(): void
    {
        config(['products' => ['fidelite' => ['url' => 'http://fidelite.test', 'token' => 't'] + config('products.fidelite')]]);
        // réponses réelles de l'API de 01Fidélité (offre en cours, un commerce n°1)
        $meta = json_decode(file_get_contents(base_path('tests/Fixtures/fidelite-meta.json')), true);
        Http::fake([
            'fidelite.test/api/admin/meta' => Http::response($meta),
            'fidelite.test/api/admin/accounts/1/offer' => Http::response(['message' => 'Offre appliquée.']),
            'fidelite.test/api/admin/accounts*' => Http::response(json_decode(file_get_contents(base_path('tests/Fixtures/fidelite-accounts.json')), true)),
        ]);
        $user = User::factory()->create();

        $this->actingAs($user)->get('/p/fidelite')->assertOk()->assertSee('Offre spéciale : Pro 1 an · 12 000 DA')->assertSee('31/01/2027');
        $this->actingAs($user)->from('/p/fidelite')->post('/p/fidelite/1/offer')->assertRedirect('/p/fidelite')->assertSessionHas('status', 'Offre appliquée.');
    }

    /** Résumé de l'offre limitée tel que le renvoie 01Fidélité (FlashOffer::summary). */
    private function flash(int $sold = 3): array
    {
        return ['plan' => 'pro', 'plan_name' => 'Pro', 'months' => 12, 'price' => 5000, 'regular' => 20000, 'seats' => 10,
            'sold' => $sold, 'left' => 10 - $sold, 'until' => '2027-01-15', 'active' => $sold < 10];
    }

    public function test_lancer_l_offre_limitee_depuis_la_vue_d_ensemble(): void
    {
        config(['products' => ['fidelite' => ['url' => 'http://fidelite.test', 'token' => 't'] + config('products.fidelite')]]);
        Http::fake([
            'fidelite.test/api/admin/whatsapp/flash-offer' => Http::response(['message' => 'Offre limitée lancée.']),
            'fidelite.test/api/admin/whatsapp' => Http::response(['configured' => true, 'paused' => false, 'conversations_today' => 0,
                'follow_up' => ['at' => '20:15', 'enabled' => true, 'last_run' => null], 'flash_offer' => $this->flash()]),
            'fidelite.test/api/admin/meta' => Http::response(['product' => ['account' => 'commerce', 'accounts' => 'commerces']]),
            'fidelite.test/api/admin/accounts*' => Http::response(['counts' => ['all' => 0, 'expiring' => 0, 'expired' => 0, 'suspended' => 0], 'data' => []]),
        ]);
        $user = User::factory()->create();

        $this->actingAs($user)->get('/')->assertOk()
            ->assertSee('Relance du soir à 20:15')->assertSee('Offre limitée en cours')->assertSee('3/10')->assertSee('7 place(s) restante(s)');

        $this->actingAs($user)->from('/')->post('/p/fidelite/whatsapp/offre-limitee', ['price' => 5000, 'seats' => 10, 'until' => now()->addDays(10)->toDateString()])
            ->assertRedirect('/')->assertSessionHas('status', 'Offre limitée lancée.');
        Http::assertSent(fn ($r) => $r->method() === 'PUT' && str_ends_with($r->url(), 'whatsapp/flash-offer') && ($r->data()['price'] ?? null) === 5000 && $r['seats'] === 10);

        $this->actingAs($user)->from('/')->post('/p/fidelite/whatsapp/offre-limitee', ['stop' => 1])->assertRedirect('/');
        Http::assertSent(fn ($r) => $r->method() === 'PUT' && str_ends_with($r->url(), 'whatsapp/flash-offer') && ($r->data()['stop'] ?? null) === true);
    }

    public function test_appliquer_l_offre_limitee_a_un_commerce(): void
    {
        config(['products' => ['fidelite' => ['url' => 'http://fidelite.test', 'token' => 't'] + config('products.fidelite')]]);
        $meta = json_decode(file_get_contents(base_path('tests/Fixtures/fidelite-meta.json')), true);
        $meta['flash_offer'] = $this->flash();
        Http::fake([
            'fidelite.test/api/admin/meta' => Http::response($meta),
            'fidelite.test/api/admin/accounts/1/offer' => Http::response(['message' => 'Offre limitée appliquée. Places restantes : 6.']),
            'fidelite.test/api/admin/accounts*' => Http::response(json_decode(file_get_contents(base_path('tests/Fixtures/fidelite-accounts.json')), true)),
        ]);
        $user = User::factory()->create();

        $this->actingAs($user)->get('/p/fidelite')->assertOk()->assertSee('Offre limitée : Pro 1 an · 5 000 DA')->assertSee('7 place(s) restante(s) sur 10');
        $this->actingAs($user)->from('/p/fidelite')->post('/p/fidelite/1/offer', ['type' => 'flash'])->assertSessionHas('status', 'Offre limitée appliquée. Places restantes : 6.');
        Http::assertSent(fn ($r) => str_ends_with($r->url(), 'accounts/1/offer') && $r['type'] === 'flash');
    }

    public function test_onglet_a_accompagner(): void
    {
        config(['products' => ['fidelite' => ['url' => 'http://fidelite.test', 'token' => 't'] + config('products.fidelite')]]);
        $meta = json_decode(file_get_contents(base_path('tests/Fixtures/fidelite-meta.json')), true);
        $accounts = json_decode(file_get_contents(base_path('tests/Fixtures/fidelite-accounts.json')), true);
        $accounts['counts']['onboarding'] = 1;
        $accounts['data'][0] = ['onboarding' => true, 'source' => 'whatsapp', 'status' => 'active', 'whatsapp' => '213500000001'] + $accounts['data'][0];
        Http::fake([
            'fidelite.test/api/admin/meta' => Http::response($meta),
            'fidelite.test/api/admin/accounts*' => Http::response($accounts),
        ]);

        $this->actingAs(User::factory()->create())->get('/p/fidelite?f=onboarding')->assertOk()
            ->assertSee('À accompagner')->assertSee('Aider à démarrer sur WhatsApp')->assertSee('Carte créée par le robot');
        Http::assertSent(fn ($r) => str_contains($r->url(), 'accounts') && ($r->data()['f'] ?? null) === 'onboarding');
    }

    public function test_paiements_recus_par_le_robot_et_annulation(): void
    {
        config(['products' => ['fidelite' => ['url' => 'http://fidelite.test', 'token' => 't'] + config('products.fidelite')]]);
        Http::fake([
            'fidelite.test/api/admin/whatsapp/payments/7/cancel' => Http::response(['message' => 'Paiement annulé : « Coiffure Amine » revient à sa formule précédente.']),
            'fidelite.test/api/admin/whatsapp' => Http::response(['configured' => true, 'paused' => false, 'conversations_today' => 1, 'flash_offer' => null, 'payments' => [
                ['id' => 7, 'shop' => 'Coiffure Amine', 'contact' => 'Amine', 'phone' => '213555000111', 'plan' => 'Essentiel', 'amount' => 3500, 'status' => 'activated', 'reason' => null, 'expires_at' => '28/12/2027', 'at' => '28/12 10:00'],
                ['id' => 8, 'shop' => null, 'contact' => 'Nour', 'phone' => null, 'plan' => 'Pro', 'amount' => 3500, 'status' => 'pending', 'reason' => 'montant insuffisant (3500 DA pour 5900 DA)', 'expires_at' => null, 'at' => '28/12 11:00'],
            ]]),
            'fidelite.test/api/admin/meta' => Http::response(['product' => ['account' => 'commerce', 'accounts' => 'commerces']]),
            'fidelite.test/api/admin/accounts*' => Http::response(['counts' => ['all' => 0, 'expiring' => 0, 'expired' => 0, 'suspended' => 0], 'data' => []]),
        ]);
        $user = User::factory()->create();

        $this->actingAs($user)->get('/')->assertOk()
            ->assertSee('Paiements reçus par le robot')->assertSee('Coiffure Amine')->assertSee("Activé jusqu'au 28/12/2027", false)
            ->assertSee('Nour')->assertSee('montant insuffisant (3500 DA pour 5900 DA)')->assertSee('Pas reçu : annuler');

        $this->actingAs($user)->from('/')->post('/p/fidelite/whatsapp/paiements/7/annuler')
            ->assertRedirect('/')->assertSessionHas('status', 'Paiement annulé : « Coiffure Amine » revient à sa formule précédente.');
        Http::assertSent(fn ($r) => $r->method() === 'POST' && str_ends_with($r->url(), '/whatsapp/payments/7/cancel'));
    }

    public function test_lecons_du_robot_et_retrait(): void
    {
        config(['products' => ['fidelite' => ['url' => 'http://fidelite.test', 'token' => 't'] + config('products.fidelite')]]);
        Http::fake([
            'fidelite.test/api/admin/whatsapp/lessons/4' => Http::response(['message' => 'Leçon retirée : le robot ne l\'applique plus.']),
            'fidelite.test/api/admin/whatsapp' => Http::response(['configured' => true, 'paused' => false, 'conversations_today' => 1, 'flash_offer' => null, 'payments' => [],
                'lessons' => ['last_run' => ['at' => '2026-12-31T23:40:00+01:00', 'read' => 12], 'items' => [
                    ['id' => 4, 'text' => 'Demande le type de commerce avant de donner le prix.', 'at' => '2026-12-31T23:40:00+01:00'],
                ]]]),
            'fidelite.test/api/admin/meta' => Http::response(['product' => ['account' => 'commerce', 'accounts' => 'commerces']]),
            'fidelite.test/api/admin/accounts*' => Http::response(['counts' => ['all' => 0, 'expiring' => 0, 'expired' => 0, 'suspended' => 0], 'data' => []]),
        ]);
        $user = User::factory()->create();

        $this->actingAs($user)->get('/')->assertOk()
            ->assertSee('Ce que le robot a appris')->assertSee('Demande le type de commerce avant de donner le prix.')->assertSee('12 conversation(s)');

        $this->actingAs($user)->from('/')->post('/p/fidelite/whatsapp/lecons/4/oublier')->assertRedirect('/');
        Http::assertSent(fn ($r) => $r->method() === 'DELETE' && str_ends_with($r->url(), '/whatsapp/lessons/4'));
    }
}
