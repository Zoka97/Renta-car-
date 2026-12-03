<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StreamSetting extends Model
{
    use Auditable;

    public const TYPES = ['icecast' => 'Icecast 2', 'shoutcast_v2' => 'SHOUTcast v2', 'shoutcast_v1' => 'SHOUTcast v1', 'json' => 'Prilagođeni JSON endpoint'];

    public const NEXT_SOURCES = ['none' => 'Ne prikazuj sledeću pesmu', 'playlist' => 'Aktivna plejlista (automation modul)', 'automation_api' => 'Automation API (softver za emitovanje šalje podatke)'];

    protected $fillable = ['is_enabled', 'stream_type', 'stream_url', 'fallback_stream_url', 'metadata_url', 'stream_format', 'bitrate', 'next_track_source', 'active_playlist_id', 'automation_token_hash', 'automation_next', 'status', 'last_checked_at', 'last_error', 'current_title', 'current_listeners', 'peak_listeners', 'request_driver', 'request_api_url', 'request_station', 'request_driver_checked_at', 'request_driver_status', 'request_driver_error'];

    /** Never serialised: the streaming API key (encrypted) and the automation token hash. */
    protected $hidden = ['request_api_key', 'automation_token_hash'];

    protected array $auditExclude = ['last_checked_at', 'current_title', 'current_listeners', 'status', 'last_error', 'peak_listeners', 'automation_next'];

    protected $casts = ['is_enabled' => 'boolean', 'automation_next' => 'array', 'last_checked_at' => 'datetime', 'request_driver_checked_at' => 'datetime'];

    public static function current(): self
    {
        return static::query()->first() ?? static::create(['is_enabled' => false, 'status' => 'not_configured']);
    }

    public function activePlaylist(): BelongsTo
    {
        return $this->belongsTo(Playlist::class, 'active_playlist_id');
    }

    public function isConfigured(): bool
    {
        return $this->is_enabled && filled($this->stream_url);
    }
}
