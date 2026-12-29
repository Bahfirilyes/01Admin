<?php

/*
 * Produits gérés par l'admin central. Chacun expose la même API d'administration
 * (/api/admin/..., ou le chemin 'api') protégée par un jeton partagé (ADMIN_API_TOKEN côté produit).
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
        'whatsapp' => true, // robot WhatsApp : interrupteur sur la vue d'ensemble
    ],
    'salon' => [
        'name' => '01Salon',
        'desc' => 'File d\'attente et rendez-vous pour salons de coiffure',
        'url' => env('PRODUCT_SALON_URL', 'http://127.0.0.1:8003'),
        'token' => env('PRODUCT_SALON_TOKEN'),
    ],
    /*
     * Gammes Dolibarr : un seul gestionnaire (dolisaas, PRODUCT_DOLIBARR_*), une gamme = un produit.
     * 'api' : chemin de l'API de la gamme. Nouvelle gamme : copier ce bloc avec sa clé (ex. superette).
     */
    'resto' => [
        'name' => '01Resto',
        'desc' => 'Restaurant : caisse, cuisine et facturation en ligne',
        'url' => env('PRODUCT_DOLIBARR_URL', 'http://127.0.0.1:8002'),
        'api' => 'api/admin/resto',
        'token' => env('PRODUCT_DOLIBARR_TOKEN'),
        'env' => 'DOLIBARR',
    ],
];
