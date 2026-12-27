<?php

// Commandes reçues depuis le site vitrine (section « Commander » de la page 01Fidélité).
// Le prix est toujours recalculé ici : celui envoyé par le site n'est jamais pris en compte.
// from / until : dates de validité (heure d'Alger, until inclus).
return [
    'product' => 'fidelite',
    // prix du 27/12/2026 : paiement à l'année, renouvellement au même prix, plus de formule gratuite
    'plans' => [
        'essentiel_an' => ['label' => 'Essentiel · 1 an', 'price' => 3500, 'period' => 'an'],
        'pro_an' => ['label' => 'Pro · 1 an', 'price' => 5900, 'period' => 'an'],
    ],
];
