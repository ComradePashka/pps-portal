<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->boolean('is_superadmin')->default(false));

        // Set only for a Brand's own applications, such as a game. Domains keep their client in brand_domains.
        Schema::table('oauth_clients', fn (Blueprint $table) => $table->foreignId('brand_id')->nullable()->constrained()->cascadeOnDelete());
    }

    public function down(): void
    {
        Schema::table('oauth_clients', fn (Blueprint $table) => $table->dropConstrainedForeignId('brand_id'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_superadmin'));
    }
};
