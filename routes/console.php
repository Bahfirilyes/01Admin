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

// Envois groupés WhatsApp : quelques messages par minute aux heures de bureau (config/campaigns.php)
Artisan::command('campaigns:send', function () {
    $this->info(app(\App\Services\CampaignSender::class)->sendDue().' envoi(s).');
})->purpose('Envoyer les messages en attente des envois groupés');
Schedule::command('campaigns:send')->everyMinute()->withoutOverlapping(10);
