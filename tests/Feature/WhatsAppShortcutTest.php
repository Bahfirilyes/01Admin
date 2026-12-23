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
}
