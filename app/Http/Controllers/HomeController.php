<?php

namespace App\Http\Controllers;

use App\Exceptions\ProductUnavailable;
use App\Services\ProductClient;

/** Vue d'ensemble : comptes de chaque produit et échéances à traiter. */
class HomeController extends Controller
{
    public function __invoke()
    {
        $products = ProductClient::all()->map(function (ProductClient $p) {
            try {
                $expiring = $p->get('accounts', ['f' => 'expiring']);
                $expired = $p->get('accounts', ['f' => 'expired']);

                return ['client' => $p, 'meta' => $p->meta(), 'counts' => $expiring['counts'], 'todo' => array_merge($expired['data'], $expiring['data']), 'error' => null];
            } catch (ProductUnavailable $e) {
                return ['client' => $p, 'meta' => null, 'counts' => null, 'todo' => [], 'error' => $e->getMessage()];
            }
        });

        return view('home', compact('products'));
    }
}
