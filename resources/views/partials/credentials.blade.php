{{-- Identifiants à transmettre au client : affichés une seule fois --}}
@php($text = "Votre espace {$product} « {$c['account']} »\nConnexion : {$c['login']}\nE-mail : {$c['email']}\nMot de passe : {$c['password']}\n\nPensez à changer votre mot de passe après la première connexion.")
<section class="card mt-6 border-2 border-brand p-6" role="status">
    <h2 class="font-extrabold text-navy">Identifiants à transmettre à « {{ $c['account'] }} »</h2>
    <p class="mt-1 text-sm text-muted">Ce mot de passe ne sera plus affiché : copiez-le ou envoyez-le maintenant.</p>
    <dl class="mt-4 grid gap-x-6 gap-y-2 text-sm sm:grid-cols-[auto_1fr]">
        <dt class="text-muted">Connexion</dt><dd class="font-semibold">{{ $c['login'] }}</dd>
        <dt class="text-muted">E-mail</dt><dd class="font-semibold">{{ $c['email'] }}</dd>
        <dt class="text-muted">Mot de passe</dt><dd><code class="rounded bg-soft px-2 py-1 text-base font-bold tracking-wider text-navy">{{ $c['password'] }}</code></dd>
    </dl>
    <div class="mt-5 flex flex-wrap gap-2">
        <button type="button" class="btn btn-line" data-copy="{{ $text }}">Copier le message</button>
        @if ($c['whatsapp'])
            <a class="btn bg-[#1faa53] hover:bg-[#178f45]" href="https://wa.me/{{ $c['whatsapp'] }}?text={{ rawurlencode($text) }}" target="_blank" rel="noopener">Envoyer sur WhatsApp ↗</a>
        @endif
    </div>
</section>
