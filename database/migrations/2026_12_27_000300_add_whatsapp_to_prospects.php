<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // prospects importés automatiquement depuis le robot WhatsApp des produits
        Schema::table('prospects', function (Blueprint $table) {
            $table->string('source', 20)->default('manuel')->after('id');   // manuel | whatsapp
            $table->string('wa_id', 32)->nullable()->unique()->after('source'); // numéro WhatsApp (213…)
            $table->timestamp('last_message_at')->nullable()->after('last_call_at');
            $table->unsignedSmallInteger('wa_messages')->default(0)->after('last_message_at');
            $table->string('wa_last_message', 255)->nullable()->after('wa_messages');
        });
    }

    public function down(): void
    {
        Schema::table('prospects', function (Blueprint $table) {
            $table->dropUnique(['wa_id']);
            $table->dropColumn(['source', 'wa_id', 'last_message_at', 'wa_messages', 'wa_last_message']);
        });
    }
};
