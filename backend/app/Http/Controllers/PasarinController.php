<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\CatalogSnapshot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

abstract class PasarinController
{
    public function __construct(private readonly CatalogSnapshot $snapshot) {}

    protected function state(Request $request, mixed $result = null): JsonResponse
    {
        return response()->json([
            'state' => $this->snapshot->forRequest($request),
            'csrf' => csrf_token(),
            'result' => $result,
        ])->header('Cache-Control', 'private, no-store');
    }

    protected function member(Request $request): User
    {
        $user = $request->user();
        abort_unless($user && ! $user->blocked, 403, 'Akun Anda tidak dapat melakukan tindakan ini.');

        return $user;
    }

    protected function admin(Request $request): User
    {
        $user = $request->user();
        abort_unless($user?->isAdmin(), 403, 'Akses hanya untuk admin.');

        return $user;
    }

    protected function audit(User $user, string $action, string $target, ?string $reason = null): void
    {
        DB::table('audit_logs')->insert([
            'user_id' => $user->id, 'action' => $action, 'target_public_id' => $target, 'reason' => $reason,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
