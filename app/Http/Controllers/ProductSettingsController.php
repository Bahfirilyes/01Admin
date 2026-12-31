<?php

namespace App\Http\Controllers;

use App\Services\ProductClient;
use Illuminate\Http\Request;

/** Réglages propres à un produit : inscription, essai, formules, rappels. */
class ProductSettingsController extends Controller
{
    public function edit(string $product)
    {
        $p = ProductClient::for($product);

        return view('products.settings', ['p' => $p, 'meta' => $p->meta(true), 'settings' => $p->get('settings')]);
    }

    public function update(Request $request, string $product)
    {
        $p = ProductClient::for($product);
        $meta = $p->meta();

        $data = [
            'trial_days' => $request->input('trial_days'),
            'trial_plan' => $request->input('trial_plan'),
        ];
        // produits sans inscription libre (ex. Dolibarr : instances créées par l'admin) : case absente
        if ($request->has('registration_shown')) {
            $data['registration'] = $request->boolean('registration');
        }
        foreach ($meta['setting_fields'] as $f) {
            $data[$f['key']] = $request->input($f['key']);
        }

        // formules : les cases non cochées sont envoyées à false, les listes vides à []
        foreach (array_keys($meta['plans']) as $plan) {
            foreach ($meta['plan_fields'] as $f) {
                $v = $request->input("plans.$plan.{$f['key']}");
                $data['plans'][$plan][$f['key']] = match ($f['type']) {
                    'bool' => (bool) $v,
                    'multi' => array_values((array) $v),
                    'number' => $v === null || $v === '' ? null : (int) $v,
                    default => $v,
                };
            }
        }

        $res = $p->put('settings', $data);
        $p->forgetMeta();

        return back()->with('status', $p->name().' : '.$res['message']);
    }

    public function testMail(Request $request, string $product)
    {
        $res = ProductClient::for($product)->post('settings/test-mail', ['to' => $request->input('to')]);

        return back()->with('status', $res['message']);
    }

    /** Raccourci : couper le robot WhatsApp pour répondre soi-même, ou le rallumer. */
    public function whatsapp(Request $request, string $product)
    {
        $p = ProductClient::for($product);
        abort_unless(config("products.$product.whatsapp"), 404);
        $res = $p->put('whatsapp', ['paused' => $request->boolean('paused')]);

        return back()->with('status', $res['message']);
    }

    /** Offre limitée du robot WhatsApp : la lancer (prix, nombre de places, date) ou l'arrêter. */
    public function flashOffer(Request $request, string $product)
    {
        $p = ProductClient::for($product);
        abort_unless(config("products.$product.whatsapp"), 404);
        $data = $request->boolean('stop') ? ['stop' => true] : $request->validate([
            'price' => ['required', 'integer', 'min:1000', 'max:100000'],
            'seats' => ['required', 'integer', 'min:1', 'max:1000'],
            'until' => ['nullable', 'date', 'after_or_equal:today'],
        ]);
        $res = $p->put('whatsapp/flash-offer', $data);

        return back()->with('status', $res['message']);
    }

    /** Reçu de paiement envoyé au robot mais virement pas reçu : annule l'activation automatique. */
    public function forgetLesson(string $product, int $lesson)
    {
        $p = ProductClient::for($product);
        abort_unless(config("products.$product.whatsapp"), 404);
        $res = $p->delete("whatsapp/lessons/$lesson");

        return back()->with('status', $res['message']);
    }

    public function cancelPayment(string $product, int $payment)
    {
        $p = ProductClient::for($product);
        abort_unless(config("products.$product.whatsapp"), 404);
        $res = $p->post("whatsapp/payments/$payment/cancel");

        return back()->with('status', $res['message']);
    }

        public function reminders(string $product)
    {
        $p = ProductClient::for($product);
        $res = $p->post('reminders');

        return back()->with('status', $p->name().' : '.$res['message']);
    }
}
