<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? '';
if ($method !== 'GET' && $method !== 'POST') {
    header('Allow: GET, POST');
    respond(405, ['success' => false, 'error' => 'Method not allowed']);
}

if (!class_exists('PDO') || !in_array('sqlite', PDO::getAvailableDrivers(), true)) {
    error_log('Stat.php requires the PDO_SQLite PHP extension.');
    respond(503, ['success' => false, 'error' => 'The stats service requires PDO_SQLite']);
}

$dataDirectory = __DIR__ . DIRECTORY_SEPARATOR . 'data';
if (!is_dir($dataDirectory) && !mkdir($dataDirectory, 0700, true) && !is_dir($dataDirectory)) {
    error_log('Stat.php could not create its data directory.');
    respond(500, ['success' => false, 'error' => 'The stats service could not initialize storage']);
}

try {
    $database = new PDO('sqlite:' . $dataDirectory . DIRECTORY_SEPARATOR . 'game_stats.sqlite');
    $database->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $database->exec('PRAGMA busy_timeout = 5000');
    $database->exec(
        'CREATE TABLE IF NOT EXISTS level_earnings (
            level INTEGER PRIMARY KEY,
            completions INTEGER NOT NULL DEFAULT 0,
            total_coins INTEGER NOT NULL DEFAULT 0
        )'
    );
} catch (PDOException $error) {
    error_log('Stat.php database initialization failed: ' . $error->getMessage());
    respond(500, ['success' => false, 'error' => 'The stats database could not be opened']);
}

if ($method === 'POST') {
    $requestBody = file_get_contents('php://input', false, null, 0, 4097);
    if ($requestBody === false || strlen($requestBody) > 4096) {
        respond(413, ['success' => false, 'error' => 'Request body is too large']);
    }

    try {
        $payload = json_decode($requestBody, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $error) {
        respond(400, ['success' => false, 'error' => 'Invalid JSON request']);
    }

    if (!is_array($payload)) {
        respond(400, ['success' => false, 'error' => 'Expected a JSON object']);
    }

    $level = $payload['level'] ?? null;
    $coinsEarned = $payload['coinsEarned'] ?? null;
    if (!is_int($level) || $level < 1 || $level > 1000000 ||
        !is_int($coinsEarned) || $coinsEarned < 0 || $coinsEarned > 1000000000000) {
        respond(400, ['success' => false, 'error' => 'Invalid level or coin total']);
    }

    try {
        $database->beginTransaction();
        $statement = $database->prepare(
            'INSERT INTO level_earnings (level, completions, total_coins)
             VALUES (:level, 1, :coins)
             ON CONFLICT(level) DO UPDATE SET
                completions = level_earnings.completions + 1,
                total_coins = level_earnings.total_coins + excluded.total_coins'
        );
        $statement->execute([':level' => $level, ':coins' => $coinsEarned]);
        $database->commit();
    } catch (PDOException $error) {
        if ($database->inTransaction()) {
            $database->rollBack();
        }
        error_log('Stat.php could not record level earnings: ' . $error->getMessage());
        respond(500, ['success' => false, 'error' => 'The level total could not be recorded']);
    }

    respond(200, ['success' => true]);
}

try {
    $rows = $database->query(
        'SELECT level, completions, total_coins
         FROM level_earnings
         ORDER BY level'
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $error) {
    error_log('Stat.php could not read level statistics: ' . $error->getMessage());
    respond(500, ['success' => false, 'error' => 'The level averages could not be read']);
}

$levels = [];
foreach ($rows as $row) {
    $completions = (int) $row['completions'];
    $totalCoins = (int) $row['total_coins'];
    $levels[] = [
        'level' => (int) $row['level'],
        'completions' => $completions,
        'totalCoins' => $totalCoins,
        'averageCoins' => round($totalCoins / $completions, 2),
    ];
}

respond(200, ['success' => true, 'levels' => $levels]);