<?php

namespace App\Http\Controllers;

use App\Exceptions\ProductUnavailable;
use App\Models\Order;
use App\Models\Payment;
use App\Services\ProductClient;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Paiements d'abonnement : chaque encaissement noté, avec les totaux par mois et par produit. */
class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $year = (int) ($request->query('annee') ?: now()->year);
        $query = $this->filtered($request, $year);

        $byMonth = (clone $query)->reorder()->selectRaw($this->monthSql().' as m, sum(amount) as total, count(*) as n')->groupBy('m')->pluck('total', 'm');
        $byProduct = (clone $query)->reorder()->selectRaw('product, sum(amount) as total, count(*) as n')->groupBy('product')->get();

        return view('payments.index', [
            'payments' => $query->paginate(50)->withQueryString(),
            'year' => $year,
            'years' => range(max(now()->year, $year), min(now()->year, $year, (int) (Payment::query()->selectRaw('min('.$this->yearSql().') as y')->value('y') ?: now()->year))),
            'byMonth' => $byMonth,
            'byProduct' => $byProduct,
            'total' => $byMonth->sum(),
            'thisMonth' => Payment::whereBetween('paid_at', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])->sum('amount'),
        ]);
    }

    public function create(Request $request)
    {
        $order = $request->query('commande') ? Order::find($request->query('commande')) : null;

        return view('payments.create', [
            'order' => $order,
            'accounts' => $request->query('product') && $request->query('account_id') ? null : $this->recent(),
            'prefill' => [
                'product' => $request->query('product', $order ? (str_starts_with($order->plan, 'pack_') ? Payment::PACK : $order->product) : null),
                'account_id' => $request->query('account_id'),
                'account_name' => $request->query('account_name', $order?->shop),
                'plan_label' => $request->query('plan_label', $order?->plan_label),
                'amount' => $request->query('amount', $order?->price),
                'months' => $order && $order->period === 'an' ? 12 : null,
            ],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'product' => ['required', Rule::in(array_keys(Payment::products()))],
            'account_id' => ['nullable', 'integer', 'min:1'],
            'account_name' => ['required', 'string', 'max:120'],
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
            'plan_label' => ['nullable', 'string', 'max:120'],
            'amount' => ['required', 'integer', 'min:1', 'max:10000000'],
            'paid_at' => ['required', 'date', 'before_or_equal:today'],
            'method' => ['required', Rule::in(array_keys(Payment::METHODS))],
            'reference' => ['nullable', 'string', 'max:120'],
            'months' => ['nullable', 'integer', 'min:1', 'max:60'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [], [
            'account_name' => 'commerce', 'amount' => 'montant', 'paid_at' => 'date du paiement', 'method' => 'moyen de paiement', 'months' => 'durée',
        ]);

        $payment = Payment::create($data);
        $msg = 'Paiement de '.Payment::money($payment->amount)." noté pour « {$payment->account_name} ».";

        if ($payment->order_id) {
            $payment->order->update(['status' => 'payee']);
            $msg .= ' Commande n° '.$payment->order_id.' marquée payée.';
        }

        // prolonger l'abonnement dans le produit, si demandé
        if ($request->boolean('extend') && $payment->months && $payment->account_id && config("products.{$payment->product}")) {
            try {
                $msg .= ' '.ProductClient::for($payment->product)->post("accounts/{$payment->account_id}/extend", ['months' => $payment->months])['message'];
            } catch (ProductUnavailable $e) {
                return redirect()->route('payments.index')->with('status', $msg)->with('error', "Abonnement non prolongé : {$e->getMessage()} Prolongez-le depuis la liste des clients.");
            }
        }

        return redirect()->route('payments.index')->with('status', $msg);
    }

    public function destroy(Payment $payment)
    {
        $payment->delete();

        return back()->with('status', 'Paiement de '.Payment::money($payment->amount)." pour « {$payment->account_name} » supprimé.");
    }

    /** Export pour la comptabilité (s'ouvre dans Excel). */
    public function export(Request $request): StreamedResponse
    {
        $year = (int) ($request->query('annee') ?: now()->year);
        $rows = $this->filtered($request, $year)->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Date', 'Produit', 'Commerce', 'Formule', 'Montant (DA)', 'Durée (mois)', 'Moyen', 'Référence', 'Commande', 'Notes'], ';');
            foreach ($rows as $p) {
                fputcsv($out, [$p->paid_at->format('d/m/Y'), $p->productName(), $p->account_name, $p->plan_label, $p->amount, $p->months, $p->methodName(), $p->reference, $p->order_id, $p->notes], ';');
            }
            fclose($out);
        }, "paiements-$year.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Commerces déjà payés une fois : proposés dans le formulaire (même nom, même compte). */
    private function recent()
    {
        return Payment::query()->select('product', 'account_id', 'account_name')->distinct()->orderBy('account_name')->limit(500)->get();
    }

    private function filtered(Request $request, int $year)
    {
        return Payment::query()
            ->whereBetween('paid_at', [Carbon::create($year)->startOfYear()->toDateString(), Carbon::create($year)->endOfYear()->toDateString()])
            ->when($request->query('mois'), fn ($q, $m) => $q->whereMonth('paid_at', (int) $m))
            ->when($request->query('produit'), fn ($q, $p) => $q->where('product', $p))
            ->when($request->query('q'), fn ($q, $s) => $q->where(fn ($w) => $w->where('account_name', 'like', "%$s%")->orWhere('reference', 'like', "%$s%")))
            ->when($request->query('compte'), fn ($q, $id) => $q->where('account_id', (int) $id))
            ->orderByDesc('paid_at')->orderByDesc('id');
    }

    private function monthSql(): string
    {
        return DB::getDriverName() === 'sqlite' ? "cast(strftime('%m', paid_at) as integer)" : 'month(paid_at)';
    }

    private function yearSql(): string
    {
        return DB::getDriverName() === 'sqlite' ? "cast(strftime('%Y', paid_at) as integer)" : 'year(paid_at)';
    }
}
