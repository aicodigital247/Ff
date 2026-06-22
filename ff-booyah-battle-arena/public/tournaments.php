<?php
/**
 * Tournaments Listing & Lobbies
 * Includes detail bracket visualizers, room info, and enrollment controls
 */

require_once __DIR__ . '/../app/config/app.php';
require_once __DIR__ . '/../app/controllers/TournamentController.php';

$tournamentController = new TournamentController();
$tournamentModel = new Tournament();

$message = '';
$status = '';

// Handle Enrollment Entry
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'join') {
    $response = $tournamentController->enroll();
    $message = $response['message'];
    $status = $response['status'];
}

$id = isset($_GET['id']) ? sanitize_id($_GET['id']) : null;
$tournaments = $tournamentModel->getActiveTournaments();

$selected_tournament = null;
$matches = [];
if ($id) {
    $selected_tournament = $tournamentModel->getById($id);
    if ($selected_tournament) {
        $matches = $tournamentController->getBrackets($id);
    }
}

$csrf_token = generate_csrf_token();
$user_logged_in = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Esports Tournaments - BOOYAH ARENA</title>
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
                <a href="tournaments.php" class="hover:text-orange-500 text-orange-500 transition-colors font-medium">Tournaments</a>
                <a href="leaderboard.php" class="hover:text-orange-500 transition-colors font-medium">Leaderboard</a>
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

    <main class="max-w-7xl mx-auto px-6 py-12 flex-grow w-full">
        <?php if (!empty($message)): ?>
            <div class="max-w-4xl mx-auto p-4 rounded-xl mb-8 border text-sm flex items-center gap-3 <?php echo $status === 'success' ? 'bg-emerald-500/10 border-emerald-500/20 text-emerald-400' : 'bg-red-500/10 border-red-500/20 text-red-400'; ?>">
                <i class="fa-solid <?php echo $status === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation'; ?>"></i>
                <span><?php echo sanitize_text($message); ?></span>
            </div>
        <?php endif; ?>

        <?php if ($selected_tournament): ?>
            <!-- Tournament Detail Panel -->
            <div class="max-w-4xl mx-auto">
                <a href="tournaments.php" class="text-sm text-gray-400 hover:text-orange-500 mb-6 inline-flex items-center gap-2 transition-colors">
                    <i class="fa-solid fa-arrow-left"></i> Return to Tournaments
                </a>

                <div class="bg-[#171926] border border-orange-500/10 rounded-2xl p-8 mb-8">
                    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 border-b border-gray-800 pb-6 mb-6">
                        <div>
                            <span class="bg-orange-500/20 text-orange-400 font-bold px-3.5 py-1 text-xs rounded-full border border-orange-500/10 uppercase mb-3 inline-block">
                                status: <?php echo sanitize_text($selected_tournament['status']); ?>
                            </span>
                            <h1 class="text-3xl font-black uppercase italic tracking-wide text-orange-500">
                                <?php echo sanitize_text($selected_tournament['title']); ?>
                            </h1>
                            <p class="text-sm text-gray-400 mt-1">Starts: <?php echo date('F d, Y - H:i', strtotime($selected_tournament['start_time'])); ?> UTC</p>
                        </div>
                        <div class="bg-[#1c1e2f] border border-gray-800 rounded-xl px-5 py-4 text-center">
                            <span class="text-xs text-gray-500 block">TOTAL PRIZE</span>
                            <span class="text-2xl font-black text-emerald-400">$<?php echo number_format($selected_tournament['prize_pool'], 2); ?></span>
                        </div>
                    </div>

                    <!-- Details Grid -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                        <div class="bg-[#12131d] border border-gray-800/60 rounded-xl p-4 flex items-center gap-4">
                            <i class="fa-solid fa-dollar-sign text-orange-500 text-xl"></i>
                            <div>
                                <h4 class="text-xs text-gray-500 uppercase">Entry Fee</h4>
                                <p class="font-extrabold text-sm"><?php echo $selected_tournament['entry_fee'] > 0 ? '$'.number_format($selected_tournament['entry_fee'], 2) : 'FREE ENTRY'; ?></p>
                            </div>
                        </div>
                        <div class="bg-[#12131d] border border-gray-800/60 rounded-xl p-4 flex items-center gap-4">
                            <i class="fa-solid fa-users text-orange-500 text-xl"></i>
                            <div>
                                <h4 class="text-xs text-gray-500 uppercase">Lobby Occupancy</h4>
                                <p class="font-extrabold text-sm"><?php echo (int)$selected_tournament['slots_taken']; ?> / <?php echo (int)$selected_tournament['max_slots']; ?> Players</p>
                            </div>
                        </div>
                        <div class="bg-[#12131d] border border-gray-800/60 rounded-xl p-4 flex items-center gap-4">
                            <i class="fa-solid fa-trophy text-orange-500 text-xl"></i>
                            <div>
                                <h4 class="text-xs text-gray-500 uppercase">Platform Standard</h4>
                                <p class="font-extrabold text-sm">Clash Squad 1v1</p>
                            </div>
                        </div>
                    </div>

                    <!-- Rules -->
                    <div class="mb-8 bg-[#12131d] border border-gray-800 p-6 rounded-xl">
                        <h3 class="font-bold text-orange-400 mb-2 uppercase text-sm tracking-wider"><i class="fa-solid fa-gavel mr-1"></i> Tournament Rules</h3>
                        <p class="text-sm text-gray-400 whitespace-pre-line leading-relaxed"><?php echo sanitize_text($selected_tournament['rules'] ?: "No custom rules have been logged. Standard esports regulations apply."); ?></p>
                    </div>

                    <!-- Join Button Control -->
                    <?php if ($selected_tournament['status'] === 'open'): ?>
                        <?php if ($user_logged_in): ?>
                            <form action="tournaments.php?id=<?php echo (int)$selected_tournament['id']; ?>" method="POST" class="max-w-md bg-[#12131d] border border-orange-500/20 rounded-xl p-6">
                                <input type="hidden" name="action" value="join">
                                <input type="hidden" name="csrf_token" value="<?php echo sanitize_text($csrf_token); ?>">
                                <input type="hidden" name="tournament_id" value="<?php echo (int)$selected_tournament['id']; ?>">
                                
                                <h4 class="text-sm font-bold uppercase text-orange-400 mb-3"><i class="fa-solid fa-circle-question mr-1"></i> Register as participant</h4>
                                <div class="mb-4">
                                    <label class="block text-xs text-gray-400 font-semibold mb-1">Confirm Free Fire Character ID</label>
                                    <input type="text" name="freefire_id" class="w-full bg-[#1c1e2f] border border-gray-800 rounded-lg p-2.5 text-xs text-white focus:outline-none focus:border-orange-500" value="<?php echo sanitize_text($_SESSION['freefire_id']); ?>" required>
                                </div>
                                <button type="submit" class="w-full bg-orange-500 hover:bg-orange-600 text-xs text-white font-extrabold py-3 px-4 rounded-xl transition-all uppercase tracking-wider italic">
                                    Deduct Fee & Join Arena <i class="fa-solid fa-right-to-bracket ml-1"></i>
                                </button>
                            </form>
                        <?php else: ?>
                            <a href="login.php" class="bg-gray-800 text-gray-300 block text-center p-4 rounded-xl border border-gray-700 hover:text-white hover:border-gray-600 transition-all font-semibold">
                                <i class="fa-solid fa-lock mr-2"></i> Please Authorize Login to Register in Tournaments
                            </a>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="p-4 bg-orange-500/5 text-orange-500 text-sm font-semibold rounded-xl text-center border border-orange-500/15">
                            <i class="fa-solid fa-circle-info mr-1"></i> Registration is disabled. Tournament state is currently in <strong><?php echo strtoupper(sanitize_text($selected_tournament['status'])); ?></strong> mode.
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Live Tournament Brackets -->
                <div class="bg-[#171926] border border-gray-800/80 rounded-2xl p-6">
                    <h3 class="text-xl font-bold uppercase italic text-orange-400 mb-4 tracking-wider">
                        <i class="fa-solid fa-sitemap mr-1"></i> Arena Bracket Structure
                    </h3>
                    
                    <?php if (empty($matches)): ?>
                        <div class="text-center py-10 bg-[#12131d] rounded-xl border border-gray-800">
                            <p class="text-gray-500 text-sm">Bracketing structures haven't been seeded yet by the Admin.</p>
                            <span class="text-xs text-gray-600">Generated automatically on slot capacity lock.</span>
                        </div>
                    <?php else: ?>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <?php foreach ($matches as $match): ?>
                                <div class="bg-[#12131d] border <?php echo $match['status'] === 'completed' ? 'border-gray-800/60' : 'border-orange-500/20'; ?> rounded-xl p-4 flex flex-col justify-between">
                                    <div class="flex justify-between items-center text-xs text-gray-500 border-b border-gray-800/60 pb-2 mb-3">
                                        <span>Round: <?php echo (int)$match['round']; ?> - Order: #<?php echo (int)$match['match_order']; ?></span>
                                        <span class="font-bold <?php echo $match['status'] === 'completed' ? 'text-gray-500' : 'text-orange-500 animate-pulse'; ?>">
                                            <?php echo strtoupper(sanitize_text($match['status'])); ?>
                                        </span>
                                    </div>
                                    
                                    <div class="space-y-3">
                                        <!-- Player 1 -->
                                        <div class="flex justify-between items-center bg-[#1c1e2f] p-2 rounded-lg">
                                            <span class="text-sm flex items-center gap-2 max-w-[70%] truncate font-medium">
                                                <i class="fa-solid fa-circle text-xs text-orange-500"></i>
                                                <?php echo sanitize_text($match['player_1_name'] ?: 'unseated player'); ?>
                                            </span>
                                            <?php if ($match['winner_id'] && $match['winner_id'] == $match['player_1_id']): ?>
                                                <span class="bg-emerald-500/20 text-emerald-400 text-[10px] font-bold px-2 py-0.5 rounded uppercase border border-emerald-500/20">Winner</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-center text-xs text-gray-600 font-bold uppercase italic my-1">- VERSUS -</div>
                                        <!-- Player 2 -->
                                        <div class="flex justify-between items-center bg-[#1c1e2f] p-2 rounded-lg">
                                            <span class="text-sm flex items-center gap-2 max-w-[70%] truncate font-medium">
                                                <i class="fa-solid fa-circle text-xs text-red-500"></i>
                                                <?php echo sanitize_text($match['player_2_name'] ?: 'unseated player'); ?>
                                            </span>
                                            <?php if ($match['winner_id'] && $match['winner_id'] == $match['player_2_id']): ?>
                                                <span class="bg-emerald-500/20 text-emerald-400 text-[10px] font-bold px-2 py-0.5 rounded uppercase border border-emerald-500/20">Winner</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <?php if ($match['room_id'] && $match['status'] === 'pending' && $user_logged_in && ($_SESSION['user_id'] == $match['player_1_id'] || $_SESSION['user_id'] == $match['player_2_id'])): ?>
                                        <!-- Secured Access to Room ID and Password for contestants -->
                                        <div class="mt-4 p-3 bg-orange-500/10 border border-orange-500/30 rounded-lg text-xs">
                                            <h5 class="font-extrabold text-orange-400 mb-1"><i class="fa-solid fa-key mr-1"></i> Contestant Match Room details</h5>
                                            <p class="text-gray-300 font-bold">Room ID: <?php echo sanitize_text($match['room_id']); ?></p>
                                            <p class="text-gray-300 font-bold">Password: <?php echo sanitize_text($match['room_password']); ?></p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <!-- Lobby Lists Panel -->
            <div class="text-center max-w-4xl mx-auto mb-12">
                <span class="text-orange-500 bg-orange-500/10 border border-orange-500/20 text-xs px-3.5 py-1.5 rounded-full font-bold uppercase">eSports Arena Hub</span>
                <h1 class="text-4xl font-extrabold italic uppercase tracking-wider mt-4">Free Fire Tournament Brackets</h1>
                <p class="text-gray-400 mt-2 max-w-xl mx-auto text-sm">Select any active lobby below to enter registration checkpoints and view tournament bracket structures.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php if (empty($tournaments)): ?>
                    <div class="col-span-3 text-center py-16 bg-[#131520] border border-gray-800 rounded-2xl">
                        <i class="fa-solid fa-ghost text-5xl text-gray-700 mb-4 animate-pulse"></i>
                        <h3 class="text-xl font-bold text-gray-400">No active structures scheduled yet.</h3>
                    </div>
                <?php else: ?>
                    <?php foreach ($tournaments as $t): ?>
                        <div class="bg-[#171926]/90 border border-orange-500/10 hover:border-orange-500/30 transition-all rounded-2xl p-6 flex flex-col justify-between shadow-lg">
                            <div>
                                <div class="flex justify-between items-center mb-4">
                                    <span class="bg-orange-500/10 border border-orange-500/20 text-orange-400 font-bold text-[10px] px-2.5 py-1 rounded-full uppercase">
                                        Lobby: <?php echo sanitize_text($t['status']); ?>
                                    </span>
                                    <span class="text-xs text-gray-500"><i class="fa-solid fa-calendar mr-1"></i> <?php echo date('M d, H:i', strtotime($t['start_time'])); ?></span>
                                </div>
                                <h3 class="text-lg font-bold text-white uppercase italic truncate mb-2"><?php echo sanitize_text($t['title']); ?></h3>
                                <ul class="space-y-2 text-xs text-gray-400 border-t border-b border-gray-800/80 py-3 mb-4">
                                    <li class="flex justify-between"><span>Tournament Reward Pool</span> <strong class="text-emerald-400 font-extrabold">$<?php echo number_format($t['prize_pool'], 2); ?></strong></li>
                                    <li class="flex justify-between"><span>Registration Fee</span> <strong class="text-gray-300 font-bold"><?php echo $t['entry_fee'] > 0 ? '$'.number_format($t['entry_fee'], 2) : 'Free'; ?></strong></li>
                                    <li class="flex justify-between"><span>Lobby Slots Filled</span> <strong class="text-gray-300 font-bold"><?php echo (int)$t['slots_taken']; ?> / <?php echo (int)$t['max_slots']; ?></strong></li>
                                </ul>
                            </div>
                            <a href="tournaments.php?id=<?php echo (int)$t['id']; ?>" class="bg-orange-500 hover:bg-orange-600 block text-center text-white py-2.5 rounded-lg text-xs font-bold uppercase tracking-wider italic transition-all">
                                Open Lobby Panel
                            </a>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </main>

    <footer class="bg-[#12131a] border-t border-gray-900 py-6 px-6 text-center text-xs text-gray-500">
        &copy; 2026 BOOYAH ARENA. Prepared Statements enforce complete security configurations across all database coordinates.
    </footer>
</body>
</html>
