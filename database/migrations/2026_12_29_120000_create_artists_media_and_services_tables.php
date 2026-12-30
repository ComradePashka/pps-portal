<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('brands', function (Blueprint $table) {
            $table->json('links')->nullable();
        });

        Schema::create('brand_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invited_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('email');
            $table->string('role', 32);
            $table->char('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();
        });

        // Profiles outlive their user, so published credits stay intact.
        Schema::create('artist_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('bio')->nullable();
            $table->timestamps();
        });

        Schema::create('media_assets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('managed_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('managed_by_organization_id')->nullable()->constrained('organizations')->restrictOnDelete();
            $table->foreignId('uploaded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('disk', 32);
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type', 64);
            $table->unsignedBigInteger('size');
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            $table->char('sha256', 64)->index();
            $table->string('alt_text', 500);
            $table->timestamps();
        });

        DB::statement('ALTER TABLE media_assets ADD CONSTRAINT media_assets_one_manager CHECK (num_nonnulls(managed_by_user_id, managed_by_organization_id) = 1)');

        Schema::create('media_credits', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('media_asset_id')->constrained()->cascadeOnDelete();
            $table->foreignId('artist_profile_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('role', 64);
            $table->timestamps();
        });

        // One row per use of an asset by a Brand. Removal is recorded, not deleted.
        Schema::create('brand_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('media_asset_id')->constrained()->restrictOnDelete();
            $table->foreignId('published_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at');
            $table->foreignId('removed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('removed_at')->nullable();
            $table->timestamps();

            $table->unique(['brand_id', 'media_asset_id']);
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->unique(['brand_id', 'name']);
        });
    }

    public function down(): void
    {
        foreach (['services', 'brand_media', 'media_credits', 'media_assets', 'artist_profiles', 'brand_invitations'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('brands', function (Blueprint $table) {
            $table->dropColumn('links');
        });
    }
};
