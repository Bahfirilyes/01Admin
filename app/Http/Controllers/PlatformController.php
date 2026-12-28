<?php

namespace App\Http\Controllers;

use App\Exceptions\ProductUnavailable;
use App\Services\ProductClient;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Réglages communs (identité 01Consulting, échéances, e-mails) : saisis une fois,
 * envoyés à tous les produits.
 */
class PlatformController extends Controller
{
    private const KEYS = ['vendor_name', 'vendor_url', 'vendor_whatsapp', 'expiring_days', 'reminder_days'];

    public function edit()
    {
        // valeurs lues sur le premier produit qui répond
        $source = null;
        $status = [];
        foreach (ProductClient::all() as $p) {
            try {
                $s = $p->get('settings');
                $source ??= $s;
                $status[$p->key] = ['name' => $p->name(), 'ok' => true, 'last_run' => $s['last_run'] ?? null];
            } catch (ProductUnavailable $e) {
                $status[$p->key] = ['name' => $p->name(), 'ok' => false, 'error' => $e->getMessage()];
            }
        }

        return view('platform', ['settings' => $source, 'status' => $status]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'vendor_name' => ['required', 'string', 'max:60'],
            'vendor_url' => ['nullable', 'url', 'max:190'],
            'vendor_whatsapp' => ['nullable', 'string', 'max:20'],
            'expiring_days' => ['required', 'integer', 'min:1', 'max:60'],
            'reminder_days' => ['nullable', 'array'],
            'reminder_days.*' => ['integer', 'min:0', 'max:60'],
            'mail_mailer' => ['required', 'in:log,smtp'],
            'mail_host' => ['nullable', 'required_if:mail_mailer,smtp', 'string', 'max:190'],
            'mail_port' => ['nullable', 'required_if:mail_mailer,smtp', 'integer', 'min:1', 'max:65535'],
            'mail_scheme' => ['nullable', 'in:smtp,smtps'],
            'mail_username' => ['nullable', 'string', 'max:190'],
            'mail_password' => ['nullable', 'string', 'max:190'],
            'mail_from_address' => ['nullable', 'required_if:mail_mailer,smtp', 'email', 'max:190'],
            'mail_from_name' => ['nullable', 'string', 'max:80'],
        ], [
            'mail_host.required_if' => 'Indiquez le serveur SMTP.',
            'mail_port.required_if' => 'Indiquez le port SMTP.',
            'mail_from_address.required_if' => "Indiquez l'adresse d'expédition.",
        ], ['vendor_name' => 'nom', 'expiring_days' => 'délai « à renouveler »']);

        $data['reminder_days'] = $data['reminder_days'] ?? [];
        $data['mail_password_clear'] = $request->boolean('mail_password_clear');

        $done = [];
        $failed = [];
        foreach (ProductClient::all() as $p) {
            try {
                $p->put('settings', $data);
                $done[] = $p->name();
            } catch (ProductUnavailable $e) {
                $failed[] = $p->name().' ('.$e->getMessage().')';
            } catch (ValidationException $e) {
                $failed[] = $p->name().' ('.collect($e->errors())->flatten()->first().')';
            }
        }

        $back = back();
        if ($done) {
            $back->with('status', 'Réglages communs enregistrés dans : '.implode(', ', $done).'.');
        }
        if ($failed) {
            $back->with('error', 'Non enregistré dans : '.implode(' ; ', $failed));
        }

        return $back;
    }
}
