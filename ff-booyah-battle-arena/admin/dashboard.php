<?php
/**
 * Admin Dashboard Homepage
 * Restricts access to user logs showing role === 'admin'
 */

require_once __DIR__ . '/../app/config/app.php';
require_once __DIR__ . '/../app/config/database.php';

// Authorization lock
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    die("Error 403: Forbidding access. Administrative credentials needed.");
}

$db = Database::getConnection();

// Pull dashboard counts safely
$total_users = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
$total_tournaments = $db->query("SELECT COUNT(*) FROM tournaments")->fetchColumn();
$pending_withdrawals = $db->query("SELECT COUNT(*) FROM withdrawals WHERE status = 'pending'")->fetchColumn();
$completed_withdrawals_sum = $db->query("SELECT SUM(amount) FROM withdrawals WHERE status = 'completed'")->fetchColumn() ?: 0.00;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin HQ - BOOYAH ARENA</title>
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
                <i class="fa-solid fa-screwdriver-wrench text-orange-500 animate-spin"></i> ADMIN STATION
            </a>
            <div class="flex items-center gap-6 text-sm">
                <a href="dashboard.php" class="text-orange-500 font-bold">Admin HQ</a>
                <a href="tournaments.php" class="hover:text-orange-400 font-medium">Manage Tournaments</a>
                <a href="users.php" class="hover:text-orange-400 font-medium">Users Dossier</a>
                <a href="withdrawals.php" class="hover:text-orange-400 font-medium flex items-center gap-1.5">
                    Disbursements
                    <?php if ($pending_withdrawals > 0): ?>
                        <span class="bg-red-500 text-white font-bold text-[10px] w-4.5 h-4.5 flex items-center justify-center rounded-full"><?php echo $pending_withdrawals; ?></span>
                    <?php endif; ?>
                </a>
                <a href="../public/index.php" class="bg-gray-800 text-gray-300 hover:text-white px-3 py-1.5 rounded-lg text-xs font-semibold">Public Site <i class="fa-solid fa-arrow-up-right-from-square ml-1"></i></a>
            </div>
        </div>
    </nav>

    <main class="max-w-7xl mx-auto px-6 py-12 flex-grow w-full">
        <div class="mb-10 text-left">
            <span class="text-xs bg-red-500/10 text-red-500 font-bold px-3 py-1 rounded-full border border-red-500/20 uppercase tracking-widest"><i class="fa-solid fa-fingerprint"></i> SECURED CONSOLE</span>
            <h1 class="text-3xl font-black uppercase italic tracking-wide mt-3 text-orange-500">Platform Command Dashboard</h1>
            <p class="text-gray-400 text-sm mt-1">Initialize bracket trees, track payout audits, and observe user profiles.</p>
        </div>

        <!-- Telemetry Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-10">
            <div class="bg-[#181a26] border border-gray-800 p-6 rounded-2xl flex items-center justify-between">
                <div>
                    <h3 class="text-xs text-gray-500 uppercase font-bold">Total Enlisted Profiles</h3>
                    <h1 class="text-4xl font-extrabold italic mt-1 text-gray-200"><?php echo (int)$total_users; ?></h1>
                </div>
                <div class="bg-blue-500/10 text-blue-400 p-4 rounded-xl text-2xl">
                    <i class="fa-solid fa-users"></i>
                </div>
            </div>

            <div class="bg-[#181a26] border border-gray-800 p-6 rounded-2xl flex items-center justify-between">
                <div>
                    <h3 class="text-xs text-gray-500 uppercase font-bold">Tournaments Hosted</h3>
                    <h1 class="text-4xl font-extrabold italic mt-1 text-orange-500"><?php echo (int)$total_tournaments; ?></h1>
                </div>
                <div class="bg-orange-500/10 text-orange-400 p-4 rounded-xl text-2xl">
                    <i class="fa-solid fa-gamepad"></i>
                </div>
            </div>

            <div class="bg-[#181a26] border border-gray-800 p-6 rounded-2xl flex items-center justify-between">
                <div>
                    <h3 class="text-xs text-gray-500 uppercase font-bold">Pending Cashouts</h3>
                    <h1 class="text-4xl font-extrabold italic mt-1 text-red-400"><?php echo (int)$pending_withdrawals; ?></h1>
                </div>
                <div class="bg-red-500/10 text-red-400 p-4 rounded-xl text-2xl relative">
                    <i class="fa-solid fa-circle-dollar-to-slot"></i>
                </div>
            </div>

            <div class="bg-[#181a26] border border-gray-800 p-6 rounded-2xl flex items-center justify-between">
                <div>
                    <h3 class="text-xs text-gray-500 uppercase font-bold">Winnings Disbursed</h3>
                    <h1 class="text-3xl font-extrabold italic mt-1 text-emerald-400">$<?php echo number_format($completed_withdrawals_sum, 2); ?></h1>
                </div>
                <div class="bg-emerald-500/10 text-emerald-400 p-4 rounded-xl text-2xl">
                    <i class="fa-solid fa-sack-dollar"></i>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <div class="bg-[#181a26]/80 p-6 rounded-2xl border border-gray-800 flex flex-col justify-between">
                <div>
                    <h3 class="text-lg font-bold text-gray-300 uppercase italic mb-2">Tournament Management</h3>
                    <p class="text-xs text-gray-500 leading-relaxed mb-4">Create structures, schedule match times, set reward pools, and trigger seed brackets generation.</p>
                </div>
                <a href="tournaments.php" class="bg-orange-500 hover:bg-orange-600 block text-center py-2.5 rounded-xl text-xs font-bold uppercase transition-all">
                    Configure Lobbies
                </a>
            </div>

            <div class="bg-[#181a26]/80 p-6 rounded-2xl border border-gray-800 flex flex-col justify-between">
                <div>
                    <h3 class="text-lg font-bold text-gray-300 uppercase italic mb-2">User Directory</h3>
                    <p class="text-xs text-gray-500 leading-relaxed mb-4">Read registered profiles list, character tags, communication WhatsApp contact references.</p>
                </div>
                <a href="users.php" class="bg-gray-850 hover:bg-orange-500/10 border border-orange-500/20 text-orange-500 block text-center py-2.5 rounded-xl text-xs font-bold uppercase transition-all">
                    Search Profiles
                </a>
            </div>

            <div class="bg-[#181a26]/80 p-6 rounded-2xl border border-gray-800 flex flex-col justify-between">
                <div>
                    <h3 class="text-lg font-bold text-gray-300 uppercase italic mb-2">Disbursement Requests</h3>
                    <p class="text-xs text-gray-500 leading-relaxed mb-4">Oversee user payout queues, audit receipt account coordinates, and approve pending transactions safely.</p>
                </div>
                <a href="withdrawals.php" class="bg-red-500/10 border border-red-500/20 text-red-400 hover:bg-red-500 hover:text-white block text-center py-2.5 rounded-xl text-xs font-bold uppercase transition-all">
                    Disburse funds Queue
                </a>
            </div>
        </div>
    </main>

    <footer class="bg-[#070911] border-t border-gray-900 py-6 text-center text-xs text-gray-600">
        &copy; 2026 BOOYAH COMMAND HQ. Secure administrative portal linked.
    </footer>
</body>
</html>
