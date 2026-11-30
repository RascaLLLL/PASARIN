<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('public_id', 40)->unique();
            $table->string('name', 120);
            $table->string('username', 40)->unique();
            $table->string('email', 254)->unique();
            $table->string('password');
            $table->enum('role', ['buyer', 'owner', 'admin'])->default('buyer')->index();
            $table->boolean('blocked')->default(false);
            $table->string('block_reason', 1000)->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table): void {
            $table->string('email', 254)->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        Schema::create('owner_verifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->enum('status', ['pending', 'verified', 'rejected'])->index();
            $table->string('reason', 1000)->nullable();
            $table->json('ktp');
            $table->json('nib')->nullable();
            $table->timestamp('submitted_at');
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->string('public_id', 40)->unique();
            $table->string('name', 80)->unique();
            $table->string('description', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('stores', function (Blueprint $table): void {
            $table->id();
            $table->string('public_id', 40)->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('name', 100);
            $table->text('description');
            $table->string('address', 255);
            $table->string('city', 100);
            $table->string('phone', 16);
            $table->string('logo')->nullable();
            $table->string('banner')->nullable();
            $table->boolean('active')->default(true);
            $table->boolean('moderation_hidden')->default(false);
            $table->string('admin_reason', 1000)->nullable();
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->string('public_id', 40)->unique();
            $table->foreignId('store_id')->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->text('description');
            $table->unsignedBigInteger('price');
            $table->string('type', 100)->nullable();
            $table->string('city', 100)->nullable();
            $table->boolean('active')->default(true);
            $table->boolean('moderation_hidden')->default(false);
            $table->string('admin_reason', 1000)->nullable();
            $table->index(['active', 'moderation_hidden']);
            $table->timestamps();
        });

        Schema::create('product_images', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedTinyInteger('position');
            $table->unique(['product_id', 'position']);
            $table->timestamps();
        });

        Schema::create('reviews', function (Blueprint $table): void {
            $table->id();
            $table->string('public_id', 40)->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('store_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment');
            $table->boolean('hidden')->default(false);
            $table->unique(['user_id', 'store_id']);
            $table->unique(['user_id', 'product_id']);
            $table->timestamps();
        });

        Schema::create('reports', function (Blueprint $table): void {
            $table->id();
            $table->string('public_id', 40)->unique();
            $table->foreignId('reporter_id')->constrained('users')->restrictOnDelete();
            $table->enum('target_type', ['store', 'product', 'review']);
            $table->string('target_public_id', 40);
            $table->string('open_key', 50)->nullable();
            $table->enum('status', ['open', 'kept', 'hidden'])->default('open')->index();
            $table->string('reason', 120);
            $table->text('description');
            $table->string('decision_reason', 1000)->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unique(['reporter_id', 'open_key']);
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 120);
            $table->string('target_public_id', 40);
            $table->string('reason', 1000)->nullable();
            $table->timestamps();
        });

        Schema::create('chat_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('guest_key', 64)->nullable()->index();
            $table->string('thread', 40);
            $table->enum('sender', ['user', 'bot']);
            $table->string('text', 1000);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach ([
            'chat_messages', 'audit_logs', 'reports', 'reviews', 'product_images', 'products',
            'stores', 'categories', 'owner_verifications', 'sessions', 'password_reset_tokens', 'users',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
