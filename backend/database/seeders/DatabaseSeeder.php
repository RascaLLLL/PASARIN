<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Report;
use App\Models\Review;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing']) || ! config('pasarin.demo_accounts')) {
            $this->command?->warn('Seeder demo hanya aktif pada lingkungan lokal/pengujian dengan PASARIN_DEMO_ACCOUNTS=true.');
            return;
        }

        $fixture = json_decode(file_get_contents(__DIR__.'/data/catalog.json'), true, flags: JSON_THROW_ON_ERROR);
        Model::unguarded(fn () => DB::transaction(fn () => $this->import($fixture)));
    }

    private function import(array $fixture): void
    {
        $users = $categories = $stores = $products = $reviews = [];
        $demoPassword = Hash::make('Demo12345');
        $reviewPassword = Hash::make(Str::random(60));

        foreach ($fixture['users'] as $item) {
            $user = User::firstOrCreate(['public_id' => $item['id']], [
                'name' => $item['name'], 'username' => $item['username'], 'email' => $item['email'],
                'password' => $demoPassword, 'role' => $item['role'], 'blocked' => $item['blocked'],
                'block_reason' => $item['blockReason'] ?? null, 'created_at' => Carbon::parse($item['createdAt']),
            ]);
            if ($user->wasRecentlyCreated && isset($item['ktp'])) {
                $user->verification()->create([
                    'status' => $item['verification'], 'ktp' => $item['ktp'], 'nib' => $item['nib'] ?? null,
                    'submitted_at' => $user->created_at, 'reason' => $item['verificationReason'] ?? null,
                ]);
            }
            $users[$item['id']] = $user;
        }

        foreach ($fixture['categories'] as $item) {
            $categories[$item['id']] = Category::firstOrCreate(['public_id' => $item['id']], [
                'name' => $item['name'], 'description' => $item['description'],
            ]);
        }
        foreach ($fixture['stores'] as $item) {
            $stores[$item['id']] = Store::firstOrCreate(['public_id' => $item['id']], [
                'user_id' => $users[$item['ownerId']]->id, 'category_id' => $categories[$item['categoryId']]->id,
                'name' => $item['name'], 'description' => $item['description'], 'city' => $item['city'],
                'address' => $item['address'], 'phone' => $item['phone'], 'logo' => $item['logo'] ?: null,
                'banner' => $item['banner'] ?: null, 'active' => $item['active'],
                'moderation_hidden' => $item['moderationHidden'], 'created_at' => Carbon::parse($item['createdAt']),
            ]);
        }
        foreach ($fixture['products'] as $item) {
            $product = Product::firstOrCreate(['public_id' => $item['id']], [
                'store_id' => $stores[$item['storeId']]->id, 'category_id' => $categories[$item['categoryId']]->id,
                'name' => $item['name'], 'description' => $item['description'], 'type' => $item['type'],
                'city' => $item['city'], 'price' => $item['price'], 'active' => $item['active'],
                'moderation_hidden' => $item['moderationHidden'], 'created_at' => Carbon::parse($item['createdAt']),
            ]);
            if ($product->wasRecentlyCreated) {
                foreach ($item['images'] as $position => $path) {
                    $product->images()->create(compact('position', 'path'));
                }
            }
            $products[$item['id']] = $product;
        }

        foreach ($fixture['reviews'] as $item) {
            $id = $item['userId'];
            $author = $users[$id] ??= User::firstOrCreate(['public_id' => $id], [
                'name' => $item['author'], 'email' => $id.'@example.test', 'username' => $id, 'password' => $reviewPassword,
            ]);
            $reviews[$item['id']] = Review::firstOrCreate(['public_id' => $item['id']], [
                'user_id' => $author->id, 'rating' => $item['rating'], 'comment' => $item['comment'],
                'store_id' => $item['targetType'] === 'store' ? $stores[$item['targetId']]->id : null,
                'product_id' => $item['targetType'] === 'product' ? $products[$item['targetId']]->id : null,
                'hidden' => $item['hidden'], 'created_at' => Carbon::parse($item['createdAt']),
            ]);
        }
        foreach ($fixture['reports'] as $item) {
            Report::firstOrCreate(['public_id' => $item['id']], [
                'reporter_id' => $users[$item['reporterId']]->id, 'target_type' => $item['targetType'],
                'target_public_id' => $item['targetId'], 'reason' => $item['reason'], 'description' => $item['description'],
                'open_key' => $item['targetType'].':'.$item['targetId'], 'created_at' => Carbon::parse($item['createdAt']),
            ]);
        }
    }
}
