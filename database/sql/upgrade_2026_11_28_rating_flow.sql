-- Apollo Review upgrade: rating-based questions + feedback rating filter.
-- Use this ONLY if you cannot run `php artisan migrate` (e.g. cPanel without terminal).
-- Run once in phpMyAdmin on the apollo_review database.

ALTER TABLE `questions` ADD COLUMN `show_for` json NULL AFTER `is_active`;

ALTER TABLE `feedback_sessions`
  ADD COLUMN `overall_rating` tinyint unsigned NULL AFTER `sentiment`,
  ADD COLUMN `overall_rating_max` tinyint unsigned NULL AFTER `overall_rating`,
  ADD COLUMN `rating_bucket` varchar(10) NULL AFTER `overall_rating_max`,
  ADD KEY `feedback_sessions_rating_bucket_index` (`rating_bucket`);

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_11_28_000001_add_rating_flow_columns', COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`;

-- Fill the rating for feedback already received (first star/emoji question of each questionnaire).
UPDATE `feedback_sessions` fs
JOIN (
  SELECT q.questionnaire_version_id, MIN(q.sort_order) so FROM `questions` q
  WHERE q.type IN ('star_rating','emoji_rating') AND q.is_active = 1 GROUP BY q.questionnaire_version_id
) d ON d.questionnaire_version_id = fs.questionnaire_version_id
JOIN `questions` dq ON dq.questionnaire_version_id = d.questionnaire_version_id AND dq.sort_order = d.so AND dq.type IN ('star_rating','emoji_rating')
JOIN `feedback_answers` fa ON fa.feedback_session_id = fs.id AND fa.question_id = dq.id
SET fs.overall_rating = CAST(JSON_UNQUOTE(fa.value) AS UNSIGNED),
    fs.overall_rating_max = IF(dq.type = 'emoji_rating', 5, GREATEST(3, dq.scale)),
    fs.rating_bucket = CASE
      WHEN (CAST(JSON_UNQUOTE(fa.value) AS UNSIGNED) - 1) / (IF(dq.type = 'emoji_rating', 5, GREATEST(3, dq.scale)) - 1) < 0.4 THEN 'poor'
      WHEN (CAST(JSON_UNQUOTE(fa.value) AS UNSIGNED) - 1) / (IF(dq.type = 'emoji_rating', 5, GREATEST(3, dq.scale)) - 1) <= 0.6 THEN 'average'
      ELSE 'good' END
WHERE fs.completed_at IS NOT NULL AND fs.overall_rating IS NULL;
