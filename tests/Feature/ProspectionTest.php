<?php

namespace Tests\Feature;

use App\Models\Prospect;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProspectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['products' => ['fidelite' => ['url' => 'http://fidelite.test', 'token' => 't'] + config('products.fidelite')]]);
    }

    public function test_tableau_ajout_modification_appel_suppression(): void
    {
        Http::fake(['fidelite.test/api/admin/whatsapp/prospects*' => Http::response([])]);
        $this->actingAs(User::factory()->create());

        $this->get('/prospection')->assertOk()->assertSee('Prospection')->assertSee('Aucun prospect');

        $id = $this->postJson('/prospection', [])->assertOk()->json('id');
        $p = Prospect::find($id);
        $this->assertSame('a_appeler', $p->status);

        $this->putJson("/prospection/$id", ['shop' => 'Café Les Amis', 'phone' => '0551 23 45 67', 'notes' => 'Rappeler le patron'])
            ->assertOk()->assertJson(['wa' => '213551234567', 'calls' => 0]);

        // statut d'appel = un appel daté
        $this->putJson("/prospection/$id", ['status' => 'rappeler', 'next_call' => now()->toDateString()])
            ->assertOk()->assertJson(['calls' => 1]);
        $this->assertNotNull($p->fresh()->last_call_at);

        $this->postJson("/prospection/$id/appel")->assertOk()->assertJson(['calls' => 2, 'status' => 'rappeler']);

        $this->putJson("/prospection/$id", ['status' => 'nimporte'])->assertStatus(422);

        $this->get('/prospection?statut=aujourdhui')->assertOk()->assertSee('Café Les Amis')->assertSee('class="due"', false);
        $this->get('/prospection?q=amis')->assertOk()->assertSee('Café Les Amis');
        $this->get('/prospection?statut=client')->assertOk()->assertDontSee('value="Café Les Amis"', false);

        $csv = $this->get('/prospection/export')->assertOk()->streamedContent();
        $this->assertStringContainsString('"Café Les Amis";', $csv);
        $this->assertStringContainsString('À rappeler', $csv);

        $this->deleteJson("/prospection/$id")->assertOk();
        $this->assertNull(Prospect::find($id));
    }

    public function test_reserve_aux_admins(): void
    {
        Http::fake(['*' => Http::response([])]);
        $this->get('/prospection')->assertRedirect('/login');
        $this->postJson('/prospection', [])->assertUnauthorized();
    }

    public function test_prospects_du_robot_whatsapp_ajoutes_automatiquement(): void
    {
        $this->actingAs(User::factory()->create());
        // numéro déjà saisi à la main : relié, pas de doublon
        Prospect::create(['shop' => 'Salon Yasmine', 'phone' => '0555 44 33 22', 'status' => 'rappeler', 'notes' => 'Vu au marché']);

        Http::fake(['fidelite.test/api/admin/whatsapp/prospects*' => Http::sequence()
            ->push([
                ['wa_id' => '213551234567', 'name' => 'Karim', 'first_at' => '2026-12-26T10:00:00+01:00', 'last_inbound_at' => '2026-12-26T10:05:00+01:00', 'messages' => 2, 'first_message' => 'Salam, combien ?', 'last_message' => 'Merci', 'shop' => null],
                ['wa_id' => '213555443322', 'name' => 'Yasmine B.', 'first_at' => '2026-12-26T11:00:00+01:00', 'last_inbound_at' => '2026-12-26T11:00:00+01:00', 'messages' => 1, 'first_message' => 'Bonjour', 'last_message' => 'Bonjour', 'shop' => ['name' => 'Salon Yasmine Beauté', 'activity' => 'Coiffeur / barbier', 'wilaya' => 'Tizi Ouzou', 'plan' => 'gratuit']],
            ])
            ->push([
                ['wa_id' => '213551234567', 'name' => 'Karim', 'first_at' => '2026-12-26T10:00:00+01:00', 'last_inbound_at' => '2026-12-27T09:00:00+01:00', 'messages' => 3, 'first_message' => 'Salam, combien ?', 'last_message' => 'Je prends', 'shop' => ['name' => 'Café Karim', 'activity' => 'Café / salon de thé', 'wilaya' => 'Alger', 'plan' => 'gratuit']],
            ]),
        ]);

        $this->get('/prospection')->assertOk()->assertSee('1 nouveau(x) prospect(s)')->assertSee('💬 WhatsApp');
        $this->assertSame(2, Prospect::count());
        $karim = Prospect::firstWhere('wa_id', '213551234567');
        $this->assertSame(['whatsapp', '0551234567', 'Karim', 'a_appeler', 'fidelite'], [$karim->source, $karim->phone, $karim->contact, $karim->status, $karim->product]);
        $this->assertStringContainsString('1er message : « Salam, combien ? »', $karim->notes);

        $yasmine = Prospect::firstWhere('wa_id', '213555443322');
        $this->assertSame(['manuel', 'Salon Yasmine', 'rappeler', 'Tizi Ouzou'], [$yasmine->source, $yasmine->shop, $yasmine->status, $yasmine->city]);
        $this->assertStringContainsString('Vu au marché', $yasmine->notes);
        $this->assertStringContainsString('Carte créée par le robot', $yasmine->notes);

        // 2e passage (plus d'une minute après) : nouvelles infos, aucune case remplie écrasée
        $this->postJson("/prospection/{$karim->id}/appel");
        $this->travel(2)->minutes();
        $this->get('/prospection?statut=whatsapp')->assertOk()->assertSee('Café Karim');
        $karim->refresh();
        $this->assertSame(['Café Karim', 3, 'Je prends', 'appele'], [$karim->shop, $karim->wa_messages, $karim->wa_last_message, $karim->status]);
        $this->assertSame(2, Prospect::count());
        Http::assertSent(fn ($r) => str_contains($r->url(), 'since='));
    }

    public function test_produit_injoignable_la_page_s_affiche_quand_meme(): void
    {
        Http::fake(['*' => Http::response('panne', 500)]);
        $this->actingAs(User::factory()->create())->get('/prospection')->assertOk()->assertSee('Contacts WhatsApp non récupérés');
    }
}
