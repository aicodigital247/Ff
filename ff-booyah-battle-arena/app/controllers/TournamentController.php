<?php
/**
 * TournamentController
 * Coordinates registration to competitive rounds, validating fees, and retrieving bracket schedules
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../models/Tournament.php';
require_once __DIR__ . '/../models/Match.php';

class TournamentController {
    private $tournamentModel;
    private $matchModel;

    public function __construct() {
        $this->tournamentModel = new Tournament();
        $this->matchModel = new MatchModel();
    }

    /**
     * Submit an enrollment to a specific tournament
     */
    public function enroll() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return ['status' => 'error', 'message' => 'Invalid request method.'];
        }

        // Validate user is logged in
        if (!isset($_SESSION['user_id'])) {
            return ['status' => 'error', 'message' => 'You must be logged in to join the arena.'];
        }

        // Validate CSRF
        if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
            return ['status' => 'error', 'message' => 'Invalid CSRF token. Request halted.'];
        }

        // Sanitize IDs
        $tournament_id = sanitize_id($_POST['tournament_id'] ?? 0);
        $user_id = $_SESSION['user_id'];
        $freefire_id = sanitize_text($_POST['freefire_id'] ?? $_SESSION['freefire_id'] ?? '');

        if (!$tournament_id || empty($freefire_id)) {
            return ['status' => 'error', 'message' => 'Missing tournament reference or Free Fire character ID.'];
        }

        // Execute transactions securely
        $result = $this->tournamentModel->registerUser($tournament_id, $user_id, $freefire_id);
        
        if ($result === true) {
            return ['status' => 'success', 'message' => 'Boom! You have successfully registered for the tournament. Booyah!'];
        } else {
            return ['status' => 'error', 'message' => $result]; // $result contains the specific exception string safely
        }
    }

    /**
     * Pull visual brackets for a tournament
     */
    public function getBrackets($tournament_id) {
        $clean_t_id = sanitize_id($tournament_id);
        if (!$clean_t_id) {
            return [];
        }
        return $this->matchModel->getMatchesByTournament($clean_t_id);
    }
}
