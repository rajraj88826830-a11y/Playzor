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

include 'common/header.php'; // Header yahan include hoga, lekin hum use page par nahi dikhayenge

$user_id = $_SESSION['user_id'];
$active_status = $_GET['status'] ?? 'Upcoming';

$status_map = [
    'Ongoing' => 'Ongoing',
    'Upcoming' => 'Upcoming',
    'Results' => 'Completed'
];
$db_status = $status_map[$active_status] ?? 'Upcoming';

$stmt = $pdo->prepare("
    SELECT t.* 
    FROM tournaments t
    JOIN participants p ON t.id = p.tournament_id
    WHERE p.user_id = ? AND t.status = ?
    ORDER BY t.match_time DESC
");
$stmt->execute([$user_id, $db_status]);
$my_tournaments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!-- Header ko chhupane ke liye ek inline style -->
<style> header { display: none; } </style>

<main class="flex-1 bg-[#0A2540] text-white">
    <!-- NAYA CUSTOM HEADER -->
    <header class="p-4 flex items-center justify-between sticky top-0 bg-[#0A2540] z-20">
        <div class="flex items-center gap-4">
            <a href="index.php" class="text-white text-xl"><i class="fas fa-arrow-left"></i></a>
            <h1 class="text-lg font-bold text-white">My Matches</h1>
        </div>
        <a href="wallet.php" class="bg-gray-800 border border-yellow-400/50 rounded-full px-4 py-2 text-sm font-semibold flex items-center space-x-2">
            <i class="fas fa-coins text-yellow-400"></i>
            <span class="text-white"><?php echo number_format($user_info['wallet_balance'], 2); ?></span>
        </a>
    </header>

    <!-- TABS -->
    <div class="grid grid-cols-3 gap-2 my-4 px-4 sticky top-16 bg-[#0A2540] z-20 py-2">
        <a href="?status=Ongoing" class="text-center py-2 rounded-full text-sm font-semibold border-2 <?php echo $active_status == 'Ongoing' ? 'border-transparent bg-[#00FF88] text-black' : 'border-gray-700 text-white'; ?>">ONGOING</a>
        <a href="?status=Upcoming" class="text-center py-2 rounded-full text-sm font-semibold border-2 <?php echo $active_status == 'Upcoming' ? 'border-transparent bg-[#00FF88] text-black' : 'border-gray-700 text-white'; ?>">UPCOMING</a>
        <a href="?status=Results" class="text-center py-2 rounded-full text-sm font-semibold border-2 <?php echo $active_status == 'Results' ? 'border-transparent bg-[#00FF88] text-black' : 'border-gray-700 text-white'; ?>">RESULTS</a>
    </div>

    <div class="space-y-4 px-4">
        <?php if (empty($my_tournaments)): ?>
            <div class="text-center mt-24 text-gray-500">
                <p class="font-semibold text-lg">No <?php echo ucfirst(strtolower($active_status)); ?> Match Found.</p>
            </div>
        <?php else: ?>
            <?php foreach ($my_tournaments as $t): ?>
                <div class="bg-[#10345A] rounded-lg shadow-lg overflow-hidden">
                    <div class="p-4">
                        <div class="flex justify-between items-start mb-2">
                            <div>
                                <h2 class="text-xl font-bold text-white"><?php echo htmlspecialchars($t['title']); ?></h2>
                                <p class="text-sm text-gray-400"><?php echo htmlspecialchars($t['game_name']); ?></p>
                            </div>
                            <?php
                                $status_color = 'bg-gray-500/20 text-gray-300';
                                if ($t['status'] == 'Upcoming') $status_color = 'bg-blue-500/20 text-blue-300';
                                if ($t['status'] == 'Ongoing') $status_color = 'bg-yellow-500/20 text-yellow-300';
                                if ($t['status'] == 'Completed') $status_color = 'bg-green-500/20 text-green-300';
                                if ($t['status'] == 'Cancelled') $status_color = 'bg-red-500/20 text-red-300';
                            ?>
                            <span class="<?php echo $status_color; ?> text-xs font-semibold px-2.5 py-1 rounded-full"><?php echo htmlspecialchars($t['status']); ?></span>
                        </div>
                        <div class="border-t border-black/20 pt-3 mt-3 space-y-1 text-sm text-gray-300">
                            <p><strong>Match Time:</strong> <?php echo date('d M Y, h:i A', strtotime($t['match_time'])); ?></p>
                            <?php if (in_array($t['status'], ['Ongoing', 'Completed'])): ?>
                                <p><strong>Room ID:</strong> <span class="font-semibold text-white"><?php echo htmlspecialchars($t['room_id'] ?? 'TBA'); ?></span></p>
                                <p><strong>Password:</strong> <span class="font-semibold text-white"><?php echo htmlspecialchars($t['room_password'] ?? 'TBA'); ?></span></p>
                            <?php endif; ?>
                        </div>
                         <?php if ($t['status'] == 'Completed' && $t['winner_id'] == $user_id): ?>
                            <div class="mt-3 bg-green-500/20 text-green-300 p-2 rounded-lg text-center font-bold text-sm">Congratulations! You won this tournament.</div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</main>
<?php include 'common/bottom.php'; ?>
<?php // ===== CODE END ===== (Yahan tak poora copy karein) ?>