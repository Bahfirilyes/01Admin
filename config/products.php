<?php

/*
 * Produits gérés par l'admin central. Chacun expose la même API d'administration
 * (/api/admin/...) protégée par un jeton partagé (ADMIN_API_TOKEN côté produit).
 * Pour ajouter un produit (Dolibarr SaaS, TakePOS…) : implémenter l'API côté produit, puis l'ajouter ici.
 */
return [
    'menuqr' => [
        'name' => 'MenuQR',
        'desc' => 'Menu QR code et commande WhatsApp',
        'url' => env('PRODUCT_MENUQR_URL', 'http://127.0.0.1:8000'),
        'token' => env('PRODUCT_MENUQR_TOKEN'),
    ],
    'fidelite' => [
        'name' => '01Fidélité',
        'desc' => 'Carte de fidélité digitale',
        'url' => env('PRODUCT_FIDELITE_URL', 'http://127.0.0.1:8001'),
        'token' => env('PRODUCT_FIDELITE_TOKEN'),
    ],
    'dolibarr' => [
        'name' => 'Dolibarr',
        'desc' => 'Gestion commerciale et caisse en ligne',
        'url' => env('PRODUCT_DOLIBARR_URL', 'http://127.0.0.1:8002'),
        'token' => env('PRODUCT_DOLIBARR_TOKEN'),
    ],
];
