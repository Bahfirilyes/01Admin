<?php

namespace App\Http\Controllers;

use App\Models\Prospect;
use App\Services\WhatsAppProspects;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProspectController extends Controller
{
    public function index(Request $request)
    {
        // nouveaux contacts du robot WhatsApp (au plus une fois par minute)
        $sync = WhatsAppProspects::sync();

        $q = trim((string) $request->query('q'));
        $status = $request->query('statut');
        $today = now()->toDateString();

        // lignes ajoutées puis laissées vides (clic de trop sur « Nouveau prospect »)
        Prospect::whereNull('shop')->whereNull('contact')->whereNull('phone')->whereNull('notes')
            ->where('calls', 0)->where('created_at', '<', now()->subMinutes(10))->delete();

        $prospects = Prospect::query()
            ->when($q !== '', fn ($w) => $w->where(fn ($w) => $w
                ->where('shop', 'like', "%$q%")->orWhere('contact', 'like', "%$q%")
                ->orWhere('phone', 'like', "%$q%")->orWhere('city', 'like', "%$q%")
                ->orWhere('activity', 'like', "%$q%")->orWhere('notes', 'like', "%$q%")))
            ->when($status === 'aujourdhui', fn ($w) => $w->whereNotNull('next_call')->whereDate('next_call', '<=', $today)
                ->whereNotIn('status', ['client', 'refus']))
            ->when($status && isset(Prospect::STATUSES[$status]), fn ($w) => $w->where('status', $status))
            ->when($status === 'whatsapp', fn ($w) => $w->where('source', 'whatsapp'))
            ->orderByRaw('CASE WHEN next_call IS NOT NULL AND DATE(next_call) <= ? AND status NOT IN (?, ?) THEN 0 ELSE 1 END', [$today, 'client', 'refus'])
            ->orderByRaw('next_call IS NULL')->orderBy('next_call')->latest('id')
            ->get();

        $counts = Prospect::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $due = Prospect::whereNotNull('next_call')->whereDate('next_call', '<=', $today)->whereNotIn('status', ['client', 'refus'])->count();

        $fromWa = Prospect::where('source', 'whatsapp')->count();

        return view('prospects.index', compact('prospects', 'counts', 'due', 'q', 'status', 'fromWa', 'sync'));
    }

    public function store(Request $request)
    {
        $p = Prospect::create($this->validated($request) + ['status' => 'a_appeler'])->refresh();

        return $request->expectsJson()
            ? response()->json(['id' => $p->id, 'row' => view('prospects.row', ['p' => $p])->render()])
            : back()->with('status', 'Ligne ajoutée.');
    }

    public function update(Request $request, Prospect $prospect)
    {
        $data = $this->validated($request);
        $prospect->fill($data);

        // passer d'« à appeler » à un statut d'appel = un appel de plus, daté
        if ($prospect->isDirty('status') && in_array($prospect->status, Prospect::CALLED, true)) {
            $prospect->calls++;
            $prospect->last_call_at = now();
        }
        $prospect->save();

        return response()->json([
            'ok' => true,
            'last_call' => $prospect->last_call_at?->format('d/m H:i'),
            'calls' => $prospect->calls,
            'wa' => $prospect->waNumber(),
        ]);
    }

    /** Bouton « Appel noté » : +1 appel sans changer le statut (sauf « à appeler » → « déjà appelé »). */
    public function call(Prospect $prospect)
    {
        $prospect->calls++;
        $prospect->last_call_at = now();
        if ($prospect->status === 'a_appeler') $prospect->status = 'appele';
        $prospect->save();

        return response()->json(['ok' => true, 'status' => $prospect->status, 'last_call' => $prospect->last_call_at->format('d/m H:i'), 'calls' => $prospect->calls]);
    }

    public function destroy(Request $request, Prospect $prospect)
    {
        $prospect->delete();

        return $request->expectsJson() ? response()->json(['ok' => true]) : back()->with('status', 'Ligne supprimée.');
    }

    /** Export CSV (ouvrable dans Excel, séparateur « ; », UTF-8 avec BOM). */
    public function export()
    {
        $rows = Prospect::orderBy('id')->get();
        $products = Prospect::products();

        return response()->streamDownload(function () use ($rows, $products) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Commerce', 'Contact', 'Téléphone', 'Ville', 'Activité', 'Produit', 'Statut', 'Prochain appel', 'Dernier appel', 'Nb appels', 'Notes'], ';');
            foreach ($rows as $p) {
                fputcsv($out, [
                    $p->shop, $p->contact, $p->phone, $p->city, $p->activity,
                    $products[$p->product] ?? $p->product, Prospect::STATUSES[$p->status][0] ?? $p->status,
                    $p->next_call?->format('d/m/Y'), $p->last_call_at?->format('d/m/Y H:i'), $p->calls, $p->notes,
                ], ';');
            }
            fclose($out);
        }, 'prospection-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'shop' => ['sometimes', 'nullable', 'string', 'max:120'],
            'contact' => ['sometimes', 'nullable', 'string', 'max:120'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'city' => ['sometimes', 'nullable', 'string', 'max:80'],
            'activity' => ['sometimes', 'nullable', 'string', 'max:80'],
            'product' => ['sometimes', 'nullable', Rule::in(array_keys(Prospect::products()))],
            'status' => ['sometimes', Rule::in(array_keys(Prospect::STATUSES))],
            'next_call' => ['sometimes', 'nullable', 'date'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ]);

        return $data;
    }
}
