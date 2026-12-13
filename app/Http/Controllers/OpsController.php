<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

/**
 * Endpoint operasional untuk deploy tanpa SSH: dipanggil GitHub Actions setelah upload FTPS.
 * Tanpa token yang cocok, endpoint berperilaku seolah tidak ada (404).
 */
class OpsController extends Controller
{
    public function deploy(Request $request): JsonResponse
    {
        $expected = (string) config('kira.deploy_token');
        $given = (string) $request->header('X-Deploy-Token', '');

        abort_if($expected === '' || ! hash_equals($expected, $given), 404);

        Artisan::call('migrate', ['--force' => true]);
        Artisan::call('kira:bootstrap-admin');
        if (app()->isProduction()) {
            Artisan::call('optimize:clear');
            Artisan::call('optimize');
        }

        return response()->json(['ok' => true]);
    }
}
