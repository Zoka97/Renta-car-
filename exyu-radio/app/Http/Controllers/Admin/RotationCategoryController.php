<?php

namespace App\Http\Controllers\Admin;

use App\Models\Genre;
use App\Models\Playlist;
use App\Models\RotationCategory;
use Illuminate\Database\Eloquent\Model;

class RotationCategoryController extends CrudController
{
    protected string $model = RotationCategory::class;

    protected string $route = 'rotation-categories';

    protected string $title = 'Kategorije rotacije';

    protected string $singular = 'kategorija';

    protected array $searchable = ['name'];

    protected ?string $orderBy = 'name';

    protected string $orderDir = 'asc';

    protected function fields(?Model $item): array
    {
        return [
            ['name' => 'name', 'label' => 'Naziv (npr. „80-e rok“, „Hitovi 90-ih“)', 'required' => true, 'rules' => 'required|string|max:100', 'span' => ''],
            ['name' => 'color', 'label' => 'Boja u rasporedu', 'type' => 'color', 'rules' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'], 'default' => '#e8743b', 'span' => ''],
            ['name' => 'share_percent', 'label' => 'Udeo u programu (%)', 'type' => 'number', 'rules' => 'nullable|integer|min:0|max:100', 'span' => '',
                'help' => 'Npr. Ex-Yu Pop 25 %. Koristi se u satnim šablonima tipa „po procentualnom udelu“; zbir aktivnih kategorija treba da bude 100 %.'],
            ['name' => 'year_from', 'label' => 'Godina izdanja od', 'type' => 'number', 'rules' => 'nullable|integer|min:1900|max:2100', 'span' => '', 'help' => 'Npr. 1980–1989 za osamdesete.'],
            ['name' => 'year_to', 'label' => 'Godina izdanja do', 'type' => 'number', 'rules' => 'nullable|integer|min:1900|max:2100|gte:year_from', 'span' => ''],
            ['name' => 'genre_id', 'label' => 'Žanr', 'type' => 'select', 'options' => Genre::all()->mapWithKeys(fn ($g) => [$g->id => $g->t('name')])->all(), 'rules' => 'nullable|exists:genres,id', 'span' => ''],
            ['name' => 'playlist_id', 'label' => 'Samo pesme iz plejliste', 'type' => 'select', 'options' => Playlist::whereNull('generated_by')->orderBy('name')->pluck('name', 'id')->all(), 'rules' => 'nullable|exists:playlists,id', 'span' => ''],
            ['name' => 'only_votable', 'label' => 'Samo pesme sa top liste (za glasanje)', 'type' => 'checkbox', 'span' => ''],
            ['name' => 'is_enabled', 'label' => 'Aktivna', 'type' => 'checkbox', 'default' => true, 'span' => ''],
            ['type' => 'view', 'view' => 'admin.automation.category-preview'],
        ];
    }

    protected function columns(): array
    {
        return ['name' => 'Kategorija', 'share' => 'Udeo', 'rule' => 'Pravilo', 'eligible' => 'Pesama sa pravom emitovanja', 'is_enabled' => 'Aktivna'];
    }

    public function index(\Illuminate\Http\Request $request)
    {
        $total = RotationCategory::shareTotal();
        $badge = '<span class="badge '.($total === 100 ? 'badge-green' : ($total ? 'badge-orange' : 'badge-gray')).'" data-share-total="'.$total.'">'
            .e(__('Zbir udela aktivnih kategorija: :n %', ['n' => $total])).'</span>';

        return parent::index($request)->with('extraActions', $badge);
    }

    protected function column(Model $item, string $key): mixed
    {
        return match ($key) {
            'name' => '<span class="mr-2 inline-block h-3 w-3 rounded-full align-middle" style="background:'.e($item->color).'"></span>'.e($item->name),
            'rule' => e($item->describe()),
            'share' => $item->share_percent ? e($item->share_percent.' %') : '—',
            'eligible' => ($n = $item->tracks()->count()) ? (string) $n : '<span class="badge badge-red">0 – kategorija je prazna</span>',
            default => parent::column($item, $key),
        };
    }
}
