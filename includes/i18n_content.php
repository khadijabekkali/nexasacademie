<?php
/**
 * Nexas Académie — database-level multilingual content.
 *
 * The existing FR/EN/AR switcher (js/i18n.js/js/translations.js)
 * translates static UI strings only — this file is the separate layer
 * for database-sourced content (course/module/lesson/quiz/announcement
 * text). Base tables (courses.title, lessons.content, ...) remain the
 * single source of "default language" content; a *_translations table
 * row is only needed for a language an Admin has actually translated.
 *
 * Fallback chain for any field: requested language row -> English row
 * -> the base table's own column. This means a course with no
 * translations at all still renders correctly (from its base columns)
 * in every language — translation is additive, never required.
 */

const SUPPORTED_LANGUAGES = ['en', 'fr', 'ar'];
const RTL_LANGUAGES = ['ar'];

/**
 * Server-side whitelist of every translatable entity: which overlay
 * table, which foreign key column, which base table (for the
 * translation-status UI and to validate an entity id actually exists),
 * and which fields are translatable. Never accept a table/column name
 * from client input — always look it up here.
 */
const TRANSLATABLE_ENTITIES = [
    'course' => [
        'table' => 'course_translations', 'fk' => 'course_id', 'base_table' => 'courses',
        'fields' => ['title', 'short_description', 'full_description', 'objectives', 'requirements', 'learn_outcomes'],
    ],
    'module' => [
        'table' => 'module_translations', 'fk' => 'module_id', 'base_table' => 'modules',
        'fields' => ['title'],
    ],
    'lesson' => [
        'table' => 'lesson_translations', 'fk' => 'lesson_id', 'base_table' => 'lessons',
        'fields' => ['title', 'content'],
    ],
    'quiz' => [
        'table' => 'quiz_translations', 'fk' => 'quiz_id', 'base_table' => 'quizzes',
        'fields' => ['title', 'description'],
    ],
    'quiz_question' => [
        'table' => 'quiz_question_translations', 'fk' => 'question_id', 'base_table' => 'quiz_questions',
        'fields' => ['question_text'],
    ],
    'quiz_option' => [
        'table' => 'quiz_option_translations', 'fk' => 'option_id', 'base_table' => 'quiz_options',
        'fields' => ['option_text'],
    ],
    'announcement' => [
        'table' => 'announcement_translations', 'fk' => 'announcement_id', 'base_table' => 'announcements',
        'fields' => ['title', 'body'],
    ],
];

/**
 * The content language for the current request: the visitor's saved
 * choice (js/i18n.js mirrors it into this cookie whenever the FR/EN/AR
 * switcher is used), defaulting to French. Independent of session
 * login state on purpose, so anonymous catalog browsing is translated
 * too.
 */
function effective_content_language(): string
{
    $lang = $_COOKIE['nexas_lang'] ?? '';
    return in_array($lang, SUPPORTED_LANGUAGES, true) ? $lang : 'fr';
}

function is_rtl_language(string $lang): bool
{
    return in_array($lang, RTL_LANGUAGES, true);
}

/**
 * Fetches every existing translation row for one entity instance,
 * keyed by language_code. Empty array if none exist yet.
 */
function get_translations(string $entity, int $entityId): array
{
    if (!isset(TRANSLATABLE_ENTITIES[$entity]) || !$entityId) {
        return [];
    }
    $cfg = TRANSLATABLE_ENTITIES[$entity];
    $stmt = db()->prepare("SELECT * FROM {$cfg['table']} WHERE {$cfg['fk']} = ?");
    $stmt->execute([$entityId]);
    $rows = [];
    foreach ($stmt->fetchAll() as $row) {
        $rows[$row['language_code']] = $row;
    }
    return $rows;
}

/**
 * Resolves every translatable field for one entity, given its base
 * (default-language) row already fetched by the caller. Returns
 * [field => resolved_value, ...] — never null, always falls back to
 * the base column so callers can render unconditionally.
 */
function resolve_entity_fields(string $entity, array $translations, string $lang, array $baseRow): array
{
    $cfg = TRANSLATABLE_ENTITIES[$entity] ?? null;
    if (!$cfg) {
        return [];
    }
    $resolved = [];
    foreach ($cfg['fields'] as $field) {
        // requested language -> English -> base column (the platform's
        // implicit default-language content). French *is* the base
        // column's language, so it must fall straight to the base
        // column rather than through an English translation row.
        $value = $translations[$lang][$field] ?? '';
        if ($value === '' && $lang !== 'en' && $lang !== 'fr') {
            $value = $translations['en'][$field] ?? '';
        }
        if ($value === '') {
            $value = $baseRow[$field] ?? '';
        }
        $resolved[$field] = $value;
    }
    return $resolved;
}

/** Convenience: fetch + resolve in one call for a single entity. */
function translated_fields(string $entity, int $entityId, array $baseRow, ?string $lang = null): array
{
    $lang = $lang ?? effective_content_language();
    return resolve_entity_fields($entity, get_translations($entity, $entityId), $lang, $baseRow);
}

/**
 * Translation-status summary for the admin UI, e.g. ['en' => true,
 * 'fr' => true, 'ar' => false] — 'fr' counts as done if the base row
 * has content OR a translation row exists (base columns already *are*
 * the fr content for un-translated entities).
 */
function translation_status(string $entity, array $translations, array $baseRow): array
{
    $cfg = TRANSLATABLE_ENTITIES[$entity] ?? null;
    $status = [];
    foreach (SUPPORTED_LANGUAGES as $lang) {
        if ($lang === 'fr') {
            $hasBase = false;
            foreach (($cfg['fields'] ?? []) as $field) {
                if (!empty($baseRow[$field])) {
                    $hasBase = true;
                    break;
                }
            }
            $status['fr'] = $hasBase || !empty($translations['fr']);
        } else {
            $status[$lang] = !empty($translations[$lang]);
        }
    }
    return $status;
}
