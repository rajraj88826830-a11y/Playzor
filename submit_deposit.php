<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
require_once 'common/config.php';
require_once 'lang/' . ($_SESSION['language'] ?? 'en') . '.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
    $transaction_id_upi = trim($_POST['transaction_id']);

    if ($amount > 0 && !empty($transaction_id_upi)) {
        try {
            $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->beginTransaction();

            // 1. Transaction record banayein (Pending status ke saath)
            $stmt = $pdo->prepare("INSERT INTO transactions (user_id, amount, type, status, description) VALUES (?, ?, 'credit', 'Pending', 'Deposit Request')");
            $stmt->execute([$user_id, $amount]);
            $transaction_id_db = $pdo->lastInsertId(); // Nayi transaction ka ID prapt karein

            // 2. Deposit request banayein aur transaction ID link karein
            $stmt = $pdo->prepare("INSERT INTO deposits (user_id, amount, transaction_id, transaction_id_upi, status) VALUES (?, ?, ?, ?, 'Pending')");
            $stmt->execute([$user_id, $amount, $transaction_id_db, $transaction_id_upi]);

            $pdo->commit();
            $_SESSION['message'] = ['type' => 'success', 'text' => $lang['deposit_submitted']];
        } catch (PDOException $e) {
            $pdo->rollBack();
            $_SESSION['message'] = ['type' => 'error', 'text' => $lang['error_generic'] . $e->getMessage()];
        }
    } else {
        $_SESSION['message'] = ['type' => 'error', 'text' => 'Invalid amount or transaction ID.'];
    }
}
header('Location: wallet.php');
exit();