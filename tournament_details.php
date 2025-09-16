<?php
// ===== CODE START ===== (Yahan se copy karna shuru karein)
session_start();
if (!isset($_SESSION['user_id']) || !isset($_GET['id'])) { header('Location: index.php'); exit(); }
require_once 'common/config.php';
$pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

include 'common/header.php';

$tournament_id = $_GET['id'];
$stmt = $pdo->prepare("SELECT * FROM tournaments WHERE id = ?");
$stmt->execute([$tournament_id]);
$tournament = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$tournament) { exit('Tournament not found.'); }

$stmt_parts = $pdo->prepare("SELECT p.game_name FROM participants p WHERE p.tournament_id = ?");
$stmt_parts->execute([$tournament_id]);
$participants = $stmt_parts->fetchAll(PDO::FETCH_ASSOC);

$stmt_user = $pdo->prepare("SELECT game_id, game_name, username FROM users WHERE id = ?");
$stmt_user->execute([$_SESSION['user_id']]);
$user_defaults = $stmt_user->fetch(PDO::FETCH_ASSOC);

$is_joined = false;
$stmt_is_joined = $pdo->prepare("SELECT id FROM participants WHERE user_id = ? AND tournament_id = ?");
$stmt_is_joined->execute([$_SESSION['user_id'], $tournament_id]);
if ($stmt_is_joined->fetch()) { $is_joined = true; }
?>
<main class="flex-1 bg-[#0A2540] text-white pb-28">
    <div class="p-2 flex items-center gap-4 sticky top-16 bg-[#0A2540] z-10">
        <a href="javascript:history.back()" class="text-white text-xl"><i class="fas fa-arrow-left"></i></a>
        <h1 class="text-lg font-bold text-white truncate"><?php echo htmlspecialchars($tournament['title']); ?></h1>
    </div>
    
    <?php if(!empty($tournament['banner_image_url'])): ?>
        <img src="<?php echo htmlspecialchars($tournament['banner_image_url']); ?>" class="w-full h-40 object-cover">
    <?php endif; ?>

    <div class="grid grid-cols-2 text-center font-bold text-gray-400 border-b border-gray-700 sticky top-28 bg-[#0A2540] z-10">
        <button onclick="showTab('description')" class="tab-link p-3 border-b-2 border-[#00FF88] text-[#00FF88]">DESCRIPTION</button>
        <button onclick="showTab('joined')" class="tab-link p-3 border-b-2 border-transparent">JOINED (<?php echo count($participants); ?>)</button>
    </div>

    <div id="description" class="tab-content p-4 space-y-4">
        <div class="grid grid-cols-2 gap-2 text-sm">
            <span class="bg-[#10345A] p-2 rounded text-center">Team : <?php echo htmlspecialchars($tournament['sub_mode']); ?></span>
            <span class="bg-[#10345A] p-2 rounded text-center">Entry Fee : ₹<?php echo htmlspecialchars($tournament['entry_fee']); ?></span>
            <span class="bg-[#10345A] p-2 rounded text-center">Match Type : PAID</span>
            <span class="bg-[#10345A] p-2 rounded text-center">Map : <?php echo htmlspecialchars($tournament['map_name']); ?></span>
        </div>
        <div class="bg-[#10345A] p-2 rounded text-center text-sm">Match Schedule : <?php echo date('d M Y, h:i A', strtotime($tournament['match_time'])); ?></div>
        
        <h3 class="font-bold text-[#00FF88] pt-4">Price Details</h3>
        <div class="grid grid-cols-2 gap-2 text-sm">
            <span class="bg-[#10345A] p-2 rounded text-center">Winning Prize : ₹<?php echo htmlspecialchars($tournament['winning_prize']); ?></span>
            <span class="bg-[#10345A] p-2 rounded text-center">Per Kill : ₹<?php echo htmlspecialchars($tournament['per_kill_prize']); ?></span>
        </div>
        
        <h3 class="font-bold text-[#00FF88] pt-4">About this Match</h3>
        <div class="text-gray-300 text-sm space-y-4 bg-[#10345A] p-4 rounded prose prose-invert max-w-none">
            <?php echo $tournament['description_rules']; ?>
        </div>
    </div>

    <div id="joined" class="tab-content p-4 hidden">
        <ul class="space-y-2">
            <?php if(empty($participants)): ?>
                <li class="text-center text-gray-500">No one has joined yet.</li>
            <?php else: ?>
                <?php foreach($participants as $p): ?>
                <li class="bg-[#10345A] p-3 rounded"><span><?php echo htmlspecialchars($p['game_name']); ?></span></li>
                <?php endforeach; ?>
            <?php endif; ?>
        </ul>
    </div>

    <div class="fixed bottom-16 left-0 right-0 p-4 bg-[#10345A] border-t border-black/30">
        <?php if ($is_joined): ?>
            <button disabled class="w-full bg-gray-600 text-white font-bold py-3 rounded-lg">ALREADY JOINED</button>
        <?php else: ?>
            <button onclick="openJoinModal()" class="w-full bg-yellow-500 text-black font-bold py-3 rounded-lg">JOIN NOW</button>
        <?php endif; ?>
    </div>
</main>

<div id="joinModal" class="fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center p-4 z-50 hidden">
    <div class="bg-[#10345A] rounded-lg p-6 w-full max-w-sm">
        <h2 id="modalTitle" class="text-xl font-bold mb-4 text-center text-[#00FF88]">Join "<?php echo htmlspecialchars($tournament['title']); ?>"</h2>
        <form action="join_handler.php" method="POST">
            <input type="hidden" name="tournament_id" value="<?php echo $tournament_id; ?>">
            <input type="hidden" name="redirect_url" value="<?php echo $_SERVER['REQUEST_URI']; ?>">
            <div class="mb-4">
                <label for="modalGameName" class="block text-sm font-medium text-gray-300">In-Game Name</label>
                <input type="text" name="game_name" id="modalGameName" value="<?php echo htmlspecialchars($user_defaults['game_name']); ?>" required class="mt-1 w-full bg-gray-700 p-2 rounded-lg text-white">
            </div>
            <div class="mb-4">
                <label for="modalGameId" class="block text-sm font-medium text-gray-300">In-Game ID (UID)</label>
                <input type="text" name="game_id" id="modalGameId" value="<?php echo htmlspecialchars($user_defaults['game_id']); ?>" required class="mt-1 w-full bg-gray-700 p-2 rounded-lg text-white">
            </div>
            <div class="flex items-center justify-between mt-6">
                <button type="button" onclick="closeJoinModal()" class="text-gray-400 hover:text-white px-4 py-2">Cancel</button>
                <button type="submit" name="join_tournament" class="bg-green-500 hover:bg-green-600 text-white font-bold py-2 px-4 rounded-lg">Confirm & Join</button>
            </div>
        </form>
    </div>
</div>
<script>
    function showTab(tabName) {
        document.querySelectorAll('.tab-content').forEach(c => c.classList.add('hidden'));
        document.getElementById(tabName).classList.remove('hidden');
        document.querySelectorAll('.tab-link').forEach(l => { l.classList.remove('border-[#00FF88]', 'text-[#00FF88]'); l.classList.add('border-transparent'); });
        document.querySelector(`button[onclick="showTab('${tabName}')"]`).classList.add('border-[#00FF88]', 'text-[#00FF88]');
    }
    function openJoinModal() { document.getElementById('joinModal').classList.remove('hidden'); }
    function closeJoinModal() { document.getElementById('joinModal').classList.add('hidden'); }
</script>
<?php include 'common/bottom.php'; ?>
<?php // ===== CODE END ===== (Yahan tak poora copy karein) ?>