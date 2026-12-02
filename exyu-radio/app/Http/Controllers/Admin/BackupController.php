<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Backup;
use App\Services\BackupService;
use App\Support\SecurityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class BackupController extends Controller
{
    public function __construct(private BackupService $service) {}

    public function index()
    {
        return view('admin.backups.index', [
            'backups' => Backup::with('creator')->latest('id')->paginate(30),
            'offsite' => setting('backup.offsite_driver', 'none'),
            'schedule' => setting('backup.schedule', 'daily'),
            'maxUpload' => ini_get('upload_max_filesize'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['type' => 'required|in:full,database', 'notes' => 'nullable|string|max:255']);
        try {
            $b = $this->service->create($data['type'], auth()->id(), $data['notes'] ?? 'Ručno kreiran');
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Backup nije uspeo: '.$e->getMessage());
        }
        SecurityLogger::log('backup_created', 'info', auth()->id(), meta: ['file' => $b->filename]);

        return back()->with('success', 'Backup je kreiran ('.$b->filename.').');
    }

    public function download(Backup $backup)
    {
        $path = $this->service->path($backup);
        abort_unless(is_file($path), 404, 'Fajl backupa ne postoji na disku.');
        SecurityLogger::log('backup_downloaded', 'warning', auth()->id(), meta: ['file' => $backup->filename]);

        return response()->download($path, $backup->filename);
    }

    public function offsite(Backup $backup)
    {
        if (setting('backup.offsite_driver', 'none') === 'none') {
            return back()->with('error', 'Backup van hostinga nije podešen (Podešavanja → Backup).');
        }

        return $this->service->sendOffsite($backup)
            ? back()->with('success', 'Kopija je poslata van hostinga.')
            : back()->with('error', 'Slanje nije uspelo: '.$backup->fresh()->offsite_error);
    }

    public function testOffsite()
    {
        try {
            $disk = $this->service->offsiteDisk();
            if (! $disk) {
                return back()->with('error', 'Backup van hostinga nije podešen.');
            }
            $name = '.exyu-test-'.Str::random(6);
            $disk->put($name, 'ok');
            $disk->delete($name);
        } catch (\Throwable $e) {
            return back()->with('error', 'Veza nije uspela: '.mb_substr($e->getMessage(), 0, 250));
        }

        return back()->with('success', 'Veza sa udaljenim serverom radi (test fajl upisan i obrisan).');
    }

    public function restore(Request $request, Backup $backup)
    {
        $request->validate(['password' => 'required|string', 'confirm' => 'accepted']);
        if (! Hash::check($request->input('password'), $request->user()->password)) {
            return back()->with('error', 'Pogrešna lozinka – restore nije pokrenut.');
        }

        return $this->doRestore($this->service->path($backup), $backup->filename, $request->boolean('files', true));
    }

    public function upload(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:zip|max:2097152', 'password' => 'required|string', 'confirm' => 'accepted']);
        if (! Hash::check($request->input('password'), $request->user()->password)) {
            return back()->with('error', 'Pogrešna lozinka – restore nije pokrenut.');
        }
        $name = 'uploaded-'.now()->format('Y-m-d_His').'.zip';
        $request->file('file')->move($this->service->dir(), $name);

        return $this->doRestore($this->service->dir().'/'.$name, $name, $request->boolean('files', true), true);
    }

    private function doRestore(string $path, string $label, bool $files, bool $cleanup = false)
    {
        abort_unless(is_file($path), 404);
        try {
            $this->service->inspect($path);
            // Safety net: snapshot the current state before overwriting it.
            $safety = $this->service->create('database', auth()->id(), 'Automatski pre vraćanja '.$label);
            $userId = auth()->id();
            $restored = $this->service->restore($path, $files);
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Vraćanje nije uspelo: '.$e->getMessage());
        } finally {
            if ($cleanup) {
                @unlink($path);
            }
        }
        // The backups table is excluded from archives, so the safety snapshot survives the restore.
        SecurityLogger::log('backup_restored', 'critical', $userId, meta: ['file' => $label, 'tables' => count($restored)]);
        auth()->logout();
        request()->session()->invalidate();

        return redirect()->route('admin.login')->with('success', 'Backup je vraćen ('.count($restored).' tabela). Prijavite se ponovo. Sigurnosna kopija stanja pre vraćanja: '.$safety->filename);
    }

    public function destroy(Backup $backup)
    {
        @unlink($this->service->path($backup));
        $backup->delete();

        return back()->with('success', 'Backup je obrisan.');
    }
}
