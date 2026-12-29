<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // envois groupés WhatsApp aux prospects (par le numéro du robot d'un produit)
        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('product', 30);                  // produit dont le robot envoie (01Fidélité)
            $table->text('text');                           // message libre (fenêtre gratuite de 24 h)
            $table->string('template', 120)->nullable();    // modèle Meta approuvé (hors fenêtre, payant)
            $table->string('template_lang', 10)->default('ar');
            $table->text('keywords');                       // un mot par ligne : métiers visés
            $table->string('status', 12)->default('brouillon'); // brouillon | envoi | pause | termine
            $table->timestamp('prepared_at')->nullable();
            $table->timestamps();
        });

        Schema::create('campaign_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignId('prospect_id')->nullable()->constrained()->nullOnDelete();
            $table->string('wa_id', 32);
            $table->string('name', 190)->nullable();
            $table->string('why', 190)->nullable();         // pourquoi il est visé
            $table->string('mode', 10)->nullable();         // texte | modele
            $table->string('status', 12)->default('a_envoyer'); // a_envoyer | envoye | echec | exclu
            $table->string('note', 500)->nullable();        // raison d'exclusion ou erreur
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->unique(['campaign_id', 'wa_id']);
            $table->index(['status', 'sent_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_recipients');
        Schema::dropIfExists('campaigns');
    }
};
