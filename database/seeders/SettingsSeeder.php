<?php

namespace Database\Seeders;

use App\Admin\SettingsSchema;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        foreach (SettingsSchema::flat() as $key => $d) {
            Setting::firstOrCreate(['key' => $key], ['group' => $d['group'], 'value' => $d['default'], 'type' => $d['type'], 'label' => $d['label'], 'is_restricted' => $d['restricted']]);
        }
        $ai = [
            'ai.model' => 'gpt-4.1-mini', 'ai.timeout_seconds' => 20, 'ai.retry_limit' => 1, 'ai.max_output_tokens' => 800,
            'ai.max_comment_chars' => 600, 'ai.review_length' => 'medium', 'ai.regenerations_per_session' => 2,
            'ai.question_generations_per_month' => 10, 'ai.monthly_budget_inr' => '0', 'ai.daily_alert_inr' => '0', 'ai.monthly_alert_inr' => '0',
            'abuse.max_sessions_per_ip_per_hour' => 60, 'questionnaire.min_questions' => 3, 'questionnaire.max_questions' => 8,
            'questionnaire.default_questions' => 5, 'questionnaire.max_text_chars' => 500,
        ];
        foreach ($ai as $k => $v) {
            Setting::firstOrCreate(['key' => $k], ['group' => 'AI', 'value' => $v, 'type' => is_int($v) ? 'int' : 'string', 'label' => $k]);
        }
    }
}
