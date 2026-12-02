<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Settings;
use Illuminate\Http\Request;

class ModuleController extends Controller
{
    public const INFO = [
        'magazine' => 'Stranice magazina, kategorije, tagovi i članci na sajtu. Isključivanjem se sakriva javni deo; članci ostaju u bazi.',
        'music_archive' => 'Javna pretraga izvođača, albuma i pesama. Istorija emitovanja se i dalje beleži.',
        'chart' => 'Glasanje i top lista (nedeljna/mesečna) sa arhivom rezultata.',
        'requests' => 'Forma za muzičke želje i lista ispunjenih želja.',
        'live_feed' => 'Forma za pozdrave/poruke i javni live feed odobrenih poruka.',
        'advertising' => 'Prikaz reklama na sajtu. Isključeno = nijedna reklama se ne prikazuje.',
        'newsletter' => 'Prijava na newsletter (double opt-in). Slanje kampanja nije deo ove verzije – izvezite listu (CSV).',
        'pwa' => 'Instalacija sajta kao aplikacije (Android/iPhone), offline stranica.',
        'analytics' => 'Sopstvena statistika poseta bez kolačića (kontrolna tabla).',
    ];

    public function index()
    {
        return view('admin.modules.index', ['modules' => config('exyu.modules'), 'info' => self::INFO]);
    }

    public function update(Request $request, Settings $settings)
    {
        $values = [];
        foreach (array_keys(config('exyu.modules')) as $m) {
            $values["modules.$m"] = $request->boolean("modules.$m");
        }
        $settings->setMany($values, 'modules');
        flush_menu_cache();
        \Illuminate\Support\Facades\Cache::forget('exyu.sitemap');

        return back()->with('success', 'Moduli su sačuvani.');
    }
}
