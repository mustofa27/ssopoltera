<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // One-time cleanup of pre-existing plaintext OAuth tokens & auth codes.
        DB::table('sso_sessions')
            ->whereNotNull('access_token')
            ->orWhereNotNull('refresh_token')
            ->delete();

        DB::table('oauth_authorization_codes')->delete();

        Schema::table('sso_sessions', function (Blueprint $table) {
            $table->string('access_token_hash', 64)->nullable()->unique()->after('session_token');
            $table->string('refresh_token_hash', 64)->nullable()->unique()->after('access_token_hash');
            $table->string('token_preview', 32)->nullable()->after('refresh_token_hash');
            $table->json('scopes')->nullable()->after('token_preview');

            $table->index('expires_at');
            $table->index('last_activity');
        });

        Schema::table('sso_sessions', function (Blueprint $table) {
            $table->dropColumn(['access_token', 'refresh_token']);
        });

        Schema::table('oauth_authorization_codes', function (Blueprint $table) {
            $table->string('code_challenge', 128)->nullable()->after('scopes');
            $table->string('code_challenge_method', 10)->nullable()->after('code_challenge');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->index(['user_type', 'employee_type', 'is_active'], 'users_type_active_index');
            $table->index('microsoft_synced_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_type_active_index');
            $table->dropIndex(['microsoft_synced_at']);
        });

        Schema::table('oauth_authorization_codes', function (Blueprint $table) {
            $table->dropColumn(['code_challenge', 'code_challenge_method']);
        });

        Schema::table('sso_sessions', function (Blueprint $table) {
            $table->text('access_token')->nullable()->after('session_token');
            $table->text('refresh_token')->nullable()->after('access_token');
        });

        Schema::table('sso_sessions', function (Blueprint $table) {
            $table->dropUnique(['access_token_hash']);
            $table->dropUnique(['refresh_token_hash']);
            $table->dropIndex(['expires_at']);
            $table->dropIndex(['last_activity']);
            $table->dropColumn(['access_token_hash', 'refresh_token_hash', 'token_preview', 'scopes']);
        });
    }
};
