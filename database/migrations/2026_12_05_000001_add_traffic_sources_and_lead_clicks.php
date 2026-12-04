<?php

use App\Support\TrafficSource;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Marketing attribution.
 *
 * user_visits gets the visit's source / medium / campaign / content / term
 * (from UTMs, ad click ids or the referrer — App\Support\TrafficSource) and
 * `tagged` (1 = from UTMs / click id). Existing visits (from 4 Dec 2026) are
 * filled from their stored landing URL and referrer.
 *
 * visitor_events: WhatsApp / phone / email clicks on the site, sent by
 * partials/lead-click-beacon, so they count as leads next to form submissions.
 *
 * Only adds nullable columns and a new table; guarded so it can be re-run.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('user_visits', 'source')) {
            Schema::table('user_visits', function (Blueprint $table) {
                $table->string('source', 100)->nullable()->after('referrer');
                $table->string('medium', 100)->nullable()->after('source');
                $table->string('campaign', 150)->nullable()->after('medium');
                $table->string('content', 150)->nullable()->after('campaign');
                $table->string('term', 150)->nullable()->after('content');
                $table->boolean('tagged')->default(false)->after('term');
                $table->index(['created_at', 'source']);
            });

            DB::table('user_visits')->whereNotNull('visitor_id')->orderBy('id')
                ->select('id', 'page', 'referrer')
                ->chunkById(1000, function ($rows) {
                    foreach ($rows as $r) {
                        parse_str((string) parse_url((string) $r->page, PHP_URL_QUERY), $q);
                        DB::table('user_visits')->where('id', $r->id)->update(TrafficSource::detect($q, $r->referrer));
                    }
                });
        }

        if (!Schema::hasTable('visitor_events')) {
            Schema::create('visitor_events', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('visitor_id')->index();
                $table->unsignedBigInteger('user_visit_id')->nullable()->index();
                $table->string('type', 20);              // whatsapp | phone | email
                $table->string('path', 500)->nullable(); // page the click happened on
                $table->string('target', 300)->nullable(); // number / address clicked (no message text)
                $table->string('label', 120)->nullable(); // button text
                $table->timestamp('created_at')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('visitor_events');
        if (Schema::hasColumn('user_visits', 'source')) {
            Schema::table('user_visits', function (Blueprint $table) {
                $table->dropIndex(['created_at', 'source']);
                $table->dropColumn(['source', 'medium', 'campaign', 'content', 'term', 'tagged']);
            });
        }
    }
};
