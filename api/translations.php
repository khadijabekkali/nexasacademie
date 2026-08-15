<?php
/**
 * Nexas Académie — generic multilingual-content admin API.
 *
 * One endpoint for every translatable entity (course/module/lesson/
 * quiz/quiz_question/quiz_option/announcement) instead of duplicating
 * near-identical CRUD seven times — the whitelist in
 * includes/i18n_content.php is the single source of truth for which
 * tables/columns exist, so nothing here ever builds SQL from a
 * client-supplied table or column name.
 *
 * GET  action=list  entity=..  entity_id=..            -> existing translations + per-language status
 * POST action=save  entity=..  entity_id=..  language_code=..  <whitelisted fields for that entity>
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/i18n_content.php';

header('Content-Type: application/json; charset=utf-8');
require_admin_api();

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

/** Validates entity/entity_id, returning the entity config + base row, or null. */
function load_entity(PDO $pdo, string $entity, int $entityId): ?array
{
    if (!isset(TRANSLATABLE_ENTITIES[$entity]) || !$entityId) {
        return null;
    }
    $cfg = TRANSLATABLE_ENTITIES[$entity];
    $stmt = $pdo->prepare("SELECT * FROM {$cfg['base_table']} WHERE id = ?");
    $stmt->execute([$entityId]);
    $base = $stmt->fetch();
    return $base ? ['config' => $cfg, 'base' => $base] : null;
}

try {
    if ($method === 'GET') {
        $action = $_GET['action'] ?? 'list';
        $entity = $_GET['entity'] ?? '';
        $entityId = (int) ($_GET['entity_id'] ?? 0);

        if ($action === 'list') {
            $loaded = load_entity($pdo, $entity, $entityId);
            if (!$loaded) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'Entité ou identifiant invalide.']);
                exit;
            }
            $translations = get_translations($entity, $entityId);
            echo json_encode([
                'ok' => true,
                'entity' => $entity,
                'fields' => $loaded['config']['fields'],
                'translations' => $translations,
                'status' => translation_status($entity, $translations, $loaded['base']),
            ]);
            exit;
        }

        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Requête invalide.']);
        exit;
    }

    if ($method === 'POST') {
        require_csrf();
        $action = $_POST['action'] ?? '';

        if ($action === 'save') {
            $entity = $_POST['entity'] ?? '';
            $entityId = (int) ($_POST['entity_id'] ?? 0);
            $lang = $_POST['language_code'] ?? '';

            $loaded = load_entity($pdo, $entity, $entityId);
            if (!$loaded || !in_array($lang, SUPPORTED_LANGUAGES, true)) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'Entité, identifiant ou langue invalide.']);
                exit;
            }
            $cfg = $loaded['config'];

            // Only ever read the exact whitelisted columns for this
            // entity type — never a client-supplied field name.
            $values = [];
            $hasContent = false;
            foreach ($cfg['fields'] as $field) {
                $v = trim((string) ($_POST[$field] ?? ''));
                $values[$field] = $v !== '' ? $v : null;
                if ($v !== '') {
                    $hasContent = true;
                }
            }

            if (!$hasContent) {
                // Nothing to save — remove any existing row for this
                // language instead of storing an all-empty overlay.
                $pdo->prepare("DELETE FROM {$cfg['table']} WHERE {$cfg['fk']} = ? AND language_code = ?")
                    ->execute([$entityId, $lang]);
                echo json_encode(['ok' => true, 'cleared' => true]);
                exit;
            }

            $columns = array_keys($values);
            $placeholders = implode(',', array_fill(0, count($columns), '?'));
            $updateClause = implode(',', array_map(fn($c) => "{$c} = VALUES({$c})", $columns));
            $sql = "INSERT INTO {$cfg['table']} ({$cfg['fk']}, language_code, " . implode(',', $columns) . ")
                    VALUES (?, ?, {$placeholders})
                    ON DUPLICATE KEY UPDATE {$updateClause}";
            $pdo->prepare($sql)->execute(array_merge([$entityId, $lang], array_values($values)));

            echo json_encode(['ok' => true]);
            exit;
        }

        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Requête invalide.']);
        exit;
    }

    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Méthode non autorisée.']);
} catch (PDOException $e) {
    api_error_response($e, 'api/translations.php');
}
