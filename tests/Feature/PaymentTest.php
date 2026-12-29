<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-29 10:00:00');
        config(['products.fidelite.url' => 'http://fid.test', 'products.fidelite.token' => 'tok']);
        $this->actingAs(User::factory()->create());
    }

    public function test_paiement_note_et_abonnement_prolonge(): void
    {
        Http::fake(['fid.test/api/admin/accounts/7/extend' => Http::response(['message' => 'Échéance repoussée au 29/12/2027.'])]);

        $this->get('/paiements/nouveau?product=fidelite&account_id=7&account_name=Barber+Rayan&plan_label=Pro')
            ->assertOk()->assertSee('Barber Rayan')->assertSee('Prolonger aussi son abonnement');

        $this->post('/paiements', [
            'product' => 'fidelite', 'account_id' => 7, 'account_name' => 'Barber Rayan', 'plan_label' => 'Pro · 1 an',
            'amount' => 5900, 'paid_at' => '2026-12-29', 'method' => 'baridimob', 'reference' => 'BM-123', 'months' => 12, 'extend' => '1',
        ])->assertRedirect('/paiements')->assertSessionHas('status', fn ($s) => str_contains($s, '5 900 DA') && str_contains($s, '29/12/2027'));

        Http::assertSent(fn ($r) => $r->url() === 'http://fid.test/api/admin/accounts/7/extend' && $r['months'] === 12);
        $p = Payment::sole();
        $this->assertSame(5900, $p->amount);
        $this->assertSame('BaridiMob', $p->methodName());

        $this->get('/paiements')->assertOk()->assertSee('Barber Rayan')->assertSee('5 900 DA')->assertSee('BM-123');
        $this->get('/paiements?produit=pack')->assertOk()->assertDontSee('BM-123');
    }

    public function test_paiement_d_une_commande_pack(): void
    {
        $o = Order::create(['product' => 'fidelite', 'plan' => 'pack_pro_an', 'plan_label' => 'Pack Pro 01Salon + 01Fidélité · 1 an', 'price' => 9900, 'period' => 'an',
            'shop' => 'Salon Lina', 'name' => 'Lina', 'phone' => '0550', 'city' => 'Oran']);

        $this->get('/commandes')->assertSee('Noter le paiement');
        $this->get("/paiements/nouveau?commande={$o->id}")->assertOk()->assertSee('Salon Lina')->assertSee('value="9900"', false)
            ->assertSee('<option value="pack" selected', false);

        Http::fake();
        $this->post('/paiements', ['product' => 'pack', 'account_name' => 'Salon Lina', 'order_id' => $o->id, 'amount' => 9900,
            'paid_at' => '2026-12-28', 'method' => 'especes', 'months' => 12, 'extend' => '1'])->assertRedirect();
        Http::assertNothingSent();
        $this->assertSame('payee', $o->fresh()->status);
        $this->get('/commandes')->assertSee('Payé : 9 900 DA');
    }

    public function test_totaux_export_et_validation(): void
    {
        foreach ([['2026-11-03', 3500, 'fidelite'], ['2026-12-02', 7500, 'pack'], ['2025-06-01', 1000, 'fidelite']] as [$d, $a, $prod]) {
            Payment::create(['product' => $prod, 'account_name' => "C$a", 'amount' => $a, 'paid_at' => $d, 'method' => 'ccp']);
        }

        $this->get('/paiements')->assertOk()->assertSee('2026 · 11 000 DA')->assertSee('Ce mois-ci : <b class="text-navy">7 500 DA', false)->assertDontSee('C1000');
        $this->get('/paiements?annee=2025')->assertOk()->assertSee('C1000');
        $this->get('/paiements?mois=11')->assertSee('C3500')->assertDontSee('C7500');

        $csv = $this->get('/paiements/export')->assertOk()->streamedContent();
        $this->assertStringContainsString('02/12/2026;"Pack 01Salon + 01Fidélité";C7500;;7500;;"Versement CCP"', $csv);

        $this->post('/paiements', ['product' => 'x', 'amount' => 0, 'paid_at' => '2027-01-05', 'method' => 'bitcoin'])
            ->assertSessionHasErrors(['product', 'account_name', 'amount', 'paid_at', 'method']);
    }
}
