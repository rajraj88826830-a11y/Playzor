<?php
// Is page ke liye login zaroori nahi hai
include_once 'common/config.php';
// Bhasha (language) file header mein load hoti hai
include 'common/header_static.php'; // Hum ek naya header banayenge jo session check nahi karta
?>
<main class="flex-1 p-6 bg-[#0A2540] text-white">
    <h1 class="text-2xl font-bold text-[#00FF88] mb-6">Terms & Conditions</h1>
    <div class="space-y-4 text-gray-300 bg-[#10345A] p-6 rounded-lg">
        <p>Welcome to Playzor!</p>
        <h2 class="text-xl font-semibold text-white pt-4">1. Acceptance of Terms</h2>
        <p>By accessing and using our app, you accept and agree to be bound by the terms and provision of this agreement...</p>
        
        <h2 class="text-xl font-semibold text-white pt-4">2. User Account</h2>
        <p>You are responsible for maintaining the confidentiality of your account and password...</p>

        <h2 class="text-xl font-semibold text-white pt-4">3. Prohibited Activities</h2>
        <p>You are not allowed to use any hacks, cheats, or exploits. Any fraudulent activity will result in immediate account termination...</p>

        <!-- Yahan aap apne baaki ke terms likh sakte hain -->
        
    </div>
</main>
<?php include 'common/bottom.php'; ?>```

**Ek nayi file `privacy.php` banayein.**
**Directory:** `/` (Root Folder)

```php
<?php
include_once 'common/config.php';
include 'common/header_static.php'; 
?>
<main class="flex-1 p-6 bg-[#0A2540] text-white">
    <h1 class="text-2xl font-bold text-[#00FF88] mb-6">Privacy Policy</h1>
    <div class="space-y-4 text-gray-300 bg-[#10345A] p-6 rounded-lg">
        <p>Your privacy is important to us. This policy explains what information we collect and how we use it.</p>
        
        <h2 class="text-xl font-semibold text-white pt-4">1. Information We Collect</h2>
        <p>We collect information you provide directly to us, such as when you create an account: username, email address...</p>

        <h2 class="text-xl font-semibold text-white pt-4">2. How We Use Information</h2>
        <p>We use the information we collect to operate, maintain, and provide you the features and functionality of the app...</p>

        <!-- Yahan aap apni baaki ki privacy policy likh sakte hain -->

    </div>
</main>
<?php include 'common/bottom.php'; ?>