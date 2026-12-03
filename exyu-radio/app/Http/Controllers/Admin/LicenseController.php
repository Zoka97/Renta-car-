<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Licensing\LicenseClient;
use App\Support\Audit;
use Illuminate\Http\Request;

/** Licence of this installation: status, activation, renewal, deactivation. */
class LicenseController extends Controller
{
    public function index(LicenseClient $client)
    {
        return view('admin.license.index', [
            'state' => $client->state(), 'client' => $client, 'domain' => $client->domain(), 'installation' => $client->installationId(),
            'canManage' => auth()->user()->can('license.manage'), 'lastError' => setting('license.last_error'),
            'contacted' => ($t = (int) setting('license.contacted_at')) ? \Illuminate\Support\Carbon::createFromTimestamp($t) : null,
        ]);
    }

    public function activate(Request $request, LicenseClient $client)
    {
        $key = (string) $request->validate(['key' => 'required|string|max:40'])['key'];
        [$ok, $msg] = $client->activate($key);
        Audit::log($ok ? 'license_activated' : 'license_activation_failed', null, $msg);

        return redirect()->route('admin.license')->with($ok ? 'success' : 'error', $msg);
    }

    public function refresh(LicenseClient $client)
    {
        [$ok, $msg] = $client->refresh();

        return back()->with($ok ? 'success' : 'warning', $msg);
    }

    public function deactivate(Request $request, LicenseClient $client)
    {
        $request->validate(['password' => 'required|current_password']);
        $client->deactivate();
        Audit::log('license_deactivated', null, sr_text('Licenca uklonjena sa ove instalacije'));

        return redirect()->route('admin.license')->with('success', __('Licenca je uklonjena sa ove instalacije i može se aktivirati na drugoj.'));
    }
}
