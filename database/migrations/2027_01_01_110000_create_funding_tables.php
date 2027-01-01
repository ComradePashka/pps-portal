<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_methods', function (Blueprint $table) {
            $table->string('network')->nullable();
            $table->string('account')->nullable();
            $table->string('qr_path')->nullable();
        });

        Schema::create('funding_goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cover_id')->nullable()->constrained('brand_media')->nullOnDelete();
            $table->string('title');
            $table->string('slug', 120);
            $table->string('summary', 500)->nullable();
            $table->text('body')->nullable();
            $table->unsignedInteger('target_cents');
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_published')->default(false);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['brand_id', 'slug']);
        });

        Schema::create('donations', function (Blueprint $table) {
            $table->id();
            $table->uuid('token')->unique();
            $table->foreignId('brand_id')->constrained()->restrictOnDelete();
            $table->foreignId('funding_goal_id')->constrained()->restrictOnDelete();
            $table->foreignId('contact_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('payment_method_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('email');
            $table->string('message', 1000)->nullable();
            // The supporter's choice, and the owner's moderation.
            $table->boolean('is_public')->default(false);
            $table->boolean('is_hidden')->default(false);
            $table->timestamps();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('order_id')->nullable()->change();
            $table->foreignId('donation_id')->nullable()->constrained()->cascadeOnDelete();
            $table->timestamp('paid_at')->nullable();
        });
        DB::statement('ALTER TABLE payments ADD CONSTRAINT payments_one_purpose CHECK (num_nonnulls(order_id, donation_id) = 1)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE payments DROP CONSTRAINT payments_one_purpose');
        DB::table('payments')->whereNull('order_id')->delete();
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('donation_id');
            $table->dropColumn('paid_at');
            $table->foreignId('order_id')->nullable(false)->change();
        });
        Schema::dropIfExists('donations');
        Schema::dropIfExists('funding_goals');
        Schema::table('payment_methods', fn (Blueprint $table) => $table->dropColumn(['network', 'account', 'qr_path']));
    }
};
