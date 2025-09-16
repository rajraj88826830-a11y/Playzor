<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
include 'common/header.php';
?>
<main class="flex-1 p-4 bg-[#0A2540] text-white pb-20">
    <div class="flex items-center gap-4 mb-6">
        <a href="index.php" class="text-white text-xl"><i class="fas fa-arrow-left"></i></a>
        <h1 class="text-2xl font-bold text-[#00FF88]">Select a Mode</h1>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <a href="tournaments.php?mode=clash_squad" class="bg-[#10345A] p-5 rounded-lg text-center hover:bg-black/20 transition-all">
            <i class="fas fa-fist-raised text-5xl text-[#00FF88] mb-4"></i>
            <h2 class="text-2xl font-bold text-white">Clash Squad</h2>
        </a>
        <a href="tournaments.php?mode=lone_wolf" class="bg-[#10345A] p-5 rounded-lg text-center hover:bg-black/20 transition-all">
            <i class="fas fa-user-secret text-5xl text-[#00FF88] mb-4"></i>
            <h2 class="text-2xl font-bold text-white">Lone Wolf</h2>
        </a>
        <a href="tournaments.php?mode=full_map" class="bg-[#10345A] p-5 rounded-lg text-center hover:bg-black/20 transition-all">
            <i class="fas fa-map-marked-alt text-5xl text-[#00FF88] mb-4"></i>
            <h2 class="text-2xl font-bold text-white">Full Map</h2>
        </a>
    </div>
</main>
<?php include 'common/bottom.php'; ?>