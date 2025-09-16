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

$redirect_url = $_POST['redirect_url'] ?? 'index.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['join_tournament'])) {
    $tournament_id = $_POST['tournament_id'];
    $user_id = $_SESSION['user_id'];
    $game_name = trim($_POST['game_name']);
    $game_id = trim($_POST['game_id']);

    if (empty($game_name) || empty($game_id)) {
        $_SESSION['message'] = ['type' => 'error', 'text' => 'Game Name and ID are required.'];
        header('Location: ' . $redirect_url);
        exit();
    }
    
    try {
        $pdo->beginTransaction();
        
        $stmt_tournament = $pdo->prepare("SELECT entry_fee FROM tournaments WHERE id = ? AND status = 'Upcoming'");
        $stmt_tournament->execute([$tournament_id]);
        $tournament = $stmt_tournament->fetch();

        $stmt_user = $pdo->prepare("SELECT wallet_balance FROM users WHERE id = ? FOR UPDATE");
        $stmt_user->execute([$user_id]);
        $user = $stmt_user->fetch();

        if ($tournament && $user) {
            if ($user['wallet_balance'] >= $tournament['entry_fee']) {
                $new_balance = $user['wallet_balance'] - $tournament['entry_fee'];
                $stmt_update_wallet = $pdo->prepare("UPDATE users SET wallet_balance = ? WHERE id = ?");
                $stmt_update_wallet->execute([$new_balance, $user_id]);

                // BINA slot number ke save karein
                $stmt_add_participant = $pdo->prepare("INSERT INTO participants (user_id, tournament_id, game_id, game_name) VALUES (?, ?, ?, ?)");
                $stmt_add_participant->execute([$user_id, $tournament_id, $game_id, $game_name]);

                $stmt_add_transaction = $pdo->prepare("INSERT INTO transactions (user_id, amount, type, description) VALUES (?, ?, 'debit', 'Tournament Entry Fee')");
                $stmt_add_transaction->execute([$user_id, $tournament['entry_fee']]);

                $pdo->commit();
                $_SESSION['message'] = ['type' => 'success', 'text' => $lang['joined_success']];
            } else {
                $_SESSION['message'] = ['type' => 'error', 'text' => $lang['insufficient_balance']];
                $pdo->rollBack();
            }
        } else {
             $_SESSION['message'] = ['type' => 'error', 'text' => 'Tournament not found or already started.'];
             $pdo->rollBack();
        }
    } catch (PDOException $e) {
        $pdo->rollBack();
        if ($e->errorInfo[1] == 1062) { 
            $_SESSION['message'] = ['type' => 'error', 'text' => $lang['already_joined']];
        } else {
            // Error ko display karein taaki samasya ka pata chale
            $_SESSION['message'] = ['type' => 'error', 'text' => 'Database Error: ' . $e->getMessage()];
        }
    }
    
    // User ko wapas usi page par bhejein
    header('Location: ' . $redirect_url);
    exit();
}

// Agar koi direct is file ko kholne ki koshish kare
header('Location: index.php');
exit();
// ===== CODE END ===== (Yahan tak poora copy karein)