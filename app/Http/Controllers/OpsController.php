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

        // Shared hosting membatasi lama eksekusi PHP; jangan berhenti di tengah migrasi.
        @set_time_limit(0);
        ignore_user_abort(true);

        Artisan::call('migrate', ['--force' => true]);
        Artisan::call('kira:bootstrap-admin');

        if (app()->isProduction()) {
            // Hanya cache ringan; view Filament dikompilasi saat pertama dibuka (view:cache terlalu lama di web request).
            Artisan::call('optimize:clear');
            Artisan::call('config:cache');
            Artisan::call('route:cache');
        }

        return response()->json(['ok' => true]);
    }
}
