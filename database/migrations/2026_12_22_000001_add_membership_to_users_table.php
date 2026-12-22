<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false);
            $table->timestamp('vip_until')->nullable()->index();
            $table->timestamp('marketing_consent_at')->nullable();
        });

        // There was no public sign-up before this, so every existing account is an admin.
        DB::table('users')->update(['is_admin' => true]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['vip_until']);
            $table->dropColumn(['is_admin', 'vip_until', 'marketing_consent_at']);
        });
    }
};
