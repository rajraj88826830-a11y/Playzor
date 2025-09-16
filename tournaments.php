<?php
// ===== CODE START ===== (Yahan se copy karna shuru karein)
session_start();
if (!isset($_SESSION['user_id']) || !isset($_GET['mode'])) {
    header('Location: index.php');
    exit();
}
require_once 'common/config.php';
$pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$main_mode = $_GET['mode'];
$page_title = ucfirst(str_replace('_', ' ', $main_mode));
$selected_sub_mode = $_GET['sub_mode'] ?? null;

$sub_modes_map = [
    'clash_squad' => ['Squad', 'Duo', 'Solo'],
    'lone_wolf'   => ['Duo', 'Solo'],
    'full_map'    => ['Squad', 'Duo', 'Solo'],
];

if (!array_key_exists($main_mode, $sub_modes_map)) {
    header('Location: index.php');
    exit();
}
$available_sub_modes = $sub_modes_map[$main_mode];

include 'common/header.php';

$stmt_user = $pdo->prepare("SELECT game_id, game_name FROM users WHERE id = ?");
$stmt_user->execute([$_SESSION['user_id']]);
$user_defaults = $stmt_user->fetch(PDO::FETCH_ASSOC);

$tournaments = [];
if ($selected_sub_mode) {
    $decoded_sub_mode = urldecode($selected_sub_mode);
    $stmt = $pdo->prepare("
        SELECT t.*, COUNT(p.id) as participant_count
        FROM tournaments t
        LEFT JOIN participants p ON t.id = p.tournament_id
        WHERE t.status = 'Upcoming' AND t.main_mode = ? AND t.sub_mode = ?
        GROUP BY t.id
        ORDER BY t.match_time ASC
    ");
    $stmt->execute([$main_mode, $decoded_sub_mode]);
    $tournaments = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<main class="flex-1 p-2 bg-[#0A2540] text-white pb-20">
    <div class="p-2 flex items-center gap-4">
        <a href="index.php" class="text-white text-xl"><i class="fas fa-arrow-left"></i></a>
        <h1 class="text-lg font-bold text-white"><?php echo strtoupper(htmlspecialchars($page_title)); ?></h1>
    </div>
    
    <?php if (isset($_SESSION['message'])): ?>
    <div class="p-4 m-2 text-sm rounded-lg <?php echo $_SESSION['message']['type'] === 'success' ? 'bg-green-500/20 text-green-300' : 'bg-red-500/20 text-red-300'; ?>">
        <?php echo htmlspecialchars($_SESSION['message']['text']); unset($_SESSION['message']); ?>
    </div>
    <?php endif; ?>

    <div class="p-2">
        <h2 class="text-lg font-semibold text-gray-300 mb-3">Select a Sub Mode:</h2>
        <div class="flex flex-wrap gap-2">
            <?php foreach ($available_sub_modes as $sub_mode_name): ?>
                <?php $is_active = (urldecode($selected_sub_mode) === $sub_mode_name); ?>
                <a href="tournaments.php?mode=<?php echo $main_mode; ?>&sub_mode=<?php echo urlencode($sub_mode_name); ?>"
                   class="px-4 py-2 rounded-lg text-sm font-bold transition-all
                          <?php echo $is_active ? 'bg-[#00FF88] text-black' : 'bg-[#10345A] text-white hover:bg-black/20'; ?>">
                    <?php echo $sub_mode_name; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    
    <?php if ($selected_sub_mode): ?>
    <div class="space-y-4 pt-4">
        <?php if (empty($tournaments)): ?>
            <div class="text-center mt-10"><i class="fas fa-ghost text-5xl text-gray-600"></i><p class="text-gray-500 mt-4">No upcoming tournaments available in this sub-mode.</p></div>
        <?php else: ?>
            <?php foreach ($tournaments as $t): 
                $is_full = ($t['participant_count'] >= $t['max_players']);
                $progress_percentage = ($t['max_players'] > 0) ? (($t['participant_count'] / $t['max_players']) * 100) : 0;
            ?>
                <div class="bg-[#10345A] rounded-lg shadow-lg overflow-hidden mx-2">
                    <a href="tournament_details.php?id=<?php echo $t['id']; ?>" class="block">
                        <?php if(!empty($t['banner_image_url'])): ?>
                            <!-- ===== IMAGE DISPLAY THEEK KI GAYI HAI ===== -->
                            <img src="<?php echo htmlspecialchars($t['banner_image_url']); ?>" class="w-full h-32 object-cover">
                            <!-- ============================================= -->
                        <?php endif; ?>
                        <div class="p-3">
                            <div class="flex items-center gap-2 mb-2"><span class="bg-red-500/50 text-white text-xs font-bold px-2 py-1 rounded"><?php echo strtoupper(htmlspecialchars($t['sub_mode'])); ?></span><span class="bg-gray-600 text-white text-xs font-bold px-2 py-1 rounded"><?php echo strtoupper(htmlspecialchars($t['map_name'])); ?></span></div>
                            <p class="font-bold text-white truncate"><?php echo htmlspecialchars($t['title']); ?></p>
                            <div class="flex justify-between items-center my-3 text-center"><div><p class="text-xs text-gray-400">Prize Pool</p><p class="font-bold text-green-400">₹<?php echo number_format($t['prize_pool']); ?></p></div><div><p class="text-xs text-gray-400">Entry Fee</p><p class="font-bold text-orange-400">₹<?php echo number_format($t['entry_fee']); ?></p></div></div>
                            <p class="text-center text-sm text-red-400 font-semibold mb-3"><i class="far fa-clock"></i> <?php echo date('d M Y, h:i A', strtotime($t['match_time'])); ?></p>
                            <div class="w-full bg-black/30 rounded-full h-5 relative"><div class="bg-green-500 h-5 rounded-full" style="width: <?php echo $progress_percentage; ?>%"></div><span class="absolute inset-0 flex items-center justify-center text-xs font-bold"><?php echo $t['participant_count'] ?? 0; ?>/<?php echo $t['max_players']; ?></span></div>
                        </div>
                    </a>
                    <div class="p-3 pt-0">
                        <?php if ($is_full): ?>
                            <button disabled class="w-full bg-gray-700 text-white font-bold py-2 px-4 rounded-lg flex justify-between items-center"><span>MATCH FULL</span> <i class="fas fa-arrow-right"></i></button>
                        <?php else: ?>
                            <button onclick="openJoinModal('<?php echo $t['id']; ?>', '<?php echo htmlspecialchars(addslashes($t['title'])); ?>', '<?php echo htmlspecialchars(addslashes($user_defaults['game_name'])); ?>', '<?php echo htmlspecialchars(addslashes($user_defaults['game_id'])); ?>')" class="w-full bg-yellow-500 text-black font-bold py-2 px-4 rounded-lg flex justify-between items-center"><span>JOIN NOW</span> <i class="fas fa-arrow-right"></i></button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</main>

<div id="joinModal" class="fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center p-4 z-50 hidden">
    <div class="bg-[#10345A] rounded-lg p-6 w-full max-w-sm">
        <h2 id="modalTitle" class="text-xl font-bold mb-4 text-center text-[#00FF88]">Join Tournament</h2>
        <form action="join_handler.php" method="POST"><input type="hidden" name="tournament_id" id="modalTournamentId"><input type="hidden" name="redirect_url" value="<?php echo $_SERVER['REQUEST_URI']; ?>"><div class="mb-4"><label for="modalGameName" class="block text-sm font-medium text-gray-300">In-Game Name</label><input type="text" name="game_name" id="modalGameName" required class="mt-1 w-full bg-gray-700 p-2 rounded-lg text-white" placeholder="Your game nickname"></div><div class="mb-4"><label for="modalGameId" class="block text-sm font-medium text-gray-300">In-Game ID (UID)</label><input type="text" name="game_id" id="modalGameId" required class="mt-1 w-full bg-gray-700 p-2 rounded-lg text-white" placeholder="Your game UID"></div><div class="flex items-center justify-between mt-6"><button type="button" onclick="closeJoinModal()" class="text-gray-400 hover:text-white px-4 py-2">Cancel</button><button type="submit" name="join_tournament" class="bg-green-500 hover:bg-green-600 text-white font-bold py-2 px-4 rounded-lg">Confirm & Join</button></div></form>
    </div>
</div>
<script>
    function openJoinModal(id, title, defaultName, defaultId) {
        document.getElementById('modalTournamentId').value = id;
        document.getElementById('modalTitle').textContent = `Join "${title}"`;
        document.getElementById('modalGameName').value = defaultName || '';
        document.getElementById('modalGameId').value = defaultId || '';
        document.getElementById('joinModal').classList.remove('hidden');
    }
    function closeJoinModal() {
        document.getElementById('joinModal').classList.add('hidden');
    }
</script>
<?php include 'common/bottom.php'; ?>
<?php // ===== CODE END ===== (Yahan tak poora copy karein) ?>