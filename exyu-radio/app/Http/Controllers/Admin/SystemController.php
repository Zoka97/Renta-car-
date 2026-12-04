<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SystemCheck;
use App\Services\Updater;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class SystemController extends Controller
{
    public function __construct(private Updater $updater) {}

    public function index(SystemCheck $check)
    {
        $logFile = \App\Support\LogFiles::latest();
        $tail = $logFile ? $this->tail($logFile, 60) : '';

        return view('admin.system.index', [
            'env' => $this->updater->environment(),
            'pending' => rescue(fn () => $this->updater->pendingMigrations(), ['(greška pri čitanju migracija)'], false),
            'checks' => $check->all(),
            'cron' => cache('exyu:schedule_last_run'),
            'log' => $tail,
            'logName' => $logFile ? basename($logFile) : null,
            'protected' => Updater::PROTECTED,
        ]);
    }

    public function migrate()
    {
        try {
            $out = $this->updater->migrate();
        } catch (\Throwable $e) {
            return back()->with('error', __('Migracije nisu uspele: :getmessage', ['getmessage' => $e->getMessage()]));
        }

        return back()->with('success', __('Migracije su izvršene. :out', ['out' => trim(strip_tags($out))]));
    }

    public function clearCache()
    {
        $this->updater->clearCaches();

        return back()->with('success', __('Keš je obrisan.'));
    }

    public function update(Request $request)
    {
        if (config('exyu.managed_deploy')) {
            return back()->with('error', __('Na ovom hostingu (Docker/Railway) sistem se ažurira novim postavljanjem iz Git-a, ne otpremanjem paketa.'));
        }
        $request->validate(['package' => 'required|file|mimes:zip|max:204800', 'password' => 'required|string']);
        if (! Hash::check($request->input('password'), $request->user()->password)) {
            return back()->with('error', __('Pogrešna lozinka.'));
        }
        $path = $request->file('package')->getRealPath();
        try {
            $r = $this->updater->apply($path, auth()->id());
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', __('Ažuriranje nije uspelo: :getmessage', ['getmessage' => $e->getMessage()]));
        }

        return back()->with('success', __('Sistem je ažuriran na verziju :version (:files fajlova). Backup baze pre ažuriranja: :backup.', ['version' => $r['version'], 'files' => $r['files'], 'backup' => $r['backup']]));
    }

    private function tail(string $file, int $lines): string
    {
        $size = filesize($file);
        $fh = fopen($file, 'r');
        fseek($fh, max(0, $size - 40000));
        $data = stream_get_contents($fh);
        fclose($fh);

        return implode("\n", array_slice(explode("\n", $data), -$lines));
    }
}
