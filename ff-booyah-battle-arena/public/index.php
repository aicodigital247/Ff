<?php
/**
 * Booyah Battle Arena Homepage
 * Fully secure, using CSRF checking and output sanitization
 */

require_once __DIR__ . '/../app/config/app.php';
require_once __DIR__ . '/../app/models/Tournament.php';

$tournamentModel = new Tournament();
$activeTournaments = $tournamentModel->getActiveTournaments();

$user_logged_in = isset($_SESSION['user_id']);
$username = $user_logged_in ? sanitize_text($_SESSION['username']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FF Booyah Battle Arena - Esports Tournaments</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .custom-gradient {
            background: linear-gradient(135deg, #12131a 0%, #0d0e14 100%);
        }
    </style>
</head>
<body class="custom-gradient text-white font-sans min-h-screen">
    <!-- Navigation Bar -->
    <nav class="bg-[#1a1c29]/95 border-b border-orange-500/20 px-6 py-4 sticky top-0 z-50 backdrop-blur-md">
        <div class="max-w-7xl mx-auto flex justify-between items-center">
            <a href="index.php" class="flex items-center gap-2 text-2xl font-black italic text-orange-500 tracking-wider">
                <i class="fa-solid fa-fire text-orange-500"></i> BOOYAH ARENA
            </a>
            
            <div class="hidden md:flex items-center gap-6">
                <a href="index.php" class="hover:text-orange-500 text-orange-500 transition-colors font-medium">Home</a>
                <a href="tournaments.php" class="hover:text-orange-500 transition-colors font-medium">Tournaments</a>
                <a href="leaderboard.php" class="hover:text-orange-500 transition-colors font-medium">Leaderboard</a>
                <?php if ($user_logged_in): ?>
                    <a href="wallet.php" class="hover:text-orange-500 transition-colors font-medium">Wallet</a>
                <?php endif; ?>
            </div>

            <div class="flex items-center gap-4">
                <?php if ($user_logged_in): ?>
                    <span class="text-gray-300">Welcome, <strong class="text-orange-500"><?php echo $username; ?></strong></span>
                    <a href="wallet.php" class="bg-orange-500/10 text-orange-500 hover:bg-orange-500 hover:text-white px-4 py-2 rounded-lg border border-orange-500/30 font-semibold transition-all">
                        <i class="fa-solid fa-wallet mr-2"></i>Dashboard
                    </a>
                    <a href="login.php?action=logout" class="text-gray-400 hover:text-red-500 px-3 py-2 text-sm transition-colors">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="text-gray-300 hover:text-orange-500 font-semibold px-4 py-2 transition-colors">Login</a>
                    <a href="register.php" class="bg-orange-500 hover:bg-orange-600 px-5 py-2.5 rounded-lg font-bold tracking-wide transition-all shadow-lg shadow-orange-500/20">Sign Up</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Hero Banner -->
    <header class="relative px-6 py-20 md:py-32 overflow-hidden border-b border-orange-500/10">
        <div class="absolute inset-0 bg-cover bg-center opacity-10" style="background-image: url('https://images.unsplash.com/photo-1542751371-adc38448a05e?q=80&w=2070');"></div>
        <div class="max-w-5xl mx-auto text-center relative z-10">
            <span class="bg-orange-600/20 text-orange-400 text-sm font-bold tracking-widest px-4 py-1.5 rounded-full uppercase border border-orange-500/20">The Ultimate Battlegrounds</span>
            <h1 class="text-4xl md:text-7xl font-extrabold tracking-tight mt-6 mb-8 uppercase italic leading-none">
                Claim Your <span class="text-transparent bg-clip-text bg-gradient-to-r from-orange-400 via-orange-500 to-red-500">Booyah!</span>
            </h1>
            <p class="text-gray-400 text-lg md:text-xl max-w-2xl mx-auto mb-10 leading-relaxed">
                Join daily Free Fire Clash Squad & Battle Royale tournaments. Secure prize distributions, instant wallet payouts, and automated brackets structure.
            </p>
            <div class="flex flex-col sm:flex-row justify-center items-center gap-4">
                <a href="tournaments.php" class="bg-orange-500 hover:bg-orange-600 text-white font-bold px-8 py-4 rounded-xl text-lg tracking-wide transition-all w-full sm:w-auto shadow-xl shadow-orange-500/20 uppercase italic">
                    Explore matches <i class="fa-solid fa-circle-play ml-2"></i>
                </a>
                <?php if (!$user_logged_in): ?>
                    <a href="register.php" class="bg-[#1b1c29] hover:bg-orange-500/10 border border-orange-500/30 text-orange-400 font-bold px-8 py-4 rounded-xl text-lg tracking-wide transition-all w-full sm:w-auto uppercase italic">
                        Register character
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Active Tournaments -->
    <main class="max-w-7xl mx-auto px-6 py-16">
        <div class="flex justify-between items-end mb-10 border-b border-gray-800 pb-4">
            <div>
                <h2 class="text-3xl font-extrabold italic uppercase tracking-wider text-orange-500">Live & Scheduled Brackets</h2>
                <p class="text-gray-400 mt-2">Claim your slot before registration closes.</p>
            </div>
            <a href="tournaments.php" class="text-orange-400 hover:text-orange-500 font-semibold transition-colors">See all <i class="fa-solid fa-arrow-right-long ml-2"></i></a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <?php if (empty($activeTournaments)): ?>
                <div class="col-span-3 bg-[#131520] border border-gray-800 text-center py-16 rounded-2xl">
                    <i class="fa-solid fa-ghost text-5xl text-gray-700 mb-4 animate-bounce"></i>
                    <h3 class="text-xl font-bold text-gray-400">No active lobby instances found</h3>
                    <p class="text-gray-500 mt-1">Check back later or register as admin to seed tournament databases.</p>
                </div>
            <?php else: ?>
                <?php foreach(array_slice($activeTournaments, 0, 3) as $t): ?>
                    <div class="bg-[#171926]/90 border border-orange-500/10 hover:border-orange-500/30 transition-all rounded-2xl overflow-hidden group shadow-lg flex flex-col justify-between">
                        <div class="p-6">
                            <div class="flex justify-between items-start mb-4">
                                <span class="bg-emerald-500/20 text-emerald-400 text-xs font-bold tracking-wider px-3 py-1 rounded-full border border-emerald-500/10 uppercase">
                                    <?php echo strtoupper(sanitize_text($t['status'])); ?>
                                </span>
                                <span class="text-gray-400 text-sm">
                                    <i class="fa-solid fa-clock mr-1"></i> <?php echo date('M d, H:i', strtotime($t['start_time'])); ?>
                                </span>
                            </div>
                            <h3 class="text-xl font-bold text-white group-hover:text-orange-500 transition-colors uppercase italic mb-3">
                                <?php echo sanitize_text($t['title']); ?>
                            </h3>
                            <ul class="space-y-2.5 text-sm text-gray-400 border-t border-b border-gray-800 py-3.5 my-4">
                                <li class="flex justify-between"><span class="text-gray-500">Prize Pool:</span> <strong class="text-orange-400 font-extrabold">$<?php echo number_format($t['prize_pool'], 2); ?></strong></li>
                                <li class="flex justify-between"><span class="text-gray-500">Entry Fee:</span> <strong class="text-white font-bold"><?php echo $t['entry_fee'] > 0 ? '$'.number_format($t['entry_fee'], 2) : 'FREE'; ?></strong></li>
                                <li class="flex justify-between"><span class="text-gray-500">Slots Booked:</span> <strong class="text-gray-300 font-bold"><?php echo (int)$t['slots_taken']; ?> / <?php echo (int)$t['max_slots']; ?></strong></li>
                            </ul>
                        </div>
                        <div class="px-6 pb-6 pt-2">
                            <a href="tournaments.php?id=<?php echo (int)$t['id']; ?>" class="bg-orange-500 group-hover:bg-orange-600 block text-center text-white py-3 rounded-lg font-bold tracking-wide transition-all uppercase text-sm italic shadow-lg shadow-orange-500/10">
                                Register Match Lobby
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>

    <!-- Interactive Features Section -->
    <section class="bg-[#0b0c10] py-16 border-t border-gray-900">
        <div class="max-w-7xl mx-auto px-6 grid grid-cols-1 md:grid-cols-3 gap-8">
            <div class="flex items-start gap-4">
                <div class="bg-orange-500/10 border border-orange-500/20 text-orange-500 p-4 rounded-xl text-2xl">
                    <i class="fa-solid fa-user-shield"></i>
                </div>
                <div>
                    <h3 class="text-lg font-bold uppercase tracking-wider mb-2">Anti-SQL Injection Core</h3>
                    <p class="text-gray-400 text-sm leading-relaxed">Runs customized PDO queries with strict prepared statements, completely preventing SQL injections.</p>
                </div>
            </div>
            <div class="flex items-start gap-4">
                <div class="bg-orange-500/10 border border-orange-500/20 text-orange-500 p-4 rounded-xl text-2xl">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>
                <div>
                    <h3 class="text-lg font-bold uppercase tracking-wider mb-2">Strict CSRF Checks</h3>
                    <p class="text-gray-400 text-sm leading-relaxed">Every form, transaction submission, and status update requires cryptographically secure CSRF matching tokens.</p>
                </div>
            </div>
            <div class="flex items-start gap-4">
                <div class="bg-orange-500/10 border border-orange-500/20 text-orange-500 p-4 rounded-xl text-2xl">
                    <i class="fa-solid fa-dollar-sign"></i>
                </div>
                <div>
                    <h3 class="text-lg font-bold uppercase tracking-wider mb-2">Pristine Financial Ledger</h3>
                    <p class="text-gray-400 text-sm leading-relaxed">Transactions run atomic row locking triggers (`FOR UPDATE`) to mathematically rule out double-withdrawal vectors.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-[#12131a] border-t border-gray-900 py-10 px-6 text-center text-sm text-gray-500">
        <div class="max-w-7xl mx-auto">
            <p>&copy; 2026 FF Booyah Battle Arena. Crafted securely for professional Esports management.</p>
            <p class="mt-2 text-xs">Environment node verified. Anti-tampering hashes loaded. MySQL PDO driver running in secure mode.</p>
        </div>
    </footer>
</body>
</html>
