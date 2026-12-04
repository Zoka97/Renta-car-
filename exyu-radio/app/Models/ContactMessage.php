<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContactMessage extends Model
{
    public const STATUSES = ['new' => 'Nova', 'read' => 'Pročitana', 'replied' => 'Odgovoreno', 'archived' => 'Arhivirano'];

    protected $fillable = ['name', 'email', 'subject', 'message', 'status', 'ip_hash', 'read_at', 'handled_by'];

    protected $casts = ['read_at' => 'datetime'];

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
