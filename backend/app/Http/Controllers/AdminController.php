<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Report;
use App\Models\Review;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminController extends PasarinController
{
    public function category(Request $request, ?Category $category = null): JsonResponse
    {
        $this->admin($request);
        $unique = Rule::unique('categories', 'name');
        if ($category) {
            $unique->ignore($category->id);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80', $unique],
            'description' => 'nullable|string|max:500',
        ]);
        Category::query()->whereRaw('lower(name) = ?', [mb_strtolower($data['name'])])
            ->when($category, fn ($query) => $query->where('id', '!=', $category->id))
            ->exists() && throw ValidationException::withMessages(['name' => 'Nama kategori sudah digunakan.']);
        ($category ?? new Category)->fill($data)->save();

        return $this->state($request);
    }

    public function deleteCategory(Request $request, Category $category): JsonResponse
    {
        $this->admin($request);
        DB::transaction(function () use ($category): void {
            $record = Category::lockForUpdate()->findOrFail($category->id);
            if (Store::where('category_id', $record->id)->exists() || Product::where('category_id', $record->id)->exists()) {
                throw ValidationException::withMessages(['category' => 'Kategori masih digunakan toko atau produk.']);
            }
            $record->delete();
        });

        return $this->state($request);
    }

    public function verify(Request $request, User $user): JsonResponse
    {
        $admin = $this->admin($request);
        $data = $request->validate([
            'status' => 'required|in:verified,rejected',
            'reason' => 'nullable|required_if:status,rejected|string|min:5|max:1000',
        ]);
        DB::transaction(function () use ($admin, $user, $data): void {
            $record = User::where('role', 'owner')->lockForUpdate()->findOrFail($user->id);
            $verification = $record->verification()->firstOrFail();
            $reason = $data['reason'] ?? null;
            $verification->update(['status' => $data['status'], 'reason' => $reason, 'reviewed_at' => now(), 'reviewed_by' => $admin->id]);
            $this->audit($admin, 'Verifikasi '.$data['status'], $user->public_id, $reason);
        });

        return $this->state($request);
    }

    public function block(Request $request, User $user): JsonResponse
    {
        $admin = $this->admin($request);
        $data = $request->validate(['blocked' => 'required|boolean', 'reason' => 'required|string|min:5|max:1000']);
        DB::transaction(function () use ($admin, $user, $data): void {
            $record = User::where('role', 'owner')->lockForUpdate()->findOrFail($user->id);
            $record->forceFill(['blocked' => $data['blocked'], 'block_reason' => $data['reason']])->save();
            $this->audit($admin, $data['blocked'] ? 'Blokir akun' : 'Buka blokir akun', $user->public_id, $data['reason']);
        });

        return $this->state($request);
    }

    public function moderate(Request $request, Report $report): JsonResponse
    {
        $admin = $this->admin($request);
        $data = $request->validate(['decision' => 'required|in:kept,hidden', 'reason' => 'required|string|min:5|max:1000']);
        DB::transaction(function () use ($admin, $report, $data): void {
            $record = Report::lockForUpdate()->findOrFail($report->id);
            $query = match ($record->target_type) {
                'store' => Store::query(), 'product' => Product::query(), 'review' => Review::query(),
            };
            $target = $query->where('public_id', $record->target_public_id)->lockForUpdate()->first();
            $target?->forceFill([
                $record->target_type === 'review' ? 'hidden' : 'moderation_hidden' => $data['decision'] === 'hidden',
            ])->save();
            $record->update([
                'status' => $data['decision'], 'decision_reason' => $data['reason'], 'open_key' => null,
                'decided_at' => now(), 'decided_by' => $admin->id,
            ]);
            $this->audit($admin, 'Moderasi '.$data['decision'], $record->target_public_id, $data['reason']);
        });

        return $this->state($request);
    }

    public function toggle(Request $request, string $type, string $id): JsonResponse
    {
        $admin = $this->admin($request);
        $data = $request->validate(['enabled' => 'required|boolean', 'reason' => 'required|string|min:5|max:1000']);
        DB::transaction(function () use ($admin, $type, $id, $data): void {
            $query = $type === 'store' ? Store::query() : Product::query();
            $record = $query->where('public_id', $id)->lockForUpdate()->firstOrFail();
            $record->forceFill([
                $type === 'store' ? 'active' : 'moderation_hidden' => $type === 'store' ? $data['enabled'] : ! $data['enabled'],
                'admin_reason' => $data['reason'],
            ])->save();
            $this->audit($admin, ($data['enabled'] ? 'Aktifkan ' : 'Nonaktifkan ').$type, $id, $data['reason']);
        });

        return $this->state($request);
    }
}
