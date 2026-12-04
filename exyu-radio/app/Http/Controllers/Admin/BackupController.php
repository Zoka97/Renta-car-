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

            return back()->with('error', __('Backup nije uspeo: :getmessage', ['getmessage' => $e->getMessage()]));
        }
        SecurityLogger::log('backup_created', 'info', auth()->id(), meta: ['file' => $b->filename]);

        return back()->with('success', __('Backup je kreiran (:filename).', ['filename' => $b->filename]));
    }

    public function download(Backup $backup)
    {
        $path = $this->service->path($backup);
        abort_unless(is_file($path), 404, __('Fajl backupa ne postoji na disku.'));
        SecurityLogger::log('backup_downloaded', 'warning', auth()->id(), meta: ['file' => $backup->filename]);

        return response()->download($path, $backup->filename);
    }

    public function offsite(Backup $backup)
    {
        if (setting('backup.offsite_driver', 'none') === 'none') {
            return back()->with('error', __('Backup van hostinga nije podešen (Podešavanja → Backup).'));
        }

        return $this->service->sendOffsite($backup)
            ? back()->with('success', __('Kopija je poslata van hostinga.'))
            : back()->with('error', __('Slanje nije uspelo: :offsite_error', ['offsite_error' => $backup->fresh()->offsite_error]));
    }

    public function testOffsite()
    {
        try {
            $disk = $this->service->offsiteDisk();
            if (! $disk) {
                return back()->with('error', __('Backup van hostinga nije podešen.'));
            }
            $name = '.exyu-test-'.Str::random(6);
            $disk->put($name, 'ok');
            $disk->delete($name);
        } catch (\Throwable $e) {
            return back()->with('error', __('Veza nije uspela: :e', ['e' => mb_substr($e->getMessage(), 0, 250)]));
        }

        return back()->with('success', __('Veza sa udaljenim serverom radi (test fajl upisan i obrisan).'));
    }

    public function restore(Request $request, Backup $backup)
    {
        $request->validate(['password' => 'required|string', 'confirm' => 'accepted']);
        if (! Hash::check($request->input('password'), $request->user()->password)) {
            return back()->with('error', __('Pogrešna lozinka – restore nije pokrenut.'));
        }

        return $this->doRestore($this->service->path($backup), $backup->filename, $request->boolean('files', true), false, $request->boolean('ignore_key'));
    }

    public function upload(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:zip|max:2097152', 'password' => 'required|string', 'confirm' => 'accepted']);
        if (! Hash::check($request->input('password'), $request->user()->password)) {
            return back()->with('error', __('Pogrešna lozinka – restore nije pokrenut.'));
        }
        $name = 'uploaded-'.now()->format('Y-m-d_His').'.zip';
        $request->file('file')->move($this->service->dir(), $name);

        return $this->doRestore($this->service->dir().'/'.$name, $name, $request->boolean('files', true), true, $request->boolean('ignore_key'));
    }

    private function doRestore(string $path, string $label, bool $files, bool $cleanup = false, bool $ignoreKey = false)
    {
        abort_unless(is_file($path), 404);
        try {
            $manifest = $this->service->inspect($path);
            if ($this->service->keyMatches($manifest) === false && ! $ignoreKey) {
                if ($cleanup) {
                    @unlink($path);
                }

                return back()->with('error', __('Backup je napravljen sa drugim APP_KEY ključem. Posle vraćanja dvofaktorska prijava i sačuvane lozinke servisa ne bi radile. Prepišite APP_KEY iz .env stare instalacije u .env ove instalacije i pokušajte ponovo – ili potvrdite vraćanje uprkos tome.'));
            }
            // Safety net: snapshot the current state before overwriting it.
            $safety = $this->service->create('database', auth()->id(), 'Automatski pre vraćanja '.$label);
            $actor = ['id' => auth()->id(), 'email' => auth()->user()?->email, 'name' => auth()->user()?->name];
            $restored = $this->service->restore($path, $files);
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', __('Vraćanje nije uspelo: :getmessage', ['getmessage' => $e->getMessage()]));
        } finally {
            if ($cleanup) {
                @unlink($path);
            }
        }
        // The backups table is excluded from archives, so the safety snapshot survives the restore.
        // The restored database may not contain the restoring account (or the same id may belong to someone else):
        // link the entry only to the account with the same e-mail, and keep who did it in meta and in the file log.
        $restoredUserId = $actor['email'] ? \App\Models\User::where('email', $actor['email'])->value('id') : null;
        $meta = ['file' => $label, 'tables' => count($restored), 'restored_by' => $actor['name'], 'restored_by_email' => $actor['email'], 'restored_by_id_before' => $actor['id'], 'safety_snapshot' => $safety->filename];
        SecurityLogger::log('backup_restored', 'critical', $restoredUserId, $actor['email'], $meta);
        \Illuminate\Support\Facades\Log::warning('Backup restored', $meta);
        auth()->logout();
        request()->session()->invalidate();

        return redirect()->route('admin.login')->with('success', __('Backup je vraćen (:restored tabela). Prijavite se ponovo. Sigurnosna kopija stanja pre vraćanja: :filename', ['restored' => count($restored), 'filename' => $safety->filename]));
    }

    public function destroy(Backup $backup)
    {
        @unlink($this->service->path($backup));
        $backup->delete();

        return back()->with('success', __('Backup je obrisan.'));
    }
}
