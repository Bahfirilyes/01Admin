<?php

namespace App\Http\Controllers;

use App\Services\ClientLinker;
use App\Services\ProductClient;
use Illuminate\Http\Request;

/** Comptes clients d'un produit (restaurants MenuQR, commerces 01Fidélité…). */
class AccountController extends Controller
{
    public function index(Request $request, string $product)
    {
        $p = ProductClient::for($product);
        $filter = in_array($request->query('f'), ['all', 'expiring', 'expired', 'suspended', 'unlimited', 'onboarding'], true) ? $request->query('f') : 'all';
        $result = $p->get('accounts', array_filter(['f' => $filter, 'q' => $request->query('q'), 'page' => $request->query('page')]));

        // dernier paiement noté pour chaque compte affiché
        $paid = \App\Models\Payment::where('product', $product)->whereIn('account_id', collect($result['data'])->pluck('id'))
            ->orderBy('paid_at')->orderBy('id')->get()->keyBy('account_id');

        return view('accounts.index', ['p' => $p, 'meta' => $p->meta(), 'filter' => $filter, 'result' => $result, 'paid' => $paid]);
    }

    public function create(string $product)
    {
        $p = ProductClient::for($product);

        return view('accounts.create', ['p' => $p, 'meta' => $p->meta(true)]);
    }

    public function store(Request $request, string $product)
    {
        $p = ProductClient::for($product);
        $res = $p->post('accounts', $request->except('_token'));
        // même e-mail qu'un client 01Consulting : le nouveau produit apparaît dans son espace
        $client = app(ClientLinker::class)->linkNewAccount($product, $res['account']);

        return redirect()->route('accounts.index', ['product' => $product, 'q' => $res['account']['slug']])
            ->with('status', "Compte « {$res['account']['name']} » créé.".($client ? " Ajouté à l'espace client de « {$client->name} »." : ''))
            ->with('credentials', $res['credentials']);
    }

    public function update(Request $request, string $product, int $id)
    {
        $res = ProductClient::for($product)->put("accounts/$id", [
            'plan' => $request->input('plan'),
            'expires_at' => $request->input('expires_at'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('status', $res['message']);
    }

    public function extend(Request $request, string $product, int $id)
    {
        $res = ProductClient::for($product)->post("accounts/$id/extend", ['months' => $request->input('months')]);

        return back()->with('status', $res['message']);
    }

    /** Offre spéciale annuelle payée : un clic applique la formule et l'année (01Fidélité). */
    public function offer(Request $request, string $product, int $id)
    {
        $res = ProductClient::for($product)->post("accounts/$id/offer", $request->input('type') === 'flash' ? ['type' => 'flash'] : []);

        return back()->with('status', $res['message']);
    }

    public function resetPassword(string $product, int $id)
    {
        $res = ProductClient::for($product)->post("accounts/$id/password");

        return back()->with('status', $res['message'])->with('credentials', $res['credentials']);
    }

    /** Ouvre l'espace du client dans le produit (lien signé à usage unique). */
    public function impersonate(string $product, int $id)
    {
        return redirect()->away(ProductClient::for($product)->post("accounts/$id/impersonate")['url']);
    }

    public function destroy(Request $request, string $product, int $id)
    {
        $res = ProductClient::for($product)->delete("accounts/$id", ['confirm' => (string) $request->input('confirm')]);

        return redirect()->route('accounts.index', $product)->with('status', $res['message']);
    }
}
