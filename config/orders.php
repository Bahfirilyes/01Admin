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
        // packs 01Salon + 01Fidélité (29/12/2026) : séparément 9 400 DA et 13 400 DA
        'pack_essentiel_an' => ['label' => 'Pack Essentiel 01Salon + 01Fidélité · 1 an', 'price' => 7500, 'period' => 'an'],
        'pack_pro_an' => ['label' => 'Pack Pro 01Salon + 01Fidélité · 1 an', 'price' => 9900, 'period' => 'an'],
    ],
];
