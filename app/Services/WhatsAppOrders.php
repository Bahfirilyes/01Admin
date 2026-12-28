<?php

namespace App\Services;

use App\Exceptions\ProductUnavailable;
use App\Models\Order;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Reprend dans « Commandes » les commandes prises par le robot WhatsApp des produits
 * (paiement à la livraison, affiche NFC). Appelé à l'ouverture de la vue d'ensemble et des commandes.
 */
class WhatsAppOrders
{
    public static function sync(): int
    {
        $added = 0;
        foreach (ProductClient::all()->filter(fn (ProductClient $p) => config("products.{$p->key}.whatsapp")) as $p) {
            // au plus une fois toutes les 20 secondes par produit
            if (! Cache::add("whatsapp-orders-sync.{$p->key}", true, 20)) {
                continue;
            }
            try {
                // reprise après la dernière commande déjà reprise, même si elle a été supprimée ici depuis
                $after = max((int) Order::where('product', $p->key)->max('whatsapp_order_id'), (int) Cache::get("whatsapp-orders-last.{$p->key}", 0));
                foreach ($p->get('whatsapp/orders', ['after' => $after])['data'] ?? [] as $o) {
                    Order::firstOrCreate(['product' => $p->key, 'whatsapp_order_id' => $o['id']], [
                        'plan' => trim(($o['plan'] ? $o['plan'].'_an' : '').($o['nfc'] ? '+nfc' : ''), '+'),
                        'plan_label' => $o['label'],
                        'price' => (int) $o['price'],
                        'period' => $o['plan'] ? 'an' : 'unique',
                        'shop' => mb_substr($o['shop'], 0, 120),
                        'name' => mb_substr($o['name'] ?: $o['shop'], 0, 120),
                        'phone' => mb_substr($o['phone'] ?: '?', 0, 30),
                        'city' => mb_substr($o['city'], 0, 80),
                        'message' => 'Commande prise par le robot WhatsApp · paiement '.($o['payment'] === 'cod' ? 'en espèces à la livraison (COD)' : 'par BaridiMob'),
                        'lang' => 'ar',
                    ]);
                    Cache::forever("whatsapp-orders-last.{$p->key}", max($after, (int) $o['id']));
                    $added++;
                }
            } catch (ProductUnavailable) {
                // produit injoignable : on réessaiera au prochain affichage
            } catch (Throwable $e) {
                Log::warning('Commandes WhatsApp non reprises', ['product' => $p->key, 'error' => $e->getMessage()]);
            }
        }

        return $added;
    }
}
