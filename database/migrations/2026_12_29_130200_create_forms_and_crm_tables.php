<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('forms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('intro')->nullable();
            $table->string('submit_label', 60)->default('Send request');
            $table->string('success_message', 500)->nullable();
            $table->json('fields');
            $table->timestamps();
        });

        Schema::table('pages', function (Blueprint $table) {
            $table->foreignId('form_id')->nullable()->constrained()->nullOnDelete();
        });

        Schema::table('services', function (Blueprint $table) {
            $table->foreignId('form_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('cover_id')->nullable()->constrained('brand_media')->nullOnDelete();
            $table->string('slug', 120)->nullable();
            $table->text('body')->nullable();
            $table->string('price_note')->nullable();
            $table->string('contacts', 500)->nullable();
            $table->boolean('is_published')->default(true);
            $table->unique(['brand_id', 'slug']);
        });

        Schema::create('contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('phone_key')->nullable();
            $table->string('stage', 32);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['brand_id', 'email']);
            $table->index(['brand_id', 'phone_key']);
        });

        Schema::create('inquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $table->foreignId('form_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->string('subject');
            // Contact details and answers as sent, so later form changes do not alter them.
            $table->json('sender');
            $table->json('answers');
            $table->string('status', 32);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['brand_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inquiries');
        Schema::dropIfExists('contacts');
        Schema::table('services', function (Blueprint $table) {
            $table->dropConstrainedForeignId('form_id');
            $table->dropConstrainedForeignId('cover_id');
            $table->dropColumn(['slug', 'body', 'price_note', 'contacts', 'is_published']);
        });
        Schema::table('pages', fn (Blueprint $table) => $table->dropConstrainedForeignId('form_id'));
        Schema::dropIfExists('forms');
    }
};
