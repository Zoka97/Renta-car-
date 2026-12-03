<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\ModuleRegistry;
use App\Support\Audit;
use App\Support\Settings;
use Illuminate\Http\Request;

class ModuleController extends Controller
{
    public function __construct(private ModuleRegistry $modules) {}

    public function index()
    {
        $all = collect($this->modules->all());

        return view('admin.modules.index', [
            'modules' => $all,
            'health' => $all->filter(fn ($m) => $m['status'] === 'ready')->map(fn ($m, $k) => $this->modules->health($k)),
            'groups' => ['content' => 'Sadržaj', 'radio' => 'Radio', 'listeners' => 'Slušaoci', 'business' => 'Poslovanje', 'ai' => 'AI', 'system' => 'Sistem'],
        ]);
    }

    public function toggle(Request $request, string $module, Settings $settings)
    {
        $on = $request->boolean('enabled');
        if ($why = $this->modules->cannotSwitch($module, $on)) {
            return back()->with('error', $why);
        }
        $settings->set('modules.'.$module, $on, 'modules');
        flush_menu_cache();
        \Illuminate\Support\Facades\Cache::forget('exyu.sitemap');
        $name = $this->modules->get($module)['name'];
        Audit::log($on ? 'module_enabled' : 'module_disabled', null, sr_text('Modul „:name“ :on', ['name' => $name, 'on' => ($on ? sr_text('uključen') : sr_text('isključen'))]), ['enabled' => ! $on], ['enabled' => $on]);

        return back()->with('success', __('Modul „:name“ je :on.:on2', ['name' => __($name), 'on' => ($on ? __('uključen') : __('isključen')), 'on2' => ($on ? '' : __(' Podaci ostaju sačuvani.'))]));
    }
}
