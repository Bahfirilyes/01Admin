# Admin central 01Consulting

Une seule administration pour toutes les solutions : **MenuQR**, **01Fidélité**, puis les suivantes.

- **Vue d'ensemble** : comptes de chaque produit, échéances à traiter.
- **Clients** (par produit) : créer un compte (mot de passe généré, envoi WhatsApp), changer de formule,
  prolonger, suspendre, nouveau mot de passe, **ouvrir l'espace du client**, supprimer.
- **Formules et réglages** (par produit) : limites et options des formules, inscription libre, essai, rappels.
- **Plateforme et e-mails** : société, WhatsApp commercial, SMTP, rappels — enregistrés dans tous les produits.

## Fonctionnement
L'admin central n'accède pas aux bases des produits : il appelle leur **API d'administration** (`/api/admin/*`),
protégée par un jeton partagé. Configuration dans `.env` :
```
PRODUCT_MENUQR_URL=http://127.0.0.1:8000     PRODUCT_MENUQR_TOKEN=…   (= ADMIN_API_TOKEN de MenuQR)
PRODUCT_FIDELITE_URL=http://127.0.0.1:8001   PRODUCT_FIDELITE_TOKEN=… (= ADMIN_API_TOKEN de 01Fidélité)
```
Chaque produit renvoie vers l'admin central (`ADMIN_CENTRAL_URL`) quand on quitte l'espace d'un client.

**Ajouter un produit** (Dolibarr SaaS, TakePOS…) : implémenter le même contrat d'API côté produit
(voir `app/Http/Controllers/AdminApi` de MenuQR ou 01Fidélité), puis l'ajouter dans `config/products.php`.

## Installation
```bash
composer install && npm install && npm run build
cp .env.example .env && php artisan key:generate   # DB_*, ADMIN01_*, PRODUCT_*
php artisan migrate --seed                          # crée l'administrateur ADMIN01_EMAIL
php artisan serve --port=8100
```
