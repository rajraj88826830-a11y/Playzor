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

// 1. Top Earners ko fetch karein (sirf jeete hue prize se)
$top_earners = $pdo->query("
    SELECT u.username, SUM(t.amount) as total_winnings
    FROM transactions t
    JOIN users u ON t.user_id = u.id
    WHERE t.type = 'credit' AND t.description LIKE 'Tournament Win Prize%'
    GROUP BY u.id, u.username
    ORDER BY total_winnings DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

// 2. Top Referrers ko fetch karein
$top_referrers = $pdo->query("
    SELECT u.username, COUNT(rr.id) as referral_count
    FROM referral_rewards rr
    JOIN users u ON rr.referrer_user_id = u.id
    GROUP BY u.id, u.username
    ORDER BY referral_count DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);
?>

<main class="flex-1 p-4 bg-[#0A2540] text-white pb-20">
    <h1 class="text-2xl font-bold text-[#00FF88] mb-6">Leaderboard</h1>

    <div class="space-y-8">
        <!-- Top Earners Section -->
        <div>
            <h2 class="text-xl font-semibold text-white mb-4 flex items-center">
                <i class="fas fa-medal text-yellow-400 mr-2"></i> Top Earners
            </h2>
            <div class="bg-[#10345A] rounded-lg p-4 space-y-3">
                <?php if (empty($top_earners)): ?>
                    <p class="text-center text-gray-500">No data available yet.</p>
                <?php else: ?>
                    <?php foreach ($top_earners as $index => $earner): ?>
                        <div class="flex items-center justify-between">
                            <div class="flex items-center">
                                <span class="font-bold w-8"><?php echo $index + 1; ?>.</span>
                                <span><?php echo htmlspecialchars($earner['username']); ?></span>
                            </div>
                            <span class="font-bold text-green-400">₹<?php echo number_format($earner['total_winnings'], 2); ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Top Referrers Section -->
        <div>
            <h2 class="text-xl font-semibold text-white mb-4 flex items-center">
                <i class="fas fa-users text-blue-400 mr-2"></i> Top Referrers
            </h2>
            <div class="bg-[#10345A] rounded-lg p-4 space-y-3">
                 <?php if (empty($top_referrers)): ?>
                    <p class="text-center text-gray-500">No data available yet.</p>
                <?php else: ?>
                    <?php foreach ($top_referrers as $index => $referrer): ?>
                        <div class="flex items-center justify-between">
                            <div class="flex items-center">
                                <span class="font-bold w-8"><?php echo $index + 1; ?>.</span>
                                <span><?php echo htmlspecialchars($referrer['username']); ?></span>
                            </div>
                            <span class="font-bold text-blue-400"><?php echo $referrer['referral_count']; ?> Referrals</span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php include 'common/bottom.php'; ?>
<?php // ===== CODE END ===== (Yahan tak poora copy karein) ?>```

#### **✅ Step 2: Neeche ke Navigation Bar mein Naya Link Jodein**

Ab hum `common/bottom.php` file mein "Leaderboard" ka naya icon aur link add karenge.

**File:** `common/bottom.php`
**(Apni purani file ko is poore, sahi code se replace kar dein)**

```php
<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
    <footer class="fixed bottom-0 left-0 right-0 bg-[#10345A] text-gray-400 shadow-lg z-40 border-t border-black/20">
        <!-- NAV GRID KO 5 COLUMNS KA BANAYEIN -->
        <nav class="container mx-auto grid grid-cols-5 p-2">
            <a href="index.php" class="bottom-nav-item flex flex-col items-center justify-center text-center p-2 rounded-lg hover:bg-black/20 <?php echo ($current_page == 'index.php') ? 'active' : ''; ?>">
                <i class="fas fa-home text-xl"></i><span class="text-xs mt-1">Home</span>
            </a>
            <a href="my_tournaments.php" class="bottom-nav-item flex flex-col items-center justify-center text-center p-2 rounded-lg hover:bg-black/20 <?php echo ($current_page == 'my_tournaments.php') ? 'active' : ''; ?>">
                <i class="fas fa-trophy text-xl"></i><span class="text-xs mt-1">My Matches</span>
            </a>
            
            <!-- NAYA LEADERBOARD LINK -->
            <a href="leaderboard.php" class="bottom-nav-item flex flex-col items-center justify-center text-center p-2 rounded-lg hover:bg-black/20 <?php echo ($current_page == 'leaderboard.php') ? 'active' : ''; ?>">
                <i class="fas fa-star text-xl"></i><span class="text-xs mt-1">Ranking</span>
            </a>
            
            <a href="wallet.php" class="bottom-nav-item flex flex-col items-center justify-center text-center p-2 rounded-lg hover:bg-black/20 <?php echo ($current_page == 'wallet.php') ? 'active' : ''; ?>">
                <i class="fas fa-wallet text-xl"></i><span class="text-xs mt-1">Wallet</span>
            </a>
            <a href="profile.php" class="bottom-nav-item flex flex-col items-center justify-center text-center p-2 rounded-lg hover:bg-black/20 <?php echo ($current_page == 'profile.php') ? 'active' : ''; ?>">
                <i class="fas fa-user-circle text-xl"></i><span class="text-xs mt-1">Profile</span>
            </a>
        </nav>
    </footer>

    <!-- ===== Support Chat (Yeh pehle jaisa hi rahega) ===== -->
    <div id="chat-icon" class="fixed bottom-20 right-4 ...">
        <!-- ... -->
    </div>
    <div id="chat-window" class="fixed inset-0 ...">
        <!-- ... -->
    </div>
    <!-- =================================================== -->

    <script>
        // ... (Saari purani JavaScript yahan pehle jaisi hi rahegi) ...
    </script>
</body>
</html>