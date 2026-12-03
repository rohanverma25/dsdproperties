<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Repeat-visit tracking for the /users visitor log.
 *
 * user_locations stays one row per IP (the ipinfo cache): it gains a visit
 * counter and the time the current visit started. Every visit (first and
 * returning, 4 h+ apart) also gets a row in user_visits with its landing page,
 * so a visitor who lands on IT City today and Wellness City tomorrow shows both.
 *
 * Guarded so it can be re-run safely (see local-db-no-primary-keys memory).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('user_locations', 'visit_count')) {
            Schema::table('user_locations', function (Blueprint $table) {
                $table->unsignedInteger('visit_count')->default(1)->after('page');
                $table->timestamp('last_visit_at')->nullable()->after('visit_count');
            });
        }

        if (!Schema::hasTable('user_visits')) {
            Schema::create('user_visits', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_location_id')->index();
                $table->string('ip', 64);
                $table->string('country', 8)->nullable();
                $table->string('city', 255)->nullable();
                $table->string('page', 2000)->nullable();
                $table->unsignedInteger('visit_no')->default(1);
                $table->timestamp('created_at')->nullable()->index();
                $table->index(['country', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_visits');

        if (Schema::hasColumn('user_locations', 'visit_count')) {
            Schema::table('user_locations', function (Blueprint $table) {
                $table->dropColumn(['visit_count', 'last_visit_at']);
            });
        }
    }
};
