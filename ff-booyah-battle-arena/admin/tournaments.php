<?php
/**
 * Administrator Tournament Management
 * Handles creating brackets, inserting Room credentials, and submitting match scoring
 */

require_once __DIR__ . '/../app/config/app.php';
require_once __DIR__ . '/../app/controllers/AdminController.php';

// Access validation is checked inside AdminController constructor
$admin = new AdminController();
$tournamentModel = new Tournament();
$matchModel = new MatchModel();

$message = '';
$status = '';

// Handle creating tournament
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_tournament') {
    $response = $admin->createTournament();
    $message = $response['message'];
    $status = $response['status'];
}

// Handle Bracket Generation trigger
if (isset($_GET['action']) && $_GET['action'] === 'generate_brackets' && isset($_GET['tournament_id'])) {
    $response = $admin->makeBrackets($_GET['tournament_id']);
    $message = $response['message'];
    $status = $response['status'];
}

// Handle Room specifications update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_room') {
    $match_id = sanitize_id($_POST['match_id'] ?? 0);
    $room_id = sanitize_text($_POST['room_id'] ?? '');
    $room_pass = sanitize_text($_POST['room_password'] ?? '');
    
    if ($match_id && $room_id && $room_pass) {
        $success = $matchModel->setRoomDetails($match_id, $room_id, $room_pass);
        $message = $success ? "Room details saved successfully." : "Error saving room details.";
        $status = $success ? 'success' : 'error';
    } else {
        $message = "Please populate all room identifier credentials.";
        $status = 'error';
    }
}

// Handle Match Score submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'resolve_match') {
    $response = $admin->resolveMatch();
    $message = $response['message'];
    $status = $response['status'];
}

$tournaments = $tournamentModel->getActiveTournaments();
$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Tournaments - Admin Station</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .custom-gradient {
            background: linear-gradient(135deg, #0d0f17 0%, #07080c 100%);
        }
    </style>
</head>
<body class="custom-gradient text-white font-sans min-h-screen flex flex-col justify-between">
    <nav class="bg-[#121420] border-b border-orange-500/30 px-6 py-4 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto flex justify-between items-center">
            <a href="dashboard.php" class="flex items-center gap-2 text-xl font-black italic text-orange-500 tracking-wider">
                <i class="fa-solid fa-screwdriver-wrench text-orange-500"></i> ADMIN STATION
            </a>
            <div class="flex items-center gap-6 text-sm">
                <a href="dashboard.php" class="hover:text-orange-400 font-medium">Admin HQ</a>
                <a href="tournaments.php" class="text-orange-500 font-bold">Manage Tournaments</a>
                <a href="users.php" class="hover:text-orange-400 font-medium">Users Dossier</a>
                <a href="withdrawals.php" class="hover:text-orange-400 font-medium">Disbursements</a>
                <a href="../public/index.php" class="bg-gray-800 text-gray-300 hover:text-white px-3 py-1.5 rounded-lg text-xs font-semibold">Public Site <i class="fa-solid fa-arrow-up-right-from-square ml-1"></i></a>
            </div>
        </div>
    </nav>

    <main class="max-w-7xl mx-auto px-6 py-12 flex-grow w-full">
        <!-- Message Panel -->
        <?php if (!empty($message)): ?>
            <div class="p-4 rounded-xl mb-8 border text-sm flex items-center gap-3 <?php echo $status === 'success' ? 'bg-emerald-500/10 border-emerald-500/20 text-emerald-400' : 'bg-red-500/10 border-red-500/20 text-red-400'; ?>">
                <i class="fa-solid <?php echo $status === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation'; ?>"></i>
                <span><?php echo sanitize_text($message); ?></span>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Left Panel: Create Tournament -->
            <div class="lg:col-span-1 bg-[#181a26] border border-gray-800 rounded-2xl p-6 h-fit">
                <h3 class="text-lg font-bold uppercase italic text-orange-500 mb-4 border-b border-gray-850 pb-2">
                    <i class="fa-solid fa-square-plus mr-1"></i> Launch Tournament
                </h3>

                <form action="tournaments.php" method="POST" class="space-y-4">
                    <input type="hidden" name="action" value="create_tournament">
                    <input type="hidden" name="csrf_token" value="<?php echo sanitize_text($csrf_token); ?>">

                    <div>
                        <label class="block text-xs text-gray-400 font-semibold mb-1" for="title">Tournament Title</label>
                        <input type="text" name="title" id="title" class="w-full bg-[#11121d] border border-gray-800 rounded-lg p-3 text-xs text-white focus:outline-none focus:border-orange-500" placeholder="e.g. Clash Squad Master 01" required>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs text-gray-400 font-semibold mb-1" for="prize_pool">Prize Reward ($)</label>
                            <input type="number" step="0.01" name="prize_pool" id="prize_pool" class="w-full bg-[#11121d] border border-gray-800 rounded-lg p-3 text-xs text-white focus:outline-none focus:border-orange-500" placeholder="100.00" required>
                        </div>
                        <div>
                            <label class="block text-xs text-gray-400 font-semibold mb-1" for="entry_fee">Entry Fee ($)</label>
                            <input type="number" step="0.01" name="entry_fee" id="entry_fee" class="w-full bg-[#11121d] border border-gray-800 rounded-lg p-3 text-xs text-white focus:outline-none focus:border-orange-500" placeholder="0.00 (Free)" required>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs text-gray-400 font-semibold mb-1" for="max_slots">Max Slots</label>
                            <input type="number" name="max_slots" id="max_slots" class="w-full bg-[#11121d] border border-gray-800 rounded-lg p-3 text-xs text-white focus:outline-none focus:border-orange-500" value="8" required>
                        </div>
                        <div>
                            <label class="block text-xs text-gray-400 font-semibold mb-1" for="start_time">Start Time</label>
                            <input type="datetime-local" name="start_time" id="start_time" class="w-full bg-[#11121d] border border-gray-800 rounded-lg p-3 text-xs text-white focus:outline-none focus:border-orange-500" required>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs text-gray-400 font-semibold mb-1" for="rules">Regulation Rules & Guidelines</label>
                        <textarea rows="3" name="rules" id="rules" class="w-full bg-[#11121d] border border-gray-800 rounded-lg p-3 text-xs text-white focus:outline-none focus:border-orange-500" placeholder="State maps logging, restrictions, Whatsapp contact info..."></textarea>
                    </div>

                    <button type="submit" class="w-full bg-orange-500 hover:bg-orange-600 text-white font-black py-3 px-4 rounded-xl text-xs transition-all uppercase tracking-wider italic">
                        Assemble Lobby <i class="fa-solid fa-gamepad ml-1"></i>
                    </button>
                </form>
            </div>

            <!-- Right Panel: Manage brackets & resolving states -->
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-[#181a26] border border-gray-800 rounded-2xl p-6">
                    <h3 class="text-xl font-bold uppercase italic text-orange-400 mb-6 border-b border-gray-850 pb-3">
                        <i class="fa-solid fa-sitemap mr-1"></i> Active Lobby Brackets Controls
                    </h3>

                    <?php if (empty($tournaments)): ?>
                        <p class="text-gray-500 text-sm text-center py-10">No active lobby instances found. Use the sidebar to initiate one.</p>
                    <?php else: ?>
                        <div class="space-y-6">
                            <?php foreach ($tournaments as $t): ?>
                                <div class="bg-[#11121d] border border-gray-850 p-5 rounded-xl">
                                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2 border-b border-gray-800/60 pb-3 mb-4">
                                        <div>
                                            <h4 class="font-extrabold text-orange-400 uppercase italic text-sm"><?php echo sanitize_text($t['title']); ?></h4>
                                            <span class="text-[10px] text-gray-500">Occupancy: <?php echo $t['slots_taken']; ?> / <?php echo $t['max_slots']; ?> Players</span>
                                        </div>
                                        
                                        <div class="flex gap-2">
                                            <?php if ($t['status'] === 'open'): ?>
                                                <a href="tournaments.php?action=generate_brackets&tournament_id=<?php echo (int)$t['id']; ?>" class="bg-indigo-600 hover:bg-indigo-700 text-[10px] text-white font-bold px-3 py-1.5 rounded uppercase tracking-wider italic transition-all">
                                                    Seed & Generate Brackets <i class="fa-solid fa-shuffle ml-1"></i>
                                                </a>
                                            <?php else: ?>
                                                <span class="bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 font-bold text-[10px] px-3 py-1.5 rounded uppercase tracking-wider">Seeded & Active</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <!-- Matches list inside the tournament -->
                                    <?php 
                                        $lobby_matches = $matchModel->getMatchesByTournament($t['id']);
                                    ?>
                                    <?php if (empty($lobby_matches)): ?>
                                        <p class="text-xs text-gray-600 text-center py-2">Click parameters above to seed matches.</p>
                                    <?php else: ?>
                                        <div class="space-y-4">
                                            <?php foreach ($lobby_matches as $m): ?>
                                                <div class="bg-[#171926] border border-gray-850/80 p-4 rounded-lg">
                                                    <div class="flex justify-between text-[11px] text-gray-500 mb-2">
                                                        <span>Match ID: #<?php echo (int)$m['id']; ?> | Round: <?php echo (int)$m['round']; ?> - Order: #<?php echo (int)$m['match_order']; ?></span>
                                                        <span class="font-bold text-orange-500 uppercase"><?php echo sanitize_text($m['status']); ?></span>
                                                    </div>

                                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                                        <!-- Left branch: Room ID setup -->
                                                        <form action="tournaments.php" method="POST" class="bg-[#11121d] border border-gray-850/60 p-3 rounded flex flex-col justify-between gap-2.5">
                                                            <input type="hidden" name="action" value="update_room">
                                                            <input type="hidden" name="match_id" value="<?php echo (int)$m['id']; ?>">
                                                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest"><i class="fa-solid fa-gamepad mr-1"></i> Custom match room parameters</span>
                                                            <div class="grid grid-cols-2 gap-2">
                                                                <input type="text" name="room_id" placeholder="Room ID" class="bg-[#1c1e2f] border border-gray-800 rounded p-1.5 text-[10px] text-white focus:outline-none" value="<?php echo sanitize_text($m['room_id']); ?>" required>
                                                                <input type="text" name="room_password" placeholder="Passphrase" class="bg-[#1c1e2f] border border-gray-800 rounded p-1.5 text-[10px] text-white focus:outline-none" value="<?php echo sanitize_text($m['room_password']); ?>" required>
                                                            </div>
                                                            <button type="submit" class="bg-gray-800 hover:bg-orange-500 hover:text-white text-gray-400 text-[10px] font-bold py-1 px-3 rounded uppercase transition-all">Save Details</button>
                                                        </form>

                                                        <!-- Right branch: Resolve match winner -->
                                                        <?php if ($m['status'] === 'pending'): ?>
                                                            <form action="tournaments.php" method="POST" class="bg-[#11121d] border border-gray-850/60 p-3 rounded flex flex-col justify-between gap-2.5">
                                                                <input type="hidden" name="action" value="resolve_match">
                                                                <input type="hidden" name="csrf_token" value="<?php echo sanitize_text($csrf_token); ?>">
                                                                <input type="hidden" name="match_id" value="<?php echo (int)$m['id']; ?>">
                                                                
                                                                <span class="text-[10px] font-bold text-red-500 uppercase tracking-widest"><i class="fa-solid fa-trophy mr-1"></i> Resolve winner coordinates</span>
                                                                <div class="grid grid-cols-2 gap-2">
                                                                    <select name="winner_id" class="bg-[#1c1e2f] border border-gray-800 rounded p-1.5 text-[10px] text-white focus:outline-none" required>
                                                                        <option value="">Choose Winner</option>
                                                                        <?php if ($m['player_1_id']): ?><option value="<?php echo (int)$m['player_1_id']; ?>"><?php echo sanitize_text($m['player_1_name']); ?></option><?php endif; ?>
                                                                        <?php if ($m['player_2_id']): ?><option value="<?php echo (int)$m['player_2_id']; ?>"><?php echo sanitize_text($m['player_2_name']); ?></option><?php endif; ?>
                                                                    </select>
                                                                    <input type="text" name="score" placeholder="Score: e.g. 7-4" class="bg-[#1c1e2f] border border-gray-800 rounded p-1.5 text-[10px] text-white focus:outline-none" required>
                                                                </div>
                                                                <button type="submit" class="bg-orange-500 hover:bg-orange-600 text-white text-[10px] font-extrabold py-1 px-3 rounded uppercase tracking-wider transition-all">Resolve Battle</button>
                                                            </form>
                                                        <?php else: ?>
                                                            <div class="bg-emerald-500/5 border border-emerald-500/10 p-3 rounded flex flex-col justify-center items-center text-center">
                                                                <i class="fa-solid fa-circle-check text-emerald-400 text-base mb-1"></i>
                                                                <p class="text-[11px] text-gray-300 font-bold">Winner: <span class="text-emerald-400"><?php echo sanitize_text($m['winner_name'] ?: 'BYE advance'); ?></span></p>
                                                                <span class="text-[9px] text-gray-500">Score outcome: <?php echo sanitize_text($m['score'] ?: 'N/A'); ?></span>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <footer class="bg-[#070911] border-t border-gray-900 py-6 text-center text-xs text-gray-600">
        &copy; 2026 BOOYAH COMMAND HQ. All actions run strict server-side queries.
    </footer>
</body>
</html>
