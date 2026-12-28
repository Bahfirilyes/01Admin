<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // client 01Consulting : un seul compte pour tous ses produits (espace /espace)
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email', 190)->unique();
            $table->string('whatsapp', 20)->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
        });

        // comptes produits rattachés (restaurant MenuQR, commerce 01Fidélité, instance Dolibarr…)
        Schema::create('client_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('product', 30);
            $table->unsignedBigInteger('account_id');
            $table->string('label', 120)->nullable();      // nom du compte au moment du rattachement
            // détaché à la main : la liaison automatique par e-mail ne le rattache plus
            $table->timestamp('detached_at')->nullable();
            $table->timestamps();
            $table->unique(['product', 'account_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_accounts');
        Schema::dropIfExists('clients');
    }
};
