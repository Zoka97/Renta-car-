<?php

namespace App\Http\Controllers\Admin;

use App\Models\Listener;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/** Listener accounts (public site). Admins can edit, block, verify manually or delete; passwords are never shown. */
class ListenerAccountController extends CrudController
{
    protected string $model = Listener::class;

    protected string $route = 'listeners';

    protected string $title = 'Nalozi slušalaca';

    protected string $singular = 'nalog';

    protected array $searchable = ['name', 'email', 'city'];

    protected function fields(?Model $item): array
    {
        return [
            ['type' => 'view', 'view' => 'admin.community.listener-info'],
            ['name' => 'name', 'label' => 'Ime / nadimak', 'required' => true, 'rules' => 'required|string|min:2|max:80', 'span' => ''],
            ['name' => 'city', 'label' => 'Grad', 'rules' => 'nullable|string|max:80', 'span' => ''],
            ['name' => 'bio', 'label' => 'O sebi', 'type' => 'textarea', 'rules' => 'nullable|string|max:500'],
            ['name' => 'is_public', 'label' => 'Javni profil', 'type' => 'checkbox', 'span' => ''],
            ['name' => 'is_banned', 'label' => 'Blokiran (ne može da se prijavi, komentariše ni glasa preko naloga)', 'type' => 'checkbox', 'span' => ''],
            ['name' => 'ban_reason', 'label' => 'Razlog blokade (interno)', 'rules' => 'nullable|string|max:255'],
        ];
    }

    protected function rules(?Model $item): array
    {
        return parent::rules($item) + ['is_banned' => 'nullable|boolean', 'is_public' => 'nullable|boolean'];
    }

    protected function fillData(Model $item, array $data, Request $request): void
    {
        $was = (bool) $item->is_banned;
        $item->fill(['name' => $data['name'], 'city' => $data['city'] ?? null, 'bio' => $data['bio'] ?? null, 'is_public' => $request->boolean('is_public')]);
        $item->forceFill(['is_banned' => $request->boolean('is_banned'), 'ban_reason' => $data['ban_reason'] ?? null]);
        if ($was !== $item->is_banned) {
            $item->forceFill(['remember_token' => \Illuminate\Support\Str::random(60)]);
            Audit::log($item->is_banned ? 'listener.banned' : 'listener.unbanned', $item, $item->email);
        }
    }

    protected function columns(): array
    {
        return ['name' => 'Slušalac', 'email' => 'Email', 'status' => 'Status', 'favorites_count' => 'Omiljene', 'comments_count' => 'Komentari', 'created_at' => 'Registrovan'];
    }

    protected function query(Request $request): Builder
    {
        return parent::query($request)->withCount(['favorites', 'comments'])
            ->when($request->query('status') === 'unverified', fn ($q) => $q->whereNull('email_verified_at'))
            ->when($request->query('status') === 'verified', fn ($q) => $q->whereNotNull('email_verified_at')->where('is_banned', false))
            ->when($request->query('status') === 'banned', fn ($q) => $q->where('is_banned', true));
    }

    protected function filters(Request $request): array
    {
        return ['status' => ['label' => 'Status', 'options' => ['verified' => 'Potvrđen email', 'unverified' => 'Nepotvrđen email', 'banned' => 'Blokiran']]];
    }

    protected function column(Model $item, string $key): mixed
    {
        return match ($key) {
            'name' => e($item->name).($item->city ? ' <span class="text-xs text-muted">'.e($item->city).'</span>' : ''),
            'status' => $item->is_banned ? '<span class="badge badge-red">'.e(__('blokiran')).'</span>' : ($item->email_verified_at ? '<span class="badge badge-green">'.e(__('aktivan')).'</span>' : '<span class="badge badge-gray">'.e(__('email nije potvrđen')).'</span>'),
            default => parent::column($item, $key),
        };
    }

    protected function beforeDelete(Model $item): ?string
    {
        Audit::log('listener.deleted', $item, $item->email);

        return null;
    }

    public function verify(Listener $listener)
    {
        if (! $listener->hasVerifiedEmail()) {
            $listener->markEmailAsVerified();
            Audit::log('listener.verified_manually', $listener, $listener->email);
        }

        return back()->with('success', __('Email adresa je označena kao potvrđena.'));
    }

    public function resend(Listener $listener)
    {
        try {
            $listener->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            return back()->with('error', __('Slanje nije uspelo: :e', ['e' => mb_substr($e->getMessage(), 0, 150)]));
        }

        return back()->with('success', __('Link za potvrdu je ponovo poslat.'));
    }
}
