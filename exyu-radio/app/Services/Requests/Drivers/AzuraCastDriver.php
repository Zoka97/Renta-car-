<?php

namespace App\Services\Requests\Drivers;

use App\Models\RequestQueueItem;
use App\Models\StreamSetting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * AzuraCast integration through its documented REST API (X-API-Key authentication):
 *   POST /api/station/{station}/request/{request_id}  – submit a song request
 *   GET  /api/station/{station}/queue                 – verify the song is in the upcoming queue
 * The track's "external_id" must hold the AzuraCast request/song ID.
 */
class AzuraCastDriver implements RequestDriver
{
    public function __construct(private StreamSetting $s) {}

    public function key(): string
    {
        return 'azuracast';
    }

    public function label(): string
    {
        return 'AzuraCast API';
    }

    private function base(): string
    {
        return rtrim((string) $this->s->request_api_url, '/');
    }

    private function apiKey(): ?string
    {
        try {
            return $this->s->request_api_key ? Crypt::decryptString($this->s->request_api_key) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function http()
    {
        return Http::timeout(10)->acceptJson()->withHeaders(['X-API-Key' => (string) $this->apiKey()]);
    }

    public function health(): array
    {
        if (! $this->base() || ! $this->s->request_station || ! $this->apiKey()) {
            return ['state' => 'not_connected', 'message' => __('Unesite URL AzuraCast servera, ID stanice i API ključ.')];
        }
        if (! str_starts_with($this->base(), 'https://') && ! preg_match('#^http://(localhost|127\.0\.0\.1)(:\d+)?#', $this->base())) {
            return ['state' => 'error', 'message' => __('Zbog zaštite API ključa dozvoljen je samo HTTPS.')];
        }
        try {
            $r = $this->http()->get($this->base().'/api/station/'.rawurlencode($this->s->request_station));
            if ($r->successful()) {
                return ['state' => 'connected', 'message' => __('Povezano: :r', ['r' => (string) data_get($r->json(), 'name', 'stanica')])];
            }

            return ['state' => 'error', 'message' => __('AzuraCast je odgovorio HTTP :status.', ['status' => $r->status()])];
        } catch (\Throwable $e) {
            return ['state' => 'error', 'message' => __('Nema veze: :getmessage', ['getmessage' => $e->getMessage()])];
        }
    }

    public function submit(RequestQueueItem $item): array
    {
        $id = $item->track?->external_id;
        if (! $id) {
            return ['ok' => false, 'error' => 'Pesma nema AzuraCast ID (polje „ID u streaming sistemu“).'];
        }
        if (($h = $this->health())['state'] !== 'connected') {
            return ['ok' => false, 'error' => $h['message']];
        }
        try {
            $r = $this->http()->post($this->base().'/api/station/'.rawurlencode($this->s->request_station).'/request/'.rawurlencode($id));
            if ($r->successful()) {
                return ['ok' => true, 'status' => 'sent', 'external_id' => $id];
            }

            return ['ok' => false, 'error' => 'AzuraCast: '.(string) (data_get($r->json(), 'message') ?: 'HTTP '.$r->status())];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    public function verify(RequestQueueItem $item): ?bool
    {
        try {
            $r = $this->http()->get($this->base().'/api/station/'.rawurlencode($this->s->request_station).'/queue');
            if (! $r->successful()) {
                return null;
            }
            foreach ((array) $r->json() as $row) {
                if ((string) data_get($row, 'song.id') === (string) $item->external_id || (string) data_get($row, 'request_id') === (string) $item->external_id) {
                    return true;
                }
            }

            return false;
        } catch (\Throwable) {
            return null;
        }
    }
}
