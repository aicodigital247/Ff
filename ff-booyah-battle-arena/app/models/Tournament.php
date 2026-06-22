<?php
/**
 * Tournament Model
 * Manages Free Fire tournament list, details, rules, and player signup
 */

require_once __DIR__ . '/../config/database.php';

class Tournament {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    /**
     * Create a new Free Fire tournament
     */
    public function create($title, $prize_pool, $entry_fee, $max_slots, $status, $start_time, $rules) {
        $sql = "INSERT INTO tournaments (title, prize_pool, entry_fee, max_slots, slots_taken, status, start_time, rules, created_at) 
                VALUES (:title, :prize_pool, :entry_fee, :max_slots, 0, :status, :start_time, :rules, NOW())";
        
        $stmt = $this->db->prepare($sql);
        try {
            return $stmt->execute([
                ':title' => $title,
                ':prize_pool' => $prize_pool,
                ':entry_fee' => $entry_fee,
                ':max_slots' => $max_slots,
                ':status' => $status,
                ':start_time' => $start_time,
                ':rules' => $rules
            ]);
        } catch (PDOException $e) {
            error_log("Tournament creation error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Fetch all active tournaments
     */
    public function getActiveTournaments() {
        $sql = "SELECT * FROM tournaments WHERE status != 'completed' ORDER BY start_time ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Fetch details of a tournament by ID
     */
    public function getById($id) {
        $sql = "SELECT * FROM tournaments WHERE id = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Register a user to a tournament.
     * Includes a secure atomic transaction to check and deduct slots and fees!
     */
    public function registerUser($tournament_id, $user_id, $freefire_id) {
        try {
            $this->db->beginTransaction();

            // 1. Lock the tournament row to check slot availability
            $sqlT = "SELECT entry_fee, max_slots, slots_taken, status FROM tournaments WHERE id = :id FOR UPDATE";
            $stmtT = $this->db->prepare($sqlT);
            $stmtT->execute([':id' => $tournament_id]);
            $tournament = $stmtT->fetch();

            if (!$tournament) {
                throw new Exception("Tournament does not exist.");
            }

            if ($tournament['status'] !== 'open') {
                throw new Exception("Registration is not open for this tournament.");
            }

            if ($tournament['slots_taken'] >= $tournament['max_slots']) {
                throw new Exception("Tournament is fully booked.");
            }

            // 2. Lock and check user wallet connection to see if they have enough balance
            $sqlU = "SELECT balance FROM users WHERE id = :user_id FOR UPDATE";
            $stmtU = $this->db->prepare($sqlU);
            $stmtU->execute([':user_id' => $user_id]);
            $userObj = $stmtU->fetch();

            if (!$userObj || $userObj['balance'] < $tournament['entry_fee']) {
                throw new Exception("Insufficient wallet funds.");
            }

            // 3. Double signup prevention
            $sqlCheck = "SELECT id FROM participants WHERE tournament_id = :tournament_id AND user_id = :user_id";
            $stmtCheck = $this->db->prepare($sqlCheck);
            $stmtCheck->execute([
                ':tournament_id' => $tournament_id,
                ':user_id' => $user_id
            ]);
            if ($stmtCheck->fetch()) {
                throw new Exception("You are code registered already.");
            }

            // 4. Deduct user's entry fee
            $sqlDeduct = "UPDATE users SET balance = balance - :fee WHERE id = :user_id";
            $stmtDeduct = $this->db->prepare($sqlDeduct);
            $stmtDeduct->execute([
                ':fee' => $tournament['entry_fee'],
                ':user_id' => $user_id
            ]);

            // 5. Add participant row
            $sqlEnroll = "INSERT INTO participants (tournament_id, user_id, freefire_id, joined_at) 
                          VALUES (:tournament_id, :user_id, :freefire_id, NOW())";
            $stmtEnroll = $this->db->prepare($sqlEnroll);
            $stmtEnroll->execute([
                ':tournament_id' => $tournament_id,
                ':user_id' => $user_id,
                ':freefire_id' => $freefire_id
            ]);

            // 6. Record transaction
            $sqlTx = "INSERT INTO wallet_transactions (user_id, amount, tx_type, details, created_at) 
                      VALUES (:user_id, :amount, 'entry_fee', :details, NOW())";
            $stmtTx = $this->db->prepare($sqlTx);
            $stmtTx->execute([
                ':user_id' => $user_id,
                ':amount' => -$tournament['entry_fee'],
                ':details' => "Joined Tournament ID: {$tournament_id}"
            ]);

            // 7. Increment slots taken
            $sqlUpdateSlots = "UPDATE tournaments SET slots_taken = slots_taken + 1 WHERE id = :id";
            $stmtUpdateSlots = $this->db->prepare($sqlUpdateSlots);
            $stmtUpdateSlots->execute([':id' => $tournament_id]);

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Enrollment Transaction Failed: " . $e->getMessage());
            return $e->getMessage(); // Return failure message
        }
    }
}
