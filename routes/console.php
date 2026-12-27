<?php

use App\Services\WhatsAppProspects;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Prospects venus du robot WhatsApp → tableau de prospection (aussi fait à l'ouverture de la page)
Artisan::command('prospects:whatsapp', function () {
    $r = WhatsAppProspects::sync(force: true);
    $this->info("{$r['added']} ajouté(s), {$r['updated']} mis à jour.");
    foreach ($r['errors'] as $e) $this->error($e);
})->purpose('Importer les contacts du robot WhatsApp dans la prospection');
Schedule::command('prospects:whatsapp')->everyTenMinutes()->withoutOverlapping();
