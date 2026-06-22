<?php
/**
 * Administrator Users Dossier Directory
 * Lists registered players, details, and triggers secure administrative wallet credits
 */

require_once __DIR__ . '/../app/config/app.php';
require_once __DIR__ . '/../app/controllers/AdminController.php';

$admin = new AdminController();
$userModel = new User();
$walletModel = new Wallet();

$message = '';
$status = '';

// Handle Administrative direct wallet adjustments
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'adjust_wallet') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $message = "CSRF Verification failed.";
        $status = 'error';
    } else {
        $user_id = sanitize_id($_POST['user_id'] ?? 0);
        $amount = sanitize_amount($_POST['amount'] ?? 0.00);
        $details = sanitize_text($_POST['details'] ?? 'Admin balance update');

        if ($user_id && $amount != 0) {
            $success = $walletModel->recordDeposit($user_id, $amount, "Direct credit adjustment: " . $details);
            $message = $success ? "Wallet adjusted successfully." : "Error updating user wallet.";
            $status = $success ? 'success' : 'error';
        } else {
            $message = "Invalid parameters for balance correction.";
            $status = 'error';
        }
    }
}

$users = $userModel->getAllUsers();
$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users Dossier - Admin HQ</title>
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
                <a href="tournaments.php" class="hover:text-orange-400 font-medium">Manage Tournaments</a>
                <a href="users.php" class="text-orange-500 font-bold">Users Dossier</a>
                <a href="withdrawals.php" class="hover:text-orange-400 font-medium">Disbursements</a>
                <a href="../public/index.php" class="bg-gray-800 text-gray-300 hover:text-white px-3 py-1.5 rounded-lg text-xs font-semibold">Public Site <i class="fa-solid fa-arrow-up-right-from-square ml-1"></i></a>
            </div>
        </div>
    </nav>

    <main class="max-w-7xl mx-auto px-6 py-12 flex-grow w-full">
        <!-- Message panel -->
        <?php if (!empty($message)): ?>
            <div class="p-4 rounded-xl mb-8 border text-sm flex items-center gap-3 <?php echo $status === 'success' ? 'bg-emerald-500/10 border-emerald-500/20 text-emerald-400' : 'bg-red-500/10 border-red-500/20 text-red-400'; ?>">
                <i class="fa-solid <?php echo $status === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation'; ?>"></i>
                <span><?php echo sanitize_text($message); ?></span>
            </div>
        <?php endif; ?>

        <div class="mb-8">
            <h1 class="text-3xl font-black uppercase italic text-orange-500 tracking-wide">Player Directory Index</h1>
            <p class="text-gray-400 text-sm mt-1">Review character registrations and manually credit award incentives or sponsorship balances.</p>
        </div>

        <div class="bg-[#181a26] border border-gray-800 rounded-2xl overflow-hidden shadow-xl shadow-black/30">
            <?php if (empty($users)): ?>
                <div class="text-center py-16">
                    <p class="text-gray-500 text-sm">No player accounts are registered on the platform yet.</p>
                </div>
            <?php else: ?>
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#11121d] text-gray-500 text-xs font-bold uppercase tracking-wider border-b border-gray-800/80">
                            <th class="py-4 px-6">ID</th>
                            <th class="py-4 px-6">Profile Info</th>
                            <th class="py-4 px-6">Free Fire ID</th>
                            <th class="py-4 px-6">WhatsApp Line</th>
                            <th class="py-4 px-6 text-center">Wallet Balance</th>
                            <th class="py-4 px-6 text-right">Manual Correction Trigger</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-800/60 text-sm">
                        <?php foreach ($users as $user): ?>
                            <tr class="hover:bg-orange-500/5 transition-all">
                                <td class="py-4 px-6 font-mono text-gray-500 text-xs">#<?php echo (int)$user['id']; ?></td>
                                <td class="py-4 px-6">
                                    <strong class="text-gray-200 block"><?php echo sanitize_text($user['username']); ?></strong>
                                    <span class="text-xs text-gray-500 font-mono"><?php echo sanitize_text($user['email']); ?></span>
                                </td>
                                <td class="py-4 px-6">
                                    <span class="bg-[#11121d] text-gray-350 border border-gray-800 px-3 py-1.5 rounded-lg text-xs font-semibold font-mono">
                                        <?php echo sanitize_text($user['freefire_id']); ?>
                                    </span>
                                </td>
                                <td class="py-4 px-6 text-gray-300 font-mono text-xs">
                                    <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $user['whatsapp']); ?>" target="_blank" class="hover:text-orange-400 flex items-center gap-1">
                                        <i class="fa-brands fa-whatsapp text-emerald-500 text-sm"></i> <?php echo sanitize_text($user['whatsapp']); ?>
                                    </a>
                                </td>
                                <td class="py-4 px-6 text-center font-bold text-orange-400 italic">
                                    $<?php echo number_format($user['balance'], 2); ?>
                                </td>
                                <td class="py-4 px-6 text-right">
                                    <!-- Balance Correction Action Form -->
                                    <form action="users.php" method="POST" class="inline-flex gap-2 items-center">
                                        <input type="hidden" name="action" value="adjust_wallet">
                                        <input type="hidden" name="csrf_token" value="<?php echo sanitize_text($csrf_token); ?>">
                                        <input type="hidden" name="user_id" value="<?php echo (int)$user['id']; ?>">
                                        
                                        <input type="number" step="0.01" name="amount" placeholder="+/- Amount ($)" class="bg-[#11121d] border border-gray-800 rounded px-2 py-1.5 text-xs text-white placeholder-gray-600 focus:outline-none focus:border-orange-500 w-28" required>
                                        <input type="text" name="details" placeholder="Reason (e.g. Winner #1 CS)" class="bg-[#11121d] border border-gray-800 rounded px-2 py-1.5 text-xs text-white placeholder-gray-600 focus:outline-none focus:border-orange-500 w-36" required>
                                        <button type="submit" class="bg-orange-500 hover:bg-orange-600 text-white text-[11px] font-bold px-3 py-1.5 rounded transition-all uppercase italic">
                                            Mutate
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </main>

    <footer class="bg-[#070911] border-t border-gray-900 py-6 text-center text-xs text-gray-600">
        &copy; 2026 BOOYAH COMMAND HQ. Secured by transactional isolation triggers.
    </footer>
</body>
</html>
