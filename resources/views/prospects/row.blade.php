@php
    $products = \App\Models\Prospect::products();
    $st = \App\Models\Prospect::STATUSES;
    $due = $p->next_call && $p->next_call->lte(today()) && ! in_array($p->status, ['client', 'refus'], true);
    $wa = $p->waNumber();
@endphp
<tr data-row="{{ $p->id }}" data-url="{{ route('prospects.update', $p) }}" class="{{ $due ? 'due' : '' }}">
    <td><select name="status" class="cell pill-select {{ $st[$p->status][1] ?? '' }}" aria-label="Statut">
        @foreach ($st as $k => [$label]) <option value="{{ $k }}" @selected($p->status === $k)>{{ $label }}</option> @endforeach
    </select></td>
    <td><input name="shop" class="cell min-w-44 font-bold" value="{{ $p->shop }}" placeholder="Nom du commerce" aria-label="Commerce">
        @if ($p->wa_id)
            <p class="px-2 text-[12px] text-emerald-700" title="{{ $p->wa_last_message ? 'Dernier message : '.$p->wa_last_message : '' }}">💬 WhatsApp · {{ $p->wa_messages }} msg{{ $p->last_message_at ? ' · '.$p->last_message_at->format('d/m H:i') : '' }}
                @if ($p->wroteAgain())<span class="pill bg-emerald-100 text-emerald-800">a réécrit</span>@endif</p>
        @endif
    </td>
    <td><input name="contact" class="cell w-28" value="{{ $p->contact }}" placeholder="Personne" aria-label="Contact"></td>
    <td>
        <div class="flex items-center gap-1">
            <input name="phone" class="cell w-32" value="{{ $p->phone }}" placeholder="05…" inputmode="tel" aria-label="Téléphone">
            <a data-tel href="{{ $p->phone ? 'tel:'.preg_replace('/[^\d+]/', '', $p->phone) : '#' }}" class="icon-btn {{ $p->phone ? '' : 'invisible' }}" title="Appeler">📞</a>
            <a data-wa href="{{ $wa ? 'https://wa.me/'.$wa : '#' }}" target="_blank" rel="noopener" class="icon-btn {{ $wa ? '' : 'invisible' }}" title="WhatsApp">💬</a>
        </div>
    </td>
    <td><input name="city" class="cell w-28" value="{{ $p->city }}" placeholder="Ville" aria-label="Ville"></td>
    <td><input name="activity" class="cell w-28" value="{{ $p->activity }}" placeholder="Café, pharmacie…" aria-label="Activité" list="activities"></td>
    <td><select name="product" class="cell w-32" aria-label="Produit">
        <option value="">—</option>
        @foreach ($products as $k => $label) <option value="{{ $k }}" @selected($p->product === $k)>{{ $label }}</option> @endforeach
    </select></td>
    <td><input type="date" name="next_call" class="cell w-36" value="{{ $p->next_call?->format('Y-m-d') }}" aria-label="Prochain appel"></td>
    <td class="whitespace-nowrap text-[13px] text-muted">
        <span data-last>{{ $p->last_call_at ? $p->last_call_at->format('d/m H:i') : '—' }}</span>
        <span data-calls class="pill bg-soft text-navy ms-1" title="Nombre d'appels">{{ $p->calls }}</span>
        <button type="button" data-call="{{ route('prospects.call', $p) }}" class="icon-btn text-[12px] font-bold text-brand" title="Noter un appel maintenant">+1</button>
    </td>
    <td><textarea name="notes" rows="1" class="cell notes" placeholder="Notes…" aria-label="Notes">{{ $p->notes }}</textarea></td>
    <td><button type="button" data-delete="{{ route('prospects.destroy', $p) }}" class="icon-btn text-red-600" title="Supprimer la ligne">✕</button></td>
</tr>
