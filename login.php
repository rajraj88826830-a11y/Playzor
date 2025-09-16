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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = 'Email and password are required.';
    } else {
        try {
            $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            $stmt = $pdo->prepare("SELECT id, password, status FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                if ($user['status'] === 'blocked') {
                    $error = 'Your account has been blocked. Please contact support.';
                } else {
                    $_SESSION['user_id'] = $user['id'];
                    header('Location: index.php');
                    exit();
                }
            } else {
                $error = 'Invalid email or password.';
            }
        } catch (PDOException $e) {
            $error = 'Database connection error. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="bg-[#0A2540]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, maximum-scale=1.0">
    <title><?php echo $lang['login']; ?> - Playzor</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style> body { -webkit-user-select: none; user-select: none; } </style>
</head>
<body class="flex flex-col items-center justify-center min-h-screen p-4 text-white">
    <div class="w-full max-w-sm">
        <div class="text-center mb-8">
            <img src="logo.png" alt="Playzor Logo" class="w-32 h-32 mx-auto mb-4">
            <h1 class="text-3xl font-bold">Playzor</h1>
            <p class="text-gray-400"><?php echo $lang['welcome_back']; ?></p>
        </div>

        <div class="bg-[#10345A] p-8 rounded-2xl shadow-lg">
            <?php if ($error): ?>
                <div class="bg-red-500/20 border border-red-500 text-red-300 text-sm p-3 rounded-lg text-center mb-4"><?php echo $error; ?></div>
            <?php endif; ?>
            <form action="login.php" method="POST" class="space-y-6">
                <div>
                    <label for="email" class="text-sm font-medium text-gray-300"><?php echo $lang['email']; ?></label>
                    <input type="email" name="email" id="email" required class="mt-2 w-full bg-gray-700 border-gray-600 text-white p-3 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#00FF88]">
                </div>
                <div>
                    <label for="password" class="text-sm font-medium text-gray-300"><?php echo $lang['password']; ?></label>
                    <div class="relative">
                        <input type="password" name="password" id="password" required class="mt-2 w-full bg-gray-700 border-gray-600 text-white p-3 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#00FF88]">
                        <i class="fas fa-eye absolute top-1/2 right-4 -translate-y-1/2 cursor-pointer text-gray-400" id="togglePassword"></i>
                    </div>
                </div>
                <div class="text-right">
                    <a href="forgot_password.php" class="text-sm text-gray-400 hover:text-[#00FF88]">Forgot Password?</a>
                </div>
                <button type="submit" class="w-full bg-[#00FF88] hover:brightness-90 text-black font-bold py-3 rounded-lg transition duration-300"><?php echo $lang['login']; ?></button>
            </form>
            <p class="text-center text-sm text-gray-400 mt-6">
                <?php echo $lang['no_account']; ?> <a href="register.php" class="font-medium text-[#00FF88] hover:underline"><?php echo $lang['register']; ?></a>
            </p>
        </div>
    </div>
    <script>
        document.addEventListener('contextmenu', e => e.preventDefault());
        const togglePassword = document.querySelector('#togglePassword');
        const password = document.querySelector('#password');
        togglePassword.addEventListener('click', function () {
            const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
            password.setAttribute('type', type);
            this.classList.toggle('fa-eye-slash');
        });
    </script>
</body>
</html>
<?php // ===== CODE END ===== (Yahan tak poora copy karein) ?>
<?php // ... (PHP code same rahega) ... ?>
<!DOCTYPE html>
<html lang="en" class="bg-[#0A2540]">
<head>
    <!-- ... (Head ka poora code same rahega) ... -->
</head>
<body class="flex flex-col items-center justify-center min-h-screen p-4 text-white">
    <div class="w-full max-w-sm">
        <div class="text-center mb-8">
            <!-- YEH LINE SABSE ZAROORI HAI -->
            <img src="logo.png?v=<?php echo time(); ?>" alt="Playzor Logo" class="w-32 h-32 mx-auto mb-4 object-contain">
            
            <h1 class="text-3xl font-bold">Playzor</h1>
            <p class="text-gray-400"><?php echo $lang['welcome_back']; ?></p>
        </div>
        <!-- ... (Baaki ka poora form same rahega) ... -->
    </div>
    <!-- ... (Script same rahegi) ... -->
</body>
</html>