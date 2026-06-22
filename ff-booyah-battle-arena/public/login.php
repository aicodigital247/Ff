<?php
/**
 * User Login Page
 * Demonstrates strict input filtering and CSRF token defense
 */

require_once __DIR__ . '/../app/config/app.php';
require_once __DIR__ . '/../app/controllers/AuthController.php';

$auth = new AuthController();
$message = '';
$status = '';

// Handle Logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    $auth->logout();
}

// Already logged in? Redirect
if (isset($_SESSION['user_id'])) {
    redirect('wallet.php');
}

// Post request handler
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $response = $auth->handleLogin();
    $message = $response['message'];
    $status = $response['status'];
    
    if ($status === 'success') {
        redirect('wallet.php');
    }
}

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - BOOYAH ARENA</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-[#0e0f15] text-white font-sans min-h-screen flex flex-col justify-between">
    <header class="p-6">
        <a href="index.php" class="text-2xl font-black italic text-orange-500 tracking-wider">
            <i class="fa-solid fa-fire text-orange-500"></i> BOOYAH ARENA
        </a>
    </header>

    <main class="w-full max-w-md mx-auto p-6">
        <div class="bg-[#171926]/95 border border-orange-500/10 rounded-2xl p-8 shadow-xl shadow-black/40">
            <h2 class="text-3xl font-extrabold italic uppercase tracking-wider mb-2 text-center text-orange-500">Player Authorization</h2>
            <p class="text-gray-400 text-sm text-center mb-6">Enter secure credentials to join live lobbies.</p>

            <?php if (!empty($message)): ?>
                <div class="p-4 rounded-lg mb-6 border text-sm flex items-center gap-3 <?php echo $status === 'success' ? 'bg-emerald-500/10 border-emerald-500/20 text-emerald-400' : 'bg-red-500/10 border-red-500/20 text-red-400'; ?>">
                    <i class="fa-solid <?php echo $status === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation'; ?>"></i>
                    <span><?php echo sanitize_text($message); ?></span>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST" class="space-y-5">
                <!-- CSRF Token Input -->
                <input type="hidden" name="csrf_token" value="<?php echo sanitize_text($csrf_token); ?>">

                <div>
                    <label class="block text-gray-400 text-sm font-semibold mb-2" for="email">Security Email</label>
                    <div class="relative">
                        <i class="fa-solid fa-envelope absolute left-4 top-1/2 -translate-y-1/2 text-gray-500"></i>
                        <input class="w-full bg-[#11121d] border border-gray-800 rounded-xl py-3.5 pl-11 pr-4 focus:border-orange-500 focus:outline-none transition-all placeholder-gray-600 text-white" id="email" type="email" name="email" placeholder="email@address.com" required>
                    </div>
                </div>

                <div>
                    <div class="flex justify-between mb-2">
                        <label class="block text-gray-400 text-sm font-semibold" for="password">Password</label>
                    </div>
                    <div class="relative">
                        <i class="fa-solid fa-lock absolute left-4 top-1/2 -translate-y-1/2 text-gray-500"></i>
                        <input class="w-full bg-[#11121d] border border-gray-800 rounded-xl py-3.5 pl-11 pr-4 focus:border-orange-500 focus:outline-none transition-all placeholder-gray-600 text-white" id="password" type="password" name="password" placeholder="••••••••" required>
                    </div>
                </div>

                <button class="w-full bg-orange-500 hover:bg-orange-600 text-white font-bold py-3.5 px-4 rounded-xl transition-all shadow-lg shadow-orange-500/10 uppercase italic tracking-wide" type="submit">
                    Unlock Account <i class="fa-solid fa-circle-right ml-1"></i>
                </button>
            </form>

            <div class="mt-8 text-center border-t border-gray-800 pt-6">
                <p class="text-sm text-gray-400">
                    New character registration? <a href="register.php" class="text-orange-400 hover:text-orange-300 font-bold underline">Create profile</a>
                </p>
                <!-- Access reminder -->
                <div class="mt-4 bg-[#11121d] text-xs text-orange-500/70 p-3 rounded-lg border border-orange-500/10 flex items-center justify-center gap-2">
                    <i class="fa-solid fa-shield"></i>
                    <span>PDO prepared bindings protect this verification line.</span>
                </div>
            </div>
        </div>
    </main>

    <footer class="p-6 text-center text-xs text-gray-600">
        &copy; 2026 BOOYAH ARENA. All user operations are end-to-end monitored.
    </footer>
</body>
</html>
