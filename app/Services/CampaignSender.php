<?php

namespace App\Services;

use App\Exceptions\ProductUnavailable;
use App\Models\Campaign;
use App\Models\CampaignRecipient;
use App\Models\Prospect;
use Illuminate\Support\Str;

/**
 * Envois groupés : liste des prospects visés (préparation), puis envoi lent et régulier par le robot WhatsApp
 * du produit (tâche planifiée chaque minute), aux heures de bureau, avec un plafond par jour.
 */
class CampaignSender
{
    /** Construit (ou reconstruit) la liste des destinataires ; garde ceux déjà envoyés. @return array{targets:int, excluded:int} */
    public function prepare(Campaign $campaign): array
    {
        $campaign->recipients()->whereIn('status', ['a_envoyer', 'exclu'])->delete();
        $done = $campaign->recipients()->pluck('wa_id')->flip();
        $keywords = $campaign->keywordList();

        $prospects = Prospect::whereNotIn('status', ['client', 'refus'])->orderBy('id')->get()
            ->map(fn (Prospect $p) => ['p' => $p, 'wa' => self::waNumber((string) ($p->wa_id ?: $p->phone))])
            ->filter(fn ($x) => $x['wa'] && ! isset($done[$x['wa']]))
            ->unique('wa')->values();

        // ce que sait le robot : fenêtre de 24 h, « stop », conversation avec le propriétaire, mots du métier
        $checks = [];
        foreach ($prospects->pluck('wa')->chunk(500) as $chunk) {
            $checks += ProductClient::for($campaign->product)->post('whatsapp/campaign/check', ['numbers' => $chunk->values()->all(), 'keywords' => $keywords]);
        }

        $rows = [];
        foreach ($prospects as ['p' => $p, 'wa' => $wa]) {
            $c = $checks[$wa] ?? [];
            $local = Str::lower(implode(' ', [$p->activity, $p->shop, $p->notes, $p->wa_last_message]));
            $word = collect($keywords)->first(fn ($k) => Str::contains($local, Str::lower($k)));
            $why = $word ? "fiche : « $word »" : (($c['keyword'] ?? null) ? "messages : « {$c['keyword']} »" : null);
            if (! $why) {
                continue;
            }
            [$mode, $status, $note] = match (true) {
                (bool) ($c['stop'] ?? false) => [null, 'exclu', 'A demandé à ne plus recevoir de messages (stop).'],
                (bool) ($c['human'] ?? false) => [null, 'exclu', 'Vous lui parlez vous-même ces dernières 24 h.'],
                (bool) ($c['window'] ?? false) => ['texte', 'a_envoyer', null],
                filled($campaign->template) => ['modele', 'a_envoyer', null],
                default => [null, 'exclu', 'Pas de message depuis plus de 24 h : il faut un modèle Meta approuvé.'],
            };
            $rows[] = ['campaign_id' => $campaign->id, 'prospect_id' => $p->id, 'wa_id' => $wa, 'name' => Str::limit(trim($p->shop.($p->contact ? " ({$p->contact})" : '')) ?: null, 185),
                'why' => $why, 'mode' => $mode, 'status' => $status, 'note' => $note, 'created_at' => now(), 'updated_at' => now()];
        }
        foreach (array_chunk($rows, 200) as $chunk) {
            CampaignRecipient::insert($chunk);
        }
        $campaign->update(['prepared_at' => now()]);

        return ['targets' => collect($rows)->where('status', 'a_envoyer')->count(), 'excluded' => collect($rows)->where('status', 'exclu')->count()];
    }

    /** Tâche planifiée : quelques envois par campagne active. @return int nombre d'envois */
    public function sendDue(?int $max = null, bool $pause = true): int
    {
        $hour = now()->hour;
        [$from, $to] = config('campaigns.hours');
        if ($hour < $from || $hour >= $to) {
            return 0;
        }
        $left = config('campaigns.per_day') - CampaignRecipient::where('status', 'envoye')->where('sent_at', '>=', now()->startOfDay())->count();
        $max = min($max ?? config('campaigns.per_run'), $left);
        if ($max <= 0) {
            return 0;
        }
        $sent = 0;

        foreach (Campaign::where('status', 'envoi')->orderBy('id')->get() as $campaign) {
            foreach ($campaign->recipients()->where('status', 'a_envoyer')->orderBy('id')->limit(max(0, $max - $sent))->get() as $r) {
                if ($sent > 0 && $pause) {
                    sleep(random_int(...config('campaigns.pause')));
                }
                $result = $this->sendOne($campaign, $r);
                if ($result === 'stop') {
                    return $sent; // robot coupé : on réessaiera plus tard
                }
                $sent += $result === 'envoye' ? 1 : 0;
            }
            if (! $campaign->recipients()->where('status', 'a_envoyer')->exists()) {
                $campaign->update(['status' => 'termine']);
            }
            if ($sent >= $max) {
                break;
            }
        }

        return $sent;
    }

    /** @return 'envoye'|'exclu'|'echec'|'stop' */
    private function sendOne(Campaign $campaign, CampaignRecipient $r): string
    {
        try {
            $res = ProductClient::for($campaign->product)->post('whatsapp/campaign/send', [
                'wa_id' => $r->wa_id, 'name' => $r->name, 'label' => $campaign->name, 'text' => $campaign->text,
                'template' => $campaign->template, 'template_lang' => $campaign->template_lang,
            ]);
            $r->update(['status' => 'envoye', 'mode' => $res['mode'] ?? $r->mode, 'sent_at' => now(), 'note' => null]);
            // trace dans la fiche de prospection
            if ($p = $r->prospect_id ? Prospect::find($r->prospect_id) : null) {
                $p->forceFill(['notes' => trim($p->notes."\n".'Offre WhatsApp envoyée le '.now()->format('d/m/Y').' : '.$campaign->name)])->save();
            }

            return 'envoye';
        } catch (ProductUnavailable $e) {
            if ($e->data['retry'] ?? false) {
                return 'stop';
            }
            $skip = $e->data['skip'] ?? null;
            $r->update(['status' => $skip ? 'exclu' : 'echec', 'note' => Str::limit($e->data['message'] ?? $e->getMessage(), 490)]);

            return $skip ? 'exclu' : 'echec';
        } catch (\Throwable $e) {
            $r->update(['status' => 'echec', 'note' => Str::limit($e->getMessage(), 490)]);

            return 'echec';
        }
    }

    public static function waNumber(string $phone): ?string
    {
        $d = preg_replace('/\D/', '', $phone);
        if (str_starts_with($d, '00')) {
            $d = substr($d, 2);
        }
        if (preg_match('/^0[5-7]\d{8}$/', $d)) {
            $d = '213'.substr($d, 1);
        }

        return preg_match('/^\d{11,15}$/', $d) ? $d : null;
    }
}
