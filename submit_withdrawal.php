<?php
// ===== CODE START ===== (Yahan se copy karna shuru karein)
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
require_once 'common/config.php';
$pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
require_once 'lang/' . ($_SESSION['language'] ?? 'en') . '.php';

$redirect_url = 'wallet.php'; // Hamesha wallet page par wapas bhejein

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);

    // 1. Minimum withdrawal check
    if ($amount < 20) {
        $_SESSION['message'] = ['type' => 'error', 'text' => 'Minimum withdrawal amount is ₹20.'];
        header('Location: ' . $redirect_url);
        exit();
    }
    
    // 2. Daily withdrawal limit check
    $today_start = date('Y-m-d 00:00:00');
    $today_end = date('Y-m-d 23:59:59');
    $stmt_wd = $pdo->prepare("SELECT SUM(amount) FROM withdrawals WHERE user_id = ? AND status IN ('Pending', 'Completed') AND created_at BETWEEN ? AND ?");
    $stmt_wd->execute([$user_id, $today_start, $today_end]);
    $today_withdrawal_sum = $stmt_wd->fetchColumn() ?? 0;
    $max_withdrawal_per_day = 1000;

    if (($today_withdrawal_sum + $amount) > $max_withdrawal_per_day) {
         $_SESSION['message'] = ['type' => 'error', 'text' => 'Daily withdrawal limit exceeded.'];
         header('Location: ' . $redirect_url);
         exit();
    }
    
    // 3. Poora process shuru karein
    try {
        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare("SELECT wallet_balance FROM users WHERE id = ? FOR UPDATE");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        if ($user && $user['wallet_balance'] >= $amount) {
            $new_balance = $user['wallet_balance'] - $amount;
            $stmt_update_wallet = $pdo->prepare("UPDATE users SET wallet_balance = ? WHERE id = ?");
            $stmt_update_wallet->execute([$new_balance, $user_id]);

            $stmt_add_transaction = $pdo->prepare("INSERT INTO transactions (user_id, amount, type, description) VALUES (?, ?, 'debit', 'Withdrawal Request')");
            $stmt_add_transaction->execute([$user_id, $amount]);
            $transaction_id = $pdo->lastInsertId();

            $stmt_add_withdrawal = $pdo->prepare("INSERT INTO withdrawals (user_id, amount, transaction_id, status) VALUES (?, ?, ?, 'Pending')");
            $stmt_add_withdrawal->execute([$user_id, $amount, $transaction_id]);

            $pdo->commit();
            $_SESSION['message'] = ['type' => 'success', 'text' => $lang['withdrawal_submitted']];
        } else {
            $pdo->rollBack();
            $_SESSION['message'] = ['type' => 'error', 'text' => $lang['insufficient_balance']];
        }
    } catch (PDOException $e) {
        $pdo->rollBack();
        $_SESSION['message'] = ['type' => 'error', 'text' => $lang['error_generic']];
    }
    
    header('Location: ' . $redirect_url);
    exit();
}

// Agar koi direct is file ko kholne ki koshish kare
header('Location: index.php');
exit();
// ===== CODE END ===== (Yahan tak poora copy karein)