<?php

// Envois groupés WhatsApp (page « Envois groupés ») : lents et réguliers, pour ne pas faire bloquer le numéro par Meta.
return [
    'hours' => [(int) env('CAMPAIGN_HOUR_FROM', 9), (int) env('CAMPAIGN_HOUR_TO', 20)], // heure d'Alger, envoi de 9 h à 20 h
    'per_day' => (int) env('CAMPAIGN_PER_DAY', 150),   // tous envois confondus (Meta limite un nouveau numéro à 250 personnes / 24 h)
    'per_run' => (int) env('CAMPAIGN_PER_RUN', 2),     // par minute (tâche planifiée)
    'pause' => [15, 25],                               // secondes entre deux envois d'une même minute
];
