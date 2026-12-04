<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Support\BlockSanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MenuController extends Controller
{
    public const LOCATIONS = ['header' => 'Glavna navigacija (zaglavlje)', 'footer' => 'Footer – kolona linkova', 'footer_legal' => 'Footer – pravni linkovi (dno)'];

    public function index()
    {
        foreach (self::LOCATIONS as $loc => $name) {
            Menu::firstOrCreate(['location' => $loc], ['name' => $name]);
        }

        return view('admin.menus.index', ['menus' => Menu::withCount('items')->get(), 'locations' => self::LOCATIONS]);
    }

    public function edit(Menu $menu)
    {
        $items = $menu->items()->orderBy('sort_order')->get();
        $tree = $items->whereNull('parent_id')->map(fn ($i) => $this->itemArray($i) + [
            'children' => $items->where('parent_id', $i->id)->map(fn ($c) => $this->itemArray($c) + ['children' => []])->values()->all(),
        ])->values()->all();

        return view('admin.menus.edit', [
            'menu' => $menu,
            'tree' => $tree,
            'routes' => MenuItem::ROUTES,
            'types' => MenuItem::TYPES,
            'pages' => Page::orderBy('id')->get()->mapWithKeys(fn ($p) => [$p->id => $p->t('title').($p->isLive() ? '' : ' (nije objavljena)')]),
            'categories' => Category::orderBy('sort_order')->get()->mapWithKeys(fn ($c) => [$c->id => $c->t('name')]),
            'articles' => Article::latest('published_at')->limit(200)->get()->mapWithKeys(fn ($a) => [$a->id => $a->t('title')]),
            'locations' => self::LOCATIONS,
        ]);
    }

    private function itemArray(MenuItem $i): array
    {
        return ['id' => $i->id, 'label' => (object) ($i->label ?? []), 'url' => (object) ($i->url ?? []), 'type' => $i->type, 'target' => (string) $i->target, 'new_tab' => $i->new_tab, 'is_active' => $i->is_active, 'icon' => $i->icon];
    }

    public function update(Request $request, Menu $menu)
    {
        $request->validate(['name' => 'required|string|max:100', 'items' => 'required|string|max:500000']);
        $tree = json_decode($request->input('items'), true);
        if (! is_array($tree)) {
            return back()->with('error', __('Neispravni podaci menija.'));
        }

        DB::transaction(function () use ($menu, $tree, $request) {
            $menu->update(['name' => $request->input('name')]);
            $keep = [];
            $save = function (array $node, ?int $parentId, int $order) use ($menu, &$keep) {
                $type = array_key_exists($node['type'] ?? '', MenuItem::TYPES) ? $node['type'] : 'url';
                $target = (string) ($node['target'] ?? '');
                if ($type === 'route' && ! array_key_exists($target, MenuItem::ROUTES)) {
                    $target = 'home';
                }
                $label = array_map(fn ($v) => mb_substr(trim((string) $v), 0, 100), array_intersect_key((array) ($node['label'] ?? []), array_flip(locales())));
                $url = array_map(fn ($v) => BlockSanitizer::safeUrl((string) $v), array_intersect_key((array) ($node['url'] ?? []), array_flip(locales())));
                $item = ! empty($node['id']) ? MenuItem::where('menu_id', $menu->id)->find($node['id']) : null;
                $item ??= new MenuItem(['menu_id' => $menu->id]);
                $item->fill([
                    'menu_id' => $menu->id, 'parent_id' => $parentId, 'label' => $label, 'type' => $type,
                    'target' => in_array($type, ['page', 'category', 'article'], true) ? (string) (int) $target : ($type === 'route' ? $target : null),
                    'url' => $type === 'url' ? $url : null, 'icon' => mb_substr((string) ($node['icon'] ?? ''), 0, 50) ?: null,
                    'new_tab' => (bool) ($node['new_tab'] ?? false), 'is_active' => (bool) ($node['is_active'] ?? true), 'sort_order' => $order,
                ])->save();
                $keep[] = $item->id;

                return $item;
            };
            foreach (array_values($tree) as $i => $node) {
                $parent = $save($node, null, $i);
                foreach (array_values((array) ($node['children'] ?? [])) as $j => $child) {
                    $save($child, $parent->id, $j);
                }
            }
            $menu->items()->whereNotIn('id', $keep ?: [0])->delete();
        });
        flush_menu_cache();

        return back()->with('success', __('Meni je sačuvan.'));
    }
}
