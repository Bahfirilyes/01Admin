<?php

namespace Tests\Feature;

use App\Models\Prospect;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProspectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_tableau_ajout_modification_appel_suppression(): void
    {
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
        $this->get('/prospection')->assertRedirect('/login');
        $this->postJson('/prospection', [])->assertUnauthorized();
    }
}
