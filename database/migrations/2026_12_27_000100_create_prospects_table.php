<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // tableau de prospection : commerces à démarcher, suivi des appels et notes
        Schema::create('prospects', function (Blueprint $table) {
            $table->id();
            $table->string('shop', 120)->nullable();        // nom du commerce
            $table->string('contact', 120)->nullable();     // personne à joindre
            $table->string('phone', 30)->nullable();
            $table->string('city', 80)->nullable();
            $table->string('activity', 80)->nullable();     // café, pharmacie, salon…
            $table->string('product', 30)->nullable();      // produit visé
            $table->string('status', 20)->default('a_appeler');
            $table->date('next_call')->nullable();          // date de rappel
            $table->timestamp('last_call_at')->nullable();  // dernier appel noté
            $table->unsignedSmallInteger('calls')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['status', 'next_call']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prospects');
    }
};
