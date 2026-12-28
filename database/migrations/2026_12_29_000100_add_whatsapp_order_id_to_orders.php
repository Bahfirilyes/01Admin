<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // commande prise par le robot WhatsApp du produit (identifiant chez le produit) ; null = site vitrine
            $table->unsignedBigInteger('whatsapp_order_id')->nullable()->after('product');
            $table->unique(['product', 'whatsapp_order_id']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['product', 'whatsapp_order_id']);
            $table->dropColumn('whatsapp_order_id');
        });
    }
};
