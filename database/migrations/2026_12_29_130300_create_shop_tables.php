<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('brands', function (Blueprint $table) {
            $table->json('shipping_options')->nullable();
        });

        Schema::create('product_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug', 120);
            $table->timestamps();
            $table->unique(['brand_id', 'slug']);
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('product_categories')->nullOnDelete();
            $table->string('name');
            $table->string('slug', 120);
            $table->string('sku', 64);
            $table->text('description')->nullable();
            $table->unsignedInteger('price_cents');
            $table->unsignedInteger('stock')->default(1);
            $table->string('seo_title')->nullable();
            $table->string('seo_description', 320)->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamps();
            $table->unique(['brand_id', 'slug']);
            $table->unique(['brand_id', 'sku']);
        });

        Schema::create('product_image', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_media_id')->constrained('brand_media')->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->primary(['product_id', 'brand_media_id']);
        });

        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 32);
            $table->string('label');
            $table->text('instructions')->nullable();
            $table->text('credentials')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->uuid('token')->unique();
            $table->foreignId('brand_id')->constrained()->restrictOnDelete();
            $table->foreignId('contact_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('payment_method_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 32);
            $table->string('name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('shipping_name')->nullable();
            $table->text('address')->nullable();
            $table->text('note')->nullable();
            $table->char('currency', 3);
            $table->unsignedInteger('shipping_cents')->default(0);
            $table->unsignedInteger('total_cents');
            $table->string('tracking')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->index(['brand_id', 'status']);
        });

        // Names and prices are copied, so later product changes do not alter orders.
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('sku', 64);
            $table->unsignedInteger('price_cents');
            $table->unsignedInteger('quantity');
        });

        Schema::create('order_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 32);
            $table->string('note', 500)->nullable();
            $table->timestamp('created_at');
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_method_id')->nullable()->constrained()->nullOnDelete();
            $table->string('provider', 32);
            $table->string('status', 32);
            $table->unsignedInteger('amount_cents');
            $table->char('currency', 3);
            $table->string('reference')->nullable()->index();
            $table->string('capture_reference')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['payments', 'order_events', 'order_items', 'orders', 'payment_methods', 'product_image', 'products', 'product_categories'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('brands', fn (Blueprint $table) => $table->dropColumn('shipping_options'));
    }
};
