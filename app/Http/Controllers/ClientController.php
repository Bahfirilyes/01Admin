<?php

namespace App\Http\Controllers;

use App\Exceptions\ProductUnavailable;
use App\Models\Client;
use App\Models\ClientAccount;
use App\Services\ClientLinker;
use App\Services\ProductClient;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Clients 01Consulting : un compte unique qui regroupe les produits d'un même client. */
class ClientController extends Controller
{
    public function index(Request $request)
    {
        $clients = Client::withCount('accounts')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.$request->q.'%')
                ->orWhere('email', 'like', '%'.$request->q.'%')))
            ->orderBy('name')
            ->paginate(30)->withQueryString();

        $links = ClientAccount::whereIn('client_id', $clients->pluck('id'))->whereNull('detached_at')->get()->groupBy('client_id');

        return view('clients.index', ['clients' => $clients, 'links' => $links, 'products' => config('products')]);
    }

    public function create()
    {
        return view('clients.create');
    }

    public function store(Request $request, ClientLinker $linker)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('clients', 'email')],
            'whatsapp' => ['nullable', 'string', 'max:20'],
        ], ['email.unique' => 'Un client 01Consulting existe déjà avec cet e-mail.'], ['name' => 'nom']);

        $password = Client::newPassword();
        $client = Client::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'whatsapp' => self::whatsapp($data['whatsapp'] ?? null),
            'password' => $password,
        ]);
        $res = $linker->linkByEmail($client);

        return redirect()->route('clients.show', $client)
            ->with('status', "Client « {$client->name} » créé. ".$this->linkedText($res))
            ->with('credentials', $this->credentials($client, $password));
    }

    public function show(Request $request, Client $client, ClientLinker $linker)
    {
        // recherche d'un compte à rattacher : ?produit=menuqr&cherche=…
        $search = null;
        if ($request->filled('produit') && config('products.'.$request->produit)) {
            try {
                $search = ['product' => $request->produit, 'data' => ProductClient::for($request->produit)
                    ->get('accounts', array_filter(['q' => $request->cherche]))['data'] ?? []];
            } catch (ProductUnavailable $e) {
                $search = ['product' => $request->produit, 'data' => [], 'error' => $e->getMessage()];
            }
        }
        $taken = $search ? ClientAccount::with('client')->where('product', $search['product'])
            ->whereIn('account_id', collect($search['data'])->pluck('id'))->get()->keyBy('account_id') : collect();

        return view('clients.show', [
            'client' => $client,
            'cards' => $linker->cards($client),
            'detached' => $client->links()->whereNotNull('detached_at')->get(),
            'products' => config('products'),
            'search' => $search,
            'taken' => $taken,
        ]);
    }

    public function update(Request $request, Client $client)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('clients', 'email')->ignore($client->id)],
            'whatsapp' => ['nullable', 'string', 'max:20'],
        ], ['email.unique' => 'Un autre client 01Consulting a déjà cet e-mail.'], ['name' => 'nom']);
        $client->update(['name' => $data['name'], 'email' => $data['email'], 'whatsapp' => self::whatsapp($data['whatsapp'] ?? null)]);

        return back()->with('status', 'Client mis à jour.');
    }

    public function resetPassword(Client $client)
    {
        $password = Client::newPassword();
        $client->update(['password' => $password, 'remember_token' => Str::random(60)]);

        return back()->with('status', "Nouveau mot de passe pour « {$client->name} ».")->with('credentials', $this->credentials($client, $password));
    }

    /** Rattache automatiquement les comptes produits qui ont le même e-mail. */
    public function sync(Client $client, ClientLinker $linker)
    {
        $res = $linker->linkByEmail($client);

        return back()->with('status', $this->linkedText($res))->with('error', $res['errors'] ? implode(' · ', $res['errors']) : null);
    }

    public function attach(Request $request, Client $client)
    {
        $data = $request->validate([
            'product' => ['required', Rule::in(array_keys(config('products')))],
            'account_id' => ['required', 'integer', 'min:1'],
            'label' => ['nullable', 'string', 'max:120'],
        ]);
        $link = ClientAccount::with('client')->where('product', $data['product'])->where('account_id', $data['account_id'])->first();
        if ($link && $link->detached_at === null && $link->client_id !== $client->id) {
            return back()->with('error', "Ce compte est déjà rattaché à « {$link->client->name} ». Détachez-le d'abord.");
        }
        ClientAccount::updateOrCreate(
            ['product' => $data['product'], 'account_id' => $data['account_id']],
            ['client_id' => $client->id, 'label' => $data['label'] ?? $link?->label, 'detached_at' => null],
        );

        return redirect()->route('clients.show', $client)->with('status', 'Compte rattaché.');
    }

    /** Détache un produit : il n'apparaît plus dans l'espace du client (le compte produit n'est pas supprimé). */
    public function detach(Client $client, ClientAccount $link)
    {
        abort_unless($link->client_id === $client->id, 404);
        $link->update(['detached_at' => now()]);

        return back()->with('status', "« {$link->label} » détaché. Il ne sera plus rattaché automatiquement.");
    }

    public function destroy(Request $request, Client $client)
    {
        $request->validate(['confirm' => ['required', Rule::in([$client->email])]], [
            'confirm.in' => 'Saisissez exactement l\'e-mail du client pour confirmer.',
            'confirm.required' => 'Saisissez l\'e-mail du client pour confirmer.',
        ]);
        $name = $client->name;
        $client->delete();

        return redirect()->route('clients.index')->with('status', "Client « {$name} » supprimé. Ses produits ne sont pas touchés.");
    }

    private function credentials(Client $client, string $password): array
    {
        return [
            'account' => $client->name,
            'whatsapp' => $client->whatsapp,
            'login' => route('portal.login'),
            'email' => $client->email,
            'password' => $password,
        ];
    }

    private function linkedText(array $res): string
    {
        return match ($res['linked']) {
            0 => 'Aucun nouveau produit trouvé avec cet e-mail.',
            1 => '1 produit rattaché automatiquement (même e-mail).',
            default => "{$res['linked']} produits rattachés automatiquement (même e-mail).",
        };
    }

    /** "0555 12 34 56", "+213 555…", "00213…" → "213555123456" */
    private static function whatsapp(?string $number): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $number);
        if ($digits === '') {
            return null;
        }
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }
        if (str_starts_with($digits, '0') && strlen($digits) === 10) {
            $digits = '213'.substr($digits, 1);
        }

        return $digits;
    }
}
