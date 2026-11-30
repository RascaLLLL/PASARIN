<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Report;
use App\Models\Review;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CommunityController extends PasarinController
{
    public function review(Request $request): JsonResponse
    {
        $user = $this->member($request);
        $data = $request->validate([
            'type' => 'required|in:store,product',
            'id' => 'required|string|max:40',
            'rating' => 'required|integer|between:1,5',
            'comment' => 'required|string|min:10|max:1000',
        ]);
        $target = $this->target($data['type'], $data['id']);
        $owner = $target instanceof Product ? $target->store->user_id : $target->user_id;
        abort_if($owner === $user->id, 403, 'Anda tidak dapat mengulas toko atau produk milik sendiri.');
        $column = $target instanceof Product ? 'product_id' : 'store_id';
        DB::transaction(function () use ($user, $data, $target, $column): void {
            abort_if(User::lockForUpdate()->findOrFail($user->id)->blocked, 403);
            Review::updateOrCreate(
                ['user_id' => $user->id, $column => $target->id],
                ['rating' => $data['rating'], 'comment' => $data['comment']],
            );
        });

        return $this->state($request);
    }

    public function report(Request $request): JsonResponse
    {
        $user = $this->member($request);
        $data = $request->validate([
            'type' => 'required|in:store,product,review',
            'id' => 'required|string|max:40',
            'reason' => 'required|string|max:120',
            'description' => 'required|string|min:10|max:2000',
        ]);
        $this->target($data['type'], $data['id']);
        $key = $data['type'].':'.$data['id'];
        DB::transaction(function () use ($user, $data, $key): void {
            abort_if(User::lockForUpdate()->findOrFail($user->id)->blocked, 403);
            if (Report::where('reporter_id', $user->id)->where('open_key', $key)->exists()) {
                throw ValidationException::withMessages(['id' => 'Laporan Anda untuk konten ini sedang diperiksa.']);
            }
            Report::create([
                'reporter_id' => $user->id, 'target_type' => $data['type'], 'target_public_id' => $data['id'],
                'open_key' => $key, 'reason' => $data['reason'], 'description' => $data['description'],
            ]);
        });

        return $this->state($request);
    }

    public function chat(Request $request): JsonResponse
    {
        $data = $request->validate(['thread' => 'required|string|max:40', 'text' => 'required|string|max:1000']);
        if ($data['thread'] !== 'help') {
            $this->target('store', $data['thread']);
        }
        $user = $request->user();
        abort_if($user?->blocked, 403, 'Akun Anda sedang diblokir.');
        $guest = $user ? null : $request->session()->get('chat_key');
        if (! $user && ! $guest) {
            $request->session()->put('chat_key', $guest = Str::random(48));
        }

        $text = Str::lower($data['text']);
        $reply = match (true) {
            (bool) preg_match('/ktp|nib|verif|identitas/', $text) => 'KTP wajib dan NIB opsional. Pengajuan cukup sekali per akun pemilik. Toko tetap bisa tayang saat pemeriksaan berlangsung.',
            (bool) preg_match('/buka|daftar|toko/', $text) => 'Masuk lalu pilih Buka Toko. Lengkapi identitas pemilik dan data toko. Satu akun bisa memiliki beberapa toko.',
            (bool) preg_match('/produk|foto|harga/', $text) => 'Gunakan menu Produk Saya. Isi nama, kategori, harga, deskripsi, dan unggah minimal satu foto.',
            (bool) preg_match('/rating|ulas/', $text) => 'Masuk untuk menulis atau mengubah ulasan. Anda tidak dapat mengulas usaha sendiri.',
            (bool) preg_match('/blokir|lapor|konten/', $text) => 'Gunakan tombol Laporkan konten untuk mengirim laporan ke admin.',
            default => 'Lihat Pusat Bantuan untuk panduan lengkap. Pesan ini adalah balasan otomatis PASARIN.',
        };
        $record = ['user_id' => $user?->id, 'guest_key' => $guest, 'thread' => $data['thread'], 'created_at' => now(), 'updated_at' => now()];
        DB::table('chat_messages')->insert([
            $record + ['sender' => 'user', 'text' => $data['text']],
            $record + ['sender' => 'bot', 'text' => $reply],
        ]);

        return $this->state($request);
    }

    private function target(string $type, string $id): Store|Product|Review
    {
        $query = match ($type) {
            'store' => Store::published(),
            'product' => Product::published(),
            'review' => Review::where('hidden', false)->where(function (Builder $query): void {
                $query->whereHas('store', fn (Builder $store) => $store->published())
                    ->orWhereHas('product', fn (Builder $product) => $product->published());
            }),
        };

        return $query->where('public_id', $id)->firstOrFail();
    }
}
