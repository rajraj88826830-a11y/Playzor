<?php
// ===== CODE START ===== (Yahan se copy karna shuru karein)
require_once 'common/config.php';
$message = "";

// Check if the form has been submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = new PDO("mysql:host=" . DB_HOST, DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
        
        $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // All table creation queries
        $sql_queries = [
            "CREATE TABLE IF NOT EXISTS `admin` (`id` int(11) NOT NULL AUTO_INCREMENT,`username` varchar(50) NOT NULL,`password` varchar(255) NOT NULL,PRIMARY KEY (`id`)) ENGINE=InnoDB;",
            "CREATE TABLE IF NOT EXISTS `users` (`id` int(11) NOT NULL AUTO_INCREMENT,`username` varchar(50) NOT NULL,`email` varchar(100) NOT NULL,`password` varchar(255) NOT NULL,`wallet_balance` decimal(10,2) NOT NULL DEFAULT 0.00,`status` enum('active','blocked') NOT NULL DEFAULT 'active',`language` varchar(5) NOT NULL DEFAULT 'en',`upi_id` varchar(255) DEFAULT NULL,`game_id` varchar(100) DEFAULT NULL,`game_name` varchar(100) DEFAULT NULL,`referral_code` varchar(20) DEFAULT NULL,`referred_by_code` varchar(20) DEFAULT NULL,`created_at` timestamp NOT NULL DEFAULT current_timestamp(),PRIMARY KEY (`id`),UNIQUE KEY `email` (`email`),UNIQUE KEY `referral_code` (`referral_code`)) ENGINE=InnoDB;",
            "CREATE TABLE IF NOT EXISTS `tournaments` (`id` int(11) NOT NULL AUTO_INCREMENT,`title` varchar(255) NOT NULL,`game_name` varchar(100) NOT NULL,`main_mode` varchar(50) DEFAULT NULL,`sub_mode` varchar(50) DEFAULT NULL,`back_to_back_matches` int(2) DEFAULT 1,`entry_fee` decimal(10,2) NOT NULL,`prize_pool` decimal(10,2) NOT NULL,`winning_prize` decimal(10,2) DEFAULT NULL,`per_kill_prize` decimal(10,2) DEFAULT NULL,`description_rules` text DEFAULT NULL,`match_time` datetime NOT NULL,`room_id` varchar(100) DEFAULT NULL,`room_password` varchar(100) DEFAULT NULL,`commission_percentage` int(3) NOT NULL DEFAULT 20,`banner_image_url` varchar(255) DEFAULT NULL,`map_name` varchar(50) DEFAULT NULL,`max_players` int(4) NOT NULL DEFAULT 48,`status` enum('Upcoming','Ongoing','Completed','Cancelled') NOT NULL DEFAULT 'Upcoming',`winner_id` int(11) DEFAULT NULL,`created_at` timestamp NOT NULL DEFAULT current_timestamp(),PRIMARY KEY (`id`)) ENGINE=InnoDB;",
            "CREATE TABLE IF NOT EXISTS `participants` (`id` int(11) NOT NULL AUTO_INCREMENT,`user_id` int(11) NOT NULL,`tournament_id` int(11) NOT NULL,`game_id` varchar(100) DEFAULT NULL,`game_name` varchar(100) DEFAULT NULL,`joined_at` timestamp NOT NULL DEFAULT current_timestamp(),PRIMARY KEY (`id`),UNIQUE KEY `user_tournament` (`user_id`,`tournament_id`)) ENGINE=InnoDB;",
            "CREATE TABLE IF NOT EXISTS `transactions` (`id` int(11) NOT NULL AUTO_INCREMENT,`user_id` int(11) NOT NULL,`amount` decimal(10,2) NOT NULL,`type` enum('credit','debit') NOT NULL,`status` enum('Pending','Completed','Rejected') NOT NULL DEFAULT 'Completed',`description` varchar(255) NOT NULL,`created_at` timestamp NOT NULL DEFAULT current_timestamp(),PRIMARY KEY (`id`),KEY `user_id` (`user_id`)) ENGINE=InnoDB;",
            "CREATE TABLE IF NOT EXISTS `deposits` (`id` int(11) NOT NULL AUTO_INCREMENT,`user_id` int(11) NOT NULL,`amount` decimal(10,2) NOT NULL,`transaction_id` int(11) DEFAULT NULL,`transaction_id_upi` varchar(255) DEFAULT NULL,`status` enum('Pending','Completed','Rejected') NOT NULL DEFAULT 'Pending',`rejection_reason` varchar(255) DEFAULT NULL,`created_at` timestamp NOT NULL DEFAULT current_timestamp(),PRIMARY KEY (`id`),KEY `user_id` (`user_id`)) ENGINE=InnoDB;",
            "CREATE TABLE IF NOT EXISTS `withdrawals` (`id` int(11) NOT NULL AUTO_INCREMENT,`user_id` int(11) NOT NULL,`amount` decimal(10,2) NOT NULL,`transaction_id` int(11) DEFAULT NULL,`status` enum('Pending','Completed','Rejected') NOT NULL DEFAULT 'Pending',`rejection_reason` varchar(255) DEFAULT NULL,`created_at` timestamp NOT NULL DEFAULT current_timestamp(),PRIMARY KEY (`id`),KEY `user_id` (`user_id`)) ENGINE=InnoDB;",
            "CREATE TABLE IF NOT EXISTS `app_settings` (`id` int(11) NOT NULL AUTO_INCREMENT,`setting_key` varchar(100) NOT NULL,`setting_value` text DEFAULT NULL,PRIMARY KEY (`id`),UNIQUE KEY `setting_key` (`setting_key`)) ENGINE=InnoDB;",
            "CREATE TABLE IF NOT EXISTS `game_modes` (`id` int(11) NOT NULL AUTO_INCREMENT,`mode_key` varchar(50) NOT NULL,`display_name` varchar(100) NOT NULL,`image_url` varchar(255) DEFAULT NULL,`is_active` tinyint(1) NOT NULL DEFAULT 1,`sort_order` int(11) NOT NULL DEFAULT 0,PRIMARY KEY (`id`),UNIQUE KEY `mode_key` (`mode_key`)) ENGINE=InnoDB;",
            "CREATE TABLE IF NOT EXISTS `password_resets` (`id` int(11) NOT NULL AUTO_INCREMENT,`email` varchar(100) NOT NULL,`token` varchar(255) NOT NULL,`expires_at` datetime NOT NULL,PRIMARY KEY (`id`),KEY `email` (`email`)) ENGINE=InnoDB;",
            "CREATE TABLE IF NOT EXISTS `referral_rewards` (`id` int(11) NOT NULL AUTO_INCREMENT,`referrer_user_id` int(11) NOT NULL,`referred_user_id` int(11) NOT NULL,`reward_amount` decimal(10,2) NOT NULL,`created_at` timestamp NOT NULL DEFAULT current_timestamp(),PRIMARY KEY (`id`),KEY `referrer_user_id` (`referrer_user_id`)) ENGINE=InnoDB;",
            "CREATE TABLE IF NOT EXISTS `support_messages` (`id` int(11) NOT NULL AUTO_INCREMENT,`user_id` int(11) NOT NULL,`message` text NOT NULL,`sent_by` enum('user','admin') NOT NULL,`is_read` tinyint(1) NOT NULL DEFAULT 0,`created_at` timestamp NOT NULL DEFAULT current_timestamp(),PRIMARY KEY (`id`),KEY `user_id` (`user_id`)) ENGINE=InnoDB;"
        ];

        foreach ($sql_queries as $sql) { $pdo->exec($sql); }

        // Default admin user
        $admin_user = 'admin';
        $admin_pass = password_hash('admin123', PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("INSERT INTO admin (username, password) VALUES (?, ?) ON DUPLICATE KEY UPDATE username=username;");
        $stmt->execute([$admin_user, $admin_pass]);
        
        $message = "<p style='color: #00FF88;'>✅ Installation complete! Redirecting to login...</p><p style='color: #dc3545; font-weight: bold;'>IMPORTANT: Please delete this 'install.php' file now.</p>";
        header("refresh:3;url=login.php");

    } catch (PDOException $e) {
        $message = "<div style='color: #dc3545;'><strong>Database Error:</strong> " . $e->getMessage() . "</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Playzor - Installation</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-[#0A2540] text-gray-200 flex items-center justify-center min-h-screen">
    <div class="w-full max-w-lg p-8 space-y-6 bg-[#10345A] rounded-lg shadow-md">
        <h1 class="text-2xl font-bold text-center text-[#00FF88]">Playzor Setup</h1>
        <?php if (!empty($message)): ?>
            <div class="bg-gray-700 p-4 rounded-lg text-sm text-center"><?php echo $message; ?></div>
        <?php else: ?>
            <p class="text-center text-gray-400">Click the button below to set up the database and all required tables for the Playzor app.</p>
            <form action="install.php" method="POST">
                <button type="submit" class="w-full px-4 py-3 font-bold text-black bg-[#00FF88] rounded-lg hover:brightness-90 transition-all focus:outline-none focus:ring-2 focus:ring-[#00FF88]">
                    Start Installation
                </button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
<?php // ===== CODE END ===== (Yahan tak poora copy karein) ?>