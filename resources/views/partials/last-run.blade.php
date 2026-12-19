@if ($run)
    Dernier passage : <b class="text-navy">{{ \Illuminate\Support\Carbon::parse($run['at'])->format('d/m/Y à H:i') }}</b>
    · {{ $run['sent'] }} envoyé(s) <span class="text-muted">({{ ['cron' => 'tâche planifiée', 'visite' => 'automatique', 'admin' => 'manuel'][$run['via']] ?? $run['via'] }})</span>
@else
    Aucun passage pour l'instant.
@endif
