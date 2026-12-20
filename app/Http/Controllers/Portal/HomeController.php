<?php

namespace App\Http\Controllers\Portal;

use App\Exceptions\ProductUnavailable;
use App\Http\Controllers\Controller;
use App\Models\ClientAccount;
use App\Services\ClientLinker;
use App\Services\ProductClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/** Espace client : la liste de ses produits et l'accès direct à chacun. */
class HomeController extends Controller
{
    public function index(Request $request, ClientLinker $linker)
    {
        $client = $request->user('client');
        $metas = [];
        foreach (ProductClient::all() as $key => $p) {
            try {
                $metas[$key] = $p->meta();
            } catch (ProductUnavailable) {
                $metas[$key] = null;
            }
        }

        return view('portal.home', ['client' => $client, 'cards' => $linker->cards($client), 'metas' => $metas]);
    }

    /** « Gérer » : ouvre le tableau de bord du produit, déjà connecté (lien signé à usage unique). */
    public function open(Request $request, ClientAccount $link)
    {
        abort_unless($link->client_id === $request->user('client')->id && $link->detached_at === null, 404);

        $res = ProductClient::for($link->product)->post("accounts/{$link->account_id}/impersonate", ['portal' => 1]);

        return redirect()->away($res['url']);
    }

    public function password()
    {
        return view('portal.password');
    }

    public function updatePassword(Request $request)
    {
        $client = $request->user('client');
        $data = $request->validate([
            'current_password' => ['required', 'current_password:client'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], ['current_password.current_password' => 'Mot de passe actuel incorrect.'], ['password' => 'nouveau mot de passe']);

        $client->update(['password' => Hash::make($data['password'])]);

        return redirect()->route('portal.home')->with('status', 'Mot de passe modifié.');
    }
}
