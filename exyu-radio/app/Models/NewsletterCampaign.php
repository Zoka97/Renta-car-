<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class NewsletterCampaign extends Model
{
    use Auditable;

    public const STATUSES = ['draft' => 'Nacrt', 'scheduled' => 'Zakazana', 'sending' => 'Šalje se', 'sent' => 'Poslata', 'failed' => 'Prekinuta (greška)'];

    protected $fillable = ['subject', 'preheader', 'body', 'locale', 'status', 'scheduled_at', 'created_by'];

    protected array $auditExclude = ['sent_count', 'failed_count', 'last_subscriber_id'];

    protected $casts = ['scheduled_at' => 'datetime', 'started_at' => 'datetime', 'sent_at' => 'datetime'];

    /** Confirmed subscribers this campaign goes to (optionally only one language). */
    public function audience(): Builder
    {
        return Subscriber::where('status', 'confirmed')->when($this->locale, fn ($q) => $q->where('locale', $this->locale));
    }

    public function isEditable(): bool
    {
        return in_array($this->status, ['draft', 'scheduled'], true);
    }
}
