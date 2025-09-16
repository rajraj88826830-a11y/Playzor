<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Not authenticated']);
    exit();
}

require_once 'common/config.php';
$pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$user_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'fetch':
        $stmt = $pdo->prepare("SELECT message, sent_by FROM support_messages WHERE user_id = ? ORDER BY created_at ASC");
        $stmt->execute([$user_id]);
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($messages);
        break;

    case 'send':
        $message = trim($_POST['message'] ?? '');
        if (!empty($message)) {
            $stmt = $pdo->prepare("INSERT INTO support_messages (user_id, message, sent_by) VALUES (?, ?, 'user')");
            $stmt->execute([$user_id, $message]);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Message is empty']);
        }
        break;

    default:
        echo json_encode(['error' => 'Invalid action']);
        break;
}
?>