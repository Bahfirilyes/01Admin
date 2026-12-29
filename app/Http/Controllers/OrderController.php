<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Commandes reçues depuis le site, et prises par le robot WhatsApp. */
class OrderController extends Controller
{
    public function index(Request $request)
    {
        \App\Services\WhatsAppOrders::sync();
        $status = $request->query('statut');
        $orders = Order::query()
            ->when($status && isset(Order::STATUSES[$status]), fn ($q) => $q->where('status', $status))
            ->with("payments")->latest()->paginate(30)->withQueryString();
        $counts = Order::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return view('orders.index', compact('orders', 'counts', 'status'));
    }

    public function update(Request $request, Order $order)
    {
        $order->update($request->validate([
            'status' => ['required', Rule::in(array_keys(Order::STATUSES))],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]));

        return back()->with('status', 'Commande de '.$order->shop.' mise à jour.');
    }

    public function destroy(Order $order)
    {
        $order->delete();

        return back()->with('status', 'Commande supprimée.');
    }
}
