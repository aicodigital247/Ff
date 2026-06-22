<?php
/**
 * Wallet Model
 * Executes secure balance mutations, transaction logging, and double-spent lock validations
 */

require_once __DIR__ . '/../config/database.php';

class Wallet {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    /**
     * Get transaction historical statements for a specific player
     */
    public function getTransactionHistory($user_id) {
        $sql = "SELECT * FROM wallet_transactions WHERE user_id = :user_id ORDER BY created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':user_id' => $user_id]);
        return $stmt->fetchAll();
    }

    /**
     * Initiate a withdrawal request securely (locks balance beforehand!)
     */
    public function submitWithdrawal($user_id, $amount, $payment_method, $payment_details) {
        if ($amount <= 0) {
            return "Amount must be a positive number.";
        }

        try {
            $this->db->beginTransaction();

            // Lock current player row to confirm balance
            $sqlCheck = "SELECT balance FROM users WHERE id = :user_id FOR UPDATE";
            $stmtCheck = $this->db->prepare($sqlCheck);
            $stmtCheck->execute([':user_id' => $user_id]);
            $user = $stmtCheck->fetch();

            if (!$user) {
                throw new Exception("User not found.");
            }

            if ($user['balance'] < $amount) {
                throw new Exception("Insufficient account balance.");
            }

            // 1. Deduct balance from user
            $sqlDeduct = "UPDATE users SET balance = balance - :amount WHERE id = :user_id";
            $stmtDeduct = $this->db->prepare($sqlDeduct);
            $stmtDeduct->execute([
                ':amount' => $amount,
                ':user_id' => $user_id
            ]);

            // 2. Insert into withdrawals queue with 'pending' state
            $sqlWithdrawal = "INSERT INTO withdrawals (user_id, amount, payment_method, payment_details, status, created_at) 
                              VALUES (:user_id, :amount, :payment_method, :payment_details, 'pending', NOW())";
            $stmtWithdrawal = $this->db->prepare($sqlWithdrawal);
            $stmtWithdrawal->execute([
                ':user_id' => $user_id,
                ':amount' => $amount,
                ':payment_method' => $payment_method,
                ':payment_details' => $payment_details
            ]);

            // 3. Write transaction audit log
            $sqlLog = "INSERT INTO wallet_transactions (user_id, amount, tx_type, details, created_at) 
                       VALUES (:user_id, :amount, 'withdrawal', :details, NOW())";
            $stmtLog = $this->db->prepare($sqlLog);
            $stmtLog->execute([
                ':user_id' => $user_id,
                ':amount' => -$amount,
                ':details' => "Pending withdrawal via {$payment_method}"
            ]);

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Withdrawal processing error: " . $e->getMessage());
            return $e->getMessage();
        }
    }

    /**
     * Log a secure automated wallet deposit (e.g., following payment callback webhook)
     */
    public function recordDeposit($user_id, $amount, $details) {
        if ($amount <= 0) return false;

        try {
            $this->db->beginTransaction();

            // Update user balance
            $sqlAdd = "UPDATE users SET balance = balance + :amount WHERE id = :user_id";
            $stmtAdd = $this->db->prepare($sqlAdd);
            $stmtAdd->execute([
                ':amount' => $amount,
                ':user_id' => $user_id
            ]);

            // Insert transaction
            $sqlLog = "INSERT INTO wallet_transactions (user_id, amount, tx_type, details, created_at) 
                       VALUES (:user_id, :amount, 'deposit', :details, NOW())";
            $stmtLog = $this->db->prepare($sqlLog);
            $stmtLog->execute([
                ':user_id' => $user_id,
                ':amount' => $amount,
                ':details' => $details
            ]);

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Deposit storage error: " . $e->getMessage());
            return false;
        }
    }
}
