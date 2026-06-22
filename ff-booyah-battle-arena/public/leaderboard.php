<?php
/**
 * Leaderboards page
 * Pulls sorted list of top players in Booyah Arena securely
 */

require_once __DIR__ . '/../app/config/app.php';
require_once __DIR__ . '/../app/models/User.php';

$userModel = new User();
$users = $userModel->getAllUsers();

// Limit lists to top 15 ranks
$top_players = array_slice($users, 0, 15);
$user_logged_in = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Champions Leaderboard - BOOYAH ARENA</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .custom-gradient {
            background: linear-gradient(135deg, #12131a 0%, #0d0e14 100%);
        }
    </style>
</head>
<body class="custom-gradient text-white font-sans min-h-screen flex flex-col justify-between">
    <nav class="bg-[#1a1c29]/95 border-b border-orange-500/20 px-6 py-4 sticky top-0 z-50 backdrop-blur-md">
        <div class="max-w-7xl mx-auto flex justify-between items-center">
            <a href="index.php" class="flex items-center gap-2 text-2xl font-black italic text-orange-500 tracking-wider">
                <i class="fa-solid fa-fire text-orange-500"></i> BOOYAH ARENA
            </a>
            
            <div class="hidden md:flex items-center gap-6">
                <a href="index.php" class="hover:text-orange-500 transition-colors font-medium">Home</a>
                <a href="tournaments.php" class="hover:text-orange-500 transition-colors font-medium">Tournaments</a>
                <a href="leaderboard.php" class="hover:text-orange-500 text-orange-500 transition-colors font-medium">Leaderboard</a>
                <?php if ($user_logged_in): ?>
                    <a href="wallet.php" class="hover:text-orange-500 transition-colors font-medium">Wallet</a>
                <?php endif; ?>
            </div>

            <div class="flex items-center gap-4">
                <?php if ($user_logged_in): ?>
                    <span class="text-gray-300">Welcome, <strong class="text-orange-500"><?php echo sanitize_text($_SESSION['username']); ?></strong></span>
                    <a href="login.php?action=logout" class="text-gray-400 hover:text-red-500 px-3 py-2 text-sm transition-colors">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="text-gray-300 hover:text-orange-500 text-sm font-semibold px-4 py-2 transition-all">Login</a>
                    <a href="register.php" class="bg-orange-500 hover:bg-orange-600 px-4 py-2 rounded-lg text-sm font-bold tracking-wide transition-all uppercase italic">Sign Up</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <main class="max-w-4xl mx-auto px-6 py-12 flex-grow w-full">
        <div class="text-center mb-10">
            <span class="text-xs bg-orange-500/10 text-orange-400 font-bold px-3 py-1.5 rounded-full border border-orange-500/20 uppercase tracking-widest">Hall of Fame</span>
            <h1 class="text-4xl font-extrabold italic uppercase tracking-wider text-orange-500 mt-3 flex items-center justify-center gap-2">
                <i class="fa-solid fa-trophy mr-1 animate-pulse"></i> Champions Leaderboard
            </h1>
            <p class="text-gray-400 mt-2 text-sm">Rankings are updated based on top accumulated eSports arena winnings.</p>
        </div>

        <div class="bg-[#171926] border border-gray-800 rounded-2xl overflow-hidden shadow-xl shadow-black/30">
            <?php if (empty($top_players)): ?>
                <div class="text-center py-16">
                    <p class="text-gray-500 text-sm">No player records are available on the rankings database yet.</p>
                </div>
            <?php else: ?>
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#11121d] text-gray-500 text-xs font-bold uppercase tracking-wider border-b border-gray-800/80">
                            <th class="py-4 px-6 text-center">Rank</th>
                            <th class="py-4 px-6">Contestant Name</th>
                            <th class="py-4 px-6">Free Fire Tag</th>
                            <th class="py-3 px-6 text-right">Account Balance</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-800/60 text-sm">
                        <?php $rank = 1; foreach ($top_players as $player): ?>
                            <tr class="hover:bg-orange-500/5 transition-all">
                                <td class="py-4 px-6 text-center font-bold">
                                    <?php if ($rank === 1): ?>
                                        <span class="bg-yellow-500/10 text-yellow-400 px-2.5 py-1 rounded border border-yellow-500/25">1st</span>
                                    <?php elseif ($rank === 2): ?>
                                        <span class="bg-slate-400/15 text-slate-300 px-2.5 py-1 rounded border border-slate-400/20">2nd</span>
                                    <?php elseif ($rank === 3): ?>
                                        <span class="bg-amber-700/20 text-amber-600 px-2.5 py-1 rounded border border-amber-600/15">3rd</span>
                                    <?php else: ?>
                                        <span class="text-gray-500">#<?php echo $rank; ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-4 px-6 font-bold text-gray-200">
                                    <?php echo sanitize_text($player['username']); ?>
                                </td>
                                <td class="py-4 px-6 font-mono text-gray-400 text-xs">
                                    <i class="fa-solid fa-gamepad mr-1.5 text-orange-500/50"></i><?php echo sanitize_text($player['freefire_id']); ?>
                                </td>
                                <td class="py-4 px-6 text-right font-black italic text-emerald-400">
                                    $<?php echo number_format($player['balance'], 2); ?>
                                </td>
                            </tr>
                        <?php $rank++; endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </main>

    <footer class="bg-[#12131a] border-t border-gray-900 py-6 px-6 text-center text-xs text-gray-500">
        &copy; 2026 BOOYAH ARENA. Rankings calculated safely via SQL aggregation procedures without exposure.
    </footer>
</body>
</html>
