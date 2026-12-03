<?php

namespace App\Http\Controllers\Admin;

use App\Models\Playlist;
use App\Models\PlaylistTrack;
use App\Models\StreamSetting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PlaylistController extends CrudController
{
    protected string $model = Playlist::class;

    protected string $route = 'playlists';

    protected string $title = 'Plejliste / automation';

    protected string $singular = 'plejlista';

    protected array $searchable = ['name'];

    protected function fields(?Model $item): array
    {
        abort_if($item?->generated_by, 404); // generated schedules are managed in Radio Automation

        return [
            ['name' => 'name', 'label' => 'Naziv', 'required' => true, 'rules' => 'required|string|max:150', 'span' => ''],
            ['name' => 'type', 'label' => 'Tip', 'type' => 'select', 'required' => true, 'options' => Playlist::manualTypes(), 'rules' => ['required', Rule::in(array_keys(Playlist::manualTypes()))], 'span' => ''],
            ['name' => 'description', 'label' => 'Opis', 'type' => 'textarea', 'rules' => 'nullable|string|max:2000'],
            ['name' => 'is_public', 'label' => 'Javna (može se prikazati na sajtu)', 'type' => 'checkbox', 'span' => ''],
            ['name' => 'is_fallback', 'label' => 'Rezervna plejlista za Radio Automation (kada nema generisanog rasporeda)', 'type' => 'checkbox', 'span' => ''],
            ['type' => 'view', 'view' => 'admin.playlists.items'],
        ];
    }

    protected function columns(): array
    {
        return ['name' => 'Naziv', 'type' => 'Tip', 'items_count' => 'Pesama', 'active' => 'Za „sledeću pesmu“'];
    }

    protected function query(Request $request): \Illuminate\Database\Eloquent\Builder
    {
        return parent::query($request)->whereNull('generated_by')->withCount('items');
    }

    protected function column(Model $item, string $key): mixed
    {
        return match ($key) {
            'type' => e(Playlist::TYPES[$item->type] ?? $item->type),
            'active' => (StreamSetting::current()->active_playlist_id === $item->id ? '<span class="badge badge-green">aktivna</span> ' : '').($item->is_fallback ? '<span class="badge badge-gold">'.e(__('rezervna')).'</span>' : ''),
            default => parent::column($item, $key),
        };
    }

    public function items(Request $request, Playlist $playlist)
    {
        $request->validate(['tracks' => 'nullable|array|max:5000', 'tracks.*' => 'integer|exists:tracks,id']);
        PlaylistTrack::where('playlist_id', $playlist->id)->delete();
        foreach (array_values((array) $request->input('tracks', [])) as $i => $id) {
            PlaylistTrack::create(['playlist_id' => $playlist->id, 'track_id' => $id, 'position' => $i + 1]);
        }
        \Illuminate\Support\Facades\Cache::forget('exyu.nowplaying');

        return back()->with('success', __('Redosled pesama je sačuvan.'));
    }

    protected function beforeDelete(Model $item): ?string
    {
        return StreamSetting::current()->active_playlist_id === $item->id ? 'Ova plejlista je aktivna u podešavanjima streama. Prvo izaberite drugu.' : null;
    }
}
