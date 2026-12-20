<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Le produit « Dolibarr » devient la gamme « 01Resto » (clé resto) : les liens de l'espace client suivent. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('client_accounts')->where('product', 'dolibarr')->update(['product' => 'resto']);
        Cache::forget('product.dolibarr.meta');
    }

    public function down(): void
    {
        DB::table('client_accounts')->where('product', 'resto')->update(['product' => 'dolibarr']);
        Cache::forget('product.resto.meta');
    }
};
