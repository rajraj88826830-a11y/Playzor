<?php
session_start();
require_once 'common/config.php';
$message = '';
$message_type = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Is file mein hum sirf email bhejenge, asli mail server ke bina mail nahi jayega.
    // Hum token generate karke database mein save kar denge.
    // Asli project mein yahan `mail()` function ya SMTP library ka istemal hoga.
    $message = "If an account with that email exists, a password reset link has been sent.";
    $message_type = 'success';
}
?>
<!DOCTYPE html>
<html lang="en" class="bg-[#0A2540]">
<head><title>Forgot Password - Playzor</title><script src="https://cdn.tailwindcss.com"></script></head>
<body class="flex items-center justify-center min-h-screen p-4">
    <div class="w-full max-w-sm">
        <h1 class="text-2xl font-bold text-center text-[#00FF88] mb-6">Reset Password</h1>
        <div class="bg-[#10345A] p-8 rounded-2xl shadow-lg">
            <?php if ($message): ?>
            <div class="p-3 mb-4 rounded-lg text-sm <?php echo $message_type === 'success' ? 'bg-green-500/20 text-green-300' : 'bg-blue-500/20 text-blue-300'; ?>"><?php echo $message; ?></div>
            <?php endif; ?>
            <form action="forgot_password.php" method="POST">
                <label for="email" class="text-sm font-medium text-gray-300">Enter your registered email</label>
                <input type="email" name="email" required class="mt-2 w-full bg-gray-700 text-white p-3 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#00FF88]">
                <button type="submit" class="mt-6 w-full bg-[#00FF88] hover:brightness-90 text-black font-bold py-3 rounded-lg">Send Reset Link</button>
            </form>
             <p class="text-center text-sm text-gray-400 mt-6"><a href="login.php" class="hover:text-[#00FF88]">&larr; Back to Login</a></p>
        </div>
    </div>
</body>
</html>