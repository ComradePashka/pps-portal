<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('brands', function (Blueprint $table) {
            $table->text('home_body')->nullable();
            $table->json('theme')->nullable();
            $table->text('custom_css')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('favicon_path')->nullable();
            $table->string('notify_email')->nullable();
        });

        Schema::table('artist_profiles', function (Blueprint $table) {
            $table->json('links')->nullable();
        });

        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('pages')->restrictOnDelete();
            // An artist who may edit this page's content, such as their personal page.
            $table->foreignId('editor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('cover_id')->nullable()->constrained('brand_media')->nullOnDelete();
            $table->string('title');
            $table->string('slug', 120);
            $table->string('summary', 500)->nullable();
            $table->text('body')->nullable();
            $table->string('seo_title')->nullable();
            $table->string('seo_description', 320)->nullable();
            $table->boolean('is_published')->default(false);
            $table->boolean('in_menu')->default(false);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->unique(['brand_id', 'parent_id', 'slug'])->nullsNotDistinct();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pages');
        Schema::table('artist_profiles', fn (Blueprint $table) => $table->dropColumn('links'));
        Schema::table('brands', fn (Blueprint $table) => $table->dropColumn(['home_body', 'theme', 'custom_css', 'logo_path', 'favicon_path', 'notify_email']));
    }
};
