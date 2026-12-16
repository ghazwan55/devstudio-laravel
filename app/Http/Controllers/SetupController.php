<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SetupController extends Controller
{
    /**
     * One-time bootstrap for hosts without SSH (e.g. Wasmer Hobby).
     * Requires SETUP_TOKEN env + ?token=... then remove SETUP_TOKEN after use.
     */
    public function bootstrap(Request $request): JsonResponse
    {
        $expected = (string) env('SETUP_TOKEN', '');
        $provided = (string) $request->query('token', '');

        if ($expected === '' || ! hash_equals($expected, $provided)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        Artisan::call('migrate', ['--force' => true]);
        $migrateOutput = trim(Artisan::output());

        $adminEmail = Str::lower(trim((string) $request->query('email', '')));
        $adminPassword = (string) $request->query('password', '');
        $adminCreated = false;
        $adminMessage = null;

        $reset = $request->boolean('reset');

        if ($adminEmail !== '' && $adminPassword !== '') {
            if (! Schema::hasTable('admins')) {
                $adminMessage = 'admins table missing after migrate';
            } else {
                $existing = Admin::query()->where('email', $adminEmail)->first();

                if ($existing && $reset) {
                    $existing->password_hash = Hash::make($adminPassword, ['rounds' => 12]);
                    $existing->save();
                    $adminMessage = 'Admin password reset';
                } elseif ($existing) {
                    $adminMessage = 'Admin already exists (add &reset=1 to update password)';
                } else {
                    Admin::query()->create([
                        'email' => $adminEmail,
                        'password_hash' => Hash::make($adminPassword, ['rounds' => 12]),
                    ]);
                    $adminCreated = true;
                    $adminMessage = 'Admin created';
                }
            }
        }

        return response()->json([
            'success' => true,
            'migrate' => $migrateOutput,
            'admin_created' => $adminCreated,
            'admin_message' => $adminMessage,
            'hint' => 'Delete SETUP_TOKEN from Wasmer env vars after this succeeds.',
        ]);
    }
}
