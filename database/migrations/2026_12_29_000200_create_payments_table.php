<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // paiements d'abonnement encaissés (notés à la main : espèces, CCP, BaridiMob…)
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('product', 30);                      // clé de config/products.php, ou « pack »
            $table->unsignedBigInteger('account_id')->nullable(); // compte dans le produit
            $table->string('account_name', 120);                // nom du commerce au moment du paiement
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('plan_label', 120)->nullable();
            $table->unsignedInteger('amount');                  // DA
            $table->date('paid_at');
            $table->string('method', 20);
            $table->string('reference', 120)->nullable();       // n° de reçu, de versement CCP…
            $table->unsignedSmallInteger('months')->nullable(); // durée payée
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index('paid_at');
            $table->index(['product', 'account_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
