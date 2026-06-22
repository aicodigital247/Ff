<?php
/**
 * Administrator Withdrawal Ledger Queues
 * Oversees pending user payout claims, showing bank details, and triggering safe settlements
 */

require_once __DIR__ . '/../app/config/app.php';
require_once __DIR__ . '/../app/controllers/AdminController.php';

$admin = new AdminController();
$db = Database::getConnection();

$message = '';
$status = '';

// Handle disbursing approval action
if (isset($_GET['action']) && $_GET['action'] === 'approve' && isset($_GET['id'])) {
    $response = $admin->approveWithdrawal($_GET['id']);
    $message = $response['message'];
    $status = $response['status'];
}

// Fetch general withdrawals list (pending first)
$sql = "SELECT w.*, u.username, u.email FROM withdrawals w 
        JOIN users u ON w.user_id = u.id 
        ORDER BY CASE WHEN w.status = 'pending' THEN 0 ELSE 1 END, w.created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute();
$withdrawals = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Disbursements Ledger - Admin HQ</title>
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
                <a href="users.php" class="hover:text-orange-400 font-medium">Users Dossier</a>
                <a href="withdrawals.php" class="text-orange-500 font-bold">Disbursements</a>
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

        <div class="mb-8">
            <h1 class="text-3xl font-black uppercase italic text-orange-500 tracking-wide">Payout Claims Dispatcher</h1>
            <p class="text-gray-400 text-sm mt-1">Settle user withdrawal transactions securely. System double-check ensures safe atomic disbursements.</p>
        </div>

        <div class="bg-[#181a26] border border-gray-800 rounded-2xl overflow-hidden shadow-xl shadow-black/30">
            <?php if (empty($withdrawals)): ?>
                <p class="text-gray-500 text-sm text-center py-16">No withdrawal claims registered inside the database queues.</p>
            <?php else: ?>
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#11121d] text-gray-500 text-xs font-bold uppercase tracking-wider border-b border-gray-800/80">
                            <th class="py-4 px-6">Trx ID</th>
                            <th class="py-4 px-6">Player Account</th>
                            <th class="py-4 px-6">Cash Amount</th>
                            <th class="py-4 px-6">Gateway Preferred</th>
                            <th class="py-4 px-6">Account Coordinates</th>
                            <th class="py-4 px-6">Payout Status</th>
                            <th class="py-4 px-6 text-right">Coordinate Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-800/60 text-sm">
                        <?php foreach ($withdrawals as $w): ?>
                            <tr class="hover:bg-orange-500/5 transition-all <?php echo $w['status'] === 'pending' ? 'bg-red-500/5' : ''; ?>">
                                <td class="py-4 px-6 font-mono text-gray-500 text-xs">#WD-<?php echo (int)$m['id'] ?: (int)$w['id']; ?></td>
                                <td class="py-4 px-6">
                                    <strong class="text-gray-200 block"><?php echo sanitize_text($w['username']); ?></strong>
                                    <span class="text-xs text-gray-500 font-mono"><?php echo sanitize_text($w['email']); ?></span>
                                </td>
                                <td class="py-4 px-6 font-black italic text-red-400">
                                    $<?php echo number_format($w['amount'], 2); ?>
                                </td>
                                <td class="py-4 px-6 font-semibold uppercase text-xs text-gray-300">
                                    <?php echo sanitize_text($w['payment_method']); ?>
                                </td>
                                <td class="py-4 px-6 text-xs text-gray-400 max-w-xs break-words font-mono">
                                    <?php echo sanitize_text($w['payment_details']); ?>
                                </td>
                                <td class="py-4 px-6">
                                    <?php if ($w['status'] === 'pending'): ?>
                                        <span class="bg-red-500/20 text-red-400 text-[10px] font-bold px-2.5 py-1 rounded-full uppercase border border-red-500/20 animate-pulse">Pending</span>
                                    <?php else: ?>
                                        <span class="bg-emerald-500/20 text-emerald-400 text-[10px] font-bold px-2.5 py-1 rounded-full uppercase border border-emerald-500/20">Settled</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-4 px-6 text-right">
                                    <?php if ($w['status'] === 'pending'): ?>
                                        <a href="withdrawals.php?action=approve&id=<?php echo (int)$w['id']; ?>" class="bg-orange-500 hover:bg-orange-600 text-white font-extrabold px-4 py-2 rounded text-xs transition-all uppercase italic tracking-wider shadow-lg shadow-orange-500/15">
                                            Approve Disbursement
                                        </a>
                                    <?php else: ?>
                                        <span class="text-xs text-gray-500 italic font-medium"><i class="fa-solid fa-circle-check mr-1 text-emerald-500"></i> Done</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </main>

    <footer class="bg-[#070911] border-t border-gray-900 py-6 text-center text-xs text-gray-600">
        &copy; 2026 BOOYAH COMMAND HQ. Dual locks prevent duplicate payout emissions.
    </footer>
</body>
</html>
