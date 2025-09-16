<?php
// ===== CODE START ===== (Yahan se copy karna shuru karein)
session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}
require_once 'common/config.php';
require_once 'lang/en.php'; 
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $referral_code_input = trim($_POST['referral_code']);

    if (empty($username) || empty($email) || empty($password)) {
        $error = 'All fields are required.';
    } else {
        try {
            $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = 'Email already exists.';
            } else {
                $pdo->beginTransaction();
                
                $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                $new_referral_code = 'PLZ' . strtoupper(substr(md5(uniqid()), 0, 7));
                $stmt = $pdo->prepare("INSERT INTO users (username, email, password, referral_code, referred_by_code) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$username, $email, $hashed_password, $new_referral_code, $referral_code_input ?: null]);
                $new_user_id = $pdo->lastInsertId();

                if (!empty($referral_code_input)) {
                    $stmt = $pdo->prepare("SELECT id FROM users WHERE referral_code = ?");
                    $stmt->execute([$referral_code_input]);
                    $referrer = $stmt->fetch();

                    if ($referrer) {
                        $referrer_id = $referrer['id'];
                        $reward_amount = 10.00; 

                        $stmt = $pdo->prepare("UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?");
                        $stmt->execute([$reward_amount, $referrer_id]);
                        
                        $stmt = $pdo->prepare("INSERT INTO transactions (user_id, amount, type, description) VALUES (?, ?, 'credit', 'Referral Reward')");
                        $stmt->execute([$referrer_id, $reward_amount]);

                        $stmt = $pdo->prepare("INSERT INTO referral_rewards (referrer_user_id, referred_user_id, reward_amount) VALUES (?, ?, ?)");
                        $stmt->execute([$referrer_id, $new_user_id, $reward_amount]);
                    }
                }
                
                $pdo->commit();
                $success = $lang['registration_success'];
                header('refresh:2;url=login.php');
            }
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = $lang['error_generic'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="bg-[#0A2540]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, maximum-scale=1.0">
    <title><?php echo $lang['register']; ?> - Playzor</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style> body { -webkit-user-select: none; user-select: none; } </style>
</head>
<body class="flex flex-col items-center justify-center min-h-screen p-4 text-white">
    <div class="w-full max-w-sm">
        <div class="text-center mb-8">
            <img src="logo.png" alt="Playzor Logo" class="w-32 h-32 mx-auto mb-4">
            <h1 class="text-3xl font-bold"><?php echo $lang['create_account']; ?></h1>
        </div>
        <div class="bg-[#10345A] p-8 rounded-2xl shadow-lg">
            <?php if ($error): ?><div class="bg-red-500/20 text-red-300 text-sm p-3 rounded-lg text-center mb-4"><?php echo $error; ?></div><?php endif; ?>
            <?php if ($success): ?><div class="bg-green-500/20 text-green-300 text-sm p-3 rounded-lg text-center mb-4"><?php echo $success; ?></div><?php endif; ?>
            <form action="register.php" method="POST" class="space-y-6">
                <div>
                    <label for="username" class="text-sm font-medium text-gray-300"><?php echo $lang['username']; ?></label>
                    <input type="text" name="username" required class="mt-2 w-full bg-gray-700 text-white p-3 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#00FF88]">
                </div>
                <div>
                    <label for="email" class="text-sm font-medium text-gray-300"><?php echo $lang['email']; ?></label>
                    <input type="email" name="email" required class="mt-2 w-full bg-gray-700 text-white p-3 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#00FF88]">
                </div>
                <div>
                    <label for="password" class="text-sm font-medium text-gray-300"><?php echo $lang['password']; ?></label>
                    <input type="password" name="password" required class="mt-2 w-full bg-gray-700 text-white p-3 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#00FF88]">
                </div>
                <div>
                    <label for="referral_code" class="text-sm font-medium text-gray-300"><?php echo $lang['referral_code']; ?></label>
                    <input type="text" name="referral_code" class="mt-2 w-full bg-gray-700 text-white p-3 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#00FF88]">
                </div>
                <button type="submit" class="w-full bg-[#00FF88] hover:brightness-90 text-black font-bold py-3 rounded-lg"><?php echo $lang['register']; ?></button>
            </form>
            <p class="text-center text-xs text-gray-500 mt-6">
                By signing up, you agree to our <br>
                <a href="terms.php" class="font-medium text-[#00FF88] hover:underline">Terms & Conditions</a> and 
                <a href="privacy.php" class="font-medium text-[#00FF88] hover:underline">Privacy Policy</a>.
            </p>
            <p class="text-center text-sm text-gray-400 mt-4">
                <?php echo $lang['have_account']; ?> <a href="login.php" class="font-medium text-[#00FF88] hover:underline"><?php echo $lang['login']; ?></a>
            </p>
        </div>
    </div>
    <script>document.addEventListener('contextmenu', e => e.preventDefault());</script>
</body>
</html>
<?php // ===== CODE END ===== (Yahan tak poora copy karein) ?>