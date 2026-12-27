<?php

namespace App\Services;

use App\Exceptions\ProductUnavailable;
use App\Models\Prospect;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Remplit le tableau de prospection avec les personnes qui ont écrit au robot WhatsApp des produits.
 * Une ligne par numéro ; les cases déjà remplies à la main ne sont jamais écrasées.
 */
class WhatsAppProspects
{
    /** @return array{added:int, updated:int, errors:string[]} */
    public static function sync(bool $force = false): array
    {
        $result = ['added' => 0, 'updated' => 0, 'errors' => []];

        foreach (ProductClient::all()->filter(fn (ProductClient $p) => config("products.{$p->key}.whatsapp")) as $product) {
            $key = "prospects.whatsapp.{$product->key}.synced_at";
            $last = Cache::get($key);
            if (! $force && $last && Carbon::parse($last)->gt(now()->subMinute())) {
                continue; // déjà fait il y a moins d'une minute
            }
            $started = now();
            try {
                // petite marge pour ne rien rater entre deux synchronisations
                $rows = $product->get('whatsapp/prospects', $last ? ['since' => Carbon::parse($last)->subMinutes(5)->toIso8601String()] : []);
            } catch (ProductUnavailable $e) {
                $result['errors'][] = $product->name().' : '.$e->getMessage();
                continue;
            }
            foreach ($rows as $row) {
                $added = self::upsert($product, $row);
                if ($added !== null) $result[$added ? 'added' : 'updated']++;
            }
            Cache::forever($key, $started->toIso8601String());
        }

        return $result;
    }

    /** true = ligne créée, false = mise à jour, null = rien à faire. */
    private static function upsert(ProductClient $product, array $row): ?bool
    {
        $wa = preg_replace('/\D/', '', (string) ($row['wa_id'] ?? ''));
        if ($wa === '') return null;

        $shop = $row['shop'] ?? null;
        $lastAt = isset($row['last_inbound_at']) ? Carbon::parse($row['last_inbound_at']) : null;
        $p = Prospect::firstWhere('wa_id', $wa);
        $new = ! $p;

        if ($new) {
            // le même numéro déjà saisi à la main : on le relie au lieu de créer un doublon
            $local = str_starts_with($wa, '213') ? '0'.substr($wa, 3) : null;
            $p = Prospect::whereNull('wa_id')->get()->first(function (Prospect $x) use ($wa, $local) {
                $d = preg_replace('/\D/', '', (string) $x->phone);
                return $d !== '' && ($d === $wa || $d === $local || '213'.ltrim($d, '0') === $wa);
            });
            $new = ! $p;
            $p ??= new Prospect(['status' => 'a_appeler', 'product' => $product->key]);
            $p->wa_id = $wa;
            $p->source = $new ? 'whatsapp' : $p->source;
            $first = trim((string) ($row['first_message'] ?? ''));
            $note = 'Venu par WhatsApp le '.(isset($row['first_at']) ? Carbon::parse($row['first_at'])->format('d/m/Y') : now()->format('d/m/Y'))
                .($first !== '' ? ". 1er message : « $first »" : '.');
            $p->notes = trim(($p->notes ? $p->notes."\n" : '').$note);
        }

        // ne remplir que les cases vides (jamais écraser ce que vous avez tapé)
        $fill = [
            'phone' => str_starts_with($wa, '213') ? '0'.substr($wa, 3) : '+'.$wa,
            'contact' => $row['name'] ?? null,
            'shop' => $shop['name'] ?? null,
            'activity' => $shop['activity'] ?? null,
            'city' => $shop['wilaya'] ?? null,
            'product' => $product->key,
        ];
        foreach ($fill as $field => $value) {
            if (blank($p->{$field}) && filled($value)) $p->{$field} = $value;
        }
        if ($shop && ! str_contains((string) $p->notes, 'Carte créée')) {
            $p->notes = trim(($p->notes ? $p->notes."\n" : '').'Carte créée par le robot'.(isset($shop['plan']) ? ' (formule '.$shop['plan'].')' : '').'.');
        }

        $p->wa_messages = (int) ($row['messages'] ?? $p->wa_messages);
        if ($lastAt) $p->last_message_at = $lastAt;
        if (filled($row['last_message'] ?? null)) $p->wa_last_message = mb_substr($row['last_message'], 0, 255);

        if (! $p->isDirty()) return null;
        $p->save();

        return $new;
    }
}
