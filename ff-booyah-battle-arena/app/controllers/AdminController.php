<?php
/**
 * AdminController
 * Oversees administrative capabilities: creating tournaments, resolving disputes, and executing payouts.
 * Requires strict role checks ('admin').
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../models/Tournament.php';
require_once __DIR__ . '/../models/Match.php';
require_once __DIR__ . '/../models/User.php';

class AdminController {
    private $tournamentModel;
    private $matchModel;
    private $userModel;
    private $db;

    public function __construct() {
        $this->tournamentModel = new Tournament();
        $this->matchModel = new MatchModel();
        $this->userModel = new User();
        $this->db = Database::getConnection();

        // Enforce secure administrative authorization
        $this->enforceAdmin();
    }

    private function enforceAdmin() {
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            error_log("Unauthorized accessibility attempt by IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'Unknown'));
            header('HTTP/1.1 403 Forbidden');
            die("Access Denied: You do not have permissions to access the Administrator dashboard.");
        }
    }

    /**
     * Create a Free Fire tournament securely
     */
    public function createTournament() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return ['status' => 'error', 'message' => 'Invalid request method.'];
        }

        if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
            return ['status' => 'error', 'message' => 'CSRF verification failed.'];
        }

        $title = sanitize_text($_POST['title'] ?? '');
        $prize_pool = sanitize_amount($_POST['prize_pool'] ?? 0.00);
        $entry_fee = sanitize_amount($_POST['entry_fee'] ?? 0.00);
        $max_slots = sanitize_id($_POST['max_slots'] ?? 8);
        $start_time = sanitize_text($_POST['start_time'] ?? '');
        $rules = sanitize_text($_POST['rules'] ?? '');

        if (empty($title) || $prize_pool <= 0 || $max_slots <= 1 || empty($start_time)) {
            return ['status' => 'error', 'message' => 'Required parameters are missing or formatted incorrectly.'];
        }

        $success = $this->tournamentModel->create($title, $prize_pool, $entry_fee, $max_slots, 'open', $start_time, $rules);
        if ($success) {
            return ['status' => 'success', 'message' => 'Tournament created on the lobby portal successfully!'];
        } else {
            return ['status' => 'error', 'message' => 'Database error executing tournament creation.'];
        }
    }

    /**
     * Trigger automatic bracket generation for a tournament that is full
     */
    public function makeBrackets($tournament_id) {
        $clean_t_id = sanitize_id($tournament_id);
        if (!$clean_t_id) {
            return ['status' => 'error', 'message' => 'Invalid tournament selection.'];
        }

        $success = $this->matchModel->generateBrackets($clean_t_id);
        if ($success) {
            return ['status' => 'success', 'message' => 'Brackets successfully seeded and generated!'];
        } else {
            return ['status' => 'error', 'message' => 'Failed to generate brackets. Verify registration size is at least 2.'];
        }
    }

    /**
     * Settle match scores and dispatch prize pools to winners
     */
    public function resolveMatch() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return ['status' => 'error', 'message' => 'Invalid request method.'];
        }

        if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
            return ['status' => 'error', 'message' => 'CSRF verification failed.'];
        }

        $match_id = sanitize_id($_POST['match_id'] ?? 0);
        $winner_id = sanitize_id($_POST['winner_id'] ?? 0);
        $score = sanitize_text($_POST['score'] ?? '0-0');

        if (!$match_id || !$winner_id) {
            return ['status' => 'error', 'message' => 'Parameter matching resolving error.'];
        }

        $success = $this->matchModel->submitResult($match_id, $winner_id, $score);
        if ($success) {
            return ['status' => 'success', 'message' => 'Match resolved with score: ' . $score];
        } else {
            return ['status' => 'error', 'message' => 'Error recording victory status.'];
        }
    }

    /**
     * Approve user withdrawals and record them as 'completed'
     */
    public function approveWithdrawal($withdrawal_id) {
        $clean_w_id = sanitize_id($withdrawal_id);
        if (!$clean_w_id) {
            return ['status' => 'error', 'message' => 'Corrupted withdrawal reference.'];
        }

        try {
            $this->db->beginTransaction();

            // Lock row
            $sqlW = "SELECT * FROM withdrawals WHERE id = :id FOR UPDATE";
            $stmtW = $this->db->prepare($sqlW);
            $stmtW->execute([':id' => $clean_w_id]);
            $withdrawal = $stmtW->fetch();

            if (!$withdrawal || $withdrawal['status'] !== 'pending') {
                throw new Exception("Withdrawal is occupied, cancelled or completed.");
            }

            // Update status
            $sqlUpdate = "UPDATE withdrawals SET status = 'completed' WHERE id = :id";
            $stmtUpdate = $this->db->prepare($sqlUpdate);
            $stmtUpdate->execute([':id' => $clean_w_id]);

            // Track completed log in transaction statement
            $sqlTx = "INSERT INTO wallet_transactions (user_id, amount, tx_type, details, created_at) 
                      VALUES (:user_id, :amount, 'withdrawal_payout', :details, NOW())";
            $stmtTx = $this->db->prepare($sqlTx);
            $stmtTx->execute([
                ':user_id' => $withdrawal['user_id'],
                ':amount' => 0.00, // Balance was already deducted at submission; this represents disbursement
                ':details' => "Disbursement approved. Reference ID withdrawal: #{$clean_w_id}"
            ]);

            $this->db->commit();
            return ['status' => 'success', 'message' => 'Payout approved and user balance records fully settled.'];
        } catch (Exception $e) {
            $this->db->rollBack();
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }
}
