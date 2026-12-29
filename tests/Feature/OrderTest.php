<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    private function order(array $over = []): array
    {
        return $over + ['plan' => 'essentiel_an', 'shop' => 'Pharmacie El Chifa', 'name' => 'Amel', 'phone' => '0661 11 22 33', 'city' => 'Blida', 'activity' => 'Pharmacie', 'price' => 1, 'lang' => 'fr'];
    }

    public function test_commande_recue_dans_l_admin(): void
    {
        Carbon::setTestNow('2026-12-28 10:00:00');

        // le prix envoyé par le site est ignoré : c'est celui de la configuration qui compte
        $this->post('/api/commandes', $this->order(), ['Origin' => 'https://01consulting.eu'])
            ->assertOk()->assertJson(['ok' => true, 'price' => 3500]);
        $o = Order::sole();
        $this->assertSame(3500, $o->price);
        $this->assertSame('nouvelle', $o->status);
        $this->assertSame('213661112233', $o->waNumber());

        $this->actingAs(User::factory()->create());
        $this->get('/commandes')->assertOk()->assertSee('Pharmacie El Chifa')->assertSee('3 500 DA')->assertSee('Essentiel · 1 an');
        $this->put("/commandes/{$o->id}", ['status' => 'payee', 'notes' => 'Payé BaridiMob'])->assertRedirect();
        $this->assertSame('payee', $o->fresh()->status);
    }

    public function test_formules_a_l_annee_seulement(): void
    {
        $this->assertSame(['essentiel_an', 'pro_an', 'pack_essentiel_an', 'pack_pro_an'], array_column($this->getJson('/api/commandes/formules')->json(), 'key'));
        $this->postJson('/api/commandes', $this->order(['plan' => 'pro_an']))->assertOk()->assertJson(['price' => 5900]);
        $this->postJson('/api/commandes', $this->order(['plan' => 'essentiel_mois']))->assertStatus(422)->assertJsonValidationErrors('plan');
    }

    public function test_champs_obligatoires_et_robot(): void
    {
        $this->postJson('/api/commandes', ['plan' => 'pro_an'])->assertStatus(422)->assertJsonValidationErrors(['shop', 'name', 'phone', 'city']);
        $this->postJson('/api/commandes', $this->order(['website' => 'http://spam']))->assertOk();
        $this->assertSame(0, Order::count());
    }

    public function test_page_reservee_aux_admins(): void
    {
        $this->get('/commandes')->assertRedirect('/login');
    }

    public function test_commandes_du_robot_whatsapp_reprises(): void
    {
        config(['products' => ['fidelite' => ['url' => 'http://fidelite.test', 'token' => 't'] + config('products.fidelite')]]);
        \Illuminate\Support\Facades\Http::fake([
            'fidelite.test/api/admin/whatsapp/orders*' => \Illuminate\Support\Facades\Http::response(['data' => [
                ['id' => 4, 'plan' => 'essentiel', 'nfc' => true, 'label' => 'Essentiel · 1 an + affiche NFC', 'payment' => 'cod', 'price' => 5000,
                    'shop' => 'Coiffure Amine', 'name' => 'Amine', 'phone' => '0555000111', 'city' => 'Blida, Boufarik', 'created_at' => '2026-12-29T10:00:00+01:00'],
                ['id' => 5, 'plan' => null, 'nfc' => true, 'label' => 'affiche NFC', 'payment' => 'baridimob', 'price' => 1500,
                    'shop' => 'Café Nour', 'name' => null, 'phone' => '', 'city' => 'Alger', 'created_at' => '2026-12-29T11:00:00+01:00'],
            ]]),
            'fidelite.test/*' => \Illuminate\Support\Facades\Http::response([], 500),
        ]);
        $user = User::factory()->create();

        $this->actingAs($user)->get('/commandes')->assertOk()
            ->assertSee('Coiffure Amine')->assertSee('Essentiel · 1 an + affiche NFC')->assertSee('Robot WhatsApp')
            ->assertSee('en espèces à la livraison (COD)')->assertSee('Café Nour');

        $o = Order::where('whatsapp_order_id', 4)->sole();
        $this->assertSame(['essentiel_an+nfc', 5000, 'an', 'nouvelle', 'fidelite'], [$o->plan, $o->price, $o->period, $o->status, $o->product]);
        $nfc = Order::where('whatsapp_order_id', 5)->sole();
        $this->assertSame(['nfc', 'unique', 'Café Nour', '?'], [$nfc->plan, $nfc->period, $nfc->name, $nfc->phone]);

        // nouvelle reprise : demande seulement après la dernière, pas de doublon
        \Illuminate\Support\Facades\Cache::flush();
        $this->actingAs($user)->get('/commandes')->assertOk();
        $this->assertSame(2, Order::count());
        \Illuminate\Support\Facades\Http::assertSent(fn ($r) => str_contains($r->url(), 'whatsapp/orders?after=5'));
    }
}

