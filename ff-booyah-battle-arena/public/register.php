<?php
/**
 * User Registration Page
 * Shows complete forms inputs including WhatsApp contact and character IDs
 */

require_once __DIR__ . '/../app/config/app.php';
require_once __DIR__ . '/../app/controllers/AuthController.php';

$auth = new AuthController();
$message = '';
$status = '';

if (isset($_SESSION['user_id'])) {
    redirect('wallet.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $response = $auth->handleRegister();
    $message = $response['message'];
    $status = $response['status'];
}

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration - BOOYAH ARENA</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-[#0e0f15] text-white font-sans min-h-screen flex flex-col justify-between">
    <header class="p-6">
        <a href="index.php" class="text-2xl font-black italic text-orange-500 tracking-wider">
            <i class="fa-solid fa-fire text-orange-500"></i> BOOYAH ARENA
        </a>
    </header>

    <main class="w-full max-w-lg mx-auto p-6">
        <div class="bg-[#171926]/95 border border-orange-500/10 rounded-2xl p-8 shadow-xl shadow-black/40">
            <h2 class="text-3xl font-extrabold italic uppercase tracking-wider mb-2 text-center text-orange-500">Create Player Account</h2>
            <p class="text-gray-400 text-sm text-center mb-6">Register your stats to compete for real prize rewards.</p>

            <?php if (!empty($message)): ?>
                <div class="p-4 rounded-lg mb-6 border text-sm flex items-center gap-3 <?php echo $status === 'success' ? 'bg-emerald-500/10 border-emerald-500/20 text-emerald-400' : 'bg-red-500/10 border-red-500/20 text-red-400'; ?>">
                    <i class="fa-solid <?php echo $status === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation'; ?>"></i>
                    <span><?php echo sanitize_text($message); ?></span>
                </div>
            <?php endif; ?>

            <form action="register.php" method="POST" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?php echo sanitize_text($csrf_token); ?>">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-gray-400 text-sm font-semibold mb-1" for="username">Username</label>
                        <div class="relative">
                            <i class="fa-solid fa-user absolute left-4 top-1/2 -translate-y-1/2 text-gray-500 text-xs"></i>
                            <input class="w-full bg-[#11121d] border border-gray-800 rounded-xl py-3 pl-10 pr-4 focus:border-orange-500 focus:outline-none transition-all placeholder-gray-600 text-sm text-white" id="username" type="text" name="username" placeholder="e.g. BooyahKing" required>
                        </div>
                    </div>
                    <div>
                        <label class="block text-gray-400 text-sm font-semibold mb-1" for="email">Email Address</label>
                        <div class="relative">
                            <i class="fa-solid fa-envelope absolute left-4 top-1/2 -translate-y-1/2 text-gray-500 text-xs"></i>
                            <input class="w-full bg-[#11121d] border border-gray-800 rounded-xl py-3 pl-10 pr-4 focus:border-orange-500 focus:outline-none transition-all placeholder-gray-600 text-sm text-white" id="email" type="email" name="email" placeholder="example@email.com" required>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-gray-400 text-sm font-semibold mb-1" for="password">Password (Minimum 8 chars)</label>
                    <div class="relative">
                        <i class="fa-solid fa-lock absolute left-4 top-1/2 -translate-y-1/2 text-gray-500 text-xs"></i>
                        <input class="w-full bg-[#11121d] border border-gray-800 rounded-xl py-3 pl-10 pr-4 focus:border-orange-500 focus:outline-none transition-all placeholder-gray-600 text-sm text-white" id="password" type="password" name="password" placeholder="••••••••" required minlength="8">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-gray-400 text-sm font-semibold mb-1" for="freefire_id">Free Fire Name/ID</label>
                        <div class="relative">
                            <i class="fa-solid fa-crosshairs absolute left-4 top-1/2 -translate-y-1/2 text-gray-500 text-xs"></i>
                            <input class="w-full bg-[#11121d] border border-gray-800 rounded-xl py-3 pl-10 pr-4 focus:border-orange-500 focus:outline-none transition-all placeholder-gray-600 text-sm text-white" id="freefire_id" type="text" name="freefire_id" placeholder="e.g. 54329871" required>
                        </div>
                    </div>
                    <div>
                        <label class="block text-gray-400 text-sm font-semibold mb-1" for="whatsapp">WhatsApp / Phone Contact</label>
                        <div class="relative">
                            <i class="fa-solid fa-phone absolute left-4 top-1/2 -translate-y-1/2 text-gray-500 text-xs"></i>
                            <input class="w-full bg-[#11121d] border border-gray-800 rounded-xl py-3 pl-10 pr-4 focus:border-orange-500 focus:outline-none transition-all placeholder-gray-600 text-sm text-white" id="whatsapp" type="text" name="whatsapp" placeholder="e.g. +123456789" required>
                        </div>
                    </div>
                </div>

                <div class="pt-2">
                    <button class="w-full bg-orange-500 hover:bg-orange-600 text-white font-bold py-3.5 px-4 rounded-xl transition-all shadow-lg shadow-orange-500/10 uppercase italic tracking-wide text-sm" type="submit">
                        Complete Onboarding <i class="fa-solid fa-rocket ml-1"></i>
                    </button>
                </div>
            </form>

            <div class="mt-6 text-center border-t border-gray-800 pt-5">
                <p class="text-sm text-gray-400">
                    Existing profile? <a href="login.php" class="text-orange-400 hover:text-orange-300 font-bold underline">Login here</a>
                </p>
                <p class="text-[11px] text-gray-500 mt-3">
                    By onboarding, you consent that passwords are encrypted using verified secure salted hashes (BCRYPT Blowfish alg). High security standards maintained.
                </p>
            </div>
        </div>
    </main>

    <footer class="p-6 text-center text-xs text-gray-600">
        &copy; 2026 BOOYAH ARENA. All inputs are strictly scrubbed of SQL injection scripts.
    </footer>
</body>
</html>
