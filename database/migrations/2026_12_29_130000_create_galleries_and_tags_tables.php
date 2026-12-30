<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media_assets', function (Blueprint $table) {
            // Readable part of the public file names. Null for assets stored before it existed.
            $table->string('file_slug', 80)->nullable();
        });

        Schema::table('brand_media', function (Blueprint $table) {
            $table->string('slug', 120)->nullable();
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->string('alt_text', 500)->nullable();
            $table->boolean('in_gallery')->default(true);
        });

        DB::statement("UPDATE brand_media SET slug = 'photo-' || id");

        Schema::table('brand_media', function (Blueprint $table) {
            $table->string('slug', 120)->nullable(false)->change();
            $table->unique(['brand_id', 'slug']);
        });

        Schema::create('galleries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cover_id')->nullable()->constrained('brand_media')->nullOnDelete();
            $table->string('title');
            $table->string('slug', 120);
            $table->text('description')->nullable();
            $table->string('seo_title')->nullable();
            $table->string('seo_description', 320)->nullable();
            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->unique(['brand_id', 'slug']);
        });

        // Galleries are virtual folders: an image can be in several of them.
        Schema::create('gallery_image', function (Blueprint $table) {
            $table->foreignId('gallery_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_media_id')->constrained('brand_media')->cascadeOnDelete();
            $table->primary(['gallery_id', 'brand_media_id']);
        });

        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('slug', 80);
            // Default tags are put on every new image and can be changed there.
            $table->boolean('is_default')->default(false);
            $table->timestamps();
            $table->unique(['brand_id', 'slug']);
        });

        Schema::create('taggables', function (Blueprint $table) {
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->morphs('taggable');
            $table->primary(['tag_id', 'taggable_type', 'taggable_id']);
        });
    }

    public function down(): void
    {
        foreach (['taggables', 'tags', 'gallery_image', 'galleries'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('brand_media', function (Blueprint $table) {
            $table->dropUnique(['brand_id', 'slug']);
            $table->dropColumn(['slug', 'title', 'description', 'alt_text', 'in_gallery']);
        });
        Schema::table('media_assets', function (Blueprint $table) {
            $table->dropColumn('file_slug');
        });
    }
};
