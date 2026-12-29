<?php

namespace App\Services;

use App\Exceptions\ProductUnavailable;
use App\Models\Client;
use App\Models\ClientAccount;
use Illuminate\Support\Str;

/**
 * Relie les comptes des produits (restaurant MenuQR, commerce 01Fidélité, instance 01Resto…)
 * aux clients 01Consulting, et prépare les cartes produits de leur fiche (admin seulement).
 */
class ClientLinker
{
    /**
     * Rattache au client tous les comptes produits dont le propriétaire a le même e-mail.
     * Un compte déjà rattaché (à ce client ou à un autre) ou détaché à la main n'est pas touché.
     *
     * @return array{linked: int, errors: string[]}
     */
    public function linkByEmail(Client $client): array
    {
        $linked = 0;
        $errors = [];
        foreach (ProductClient::all() as $key => $p) {
            try {
                $found = $p->get('accounts', ['q' => $client->email])['data'] ?? [];
            } catch (ProductUnavailable $e) {
                $errors[] = $p->name().' : '.$e->getMessage();

                continue;
            }
            foreach ($found as $a) {
                if (Str::lower($a['owner']['email'] ?? '') !== $client->email) {
                    continue;
                }
                $link = ClientAccount::firstOrCreate(
                    ['product' => $key, 'account_id' => $a['id']],
                    ['client_id' => $client->id, 'label' => $a['name']],
                );
                $linked += (int) $link->wasRecentlyCreated;
            }
        }

        return ['linked' => $linked, 'errors' => $errors];
    }

    /** Compte produit qui vient d'être créé dans l'admin : rattaché au client qui a le même e-mail. */
    public function linkNewAccount(string $product, array $account): ?Client
    {
        $client = Client::where('email', Str::lower($account['owner']['email'] ?? ''))->first();
        if ($client) {
            ClientAccount::firstOrCreate(['product' => $product, 'account_id' => $account['id']], ['client_id' => $client->id, 'label' => $account['name']]);
        }

        return $client;
    }

    /**
     * Données à jour de chaque compte rattaché (une requête par compte).
     *
     * @return array<int, array{link: ClientAccount, product: ?ProductClient, account: ?array, error: ?string, missing: bool}>
     */
    public function cards(Client $client): array
    {
        $products = ProductClient::all();

        return $client->accounts()->get()->map(function (ClientAccount $link) use ($products) {
            $p = $products[$link->product] ?? null;
            $card = ['link' => $link, 'product' => $p, 'account' => null, 'error' => null, 'missing' => false];
            if (! $p) {
                $card['error'] = 'Produit retiré.';

                return $card;
            }
            try {
                $card['account'] = $p->get("accounts/{$link->account_id}")['account'] ?? null;
                if ($card['account'] && $card['account']['name'] !== $link->label) {
                    $link->update(['label' => $card['account']['name']]);
                }
            } catch (ProductUnavailable $e) {
                $card['missing'] = $e->status === 404;
                $card['error'] = $card['missing'] ? 'Ce compte n\'existe plus.' : 'Service momentanément indisponible.';
            }

            return $card;
        })->all();
    }
}
