<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Report;
use App\Models\Review;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CatalogSnapshot
{
    public function forRequest(Request $request): array
    {
        $viewer = $request->user()?->fresh();
        $admin = $viewer?->isAdmin();
        $owner = $viewer?->role === 'owner' && ! $viewer->blocked;

        $stores = Store::query()->with(['owner.verification', 'category'])->orderBy('id');
        $products = Product::query()->with(['images', 'category', 'store'])->orderBy('id');
        if (! $admin) {
            $stores->where(function (Builder $query) use ($viewer, $owner): void {
                $query->published();
                if ($owner) {
                    $query->orWhere('user_id', $viewer->id);
                }
            });
            $products->where(function (Builder $query) use ($viewer, $owner): void {
                $query->published();
                if ($owner) {
                    $query->orWhereHas('store', fn (Builder $store) => $store->where('user_id', $viewer->id));
                }
            });
        }
        $stores = $stores->get();
        $products = $products->get();
        $reviews = Review::query()->with(['author', 'store', 'product'])->latest('created_at')->latest('id');
        if (! $admin) {
            $reviews->where('hidden', false)->where(function (Builder $query) use ($stores, $products): void {
                $query->whereIn('store_id', $stores->modelKeys())->orWhereIn('product_id', $products->modelKeys());
            });
        }

        $users = $admin
            ? User::with('verification')->get()
            : $stores->map(fn (Store $store) => $store->owner)->unique('id')->values();
        if ($viewer && ! $users->contains('id', $viewer->id)) {
            $users->push($viewer->loadMissing('verification'));
        }

        $chats = DB::table('chat_messages')->orderByDesc('id')->limit(80);
        if ($viewer) {
            $chats->where('user_id', $viewer->id);
        } else {
            $chats->whereNull('user_id')->where('guest_key', $request->session()->get('chat_key', 'none'));
        }

        return [
            'currentId' => $viewer?->public_id,
            'users' => $users->map(fn (User $user) => $this->user($user, $admin || $user->id === $viewer?->id))->all(),
            'categories' => Category::orderBy('id')->get()->map(fn (Category $category) => [
                'id' => $category->public_id, 'name' => $category->name, 'description' => $category->description,
            ])->all(),
            'stores' => $stores->map(fn (Store $store) => $this->store($store, $admin || $store->user_id === $viewer?->id))->all(),
            'products' => $products->map(fn (Product $product) => $this->product(
                $product,
                $admin || $product->store->user_id === $viewer?->id
            ))->all(),
            'reviews' => $reviews->get()->map(fn (Review $review) => [
                'id' => $review->public_id,
                'userId' => $review->author->public_id,
                'author' => $review->author->name,
                'targetType' => $review->product_id ? 'product' : 'store',
                'targetId' => ($review->product ?? $review->store)?->public_id,
                'rating' => $review->rating,
                'comment' => $review->comment,
                'hidden' => $review->hidden,
                'createdAt' => $review->created_at->toISOString(),
                'updatedAt' => $review->updated_at->toISOString(),
            ])->all(),
            'reports' => $admin ? Report::with('reporter')->latest('created_at')->get()->map(fn (Report $report) => [
                'id' => $report->public_id,
                'reporterId' => $report->reporter->public_id,
                'targetType' => $report->target_type,
                'targetId' => $report->target_public_id,
                'reason' => $report->reason,
                'description' => $report->description,
                'status' => $report->status,
                'decisionReason' => $report->decision_reason,
                'decidedAt' => $report->decided_at?->toISOString(),
                'createdAt' => $report->created_at->toISOString(),
            ])->all() : [],
            'audit' => $admin ? DB::table('audit_logs')->latest('id')->limit(100)->get()->map(fn ($entry) => [
                'id' => $entry->id, 'action' => $entry->action, 'targetId' => $entry->target_public_id,
                'reason' => $entry->reason, 'createdAt' => str_replace(' ', 'T', $entry->created_at).'Z',
            ])->all() : [],
            'chats' => $chats->get()->reverse()->values()->map(fn ($message) => [
                'id' => $message->id,
                'thread' => $message->thread,
                'from' => $message->sender,
                'text' => $message->text,
                'createdAt' => str_replace(' ', 'T', $message->created_at).'Z',
            ])->all(),
        ];
    }

    public static function storeMedia(Store $store, string $slot): string
    {
        $path = $store->$slot;
        return $path && str_starts_with($path, 'uploads/')
            ? route('media.store', [$store, $slot], absolute: false)
            : ($path ?? '');
    }

    public static function productMedia(Product $product, ProductImage $image): string
    {
        return str_starts_with($image->path, 'uploads/')
            ? route('media.product', [$product, $image->id], absolute: false)
            : $image->path;
    }

    private function user(User $user, bool $private): array
    {
        $verification = $user->verification;
        $data = [
            'id' => $user->public_id, 'name' => $user->name, 'role' => $user->role,
            'verification' => $verification?->status ?? 'none',
            'blocked' => $user->blocked, 'createdAt' => $user->created_at->toISOString(),
        ];
        if ($private) {
            $data += [
                'email' => $user->email, 'username' => $user->username,
                'blockReason' => $user->block_reason, 'verificationReason' => $verification?->reason,
                'submittedAt' => $verification?->submitted_at?->toISOString(),
                'reviewedAt' => $verification?->reviewed_at?->toISOString(),
            ];
            foreach (['ktp', 'nib'] as $kind) {
                if ($document = $verification?->$kind) {
                    $data[$kind] = [
                        'name' => $document['name'],
                        'type' => $document['type'] ?? null,
                        'demo' => $document['demo'] ?? false,
                        'data' => isset($document['path']) ? route('media.identity', [$user, $kind], absolute: false) : null,
                    ];
                }
            }
        }
        return $data;
    }

    private function store(Store $store, bool $private): array
    {
        return [
            'id' => $store->public_id, 'ownerId' => $store->owner->public_id,
            'categoryId' => $store->category->public_id, 'name' => $store->name,
            'description' => $store->description, 'address' => $store->address, 'city' => $store->city,
            'phone' => $store->phone, 'logo' => self::storeMedia($store, 'logo'),
            'banner' => self::storeMedia($store, 'banner'),
            'active' => $store->active, 'moderationHidden' => $store->moderation_hidden,
            'adminReason' => $private ? $store->admin_reason : null,
            'visits' => 0, 'createdAt' => $store->created_at->toISOString(),
        ];
    }

    private function product(Product $product, bool $private): array
    {
        return [
            'id' => $product->public_id, 'storeId' => $product->store->public_id,
            'categoryId' => $product->category->public_id, 'name' => $product->name,
            'description' => $product->description, 'price' => $product->price,
            'type' => $product->type, 'city' => $product->city,
            'images' => $product->images->map(fn (ProductImage $image) => self::productMedia($product, $image))->all(),
            'active' => $product->active, 'moderationHidden' => $product->moderation_hidden,
            'adminReason' => $private ? $product->admin_reason : null,
            'createdAt' => $product->created_at->toISOString(), 'updatedAt' => $product->updated_at->toISOString(),
        ];
    }
}
