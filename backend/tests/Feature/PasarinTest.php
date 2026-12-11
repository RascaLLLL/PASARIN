<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PasarinTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aKXcAAAAASUVORK5CYII=';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed();
    }

    private function user(string $id): User
    {
        return User::where('public_id', $id)->firstOrFail();
    }

    public function test_guest_catalog_and_private_views(): void
    {
        $this->get('/')->assertOk()->assertSee('/assets/js/data/client.js')->assertSee('csrf-token');
        $this->get('/assets/css/pages/catalog.css')->assertOk()->assertHeader('Content-Type', 'text/css; charset=utf-8');
        $this->get('/admin/index.html')->assertRedirect('/masuk.html?next=admin%2Findex.html');
        $this->getJson('/pasarin/state')->assertOk()
            ->assertJsonPath('state.currentId', null)
            ->assertJsonCount(16, 'state.products')
            ->assertJsonMissingPath('state.users.0.email')
            ->assertJsonMissingPath('state.users.0.ktp')
            ->assertJsonCount(0, 'state.reports')
            ->assertJsonCount(0, 'state.audit')
            ->assertJsonMissing(['id' => 's-blocked']);
    }

    public function test_registered_account_uses_a_laravel_session(): void
    {
        $payload = ['name' => 'Rina', 'username' => 'rina.qa', 'email' => 'rina@example.test', 'password' => 'KataSandiHanyaTes1', 'role' => 'admin'];
        $this->postJson('/pasarin/register', $payload)->assertOk();
        $user = User::where('email', $payload['email'])->firstOrFail();
        $this->assertSame('buyer', $user->role);
        $this->assertAuthenticatedAs($user);
        $this->get('/akun.html')->assertOk();
        $this->get('/admin/index.html')->assertForbidden();
        $this->putJson('/pasarin/account', ['name' => 'Rina Dua', 'email' => $user->email])->assertOk();
        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Rina Dua']);
        $this->postJson('/pasarin/logout')->assertOk()->assertJsonPath('state.currentId', null);
        $this->assertGuest();
        $this->postJson('/pasarin/login', ['login' => 'RINA.QA', 'password' => $payload['password']])
            ->assertOk()->assertJsonPath('state.currentId', $user->public_id);
    }

    public function test_changing_email_requires_the_current_password(): void
    {
        $this->postJson('/pasarin/register', ['name' => 'Sari', 'username' => 'cek.email', 'email' => 'cek.email@example.test', 'password' => 'Rahasia123'])->assertOk();
        $change = ['name' => 'Sari', 'email' => 'baru@example.test'];
        $this->putJson('/pasarin/account', $change)->assertUnprocessable();
        $this->putJson('/pasarin/account', $change + ['currentPassword' => 'salah-sekali'])->assertUnprocessable();
        $this->putJson('/pasarin/account', $change + ['currentPassword' => 'Rahasia123'])->assertOk();
        $this->assertDatabaseHas('users', ['email' => 'baru@example.test']);
    }

    public function test_owner_identity_and_media_are_private(): void
    {
        $buyer = $this->user('u-buyer');
        $this->actingAs($buyer)->postJson('/pasarin/identity', ['name' => 'Raka'])->assertUnprocessable();
        $this->postJson('/pasarin/identity', [
            'name' => 'Raka', 'ktp' => ['name' => 'contoh.png', 'data' => self::PNG, 'type' => 'image/png'],
        ])->assertOk()->assertJsonFragment(['id' => $buyer->public_id, 'role' => 'owner']);
        $url = '/media/identity/u-buyer/ktp';
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->actingAs($this->user('u-aren'))->get($url)->assertForbidden();
        $this->getJson('/pasarin/state')->assertJsonMissing(['data' => $url]);
        $this->actingAs($this->user('u-admin'))->get($url)->assertOk();
        $this->putJson('/pasarin/admin/verifications/u-buyer', ['status' => 'verified', 'reason' => 'Identitas telah diperiksa.'])
            ->assertOk();
        $this->assertDatabaseHas('owner_verifications', ['user_id' => $buyer->id, 'status' => 'verified']);
    }

    public function test_owner_can_create_and_manage_products_across_multiple_stores(): void
    {
        $this->actingAs($this->user('u-sari'));
        $store = $this->postJson('/pasarin/stores', [
            'name' => 'Toko QA PASARIN', 'categoryId' => 'c-food', 'description' => 'Contoh toko baru.',
            'address' => 'Jalan Contoh 1', 'city' => 'Bandung', 'phone' => '081234567890',
        ])->assertOk()->json('result');
        $this->assertNotEmpty($store);
        $payload = [
            'storeId' => $store, 'categoryId' => 'c-food', 'name' => 'Produk QA PASARIN',
            'description' => 'Produk contoh untuk pengujian.', 'price' => 22000,
            'active' => false, 'images' => [self::PNG],
        ];
        $id = $this->postJson('/pasarin/products', $payload)->assertOk()->json('result');
        $product = Product::where('public_id', $id)->firstOrFail();
        $photo = $product->images()->firstOrFail();
        $media = '/media/product/'.$id.'/'.$photo->id;
        $this->get($media)->assertOk();
        $this->actingAs($this->user('u-buyer'))->get($media)->assertNotFound();
        $this->getJson('/pasarin/state')->assertJsonMissing(['id' => $id]);
        $this->putJson('/pasarin/products/'.$id, $payload)->assertForbidden();
        $this->actingAs($this->user('u-sari'))->putJson('/pasarin/products/'.$id, array_merge($payload, [
            'active' => true, 'images' => [$media],
        ]))->assertOk();
        $this->actingAs($this->user('u-buyer'))->get($media)->assertOk();
        $this->actingAs($this->user('u-sari'))->deleteJson('/pasarin/products/'.$id)->assertOk();
        $this->assertDatabaseMissing('products', ['public_id' => $id]);
        Storage::disk('local')->assertMissing($photo->path);
    }

    public function test_reviews_and_reports_follow_visibility_and_moderation(): void
    {
        $this->actingAs($this->user('u-buyer'));
        $review = ['type' => 'product', 'id' => 'p-001', 'rating' => 5, 'comment' => 'Kualitas produk sangat baik.'];
        $this->postJson('/pasarin/reviews', $review)->assertOk();
        $this->postJson('/pasarin/reviews', array_merge($review, ['rating' => 4]))->assertOk();
        $this->assertSame(1, DB::table('reviews')->where('user_id', $this->user('u-buyer')->id)->count());
        $report = ['type' => 'product', 'id' => 'p-004', 'reason' => 'Informasi tidak sesuai', 'description' => 'Tolong periksa detail produk.'];
        $this->postJson('/pasarin/reports', $report)->assertOk();
        $this->postJson('/pasarin/reports', $report)->assertUnprocessable();
        $id = DB::table('reports')->where('target_public_id', 'p-004')->value('public_id');
        $this->actingAs($this->user('u-admin'))->putJson('/pasarin/admin/reports/'.$id, [
            'decision' => 'hidden', 'reason' => 'Produk sedang diperiksa.',
        ])->assertOk();
        $this->actingAs($this->user('u-buyer'))->getJson('/pasarin/state')->assertJsonMissing(['id' => 'p-004']);
        $this->actingAs($this->user('u-sari'))->postJson('/pasarin/reviews', $review)->assertForbidden();
        $this->assertDatabaseHas('audit_logs', ['target_public_id' => 'p-004', 'action' => 'Moderasi hidden']);
    }

    public function test_blocking_an_owner_hides_all_their_stores(): void
    {
        $this->actingAs($this->user('u-admin'))->putJson('/pasarin/admin/owners/u-sari', [
            'blocked' => true, 'reason' => 'Pembatasan selama pemeriksaan.',
        ])->assertOk();
        $this->actingAs($this->user('u-buyer'))->getJson('/pasarin/state')
            ->assertJsonMissing(['id' => 's-cafe'])->assertJsonMissing(['id' => 's-roastery']);
        $this->actingAs($this->user('u-sari'))->get('/umkm/dashboard.html')->assertRedirect('/status-akun.html');
        $this->putJson('/pasarin/stores/s-cafe', [])->assertForbidden();
    }

    public function test_password_recovery_uses_a_server_generated_single_use_token(): void
    {
        Notification::fake();
        $user = $this->user('u-buyer');
        $this->postJson('/pasarin/recovery', ['email' => $user->email])->assertOk()->assertJsonPath('result', null);
        $notice = Notification::sent($user, ResetPassword::class)->sole();
        $query = http_build_query(['token' => $notice->token, 'email' => $user->email]);
        $this->get('/reset-sandi.html?'.$query)->assertOk()->assertSee('data-reset-valid="yes"', false);
        $values = ['token' => $notice->token, 'email' => $user->email, 'password' => 'KataSandiBaru125'];
        $this->postJson('/pasarin/reset-password', $values)->assertOk();
        $this->postJson('/pasarin/reset-password', $values)->assertUnprocessable();
    }

    public function test_chat_history_is_scoped_to_the_account(): void
    {
        $this->actingAs($this->user('u-buyer'))->postJson('/pasarin/chat', ['thread' => 'help', 'text' => 'Apa itu KTP?'])
            ->assertOk()->assertJsonCount(2, 'state.chats');
        $this->actingAs($this->user('u-sari'))->getJson('/pasarin/state')->assertJsonCount(0, 'state.chats');
    }
}
