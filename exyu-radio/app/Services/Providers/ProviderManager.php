<?php

namespace App\Services\Providers;

use App\Models\StreamSetting;
use App\Models\Track;
use App\Support\Audit;

/**
 * Provider Manager – exactly one streaming provider is active at a time:
 *  - azuracast: AzuraCast (Icecast/SHOUTcast + AutoDJ) through its REST API – media and playlist sync, AutoDJ info, music requests;
 *  - shoutcast: SHOUTcast (or Icecast) + playout software (Liquidsoap, RadioBOSS, mAirList…) – the playout pulls the queue and
 *    the next item from this site (pull API / Liquidsoap endpoint); there is no media API to sync with.
 * The provider decides how music requests reach the air (request driver). Failover between providers is not implemented (Coming Soon).
 */
class ProviderManager
{
    public const PROVIDERS = [
        'none' => 'Nije izabran',
        'azuracast' => 'AzuraCast',
        'shoutcast' => 'SHOUTcast / Icecast + playout softver (Liquidsoap, RadioBOSS, mAirList…)',
    ];

    /** Request driver that belongs to each provider. */
    public const REQUEST_DRIVER = ['none' => 'none', 'azuracast' => 'azuracast', 'shoutcast' => 'automation_pull'];

    public function current(): string
    {
        return StreamSetting::current()->provider ?: 'none';
    }

    /** Switches the single active provider and the request driver that goes with it. */
    public function activate(string $provider): StreamSetting
    {
        abort_unless(array_key_exists($provider, self::PROVIDERS), 422);
        $s = StreamSetting::current();
        $old = $s->provider ?: 'none';
        $s->provider = $provider;
        $s->request_driver = self::REQUEST_DRIVER[$provider];
        if ($provider === 'shoutcast' && ! in_array($s->stream_type, ['shoutcast_v1', 'shoutcast_v2', 'icecast'], true)) {
            $s->stream_type = 'shoutcast_v2';
        }
        if ($old !== $provider) {
            $s->provider_info = array_filter(['media_root' => data_get($s->provider_info, 'media_root')]) ?: null;
            $s->provider_sync_report = null;
            $s->request_driver_status = null;
            $s->request_driver_error = null;
        }
        $s->save();
        if ($old !== $provider) {
            Audit::log('provider_changed', $s, sr_text('Aktivni streaming provajder: :from → :to', ['from' => $old, 'to' => $provider]));
        }

        return $s;
    }

    public function azuracast(?StreamSetting $s = null): AzuraCastProvider
    {
        return new AzuraCastProvider($s ?? StreamSetting::current());
    }

    /** Library sync is available only where the provider has a media API. */
    public function canSync(): bool
    {
        return $this->current() === 'azuracast';
    }

    /** Library counts per audio/sync status – real numbers from the database. */
    public function libraryStatus(): array
    {
        return [
            'audio' => Track::query()->selectRaw('audio_status, count(*) as c')->groupBy('audio_status')->pluck('c', 'audio_status')->all(),
            'sync' => Track::query()->selectRaw('sync_status, count(*) as c')->groupBy('sync_status')->pluck('c', 'sync_status')->all(),
            'total' => Track::count(),
        ];
    }
}
