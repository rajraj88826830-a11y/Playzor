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

include 'common/header.php';

$user_id = $_SESSION['user_id'];
$message = isset($_SESSION['message']) ? $_SESSION['message'] : '';
unset($_SESSION['message']);

$stmt = $pdo->prepare("SELECT wallet_balance, upi_id FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();
$wallet_balance = $user['wallet_balance'] ?? 0;
$user_upi_id = $user['upi_id'] ?? '';

$transactions = $pdo->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT 20");
$transactions->execute([$user_id]);
$transactions = $transactions->fetchAll();

$today_start = date('Y-m-d 00:00:00');
$today_end = date('Y-m-d 23:59:59');
$stmt_wd = $pdo->prepare("SELECT SUM(amount) FROM withdrawals WHERE user_id = ? AND status IN ('Pending', 'Completed') AND created_at BETWEEN ? AND ?");
$stmt_wd->execute([$user_id, $today_start, $today_end]);
$today_withdrawal_sum = $stmt_wd->fetchColumn() ?? 0;
$max_withdrawal_per_day = 1000;
$remaining_withdrawal_limit = $max_withdrawal_per_day - $today_withdrawal_sum;

$settings = [];
$stmt_settings = $pdo->query("SELECT setting_key, setting_value FROM app_settings WHERE setting_key IN ('upi_id', 'qr_code_path')");
while ($row = $stmt_settings->fetch(PDO::FETCH_ASSOC)) { $settings[$row['setting_key']] = $row['setting_value']; }
$admin_upi_id = $settings['upi_id'] ?? null;
$admin_qr_path = $settings['qr_code_path'] ?? null;
?>
<main class="flex-1 p-4 bg-[#0A2540] text-white pb-20">
    <?php if ($message): ?>
    <div class="p-4 mb-4 text-sm rounded-lg <?php echo $message['type'] === 'success' ? 'bg-green-500/20 text-green-300' : 'bg-red-500/20 text-red-300'; ?>"><?php echo htmlspecialchars($message['text']); ?></div>
    <?php endif; ?>
    
    <div class="bg-[#10345A] rounded-xl p-6 text-center shadow-lg">
        <p class="text-gray-400 text-sm"><?php echo $lang['total_balance']; ?></p>
        <p class="text-4xl font-bold my-2">₹<?php echo number_format($wallet_balance, 2); ?></p>
        <div class="flex justify-center space-x-4 mt-6">
            <button onclick="openModal('addMoneyModal')" class="flex-1 bg-green-500 hover:bg-green-600 text-white font-bold py-3 px-4 rounded-lg flex items-center justify-center space-x-2"><i class="fas fa-plus-circle"></i><span><?php echo $lang['add_money']; ?></span></button>
            <button onclick="openModal('withdrawModal')" class="flex-1 bg-blue-500 hover:bg-blue-600 text-white font-bold py-3 px-4 rounded-lg flex items-center justify-center space-x-2"><i class="fas fa-paper-plane"></i><span><?php echo $lang['withdraw']; ?></span></button>
        </div>
    </div>
    
    <div class="mt-8">
        <div class="flex justify-between items-center mb-4"><h2 class="text-lg font-semibold text-gray-300"><?php echo $lang['recent_transactions']; ?></h2><a href="download_transactions.php" class="bg-[#10345A] hover:bg-black/20 text-[#00FF88] font-bold py-2 px-3 rounded-lg text-sm flex items-center space-x-2 transition-all"><i class="fas fa-download"></i><span><?php echo $lang['download']; ?></span></a></div>
        <div class="space-y-3">
            <?php foreach ($transactions as $tx): ?><div class="bg-[#10345A] rounded-lg p-4 flex justify-between items-center"><div><p class="font-semibold capitalize"><?php echo htmlspecialchars($tx['description']); ?></p><p class="text-xs text-gray-400"><?php echo date('d M Y, h:i A', strtotime($tx['created_at'])); ?></p></div><div><?php if ($tx['status'] == 'Pending'): ?><span class="font-bold text-yellow-400 text-right block">Pending</span><span class="font-bold text-yellow-400 text-right block">₹<?php echo number_format($tx['amount'], 2); ?></span><?php elseif ($tx['status'] == 'Rejected'): ?><span class="font-bold text-red-400 text-right block">Rejected</span><span class="font-bold text-red-400 text-right block">₹<?php echo number_format($tx['amount'], 2); ?></span><?php elseif ($tx['type'] == 'credit'): ?><span class="font-bold text-green-400 text-right block">+ ₹<?php echo number_format($tx['amount'], 2); ?></span><?php else: ?><span class="font-bold text-red-400 text-right block">- ₹<?php echo number_format($tx['amount'], 2); ?></span><?php endif; ?></div></div><?php endforeach; ?>
        </div>
    </div>
</main>

<div id="addMoneyModal" class="fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center p-4 z-50 hidden">
    <div class="bg-[#10345A] rounded-lg p-6 w-full max-w-sm">
        <h2 class="text-xl font-bold mb-4 text-center text-[#00FF88]"><?php echo $lang['add_money_upi']; ?></h2>
        <?php if ($admin_upi_id && $admin_qr_path): ?>
        <div class="text-center"><img src="<?php echo htmlspecialchars($admin_qr_path); ?>" alt="UPI QR Code" class="w-48 h-48 mx-auto rounded-lg mb-4 border-4 border-gray-700"><p class="text-gray-300"><?php echo $lang['upi_id']; ?>: <strong class="text-white"><?php echo htmlspecialchars($admin_upi_id); ?></strong></p></div>
        <hr class="border-gray-700 my-4">
        <form action="submit_deposit.php" method="POST"><div class="mb-4"><label for="amount" class="block text-sm font-medium text-gray-300">Amount to Add (₹)</label><input type="number" step="0.01" name="amount" required class="mt-1 w-full bg-gray-700 p-2 rounded-lg text-white" placeholder="Min: ₹10.00" min="10"></div><div class="mb-4"><label for="transaction_id" class="block text-sm font-medium text-gray-300"><?php echo $lang['transaction_id']; ?></label><input type="text" name="transaction_id" required class="mt-1 w-full bg-gray-700 p-2 rounded-lg text-white"></div><div class="flex items-center justify-between mt-6"><button type="button" onclick="closeModal('addMoneyModal')" class="text-gray-400 hover:text-white px-4 py-2"><?php echo $lang['cancel']; ?></button><button type="submit" class="bg-green-500 hover:bg-green-600 text-white font-bold py-2 px-4 rounded-lg"><?php echo $lang['submit_request']; ?></button></div></form>
        <?php else: ?><div class="text-center p-4 bg-red-900/50 rounded-lg"><p class="text-red-400 font-semibold">Payment System Unavailable</p><button type="button" onclick="closeModal('addMoneyModal')" class="mt-4 w-full bg-gray-600 py-2 px-4 rounded-lg">Close</button></div><?php endif; ?>
    </div>
</div>
<div id="withdrawModal" class="fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center p-4 z-50 hidden">
    <div class="bg-[#10345A] rounded-lg p-6 w-full max-w-sm">
        <h2 class="text-xl font-bold mb-4 text-center text-[#00FF88]"><?php echo $lang['withdraw_money']; ?></h2>
        <?php if (empty($user_upi_id)): ?><div class="text-center p-4 bg-yellow-900/50 rounded-lg"><p class="text-yellow-400 font-semibold"><?php echo $lang['upi_not_set']; ?></p><a href="profile.php" class="mt-4 inline-block w-full bg-[#00FF88] hover:brightness-90 text-black font-bold py-2 px-4 rounded-lg"><?php echo $lang['go_to_profile']; ?></a></div>
        <?php else: ?>
            <p class="text-center text-sm text-gray-400 mb-2">Today's remaining withdrawal limit: <strong class="text-white">₹<?php echo number_format($remaining_withdrawal_limit, 2); ?></strong></p>
            <form action="submit_withdrawal.php" method="POST"><div class="mb-4"><label for="withdraw_amount" class="block text-sm font-medium text-gray-300"><?php echo $lang['amount_to_withdraw']; ?></label><input type="number" step="0.01" name="amount" required class="mt-1 w-full bg-gray-700 p-2 rounded-lg text-white" placeholder="Min: ₹20, Max: ₹<?php echo number_format($remaining_withdrawal_limit, 2); ?>" min="20" max="<?php echo $remaining_withdrawal_limit; ?>"></div><div class="flex items-center justify-between mt-6"><button type="button" onclick="closeModal('withdrawModal')" class="text-gray-400 hover:text-white px-4 py-2"><?php echo $lang['cancel']; ?></button><button type="submit" class="bg-blue-500 hover:bg-blue-600 text-white font-bold py-2 px-4 rounded-lg"><?php echo $lang['submit_request']; ?></button></div></form>
        <?php endif; ?>
    </div>
</div>
<script>function openModal(modalId) { document.getElementById(modalId).classList.remove('hidden'); } function closeModal(modalId) { document.getElementById(modalId).classList.add('hidden'); }</script>
<?php include 'common/bottom.php'; ?>
<?php // ===== CODE END ===== (Yahan tak poora copy karein) ?>