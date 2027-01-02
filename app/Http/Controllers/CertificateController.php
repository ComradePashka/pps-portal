<?php

namespace App\Http\Controllers;

use App\Models\BrandDomain;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Tells the web server whether to request an HTTPS certificate for a hostname,
 * so that strangers cannot point other domains here and use up our allowance.
 */
class CertificateController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $host = strtolower($request->string('domain')->toString());

        abort_unless($host === config('portal.host') || BrandDomain::query()->where('host', $host)->exists(), 404);

        return response()->noContent(200);
    }
}
