<?php

namespace App\Http\Controllers;

use App\Exceptions\ProductUnavailable;
use App\Services\ProductClient;

/** Vue d'ensemble : comptes de chaque produit et échéances à traiter. */
class HomeController extends Controller
{
    public function __invoke()
    {
        // commandes prises par le robot WhatsApp : reprises avant de compter les nouvelles
        \App\Services\WhatsAppOrders::sync();

        $products = ProductClient::all()->map(function (ProductClient $p) {
            try {
                $expiring = $p->get('accounts', ['f' => 'expiring']);
                $expired = $p->get('accounts', ['f' => 'expired']);

                return ['client' => $p, 'meta' => $p->meta(), 'counts' => $expiring['counts'], 'todo' => array_merge($expired['data'], $expiring['data']), 'error' => null];
            } catch (ProductUnavailable $e) {
                return ['client' => $p, 'meta' => null, 'counts' => null, 'todo' => [], 'error' => $e->getMessage()];
            }
        });

        // robot WhatsApp des produits qui en ont un (01Fidélité)
        $bots = ProductClient::all()->filter(fn (ProductClient $p) => config("products.{$p->key}.whatsapp"))
            ->map(function (ProductClient $p) {
                try {
                    return ['client' => $p] + $p->get('whatsapp');
                } catch (ProductUnavailable) {
                    return null;
                }
            })->filter();

        return view('home', compact('products', 'bots'));
    }
}
