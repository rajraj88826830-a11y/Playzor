<?php
// ===== CODE START ===== (Yahan se copy karna shuru karein)
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}
require_once 'common/config.php';
$pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

include 'common/header.php'; // Ab yeh sahi header laayega

// Announcement ko database se fetch karein
$stmt_ann = $pdo->query("SELECT setting_value FROM app_settings WHERE setting_key = 'homepage_announcement'");
$announcement = $stmt_ann->fetchColumn() ?? 'PLEASE READ ALL THE RULES ONCE!';

// Featured tournaments fetch karein
$featured_tournaments = $pdo->query("
    SELECT t.*, COUNT(p.id) as participant_count
    FROM tournaments t
    LEFT JOIN participants p ON t.id = p.tournament_id
    WHERE t.status = 'Upcoming'
    GROUP BY t.id
    ORDER BY t.prize_pool DESC
    LIMIT 3
")->fetchAll(PDO::FETCH_ASSOC);
?>

<main class="flex-1 p-4 bg-[#0A2540] text-white pb-20">
    <!-- Welcome Message -->
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-white">Welcome, <span class="text-[#00FF88]"><?php echo htmlspecialchars($user_info['username']); ?>!</span></h1>
        <p class="text-gray-400 text-sm">Ready for the next challenge?</p>
    </div>

    <!-- Wallet Overview Card -->
    <div class="bg-gradient-to-r from-[#10345A] to-[#0d2a4a] p-4 rounded-lg shadow-lg flex justify-between items-center mb-6">
        <div>
            <p class="text-gray-300 text-xs">Your Balance</p>
            <p class="text-2xl font-bold">₹<?php echo number_format($user_info['wallet_balance'], 2); ?></p>
        </div>
        <a href="wallet.php" class="bg-[#00FF88] text-black font-bold py-2 px-4 rounded-lg text-sm">
            Add Money
        </a>
    </div>

    <!-- Dynamic Announcement -->
    <div class="p-4 bg-[#10345A] rounded-lg mb-6 text-center">
        <h2 class="font-bold text-yellow-300">Announcement:</h2>
        <p class="text-sm text-gray-300"><?php echo htmlspecialchars($announcement); ?></p>
    </div>

    <!-- Featured Tournaments Slider -->
    <?php if (!empty($featured_tournaments)): ?>
    <div class="mb-6">
        <h2 class="text-lg font-semibold text-white mb-3">Featured Tournaments</h2>
        <div class="space-y-4">
            <?php foreach ($featured_tournaments as $t): ?>
                <a href="tournament_details.php?id=<?php echo $t['id']; ?>" class="block bg-[#10345A] rounded-lg shadow-lg overflow-hidden hover:bg-black/20 transition-all">
                    <div class="flex items-center">
                        <img src="<?php echo htmlspecialchars($t['banner_image_url']); ?>" class="w-24 h-24 object-cover">
                        <div class="p-3 flex-1">
                            <h3 class="font-bold text-white truncate"><?php echo htmlspecialchars($t['title']); ?></h3>
                            <p class="text-xs text-gray-400"><?php echo htmlspecialchars($t['sub_mode']); ?> - <?php echo htmlspecialchars($t['map_name']); ?></p>
                            <div class="flex justify-between items-center mt-2">
                                <span class="text-sm font-bold text-green-400">Prize: ₹<?php echo number_format($t['prize_pool']); ?></span>
                                <span class="text-xs bg-red-500/50 px-2 py-1 rounded">Entry: ₹<?php echo number_format($t['entry_fee']); ?></span>
                            </div>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Quick Action Buttons -->
    <div>
        <h2 class="text-lg font-semibold text-white mb-3">Explore</h2>
        <div class="grid grid-cols-2 gap-4">
            <a href="tournaments_modes.php" class="bg-[#10345A] p-4 rounded-lg text-center hover:bg-black/20 transition-all">
                <i class="fas fa-gamepad text-3xl text-[#00FF88] mb-2"></i>
                <p class="font-semibold">All Tournaments</p>
            </a>
            <a href="my_tournaments.php" class="bg-[#10345A] p-4 rounded-lg text-center hover:bg-black/20 transition-all">
                <i class="fas fa-trophy text-3xl text-[#00FF88] mb-2"></i>
                <p class="font-semibold">My Matches</p>
            </a>
            <a href="profile.php" class="bg-[#10345A] p-4 rounded-lg text-center hover:bg-black/20 transition-all">
                <i class="fas fa-user-cog text-3xl text-[#00FF88] mb-2"></i>
                <p class="font-semibold">My Profile</p>
            </a>
            <a href="#" onclick="document.getElementById('chat-icon').click(); return false;" class="bg-[#10345A] p-4 rounded-lg text-center hover:bg-black/20 transition-all">
                <i class="fas fa-headset text-3xl text-[#00FF88] mb-2"></i>
                <p class="font-semibold">Support</p>
            </a>
        </div>
    </div>
</main>

<?php include 'common/bottom.php'; ?>
<?php // ===== CODE END ===== (Yahan tak poora copy karein) ?>