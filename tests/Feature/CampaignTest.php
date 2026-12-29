<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\CampaignRecipient;
use App\Models\Prospect;
use App\Models\User;
use App\Services\CampaignSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CampaignTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-29 10:00:00');
        config(['products.fidelite.url' => 'http://fid.test', 'products.fidelite.token' => 'tok']);
        $this->actingAs(User::factory()->create());
    }

    private function prospects(): void
    {
        foreach ([
            ['shop' => 'Barber Rayan', 'phone' => '0550 11 22 33', 'activity' => 'Coiffeur / barbier', 'status' => 'a_appeler'],
            ['shop' => 'Institut Lina', 'phone' => '0661112233', 'activity' => 'Institut de beauté', 'status' => 'interesse'],
            ['shop' => 'Café Nour', 'phone' => '0770112233', 'activity' => 'Café', 'status' => 'a_appeler'],
            ['shop' => 'Coiffure Amel', 'phone' => '0555000000', 'activity' => 'Coiffure', 'status' => 'client'],
            ['shop' => null, 'phone' => '0552223344', 'activity' => null, 'status' => 'a_appeler'],
            ['shop' => 'Salon Stop', 'phone' => '0553334455', 'activity' => 'coiffeur', 'status' => 'a_appeler'],
        ] as $p) {
            Prospect::create($p);
        }
    }

    /** Réponse de 01Fidélité à un envoi ; null = envoi réussi. */
    private ?array $sendReply = null;

    private function fakeFidelite(): void
    {
        Http::fake([
            'fid.test/api/admin/whatsapp/campaign/check' => fn ($r) => Http::response(collect($r['numbers'])->mapWithKeys(fn ($n) => [$n => match ($n) {
                '213550112233' => ['known' => true, 'window' => true, 'stop' => false, 'human' => false, 'keyword' => null],
                '213552223344' => ['known' => true, 'window' => false, 'stop' => false, 'human' => false, 'keyword' => 'حلاق'],
                '213553334455' => ['known' => true, 'window' => true, 'stop' => true, 'human' => false, 'keyword' => null],
                default => ['known' => false, 'window' => false, 'stop' => false, 'human' => false, 'keyword' => null],
            }])->all()),
            'fid.test/api/admin/whatsapp/campaign/send' => fn ($r) => $this->sendReply
                ? Http::response($this->sendReply, 409)
                : Http::response(['ok' => true, 'mode' => $r['wa_id'] === '213550112233' ? 'texte' : 'modele', 'wamid' => 'w'.$r['wa_id']]),
        ]);
    }

    public function test_liste_puis_envoi_lent(): void
    {
        $this->prospects();
        $this->fakeFidelite();

        $this->get('/envois/nouveau')->assertOk()->assertSee('7500 دج', false);
        $this->post('/envois', Campaign::packSalonDefaults() + ['template' => 'offre_pack_salon'])->assertRedirect();
        $c = Campaign::sole();

        $this->post("/envois/{$c->id}/liste")->assertSessionHas('status', fn ($s) => str_contains($s, '3 destinataire(s), 1 exclu(s)'));
        $r = $c->recipients()->get()->keyBy('wa_id');
        $this->assertSame(['213550112233', '213552223344', '213553334455', '213661112233'], $r->keys()->map(fn ($k) => (string) $k)->sort()->values()->all()); // ni le café, ni le client
        $this->assertSame('texte', $r[213550112233]->mode);
        $this->assertSame('modele', $r[213661112233]->mode);
        $this->assertSame('messages : « حلاق »', $r[213552223344]->why);
        $this->assertSame('exclu', $r[213553334455]->status);
        $this->get("/envois/{$c->id}")->assertOk()->assertSee('Barber Rayan')->assertSee("Lancer l'envoi (3)", false);

        // rien ne part avant le lancement
        $this->assertSame(0, app(CampaignSender::class)->sendDue(pause: false));
        $this->post("/envois/{$c->id}/statut", ['status' => 'envoi'])->assertRedirect();

        $this->assertSame(2, app(CampaignSender::class)->sendDue(pause: false));
        $this->assertSame(1, app(CampaignSender::class)->sendDue(pause: false));
        $this->assertSame('termine', $c->fresh()->status);
        $this->assertSame(3, CampaignRecipient::where('status', 'envoye')->count());
        Http::assertSent(fn ($req) => str_ends_with($req->url(), 'campaign/send') && $req['template'] === 'offre_pack_salon' && str_contains($req['text'], '7500'));
        $this->assertStringContainsString('Offre WhatsApp envoyée le 29/12/2026', Prospect::firstWhere('shop', 'Barber Rayan')->notes);

        // refaire la liste ne renvoie jamais à ceux qui ont déjà reçu l'offre
        $c->update(['status' => 'pause']);
        $this->post("/envois/{$c->id}/liste")->assertSessionHas('status', fn ($s) => str_contains($s, '0 destinataire(s)'));
    }

    public function test_heures_plafond_et_robot_coupe(): void
    {
        $this->prospects();
        $this->fakeFidelite();
        $c = Campaign::create(Campaign::packSalonDefaults() + ['template' => 'offre_pack_salon']);
        app(CampaignSender::class)->prepare($c);
        $c->update(['status' => 'envoi']);

        Carbon::setTestNow('2026-12-29 21:30:00');
        $this->assertSame(0, app(CampaignSender::class)->sendDue(pause: false)); // la nuit : rien

        Carbon::setTestNow('2026-12-29 11:00:00');
        config(['campaigns.per_day' => 1]);
        $this->assertSame(1, app(CampaignSender::class)->sendDue(pause: false));
        $this->assertSame(0, app(CampaignSender::class)->sendDue(pause: false)); // plafond du jour

        config(['campaigns.per_day' => 100]);
        $this->sendReply = ['message' => 'Robot WhatsApp coupé ou en pause : rien envoyé.', 'retry' => true];
        $this->assertSame(0, app(CampaignSender::class)->sendDue(pause: false));
        $this->assertSame(2, $c->recipients()->where('status', 'a_envoyer')->count()); // gardés pour plus tard

        $this->sendReply = ['message' => 'Le prospect a demandé à ne plus recevoir de messages.', 'skip' => 'stop'];
        app(CampaignSender::class)->sendDue(pause: false);
        $this->assertSame(3, $c->recipients()->where('status', 'exclu')->where('note', 'like', '%ne plus recevoir%')->count()); // + celui exclu dès la liste
    }

    public function test_sans_modele_seuls_les_24_heures(): void
    {
        $this->prospects();
        $this->fakeFidelite();
        $c = Campaign::create(Campaign::packSalonDefaults());
        $r = app(CampaignSender::class)->prepare($c);
        $this->assertSame(1, $r['targets']);
        $this->assertSame(3, $r['excluded']);
        $this->assertSame(2, $c->recipients()->where('note', 'like', '%modèle Meta%')->count());

        // ceux-là, l'utilisateur les envoie lui-même depuis son WhatsApp
        $lina = $c->recipients()->firstWhere('wa_id', '213661112233');
        $stop = $c->recipients()->firstWhere('wa_id', '213553334455');
        $this->get("/envois/{$c->id}?statut=main")->assertOk()->assertSee('À envoyer moi-même')->assertSee('Institut Lina')->assertDontSee('Salon Stop')
            ->assertSee('https://wa.me/213661112233?text='.rawurlencode($c->text), false);
        $this->post("/envois/{$c->id}/destinataires/{$stop->id}/main")->assertNotFound(); // a écrit « stop »
        $this->post("/envois/{$c->id}/destinataires/{$lina->id}/main")->assertRedirect();
        $this->assertSame(['envoye', 'manuel'], [$lina->fresh()->status, $lina->fresh()->mode]);
        $this->assertStringContainsString('envoyée à la main', Prospect::firstWhere('shop', 'Institut Lina')->notes);

        app(CampaignSender::class)->prepare($c); // refaire la liste ne le remet pas
        $this->assertSame('envoye', $c->recipients()->firstWhere('wa_id', '213661112233')->status);
    }
}
