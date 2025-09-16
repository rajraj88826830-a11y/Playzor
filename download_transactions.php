<?php
session_start();
// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header('HTTP/1.0 403 Forbidden');
    exit('You are not logged in.');
}

require_once 'common/config.php';

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $user_id = $_SESSION['user_id'];

    // Fetch ALL transactions for the logged-in user
    $stmt = $pdo->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$user_id]);
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Set headers for CSV download
    $filename = "Playzor_Transaction_History_" . date('Y-m-d') . ".csv";
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=' . $filename);

    // Create a file pointer connected to the output stream
    $output = fopen('php://output', 'w');

    // Output the CSV column headers
    fputcsv($output, ['Transaction ID', 'Date', 'Time', 'Description', 'Type', 'Amount (INR)']);

    // Loop through the transactions and output each row
    if (!empty($transactions)) {
        foreach ($transactions as $transaction) {
            $formatted_row = [
                $transaction['id'],
                date('Y-m-d', strtotime($transaction['created_at'])), // Date
                date('H:i:s', strtotime($transaction['created_at'])), // Time
                $transaction['description'],
                ucfirst($transaction['type']), // Credit or Debit
                number_format($transaction['amount'], 2)
            ];
            fputcsv($output, $formatted_row);
        }
    }

    fclose($output);
    exit();

} catch (PDOException $e) {
    // If something goes wrong, you can provide an error message
    header('HTTP/1.1 500 Internal Server Error');
    die("Could not generate the transaction history. Please try again later.");
}
?>