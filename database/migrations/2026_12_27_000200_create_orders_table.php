<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // commandes passées sur le site vitrine
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('product', 30);
            $table->string('plan', 30);
            $table->string('plan_label', 120);
            $table->unsignedInteger('price');               // prix au moment de la commande (DA)
            $table->string('period', 10);                   // mois | an
            $table->string('shop', 120);
            $table->string('name', 120);
            $table->string('phone', 30);
            $table->string('city', 80);
            $table->string('activity', 80)->nullable();
            $table->text('message')->nullable();
            $table->string('lang', 5)->nullable();
            $table->string('status', 20)->default('nouvelle');
            $table->text('notes')->nullable();              // notes internes
            $table->string('ip', 45)->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
