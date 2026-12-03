<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Browser-cookie visitor tracking (replaces the IP-based return count of 000001).
 *
 * visitors          — one row per browser (random id in the dsd_vid cookie)
 * user_visits       — one row per visit (4 h+ gap), now tied to a visitor, with referrer
 * visitor_pageviews — every page viewed inside a visit
 * form_submissions / property_inquiries get visitor_id, so a lead shows its journey.
 *
 * user_locations stays the IP → location cache (ipinfo only for unseen IPs).
 * Guarded so it can be re-run safely.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('visitors')) {
            Schema::create('visitors', function (Blueprint $table) {
                $table->id();
                $table->char('vid', 32)->unique();
                $table->unsignedInteger('visit_count')->default(1);
                $table->timestamp('first_seen_at')->nullable();
                $table->timestamp('last_visit_at')->nullable()->index();
                $table->string('first_page', 2000)->nullable();
                $table->string('last_ip', 64)->nullable();
                $table->char('ua_hash', 8)->nullable();
                $table->string('country', 8)->nullable();
                $table->string('city', 255)->nullable();
                $table->string('device', 10)->nullable();
                $table->timestamps();
                $table->index(['last_ip', 'ua_hash']);
                $table->index(['country', 'visit_count']);
            });
        }

        if (!Schema::hasColumn('user_visits', 'visitor_id')) {
            DB::statement('ALTER TABLE user_visits MODIFY user_location_id BIGINT UNSIGNED NULL');
            Schema::table('user_visits', function (Blueprint $table) {
                $table->unsignedBigInteger('visitor_id')->nullable()->after('id')->index();
                $table->string('referrer', 500)->nullable()->after('page');
            });
        }

        if (!Schema::hasTable('visitor_pageviews')) {
            Schema::create('visitor_pageviews', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('visitor_id');
                $table->unsignedBigInteger('user_visit_id')->index();
                $table->string('path', 1000);
                $table->timestamp('created_at')->nullable()->index();
                $table->index(['visitor_id', 'created_at']);
            });
        }

        foreach (['form_submissions', 'property_inquiries'] as $t) {
            if (!Schema::hasColumn($t, 'visitor_id')) {
                Schema::table($t, function (Blueprint $table) {
                    $table->unsignedBigInteger('visitor_id')->nullable()->index();
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['form_submissions', 'property_inquiries'] as $t) {
            if (Schema::hasColumn($t, 'visitor_id')) {
                Schema::table($t, fn (Blueprint $table) => $table->dropColumn('visitor_id'));
            }
        }
        Schema::dropIfExists('visitor_pageviews');
        if (Schema::hasColumn('user_visits', 'visitor_id')) {
            Schema::table('user_visits', fn (Blueprint $table) => $table->dropColumn(['visitor_id', 'referrer']));
        }
        Schema::dropIfExists('visitors');
    }
};
