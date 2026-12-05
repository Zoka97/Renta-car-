<?php

namespace App\Models;

use App\Notifications\ListenerResetPassword;
use App\Notifications\ListenerVerifyEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/** Listener account on the public site (guard "listener"). Has no access to the admin panel. */
class Listener extends Authenticatable implements MustVerifyEmail
{
    use Notifiable;

    protected $fillable = ['name', 'email', 'password', 'city', 'bio', 'locale', 'is_public'];

    protected $hidden = ['password', 'remember_token', 'google_id'];

    protected $casts = ['email_verified_at' => 'datetime', 'last_login_at' => 'datetime', 'password' => 'hashed', 'is_public' => 'boolean', 'is_banned' => 'boolean', 'has_password' => 'boolean', 'terms_accepted_at' => 'datetime'];

    protected $attributes = ['has_password' => true];

    public function favorites(): BelongsToMany
    {
        return $this->belongsToMany(Track::class, 'listener_favorites')->withPivot('created_at')->orderByPivot('created_at', 'desc');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ListenerMessage::class);
    }

    public function musicRequests(): HasMany
    {
        return $this->hasMany(MusicRequest::class);
    }

    private ?array $favoriteIds = null;

    /** Memoised per request (track lists render many hearts). */
    public function hasFavorite(int $trackId): bool
    {
        $this->favoriteIds ??= array_flip($this->favorites()->pluck('tracks.id')->all());

        return isset($this->favoriteIds[$trackId]);
    }

    public function forgetFavorites(): void
    {
        $this->favoriteIds = null;
    }

    public function initials(): string
    {
        return mb_strtoupper(collect(preg_split('/\s+/u', trim($this->name)))->filter()->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode(''));
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new ListenerVerifyEmail);
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ListenerResetPassword($token));
    }
}
