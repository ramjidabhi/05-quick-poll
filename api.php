<?php
header('Content-Type: application/json');

$host = getenv('DB_HOST') ?: 'mysql';
$db   = getenv('DB_NAME') ?: 'polldb';
$user = getenv('DB_USER') ?: 'polluser';
$pass = getenv('DB_PASS') ?: 'pollpass';
$port = getenv('DB_PORT') ?: '3306';

$dsn = "mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]);
    exit;
}

$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($action === 'list') {
        $stmt = $pdo->query("SELECT * FROM polls ORDER BY id DESC");
        $polls = $stmt->fetchAll();

        foreach ($polls as &$poll) {
            $optStmt = $pdo->prepare("SELECT id, option_text, votes FROM options WHERE poll_id = ?");
            $optStmt->execute([$poll['id']]);
            $poll['options'] = $optStmt->fetchAll();

            $totalVotes = 0;
            foreach ($poll['options'] as $o) {
                $totalVotes += (int)$o['votes'];
            }
            $poll['total_votes'] = $totalVotes;
        }

        echo json_encode($polls);
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);

    if ($action === 'create') {
        $question = trim($input['question'] ?? '');
        $options = $input['options'] ?? [];

        if (empty($question) || count($options) < 2) {
            http_response_code(400);
            echo json_encode(['error' => 'Question and at least 2 options are required']);
            exit;
        }

        $pdo->beginTransaction();
        $stmt = $pdo->prepare("INSERT INTO polls (question) VALUES (?)");
        $stmt->execute([$question]);
        $pollId = $pdo->lastInsertId();

        $optStmt = $pdo->prepare("INSERT INTO options (poll_id, option_text, votes) VALUES (?, ?, 0)");
        foreach ($options as $opt) {
            $text = trim($opt);
            if (!empty($text)) {
                $optStmt->execute([$pollId, $text]);
            }
        }
        $pdo->commit();

        echo json_encode(['success' => true, 'poll_id' => $pollId]);
        exit;
    }

    if ($action === 'vote') {
        $optionId = (int)($input['option_id'] ?? 0);
        if ($optionId <= 0) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid option']);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE options SET votes = votes + 1 WHERE id = ?");
        $stmt->execute([$optionId]);

        echo json_encode(['success' => true]);
        exit;
    }
}

echo json_encode(['status' => 'Quick Poll API active']);
