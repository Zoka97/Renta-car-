<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Licensing\Issuer;
use App\Services\Licensing\LicenseClient;
use Illuminate\Http\Request;

/** Licence API of the Licensing Manager (only on the issuer installation). */
class LicenseController extends Controller
{
    public function handle(Request $request, Issuer $issuer, LicenseClient $client, string $action)
    {
        abort_unless($client->isIssuer(), 404);
        if (! $request->isSecure() && ! app()->environment('local', 'testing')) {
            return response()->json(['ok' => false, 'message' => 'Licencni API radi samo preko HTTPS-a.'], 400);
        }
        [$status, $body] = $issuer->handle($action, $request->only('key', 'installation_id', 'domain', 'version'), (string) $request->ip());

        return response()->json($body, $status);
    }
}
