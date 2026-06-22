<?php
/**
 * User Wallet Dashboard
 * Fully prepared statement connections, secure CSRF protections, and layout
 */

require_once __DIR__ . '/../app/config/app.php';
require_once __DIR__ . '/../app/controllers/WalletController.php';
require_once __DIR__ . '/../app/models/User.php';

if (!isset($_SESSION['user_id'])) {
    redirect('login.php');
}

$userModel = new User();
$walletController = new WalletController();
$walletModel = new Wallet();

$user_id = $_SESSION['user_id'];
$user = $userModel->findById($user_id);

$message = '';
$status = '';

// Handle Withdrawal requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'withdraw') {
    $response = $walletController->handleWithdrawal();
    $message = $response['message'];
    $status = $response['status'];
    
    // Refresh user balance following transaction logs
    $user = $userModel->findById($user_id);
}

$transactions = $walletModel->getTransactionHistory($user_id);
$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wallet Portal - BOOYAH ARENA</title>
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
                <a href="leaderboard.php" class="hover:text-orange-500 transition-colors font-medium">Leaderboard</a>
                <a href="wallet.php" class="hover:text-orange-500 text-orange-500 transition-colors font-medium">Wallet</a>
            </div>

            <div class="flex items-center gap-4">
                <span class="text-gray-300">Welcome, <strong class="text-orange-500"><?php echo sanitize_text($user['username']); ?></strong></span>
                <a href="login.php?action=logout" class="text-gray-400 hover:text-red-500 px-3 py-2 text-sm transition-colors">Logout</a>
            </div>
        </div>
    </nav>

    <main class="max-w-7xl mx-auto px-6 py-12 flex-grow w-full grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Message panel -->
        <?php if (!empty($message)): ?>
            <div class="lg:col-span-3 p-4 rounded-xl border text-sm flex items-center gap-3 <?php echo $status === 'success' ? 'bg-emerald-500/10 border-emerald-500/20 text-emerald-400' : 'bg-red-500/10 border-red-500/20 text-red-400'; ?>">
                <i class="fa-solid <?php echo $status === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation'; ?>"></i>
                <span><?php echo sanitize_text($message); ?></span>
            </div>
        <?php endif; ?>

        <!-- Balance Info Card -->
        <div class="lg:col-span-1 space-y-6">
            <div class="bg-gradient-to-r from-orange-600 to-red-600 rounded-2xl p-6 shadow-xl shadow-orange-500/5 border border-orange-500/20 relative overflow-hidden">
                <div class="absolute -right-6 -bottom-6 opacity-10 text-9xl font-black italic">FF</div>
                <h3 class="text-xs font-bold tracking-widest uppercase text-white/70 mb-1">Available Arena Funds</h3>
                <h1 class="text-5xl font-black italic tracking-wide text-white">$<?php echo number_format($user['balance'], 2); ?></h1>
                
                <div class="mt-6 border-t border-white/15 pt-4">
                    <p class="text-xs text-white/80">Secured character tag: <span class="font-extrabold text-white"><?php echo sanitize_text($user['freefire_id']); ?></span></p>
                </div>
            </div>

            <!-- Initiate Withdrawal Form -->
            <div class="bg-[#171926] border border-gray-800 rounded-2xl p-6">
                <h3 class="text-lg font-black uppercase italic text-orange-500 mb-4 tracking-wider"><i class="fa-solid fa-money-bill-transfer mr-1"></i> Cash-out winnings</h3>
                
                <form action="wallet.php" method="POST" class="space-y-4">
                    <input type="hidden" name="action" value="withdraw">
                    <input type="hidden" name="csrf_token" value="<?php echo sanitize_text($csrf_token); ?>">

                    <div>
                        <label class="block text-xs text-gray-400 font-semibold mb-1" for="amount">Payout Amount ($)</label>
                        <input type="number" step="0.01" min="5.00" name="amount" id="amount" class="w-full bg-[#11121d] border border-gray-800 rounded-lg p-3 text-xs text-white focus:outline-none focus:border-orange-500" placeholder="Minimum $5.00" required>
                    </div>

                    <div>
                        <label class="block text-xs text-gray-400 font-semibold mb-1" for="payment_method">Preferred Payout Gateway</label>
                        <select name="payment_method" id="payment_method" class="w-full bg-[#11121d] border border-gray-800 rounded-lg p-3 text-xs text-white focus:outline-none focus:border-orange-500" required>
                            <option value="PayPal">PayPal Balance Transfer</option>
                            <option value="Skrill">Skrill e-Wallet</option>
                            <option value="LocalBank">Local Bank Direct Transfer</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs text-gray-400 font-semibold mb-1" for="payment_details">Receipt Details / Account Coordinates</label>
                        <textarea rows="3" name="payment_details" id="payment_details" class="w-full bg-[#11121d] border border-gray-800 rounded-lg p-3 text-xs text-white focus:outline-none focus:border-orange-500" placeholder="e.g. account Name, Bank code, IBAN, or paypal address" required></textarea>
                    </div>

                    <button type="submit" class="w-full bg-orange-500 hover:bg-orange-600 text-white font-extrabold py-3 px-4 rounded-xl text-xs transition-all uppercase tracking-wider italic">
                        Process Payout <i class="fa-solid fa-angles-right ml-1"></i>
                    </button>
                </form>
            </div>
        </div>

        <!-- Statements historical lists -->
        <div class="lg:col-span-2 bg-[#171926] border border-gray-800 rounded-2xl p-6">
            <h3 class="text-xl font-bold uppercase italic text-orange-400 mb-6 tracking-wider border-b border-gray-800 pb-3">
                <i class="fa-solid fa-list-ul mr-1"></i> Financial Account Logs
            </h3>

            <?php if (empty($transactions)): ?>
                <div class="text-center py-16 bg-[#12131d] rounded-xl border border-gray-800">
                    <i class="fa-solid fa-receipt text-4xl text-gray-700 mb-3 animate-pulse"></i>
                    <p class="text-gray-500 text-sm">No transaction historical logs available for this character profile.</p>
                </div>
            <?php else: ?>
                <div class="space-y-4 max-h-[600px] overflow-y-auto pr-2">
                    <?php foreach ($transactions as $tx): ?>
                        <div class="bg-[#12131d] border border-gray-800/80 p-4 rounded-xl flex items-center justify-between gap-4 hover:border-gray-800 transition-colors">
                            <div class="flex items-center gap-3">
                                <?php if ($tx['amount'] >= 0): ?>
                                    <div class="bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 p-2.5 rounded-lg text-lg">
                                        <i class="fa-solid fa-arrow-trend-up"></i>
                                    </div>
                                <?php else: ?>
                                    <div class="bg-red-500/10 border border-red-500/20 text-red-400 p-2.5 rounded-lg text-lg">
                                        <i class="fa-solid fa-arrow-trend-down"></i>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <p class="text-xs font-bold text-gray-300"><?php echo sanitize_text($tx['details'] ?: 'Generic transfer'); ?></p>
                                    <span class="text-[10px] text-gray-500"><?php echo date('Y-m-d H:i:s', strtotime($tx['created_at'])); ?></span>
                                </div>
                            </div>
                            <strong class="<?php echo $tx['amount'] >= 0 ? 'text-emerald-400' : 'text-red-400'; ?> text-lg italic uppercase">
                                <?php echo $tx['amount'] >= 0 ? '+' : ''; ?>$<?php echo number_format($tx['amount'], 2); ?>
                            </strong>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <footer class="bg-[#12131a] border-t border-gray-900 py-6 px-6 text-center text-xs text-gray-500">
        &copy; 2026 BOOYAH ARENA. Automated system locks guarantee perfect financial ledger safety.
    </footer>
</body>
</html>
