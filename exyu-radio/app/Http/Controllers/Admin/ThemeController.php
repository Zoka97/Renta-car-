<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Theme;
use App\Models\ThemeEvent;
use App\Services\Themes\ThemeManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/** Admin → Izgled i teme. */
class ThemeController extends Controller
{
    public function __construct(private ThemeManager $themes) {}

    public function index()
    {
        $this->themes->sync();

        return view('admin.themes.index', [
            'themes' => Theme::orderByDesc('is_active')->orderBy('name')->get(),
            'previous' => $this->themes->previous(),
            'events' => ThemeEvent::with('user')->latest('id')->limit(25)->get(),
            'previewing' => session('theme_preview'),
            'maxUpload' => ini_get('upload_max_filesize'),
        ]);
    }

    public function preview(Request $request, Theme $theme)
    {
        abort_unless($theme->filesPresent(), 404);
        $request->session()->put('theme_preview', $theme->slug);

        return redirect()->to(lroute('home'));
    }

    public function stopPreview(Request $request)
    {
        $request->session()->forget(['theme_preview', 'theme_palette_preview']);

        return redirect()->route('admin.themes.index')->with('success', __('Pregled teme je završen.'));
    }

    public function activate(Request $request, Theme $theme)
    {
        return $this->attempt(function () use ($request, $theme) {
            $this->themes->activate($theme, $request->user());
            $request->session()->forget('theme_preview');

            return 'Tema „'.$theme->name.'“ je aktivirana. Sadržaj i podešavanja sajta su nepromenjeni.';
        });
    }

    public function deactivate(Request $request, Theme $theme)
    {
        return $this->attempt(function () use ($request, $theme) {
            $this->themes->deactivate($theme, $request->user());

            return 'Tema „'.$theme->name.'“ je deaktivirana; aktivna je podrazumevana tema.';
        });
    }

    public function revert(Request $request)
    {
        return $this->attempt(fn () => 'Vraćena je prethodna tema: „'.$this->themes->revert($request->user())->name.'“.');
    }

    public function settings(Theme $theme)
    {
        return view('admin.themes.settings', ['theme' => $theme, 'schema' => $theme->schema(), 'contrast' => $this->themes->contrastReport($theme), 'only' => null, 'pageTitle' => null]);
    }

    /** Design → Fonts & Colors: palettes, colours, fonts and the contrast check of the active theme. */
    public function colors()
    {
        return $this->section(['colors', 'fonts'], 'Fonts & Colors');
    }

    /** Design → Appearance: logo and images, player style and effects of the active theme. */
    public function appearance()
    {
        return $this->section(['images', 'player', 'effects', 'other'], 'Appearance');
    }

    private function section(array $groups, string $title)
    {
        $theme = $this->themes->active();
        $schema = array_filter($theme->schema(), fn ($d) => in_array($d['group'] ?? 'other', $groups, true));

        return view('admin.themes.settings', [
            'theme' => $theme, 'schema' => $schema, 'only' => $groups, 'pageTitle' => $title.' · '.$theme->name,
            'contrast' => in_array('colors', $groups, true) ? $this->themes->contrastReport($theme) : [],
        ]);
    }

    /** Shows the site with a palette applied – only to this administrator, nothing is saved. */
    public function previewPreset(Request $request, Theme $theme, string $preset)
    {
        abort_unless($theme->filesPresent() && isset($theme->presets()[$preset]), 404);
        $request->session()->put('theme_palette_preview', ['slug' => $theme->slug, 'preset' => $preset]);

        return redirect()->to(lroute('home'));
    }

    /** One-click palette change: saves the palette's colours into this theme's settings. */
    public function applyPreset(Request $request, Theme $theme, string $preset)
    {
        abort_unless(isset($theme->presets()[$preset]), 404);
        $this->themes->applyPreset($theme, $preset, $request->user());
        $request->session()->forget('theme_palette_preview');
        $msg = 'Paleta „'.$theme->presets()[$preset]['name'].'“ je primenjena'.($theme->is_active ? ' na sajtu.' : ' (tema još nije aktivna – aktivirajte je da bi je videli posetioci).');
        if ($request->input('return') === 'site') {
            return redirect()->to(lroute('home'))->with('success', $msg);
        }

        return redirect()->route('admin.themes.settings', $theme)->with('success', $msg);
    }

    public function saveSettings(Request $request, Theme $theme)
    {
        $request->validate(['settings' => 'nullable|array', 'only' => 'nullable|array', 'only.*' => 'in:colors,fonts,images,player,effects,other']);
        $this->themes->saveSettings($theme, (array) $request->input('settings', []), $request->user(), $request->has('only') ? (array) $request->input('only') : null);
        $weak = collect($this->themes->contrastReport($theme->fresh()))->reject(fn ($c) => $c['ok']);

        if ($request->boolean('preview')) {
            $request->session()->put('theme_preview', $theme->slug);

            return redirect()->to(lroute('home'));
        }

        $res = back()->with('success', __('Podešavanja teme su sačuvana.'));

        return $weak->isEmpty() ? $res : $res->with('warning', __('Upozorenje o čitljivosti: slab kontrast za :weak. Pogledajte proveru kontrasta ispod.', ['weak' => $weak->pluck('label')->implode(', ')]));
    }

    public function resetSettings(Request $request, Theme $theme)
    {
        $this->themes->resetSettings($theme, $request->user());

        return back()->with('success', __('Vraćene su podrazumevane vrednosti teme.'));
    }

    public function install(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:zip|max:30720', 'password' => 'required|string', 'update' => 'nullable|boolean']);
        if (! Hash::check($request->input('password'), $request->user()->password)) {
            return back()->withErrors(['password' => __('Pogrešna lozinka.')]);
        }

        return $this->attempt(function () use ($request) {
            $theme = $this->themes->install($request->file('file')->getRealPath(), $request->user(), $request->boolean('update'));

            return 'Tema „'.$theme->name.'“ '.$theme->version.' je instalirana. Pogledajte je u pregledu pre aktiviranja.';
        });
    }

    public function destroy(Request $request, Theme $theme)
    {
        $request->validate(['password' => 'required|string']);
        if (! Hash::check($request->input('password'), $request->user()->password)) {
            return back()->withErrors(['password' => __('Pogrešna lozinka.')]);
        }

        return $this->attempt(function () use ($request, $theme) {
            $name = $theme->name;
            $this->themes->remove($theme, $request->user());

            return 'Tema „'.$name.'“ je uklonjena (rezervna kopija je u storage/app/theme-backups).';
        });
    }

    private function attempt(callable $fn)
    {
        try {
            return redirect()->route('admin.themes.index')->with('success', $fn());
        } catch (RuntimeException $e) {
            return redirect()->route('admin.themes.index')->with('error', $e->getMessage());
        }
    }
}
