<?php
/**
 * Match Model
 * Tracks secure tournament brackets, rounds, room IDs, passwords, and score outcomes
 */

require_once __DIR__ . '/../config/database.php';

class MatchModel {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    /**
     * Set up match details (Room ID, Password) in preparation for a tournament match
     */
    public function setRoomDetails($match_id, $room_id, $room_password) {
        $sql = "UPDATE matches SET room_id = :room_id, room_password = :room_password WHERE id = :match_id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':room_id' => $room_id,
            ':room_password' => $room_password,
            ':match_id' => $match_id
        ]);
    }

    /**
     * Fetch match schedule for a specific tournament
     */
    public function getMatchesByTournament($tournament_id) {
        $sql = "SELECT m.*, 
                u1.username AS player_1_name, 
                u2.username AS player_2_name,
                u_winner.username AS winner_name
                FROM matches m
                LEFT JOIN users u1 ON m.player_1_id = u1.id
                LEFT JOIN users u2 ON m.player_2_id = u2.id
                LEFT JOIN users u_winner ON m.winner_id = u_winner.id
                WHERE m.tournament_id = :tournament_id 
                ORDER BY m.round ASC, m.match_order ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':tournament_id' => $tournament_id]);
        return $stmt->fetchAll();
    }

    /**
     * Update match winner (designed to prevent injection and keep results consistent)
     */
    public function submitResult($match_id, $winner_id, $score) {
        $sql = "UPDATE matches SET winner_id = :winner_id, score = :score, status = 'completed' WHERE id = :match_id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':winner_id' => $winner_id,
            ':score' => $score,
            ':match_id' => $match_id
        ]);
    }

    /**
     * Auto-generate bracket matches for a tournament based on participant list
     */
    public function generateBrackets($tournament_id) {
        try {
            $this->db->beginTransaction();

            $sqlP = "SELECT user_id FROM participants WHERE tournament_id = :tournament_id";
            $stmtP = $this->db->prepare($sqlP);
            $stmtP->execute([':tournament_id' => $tournament_id]);
            $participants = $stmtP->fetchAll();

            $total_participants = count($participants);
            if ($total_participants < 2) {
                throw new Exception("Need at least 2 participants to generate a bracket.");
            }

            // Shuffle participants for fair pairing
            shuffle($participants);

            // Generate first round matches
            $round = 1;
            $match_order = 1;
            for ($i = 0; $i < $total_participants; $i += 2) {
                if (isset($participants[$i+1])) {
                    $player_1 = $participants[$i]['user_id'];
                    $player_2 = $participants[$i+1]['user_id'];
                    
                    $sqlInsert = "INSERT INTO matches (tournament_id, round, match_order, player_1_id, player_2_id, status, created_at) 
                                  VALUES (:tournament_id, :round, :match_order, :player_1, :player_2, 'pending', NOW())";
                    $stmtInsert = $this->db->prepare($sqlInsert);
                    $stmtInsert->execute([
                        ':tournament_id' => $tournament_id,
                        ':round' => $round,
                        ':match_order' => $match_order,
                        ':player_1' => $player_1,
                        ':player_2' => $player_2
                    ]);
                    $match_order++;
                } else {
                    // Bye match for odd participant (auto-win player_1)
                    $player_1 = $participants[$i]['user_id'];
                    $sqlInsert = "INSERT INTO matches (tournament_id, round, match_order, player_1_id, player_2_id, winner_id, status, details, created_at) 
                                  VALUES (:tournament_id, :round, :match_order, :player_1, NULL, :player_1, 'completed', 'Bye - Auto advanced to round 2', NOW())";
                    $stmtInsert = $this->db->prepare($sqlInsert);
                    $stmtInsert->execute([
                        ':tournament_id' => $tournament_id,
                        ':round' => $round,
                        ':match_order' => $match_order,
                        ':player_1' => $player_1
                    ]);
                    $match_order++;
                }
            }

            // Update tournament status to active
            $sqlUpdate = "UPDATE tournaments SET status = 'active' WHERE id = :id";
            $stmtUpdate = $this->db->prepare($sqlUpdate);
            $stmtUpdate->execute([':id' => $tournament_id]);

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Bracket generator error: " . $e->getMessage());
            return false;
        }
    }
}
