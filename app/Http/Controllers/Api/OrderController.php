<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Reçoit les commandes du site vitrine (public, sans connexion). */
class OrderController extends Controller
{
    public function store(Request $request)
    {
        // champ piège invisible : rempli = robot, on fait semblant d'accepter
        if (filled($request->input('website'))) {
            return response()->json(['ok' => true]);
        }

        $plans = Order::availablePlans();
        $data = $request->validate([
            'plan' => ['required', Rule::in(array_keys($plans))],
            'shop' => ['required', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^[\d\s+().-]{8,20}$/'],
            'city' => ['required', 'string', 'max:80'],
            'activity' => ['nullable', 'string', 'max:80'],
            'message' => ['nullable', 'string', 'max:2000'],
            'lang' => ['nullable', Rule::in(['fr', 'ar', 'en'])],
        ], [
            'plan.in' => 'Cette formule n\'est plus disponible : choisissez-en une autre.',
            'phone.regex' => 'Numéro de téléphone invalide.',
        ]);

        $plan = $plans[$data['plan']];
        $order = Order::create($data + [
            'product' => config('orders.product'),
            'plan_label' => $plan['label'],
            'price' => $plan['price'],
            'period' => $plan['period'],
            'ip' => $request->ip(),
        ]);

        return response()->json(['ok' => true, 'id' => $order->id, 'price' => $order->price]);
    }

    /** Formules et prix du moment, pour le site. */
    public function plans()
    {
        return response()->json(collect(Order::availablePlans())->map(fn ($p, $k) => ['key' => $k, 'price' => $p['price'], 'period' => $p['period'], 'regular' => $p['regular'] ?? null])->values());
    }
}
