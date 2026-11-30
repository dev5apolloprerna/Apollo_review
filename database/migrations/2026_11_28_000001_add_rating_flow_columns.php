<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use App\Support\RatingFlow;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rating-based follow-up questions.
 * - questions.show_for: null = ask everyone; otherwise a list of rating groups (poor, average, good)
 *   decided by the customer's answer to the first star/emoji rating question.
 * - feedback_sessions.overall_rating / rating_bucket: stored so feedback can be filtered by rating.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $t) {
            $t->json('show_for')->nullable()->after('is_active');
        });
        Schema::table('feedback_sessions', function (Blueprint $t) {
            $t->unsignedTinyInteger('overall_rating')->nullable()->after('sentiment');
            $t->unsignedTinyInteger('overall_rating_max')->nullable()->after('overall_rating');
            $t->string('rating_bucket', 10)->nullable()->after('overall_rating_max')->index();
        });

        // Backfill the overall rating for feedback already received.
        $drivers = [];
        DB::table('feedback_sessions')->whereNotNull('completed_at')->whereNull('overall_rating')->orderBy('id')
            ->chunkById(500, function ($sessions) use (&$drivers) {
                foreach ($sessions as $s) {
                    $vid = $s->questionnaire_version_id;
                    $drivers[$vid] ??= DB::table('questions')->where('questionnaire_version_id', $vid)->where('is_active', true)
                        ->whereIn('type', ['star_rating', 'emoji_rating'])->orderBy('sort_order')->first() ?: false;
                    $d = $drivers[$vid];
                    if (! $d) {
                        continue;
                    }
                    $raw = DB::table('feedback_answers')->where('feedback_session_id', $s->id)->where('question_id', $d->id)->value('value');
                    $n = (int) json_decode((string) $raw, true);
                    $max = $d->type === 'emoji_rating' ? 5 : max(3, (int) ($d->scale ?: 5));
                    if ($n >= 1 && $n <= $max) {
                        DB::table('feedback_sessions')->where('id', $s->id)->update([
                            'overall_rating' => $n, 'overall_rating_max' => $max, 'rating_bucket' => RatingFlow::bucket($n, $max),
                        ]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('feedback_sessions', function (Blueprint $t) {
            $t->dropIndex(['rating_bucket']);
            $t->dropColumn(['overall_rating', 'overall_rating_max', 'rating_bucket']);
        });
        Schema::table('questions', function (Blueprint $t) {
            $t->dropColumn('show_for');
        });
    }
};
