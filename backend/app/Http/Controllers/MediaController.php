<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class MediaController
{
    public function asset(string $asset): Response
    {
        $directory = realpath(base_path('../assets'));
        $candidate = $directory ? realpath($directory.DIRECTORY_SEPARATOR.$asset) : false;
        $types = [
            'css' => 'text/css; charset=utf-8', 'js' => 'text/javascript; charset=utf-8',
            'svg' => 'image/svg+xml', 'png' => 'image/png', 'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg', 'webp' => 'image/webp', 'ttf' => 'font/ttf',
            'woff' => 'font/woff', 'woff2' => 'font/woff2', 'ico' => 'image/x-icon',
        ];
        $type = $types[strtolower(pathinfo($asset, PATHINFO_EXTENSION))] ?? null;
        abort_unless($type && $candidate && is_file($candidate) &&
            str_starts_with($candidate, $directory.DIRECTORY_SEPARATOR), 404);

        return response()->file($candidate, [
            'Content-Type' => $type,
            'Cache-Control' => str_starts_with($type, 'image/') || str_starts_with($type, 'font/')
                ? 'public, max-age=3600' : 'no-cache',
        ]);
    }

    public function store(Request $request, Store $store, string $slot): Response
    {
        abort_unless(Store::published()->whereKey($store->id)->exists() ||
            $request->user()?->canManageStore($store), 404);

        return $this->file($store->$slot);
    }

    public function product(Request $request, Product $product, int $image): Response
    {
        abort_unless(Product::published()->whereKey($product->id)->exists() ||
            $request->user()?->canManageStore($product->store), 404);

        return $this->file($product->images()->findOrFail($image)->path);
    }

    public function identity(Request $request, User $user, string $kind): Response
    {
        $viewer = $request->user();
        abort_unless($viewer && ! $viewer->blocked && ($viewer->id === $user->id || $viewer->isAdmin()), 403);
        $document = $user->verification?->$kind;

        return $this->file($document['path'] ?? null, $document['name'] ?? null, $document['type'] ?? null);
    }

    private function file(?string $path, ?string $name = null, ?string $type = null): Response
    {
        $disk = Storage::disk('local');
        abort_unless($path && str_starts_with($path, 'uploads/') && $disk->exists($path), 404);
        $headers = ['Cache-Control' => 'private, no-store'];
        if ($type) {
            $headers['Content-Type'] = $type;
        }

        return $disk->response($path, $name, $headers);
    }
}
