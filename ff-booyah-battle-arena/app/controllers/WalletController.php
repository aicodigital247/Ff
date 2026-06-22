<?php
/**
 * WalletController
 * Handles deposit auditing and player withdrawal processing
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../models/Wallet.php';

class WalletController {
    private $walletModel;

    public function __construct() {
        $this->walletModel = new Wallet();
    }

    /**
     * Submit user withdrawal request
     */
    public function handleWithdrawal() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return ['status' => 'error', 'message' => 'Invalid request method.'];
        }

        if (!isset($_SESSION['user_id'])) {
            return ['status' => 'error', 'message' => 'Authentication required.'];
        }

        // Validate CSRF
        if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
            return ['status' => 'error', 'message' => 'Anti-CSRF validation failed. Refresh the page and try again.'];
        }

        $user_id = $_SESSION['user_id'];
        $amount = sanitize_amount($_POST['amount'] ?? 0.00);
        $payment_method = sanitize_text($_POST['payment_method'] ?? '');
        $payment_details = sanitize_text($_POST['payment_details'] ?? '');

        if (!$amount || $amount < 5.00) {
            return ['status' => 'error', 'message' => 'The minimum withdrawal threshold is $5.00.'];
        }

        if (empty($payment_method) || empty($payment_details)) {
            return ['status' => 'error', 'message' => 'Please provide valid payout coordinates.'];
        }

        // Run the locked atomic database transaction
        $result = $this->walletModel->submitWithdrawal($user_id, $amount, $payment_method, $payment_details);

        if ($result === true) {
            return [
                'status' => 'success', 
                'message' => 'Your withdrawal request has been received. Our admin team will disburse payments within 24 hours.'
            ];
        } else {
            return ['status' => 'error', 'message' => $result]; // $result conveys transaction failure details
        }
    }

    /**
     * Submit simulated payment gateway deposits (Secure Webhook Mimic)
     */
    public function receiveMockDeposit() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return ['status' => 'error', 'message' => 'Invalid webhook method.'];
        }

        // Validate webhook authentication header (e.g. secret hash match)
        $headers = getallheaders();
        $auth_token = $headers['X-Gateway-Signature'] ?? '';
        
        if ($auth_token !== hash_hmac('sha256', 'deposit_event', 'GATEWAY_SECRET_KEY')) {
            return ['status' => 'error', 'message' => 'Unauthorized payment callback signatures.'];
        }

        $user_id = sanitize_id($_POST['user_id'] ?? 0);
        $amount = sanitize_amount($_POST['amount'] ?? 0);
        $reference = sanitize_text($_POST['tx_reference'] ?? '');

        if (!$user_id || !$amount || $amount <= 0) {
            return ['status' => 'error', 'message' => 'Invalid payment callback structure.'];
        }

        $success = $this->walletModel->recordDeposit($user_id, $amount, "Secured gateway credit Ref: " . $reference);
        if ($success) {
            return ['status' => 'success', 'message' => 'Balance deposited successfully.'];
        } else {
            return ['status' => 'error', 'message' => 'Database callback failure.'];
        }
    }
}
