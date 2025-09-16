<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
require_once 'common/config.php';
// YEH LINE ZAROORI HAI: Database connection banana
$pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Bhasha (language) file ko pehle load karna
require_once 'lang/' . ($_SESSION['language'] ?? 'en') . '.php';

$user_id = $_SESSION['user_id'];
$message = '';
$message_type = 'success';

// Profile update handle karna
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $username = trim($_POST['username']);
    $upi_id = trim($_POST['upi_id']);
    $language = in_array($_POST['language'], ['en', 'hi']) ? $_POST['language'] : 'en';
    $game_id = trim($_POST['game_id']);
    $game_name = trim($_POST['game_name']);

    $stmt = $pdo->prepare("UPDATE users SET username = ?, upi_id = ?, language = ?, game_id = ?, game_name = ? WHERE id = ?");
    if($stmt->execute([$username, $upi_id, $language, $game_id, $game_name, $user_id])) {
        $_SESSION['language'] = $language;
        $message = $lang['profile_updated'];
        header("Location: profile.php");
        exit();
    } else {
        $message = $lang['error_generic'];
        $message_type = 'error';
    }
}

// User ka data display ke liye fetch karna
// YEH LINE AB KAAM KAREGI (Line 19)
$stmt = $pdo->prepare("SELECT username, email, upi_id, referral_code, language, game_id, game_name FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Referral data fetch karna
$stmt = $pdo->prepare("SELECT u.username FROM users u JOIN referral_rewards rr ON u.id = rr.referred_user_id WHERE rr.referrer_user_id = ?");
$stmt->execute([$user_id]);
$referrals = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT SUM(reward_amount) as total_rewards FROM referral_rewards WHERE referrer_user_id = ?");
$stmt->execute([$user_id]);
$total_rewards = $stmt->fetchColumn() ?? 0;

include 'common/header.php';
?>
<main class="flex-1 p-4 bg-[#0A2540] text-white pb-20">
    <h1 class="text-2xl font-bold text-[#00FF88] mb-6"><?php echo $lang['my_profile']; ?></h1>
    <div class="max-w-md mx-auto bg-[#10345A] rounded-lg shadow-lg p-6 space-y-8">
        
        <form action="profile.php" method="POST" class="space-y-6">
            <input type="hidden" name="update_profile" value="1">
            <?php if ($message): ?>
            <div class="p-3 text-sm rounded-lg <?php echo $message_type === 'success' ? 'bg-green-500/20 text-green-300' : 'bg-red-500/20 text-red-300'; ?>"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <div>
                <label class="block text-sm font-medium text-gray-400"><?php echo $lang['email']; ?></label>
                <input type="email" value="<?php echo htmlspecialchars($user['email']); ?>" class="mt-1 w-full bg-black/20 text-gray-300 p-3 rounded-lg" readonly>
            </div>
            <div>
                <label for="username" class="block text-sm font-medium text-gray-300"><?php echo $lang['username']; ?></label>
                <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" class="mt-1 w-full bg-gray-700 text-white p-3 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#00FF88]">
            </div>
             <div>
                <label for="upi_id" class="block text-sm font-medium text-gray-300"><?php echo $lang['your_upi_id']; ?></label>
                <input type="text" id="upi_id" name="upi_id" value="<?php echo htmlspecialchars($user['upi_id'] ?? ''); ?>" placeholder="yourname@upi" class="mt-1 w-full bg-gray-700 text-white p-3 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#00FF88]">
            </div>
            <div>
                <label for="game_name" class="block text-sm font-medium text-gray-300">In-Game Name</label>
                <input type="text" id="game_name" name="game_name" value="<?php echo htmlspecialchars($user['game_name'] ?? ''); ?>" placeholder="Your Nickname in the Game" class="mt-1 w-full bg-gray-700 text-white p-3 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#00FF88]">
            </div>
             <div>
                <label for="game_id" class="block text-sm font-medium text-gray-300">In-Game ID (UID)</label>
                <input type="text" id="game_id" name="game_id" value="<?php echo htmlspecialchars($user['game_id'] ?? ''); ?>" placeholder="Your numeric User ID" class="mt-1 w-full bg-gray-700 text-white p-3 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#00FF88]">
            </div>
            <div>
                <label for="language" class="block text-sm font-medium text-gray-300"><?php echo $lang['language']; ?></label>
                <select name="language" id="language" class="mt-1 w-full bg-gray-700 text-white p-3 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#00FF88]">
                    <option value="en" <?php echo ($user['language'] == 'en') ? 'selected' : ''; ?>><?php echo $lang['english']; ?></option>
                    <option value="hi" <?php echo ($user['language'] == 'hi') ? 'selected' : ''; ?>><?php echo $lang['hindi']; ?></option>
                </select>
            </div>
            <button type="submit" class="w-full bg-[#00FF88] hover:brightness-90 text-black font-bold py-3 rounded-lg"><?php echo $lang['update_profile']; ?></button>
        </form>

        <!-- Referral System Section -->
        <div class="space-y-4 border-t border-black/20 pt-6">
            <h2 class="text-lg font-semibold text-[#00FF88]"><?php echo $lang['your_referral_code']; ?></h2>
            <div class="bg-black/20 p-4 rounded-lg text-center">
                <p id="referralCode" class="text-2xl font-bold tracking-widest"><?php echo htmlspecialchars($user['referral_code']); ?></p>
                <p class="text-xs text-gray-400 mt-1"><?php echo $lang['share_code']; ?></p>
            </div>
            <button id="shareBtn" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-lg flex items-center justify-center space-x-2">
                <i class="fas fa-share-alt"></i>
                <span>Share Referral Code</span>
            </button>
            <h3 class="text-md font-semibold pt-4"><?php echo $lang['referrals']; ?> (<?php echo count($referrals); ?>)</h3>
            <div class="bg-black/20 p-4 rounded-lg max-h-40 overflow-y-auto">
                <?php if (empty($referrals)): ?>
                    <p class="text-sm text-gray-500"><?php echo $lang['no_referrals']; ?></p>
                <?php else: ?>
                    <ul class="list-disc list-inside text-gray-300">
                    <?php foreach ($referrals as $ref): ?>
                        <li><?php echo htmlspecialchars($ref['username']); ?></li>
                    <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
            <div class="bg-green-500/20 text-green-300 p-3 rounded-lg text-center">
                <p class="text-sm"><?php echo $lang['total_rewards']; ?>: <span class="font-bold">₹<?php echo number_format($total_rewards, 2); ?></span></p>
            </div>
        </div>

        <div class="text-center mt-8 border-t border-black/20 pt-6">
            <a href="logout.php" class="text-red-400 hover:text-red-300 font-medium"><i class="fas fa-sign-out-alt mr-2"></i><?php echo $lang['logout']; ?></a>
        </div>
    </div>
</main>
<script>
    const shareBtn = document.getElementById('shareBtn');
    const referralCode = document.getElementById('referralCode').textContent;
    if (shareBtn) {
        shareBtn.addEventListener('click', () => {
            const shareData = {
                title: 'Join me on Playzor!',
                text: `Use my referral code to get a bonus when you sign up on Playzor: ${referralCode}`,
                url: window.location.origin
            };
            if (navigator.share) {
                navigator.share(shareData).catch(console.error);
            } else {
                alert(`Share this code with your friends: ${referralCode}`);
            }
        });
    }
</script>
<?php include 'common/bottom.php'; ?>