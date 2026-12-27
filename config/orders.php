<?php

// Commandes reçues depuis le site vitrine (section « Commander » de la page 01Fidélité).
// Le prix est toujours recalculé ici : celui envoyé par le site n'est jamais pris en compte.
// from / until : dates de validité (heure d'Alger, until inclus).
return [
    'product' => 'fidelite',
    'plans' => [
        'essentiel_promo' => ['label' => 'Essentiel · 1 an (promo)', 'price' => 5900, 'period' => 'an', 'regular' => 12000, 'until' => '2027-01-01 23:59:59'],
        'pro_offre' => ['label' => 'Pro · 1 an (offre spéciale)', 'price' => 12000, 'period' => 'an', 'regular' => 20000, 'from' => '2027-01-02 00:00:00', 'until' => '2027-01-31 23:59:59'],
        'essentiel_mois' => ['label' => 'Essentiel · mensuel', 'price' => 1500, 'period' => 'mois'],
        'essentiel_an' => ['label' => 'Essentiel · annuel', 'price' => 12000, 'period' => 'an'],
        'pro_mois' => ['label' => 'Pro · mensuel', 'price' => 2500, 'period' => 'mois'],
        'pro_an' => ['label' => 'Pro · annuel', 'price' => 20000, 'period' => 'an'],
    ],
];
