<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Services\CatalogSnapshot;
use App\Services\Uploads;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OwnerController extends PasarinController
{
    public function identity(Request $request): JsonResponse
    {
        $user = $this->member($request);
        abort_if($user->isAdmin(), 403);
        $data = $request->validate([
            'name' => 'required|string|min:2|max:120',
            'ktp' => 'nullable|array:name,data,type',
            'ktp.name' => 'required_with:ktp|string|max:180',
            'ktp.data' => 'required_with:ktp|string',
            'nib' => 'nullable|array:name,data,type',
            'nib.name' => 'required_with:nib|string|max:180',
            'nib.data' => 'required_with:nib|string',
        ]);
        Uploads::transaction(function (Uploads $files) use ($user, $data): void {
            $locked = User::lockForUpdate()->findOrFail($user->id);
            abort_if($locked->blocked || $locked->isAdmin(), 403);
            $previous = $locked->verification;
            $documents = [];
            foreach (['ktp', 'nib'] as $kind) {
                $old = $previous?->$kind;
                $input = $data[$kind] ?? null;
                if ($input) {
                    $documents[$kind] = ['name' => $input['name']] + $files->save($input['data'], 'uploads/identity', $kind, true);
                    $files->retire($old['path'] ?? null);
                } else {
                    $documents[$kind] = $old;
                }
            }
            if (! $documents['ktp']) {
                throw ValidationException::withMessages(['ktp' => 'KTP wajib diunggah.']);
            }
            $locked->forceFill(['role' => 'owner', 'name' => $data['name']])->save();
            $locked->verification()->updateOrCreate([], $documents + [
                'status' => 'pending', 'reason' => null, 'submitted_at' => now(), 'reviewed_at' => null, 'reviewed_by' => null,
            ]);
        });

        return $this->state($request);
    }

    public function store(Request $request, ?Store $store = null): JsonResponse
    {
        $user = $this->member($request);
        abort_unless($store ? $user->canManageStore($store) : $user->role === 'owner', 403);
        $data = $request->validate([
            'name' => 'required|string|min:3|max:100',
            'categoryId' => 'required|string|exists:categories,public_id',
            'description' => 'required|string|max:3000',
            'address' => 'required|string|max:255',
            'city' => 'required|string|max:100',
            'phone' => 'required|string|max:32',
            'logo' => 'nullable|string',
            'banner' => 'nullable|string',
        ]);
        $phone = preg_replace('/\D/', '', $data['phone']);
        if (str_starts_with($phone, '0')) {
            $phone = '62'.substr($phone, 1);
        }
        if (! preg_match('/\A[1-9]\d{8,14}\z/', $phone)) {
            throw ValidationException::withMessages(['phone' => 'Nomor WhatsApp tidak valid.']);
        }

        $store = Uploads::transaction(function (Uploads $files) use ($store, $user, $data, $phone): Store {
            $actor = User::lockForUpdate()->findOrFail($user->id);
            $record = $store ? Store::lockForUpdate()->findOrFail($store->id) : new Store;
            abort_unless($store ? $actor->canManageStore($record) : ($actor->role === 'owner' && ! $actor->blocked), 403);
            $record->fill([
                'name' => $data['name'],
                'category_id' => Category::where('public_id', $data['categoryId'])->firstOrFail()->id,
                'description' => $data['description'], 'address' => $data['address'],
                'city' => $data['city'], 'phone' => $phone,
            ]);
            if (! $store) {
                $record->owner()->associate($actor);
            }
            foreach (['logo', 'banner'] as $slot) {
                $value = $data[$slot] ?? '';
                if ($value !== '' && (! $store || $value !== CatalogSnapshot::storeMedia($record, $slot))) {
                    $files->retire($record->$slot);
                    $record->$slot = $files->save($value, 'uploads/store', $slot)['path'];
                }
            }
            $record->save();
            if ($actor->isAdmin()) {
                $this->audit($actor, 'Ubah toko', $record->public_id);
            }
            return $record;
        });

        return $this->state($request, $store->public_id);
    }

    public function product(Request $request, ?Product $product = null): JsonResponse
    {
        $user = $this->member($request);
        $data = $request->validate([
            'storeId' => 'required|string|exists:stores,public_id',
            'categoryId' => 'required|string|exists:categories,public_id',
            'name' => 'required|string|min:3|max:120',
            'description' => 'required|string|min:10|max:4000',
            'price' => 'required|integer|min:1|max:999999999999',
            'type' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'active' => 'required|boolean',
            'images' => 'required|array|min:1|max:5',
            'images.*' => 'required|string',
        ]);
        $product = Uploads::transaction(function (Uploads $files) use ($product, $user, $data): Product {
            $actor = User::lockForUpdate()->findOrFail($user->id);
            $store = Store::where('public_id', $data['storeId'])->lockForUpdate()->firstOrFail();
            abort_unless($actor->canManageStore($store) && ($product || ! $actor->isAdmin()), 403);
            $record = $product ? Product::lockForUpdate()->findOrFail($product->id) : new Product;
            abort_if($product && $record->store_id !== $store->id, 403, 'Produk ini tidak dapat dipindahkan ke toko lain.');
            $record->fill([
                'category_id' => Category::where('public_id', $data['categoryId'])->firstOrFail()->id,
                'name' => $data['name'], 'description' => $data['description'], 'price' => $data['price'],
                'city' => $data['city'] ?? $store->city, 'type' => $data['type'] ?? null,
                'active' => $data['active'],
            ]);
            $record->store()->associate($store);
            $record->save();

            $old = $record->images()->get()->keyBy(fn ($image) => CatalogSnapshot::productMedia($record, $image));
            if ($old->keys()->all() !== array_values($data['images'])) {
                $paths = [];
                foreach (array_values($data['images']) as $image) {
                    $paths[] = $old->has($image) ? $old[$image]->path : $files->save($image, 'uploads/product', 'images')['path'];
                }
                foreach ($old as $image) {
                    if (! in_array($image->path, $paths, true)) {
                        $files->retire($image->path);
                    }
                }
                $record->images()->delete();
                foreach ($paths as $position => $path) {
                    $record->images()->create(['path' => $path, 'position' => $position]);
                }
            }
            if ($actor->isAdmin()) {
                $this->audit($actor, 'Ubah produk', $record->public_id);
            }
            return $record;
        });

        return $this->state($request, $product->public_id);
    }

    public function deleteProduct(Request $request, Product $product): JsonResponse
    {
        $user = $this->member($request);
        abort_unless($user->role === 'owner' && $user->canManageStore($product->store), 403);
        Uploads::transaction(function (Uploads $files) use ($product, $user): void {
            $actor = User::lockForUpdate()->findOrFail($user->id);
            $record = Product::lockForUpdate()->findOrFail($product->id);
            abort_unless($actor->role === 'owner' && $actor->canManageStore($record->store), 403);
            foreach ($record->images as $image) {
                $files->retire($image->path);
            }
            $record->delete();
            $this->audit($actor, 'Hapus produk', $record->public_id);
        });

        return $this->state($request);
    }
}
