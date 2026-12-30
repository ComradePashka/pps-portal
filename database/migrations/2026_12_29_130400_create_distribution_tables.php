<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('distribution_channels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->string('network', 32);
            $table->string('name');
            $table->text('credentials');
            // Preselected for everything the Brand shares, unless a section overrides it.
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        // Null means "use the level above": gallery or page, then section, then Brand.
        Schema::table('brands', fn (Blueprint $table) => $table->json('section_channels')->nullable());
        Schema::table('galleries', fn (Blueprint $table) => $table->json('channel_ids')->nullable());
        Schema::table('pages', fn (Blueprint $table) => $table->json('channel_ids')->nullable());

        Schema::create('distribution_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('channel_id')->nullable()->constrained('distribution_channels')->nullOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->nullableMorphs('shareable');
            $table->string('channel_name');
            $table->string('title');
            $table->text('text')->nullable();
            $table->string('status', 32);
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->string('error', 500)->nullable();
            $table->string('external_id')->nullable();
            $table->string('external_url', 500)->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('distribution_posts');
        Schema::table('pages', fn (Blueprint $table) => $table->dropColumn('channel_ids'));
        Schema::table('galleries', fn (Blueprint $table) => $table->dropColumn('channel_ids'));
        Schema::table('brands', fn (Blueprint $table) => $table->dropColumn('section_channels'));
        Schema::dropIfExists('distribution_channels');
    }
};
