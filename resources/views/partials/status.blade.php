{{-- Pastille d'état d'un compte : $a (fiche renvoyée par l'API du produit) --}}
@php($d = $a['days_left'])
@switch($a['status'])
    @case('suspended')<span class="pill bg-red-50 text-red-700">Suspendu</span>@break
    @case('expired')<span class="pill bg-amber-100 text-amber-800">Expiré depuis {{ abs($d) }} j{{ $a['expired_note'] ? ' · '.$a['expired_note'] : '' }}</span>@break
    @case('expiring')<span class="pill bg-amber-100 text-amber-800">{{ $d === 0 ? 'Expire aujourd\'hui' : 'Expire dans '.$d.' j' }}</span>@break
    @default<span class="pill bg-emerald-50 text-emerald-700">Actif</span>
@endswitch
