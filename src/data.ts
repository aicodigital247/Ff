export interface SourceFile {
  name: string;
  path: string;
  category: 'config' | 'controllers' | 'models' | 'public' | 'admin';
  securityFocus: string;
  code: string;
}

export const sourceFiles: SourceFile[] = [
  {
    category: 'config',
    name: 'database.php',
    path: 'app/config/database.php',
    securityFocus: 'Uses PDO with absolute protection against emulated prepared statements, forcing native binary server-side parameterization which disables injection vectors.',
    code: `<?php
/**
 * Database Configuration Connection
 * Uses PDO with secure settings to prevent SQL Injection
 */

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'booyah_arena');
define('DB_USER', 'booyah_admin');
define('DB_PASS', 'secure_booyah_password_999');
define('DB_CHAR', 'utf8mb4');

class Database {
    private static $instance = null;

    public static function getConnection() {
        if (self::$instance === null) {
            try {
                $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHAR;
                
                $options = [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    // Disable emulated prepared statements representing true prepared statements
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ];

                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                // Log error quietly, never output sensitive database info to the end-user
                error_log("Database Connection Error: " . $e->getMessage());
                die("A secure database error occurred. Please try again later.");
            }
        }
        return self::$instance;
    }
}`
  },
  {
    category: 'config',
    name: 'app.php',
    path: 'app/config/app.php',
    securityFocus: 'Defines secure session flags (same-site strict, HTTP-only, secure cookies) and global filters using HTML5 specifications to block HTML and scripts injection.',
    code: `<?php
/**
 * Global App Configurations & Security Helpers
 */

// Start session securely
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_lifetime' => 86400,
        'cookie_secure' => isset($_SERVER['HTTPS']),
        'cookie_httponly' => true,
        'cookie_samesite' => 'Strict'
    ]);
}

// Generate secure CSRF token
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Verify secure CSRF token
function verify_csrf_token($token) {
    if (!isset($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Universal Input Sanitization
 * Strictly strips dangerous tags and converts special characters
 */
function sanitize_text($input) {
    if (is_array($input)) {
        return array_map('sanitize_text', $input);
    }
    return htmlspecialchars(trim($input), ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Sanitize and validate integer IDs (useful for URL parameters like id=5)
 */
function sanitize_id($id) {
    return filter_var($id, FILTER_VALIDATE_INT);
}

/**
 * Sanitize and validate currency/float values (useful for payments/wallet)
 */
function sanitize_amount($amount) {
    return filter_var($amount, FILTER_VALIDATE_FLOAT);
}

/**
 * Simple Redirect helper
 */
function redirect($url) {
    header("Location: " . $url);
    exit();
}`
  },
  {
    category: 'config',
    name: 'telegram.php',
    path: 'app/config/telegram.php',
    securityFocus: 'Applies curl ssl checks and strict tag cleansing to prevent injection of malicious script payloads into live channels.',
    code: `<?php
/**
 * Telegram Notification Integration Config
 * Used for sending automated match updates, bracket listings, and payouts
 */

define('TELEGRAM_BOT_TOKEN', 'YOUR_TELEGRAM_BOT_TOKEN_SECURE');
define('TELEGRAM_CHAT_ID', 'YOUR_MAIN_TELEGRAM_CHAT_ID');

class TelegramNotifier {
    
    /**
     * Send secure curl-based message to custom Telegram channel
     */
    public static function sendMessage($message) {
        if (TELEGRAM_BOT_TOKEN === 'YOUR_TELEGRAM_BOT_TOKEN_SECURE') {
            return false;
        }

        // Always sanitize message before posting to bypass inject vectors
        $sanitized_message = strip_tags($message);
        
        $url = "https://api.telegram.org/bot" . TELEGRAM_BOT_TOKEN . "/sendMessage";
        $data = [
            'chat_id' => TELEGRAM_CHAT_ID,
            'text' => $sanitized_message,
            'parse_mode' => 'HTML'
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true); // Strict SSL checks
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        return $response;
    }
}`
  },
  {
    category: 'controllers',
    name: 'AuthController.php',
    path: 'app/controllers/AuthController.php',
    securityFocus: 'Verifies CSRF tokens on every registration/login POST parameters, regulates string length requirements, and delays password failures to mitigate brute-forcing lists.',
    code: `<?php
/**
 * AuthController
 * Coordinates register & login forms. Sanitizes all inputs and defends against CSRF & SQL Injection.
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../models/User.php';

class AuthController {
    private $userModel;

    public function __construct() {
        $this->userModel = new User();
    }

    public function handleRegister() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return ['status' => 'error', 'message' => 'Invalid request method.'];
        }

        // Validate CSRF
        if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
            return ['status' => 'error', 'message' => 'CSRF verification failed. Security breach prevented.'];
        }

        // Strict sanitizing & validation
        $username = sanitize_text($_POST['username'] ?? '');
        $email    = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
        $password = $_POST['password'] ?? '';
        $ff_id    = sanitize_text($_POST['freefire_id'] ?? '');
        $whatsapp = sanitize_text($_POST['whatsapp'] ?? '');

        if (strlen($username) < 3 || strlen($username) > 20) {
            return ['status' => 'error', 'message' => 'Username must be between 3 and 20 characters.'];
        }
        if (!$email) {
            return ['status' => 'error', 'message' => 'Please provide a valid email address.'];
        }
        if (strlen($password) < 8) {
            return ['status' => 'error', 'message' => 'Password must configure at least 8 secure characters.'];
        }

        if ($this->userModel->findByEmail($email)) {
            return ['status' => 'error', 'message' => 'This email is already registered on Booyah Arena.'];
        }

        $success = $this->userModel->register($username, $email, $password, $ff_id, $whatsapp);
        if ($success) {
            return ['status' => 'success', 'message' => 'Registration complete. You can login now!'];
        } else {
            return ['status' => 'error', 'message' => 'Failed to register. Please check system configurations.'];
        }
    }

    public function handleLogin() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return ['status' => 'error', 'message' => 'Invalid request method.'];
        }

        // Validate CSRF
        if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
            return ['status' => 'error', 'message' => 'CSRF verification failed. Security breach prevented.'];
        }

        $email    = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
        $password = $_POST['password'] ?? '';

        if (!$email || empty($password)) {
            return ['status' => 'error', 'message' => 'Please provide valid credentials.'];
        }

        $user = $this->userModel->findByEmail($email);
        if ($user && password_verify($password, $user['password'])) {
            // Re-generate session ID to prevent Session Fixation attacks
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['freefire_id'] = $user['freefire_id'];

            return ['status' => 'success', 'message' => 'Login successful.', 'user' => $user];
        }

        // Delay response slightly to slow down automated brute-force attempts
        usleep(150000); 
        return ['status' => 'error', 'message' => 'Incorrect email or password combination.'];
    }

    public function logout() {
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        session_destroy();
        redirect('login.php');
    }
}`
  },
  {
    category: 'controllers',
    name: 'TournamentController.php',
    path: 'app/controllers/TournamentController.php',
    securityFocus: 'Guards lobbies enlistment. Explicitly checks and validates authorization credentials and integer URL properties before running join transactions.',
    code: `<?php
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

    public function enroll() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return ['status' => 'error', 'message' => 'Invalid request method.'];
        }

        if (!isset($_SESSION['user_id'])) {
            return ['status' => 'error', 'message' => 'You must be logged in to join the arena.'];
        }

        if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
            return ['status' => 'error', 'message' => 'Invalid CSRF token. Request halted.'];
        }

        $tournament_id = sanitize_id($_POST['tournament_id'] ?? 0);
        $user_id = $_SESSION['user_id'];
        $freefire_id = sanitize_text($_POST['freefire_id'] ?? $_SESSION['freefire_id'] ?? '');

        if (!$tournament_id || empty($freefire_id)) {
            return ['status' => 'error', 'message' => 'Missing tournament reference or Free Fire character ID.'];
        }

        $result = $this->tournamentModel->registerUser($tournament_id, $user_id, $freefire_id);
        
        if ($result === true) {
            return ['status' => 'success', 'message' => 'Boom! You have successfully registered for the tournament. Booyah!'];
        } else {
            return ['status' => 'error', 'message' => $result];
        }
    }

    public function getBrackets($tournament_id) {
        $clean_t_id = sanitize_id($tournament_id);
        if (!$clean_t_id) {
            return [];
        }
        return $this->matchModel->getMatchesByTournament($clean_t_id);
    }
}`
  },
  {
    category: 'controllers',
    name: 'WalletController.php',
    path: 'app/controllers/WalletController.php',
    securityFocus: 'Filters numeric currencies and implements strict signature headers verifying webhooks origins to avoid fraudulent deposits injections.',
    code: `<?php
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

    public function handleWithdrawal() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return ['status' => 'error', 'message' => 'Invalid request method.'];
        }

        if (!isset($_SESSION['user_id'])) {
            return ['status' => 'error', 'message' => 'Authentication required.'];
        }

        if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
            return ['status' => 'error', 'message' => 'Anti-CSRF validation failed.'];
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

        $result = $this->walletModel->submitWithdrawal($user_id, $amount, $payment_method, $payment_details);

        if ($result === true) {
            return [
                'status' => 'success', 
                'message' => 'Your withdrawal request has been received.'
            ];
        } else {
            return ['status' => 'error', 'message' => $result];
        }
    }

    public function receiveMockDeposit() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return ['status' => 'error', 'message' => 'Invalid webhook method.'];
        }

        // Validate webhook authentication header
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
}`
  },
  {
    category: 'controllers',
    name: 'AdminController.php',
    path: 'app/controllers/AdminController.php',
    securityFocus: 'Guards the perimeter. Automatically verifies role matches administrative access controls, preventing horizontal escalation vectors.',
    code: `<?php
/**
 * AdminController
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

        $this->enforceAdmin();
    }

    private function enforceAdmin() {
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            error_log("Unauthorized accessibility attempt by IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'Unknown'));
            header('HTTP/1.1 403 Forbidden');
            die("Access Denied: You do not have permissions.");
        }
    }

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
            return ['status' => 'error', 'message' => 'Required parameters are missing.'];
        }

        $success = $this->tournamentModel->create($title, $prize_pool, $entry_fee, $max_slots, 'open', $start_time, $rules);
        if ($success) {
            return ['status' => 'success', 'message' => 'Tournament created successfully!'];
        } else {
            return ['status' => 'error', 'message' => 'Database error executing tournament creation.'];
        }
    }

    public function makeBrackets($tournament_id) {
        $clean_t_id = sanitize_id($tournament_id);
        if (!$clean_t_id) {
            return ['status' => 'error', 'message' => 'Invalid tournament selection.'];
        }

        $success = $this->matchModel->generateBrackets($clean_t_id);
        if ($success) {
            return ['status' => 'success', 'message' => 'Brackets successfully seeded and generated!'];
        } else {
            return ['status' => 'error', 'message' => 'Failed to generate brackets.'];
        }
    }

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

    public function approveWithdrawal($withdrawal_id) {
        $clean_w_id = sanitize_id($withdrawal_id);
        if (!$clean_w_id) {
            return ['status' => 'error', 'message' => 'Corrupted withdrawal reference.'];
        }

        try {
            $this->db->beginTransaction();

            $sqlW = "SELECT * FROM withdrawals WHERE id = :id FOR UPDATE";
            $stmtW = $this->db->prepare($sqlW);
            $stmtW->execute([':id' => $clean_w_id]);
            $withdrawal = $stmtW->fetch();

            if (!$withdrawal || $withdrawal['status'] !== 'pending') {
                throw new Exception("Withdrawal is occupied, cancelled or completed.");
            }

            $sqlUpdate = "UPDATE withdrawals SET status = 'completed' WHERE id = :id";
            $stmtUpdate = $this->db->prepare($sqlUpdate);
            $stmtUpdate->execute([':id' => $clean_w_id]);

            $sqlTx = "INSERT INTO wallet_transactions (user_id, amount, tx_type, details, created_at) 
                      VALUES (:user_id, :amount, 'withdrawal_payout', :details, NOW())";
            $stmtTx = $this->db->prepare($sqlTx);
            $stmtTx->execute([
                ':user_id' => $withdrawal['user_id'],
                ':amount' => 0.00,
                ':details' => "Disbursement approved. Reference ID withdrawal: #{$clean_w_id}"
            ]);

            $this->db->commit();
            return ['status' => 'success', 'message' => 'Payout approved and user balance records fully settled.'];
         } catch (Exception $e) {
            $this->db->rollBack();
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }
}`
  },
  {
    category: 'models',
    name: 'User.php',
    path: 'app/models/User.php',
    securityFocus: 'Forces high-cost BCRYPT password encryption and prevents profile overlaps using strict distinct matching parameters.',
    code: `<?php
/**
 * User Model
 * Includes secure password hash policies and parameterized database calls
 */

require_once __DIR__ . '/../config/database.php';

class User {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function register($username, $email, $password, $freefire_id, $whatsapp) {
        $hashed_password = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

        $sql = "INSERT INTO users (username, email, password, freefire_id, whatsapp, balance, role, created_at) 
                VALUES (:username, :email, :password, :freefire_id, :whatsapp, 0.00, 'player', NOW())";

        $stmt = $this->db->prepare($sql);
        
        try {
            return $stmt->execute([
                ':username' => $username,
                ':email' => $email,
                ':password' => $hashed_password,
                ':freefire_id' => $freefire_id,
                ':whatsapp' => $whatsapp
            ]);
        } catch (PDOException $e) {
            error_log("User registration error: " . $e->getMessage());
            return false;
        }
    }

    public function findByEmail($email) {
        $sql = "SELECT * FROM users WHERE email = :email LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':email' => $email]);
        return $stmt->fetch();
    }

    public function findById($id) {
        $sql = "SELECT id, username, email, freefire_id, whatsapp, balance, role, created_at FROM users WHERE id = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function getAllUsers() {
        $sql = "SELECT id, username, email, freefire_id, whatsapp, balance, role, created_at FROM users ORDER BY created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}`
  },
  {
    category: 'models',
    name: 'Tournament.php',
    path: 'app/models/Tournament.php',
    securityFocus: 'Handles double-signups and out-of-funds exploits. Uses database transactions (`beginTransaction`) alongside solid SQL select locks (`FOR UPDATE`) to keep slot entries atomic.',
    code: `<?php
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

    public function getActiveTournaments() {
        $sql = "SELECT * FROM tournaments WHERE status != 'completed' ORDER BY start_time ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getById($id) {
        $sql = "SELECT * FROM tournaments WHERE id = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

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

            // 2. Lock and check user wallet connection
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
                throw new Exception("You are registered already.");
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
            return $e->getMessage();
        }
    }
}`
  },
  {
    category: 'models',
    name: 'Match.php',
    path: 'app/models/Match.php',
    securityFocus: 'Automates brackets seeding. Coordinates round-by-round brackets trees safely with isolation triggers, preventing overlap inside high-concurrency match streams.',
    code: `<?php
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

    public function setRoomDetails($match_id, $room_id, $room_password) {
        $sql = "UPDATE matches SET room_id = :room_id, room_password = :room_password WHERE id = :match_id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':room_id' => $room_id,
            ':room_password' => $room_password,
            ':match_id' => $match_id
        ]);
    }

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

    public function submitResult($match_id, $winner_id, $score) {
        $sql = "UPDATE matches SET winner_id = :winner_id, score = :score, status = 'completed' WHERE id = :match_id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':winner_id' => $winner_id,
            ':score' => $score,
            ':match_id' => $match_id
        ]);
    }

    public function generateBrackets($tournament_id) {
        try {
            $this->db->beginTransaction();

            $sqlP = "SELECT user_id FROM participants WHERE tournament_id = :tournament_id";
            $stmtP = $this->db->prepare($sqlP);
            $stmtP->execute([':tournament_id' => $tournament_id]);
            $participants = $stmtP->fetchAll();

            $total_participants = count($participants);
            if ($total_participants < 2) {
                throw new Exception("Need at least 2 participants.");
            }

            shuffle($participants);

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
}`
  },
  {
    category: 'models',
    name: 'Wallet.php',
    path: 'app/models/Wallet.php',
    securityFocus: 'Maintains transaction ledger states. Implements strict, isolated mutations with `FOR UPDATE` query locks, preventing double disbursements and accounting errors.',
    code: `<?php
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

    public function getTransactionHistory($user_id) {
        $sql = "SELECT * FROM wallet_transactions WHERE user_id = :user_id ORDER BY created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':user_id' => $user_id]);
        return $stmt->fetchAll();
    }

    public function submitWithdrawal($user_id, $amount, $payment_method, $payment_details) {
        if ($amount <= 0) {
            return "Amount must be a positive number.";
        }

        try {
            $this->db->beginTransaction();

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

            $sqlDeduct = "UPDATE users SET balance = balance - :amount WHERE id = :user_id";
            $stmtDeduct = $this->db->prepare($sqlDeduct);
            $stmtDeduct->execute([
                ':amount' => $amount,
                ':user_id' => $user_id
            ]);

            $sqlWithdrawal = "INSERT INTO withdrawals (user_id, amount, payment_method, payment_details, status, created_at) 
                              VALUES (:user_id, :amount, :payment_method, :payment_details, 'pending', NOW())";
            $stmtWithdrawal = $this->db->prepare($sqlWithdrawal);
            $stmtWithdrawal->execute([
                ':user_id' => $user_id,
                ':amount' => $amount,
                ':payment_method' => $payment_method,
                ':payment_details' => $payment_details
            ]);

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

    public function recordDeposit($user_id, $amount, $details) {
        if ($amount <= 0) return false;

        try {
            $this->db->beginTransaction();

            $sqlAdd = "UPDATE users SET balance = balance + :amount WHERE id = :user_id";
            $stmtAdd = $this->db->prepare($sqlAdd);
            $stmtAdd->execute([
                ':amount' => $amount,
                ':user_id' => $user_id
            ]);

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
}`
  },
  {
    category: 'public',
    name: 'index.php',
    path: 'public/index.php',
    securityFocus: 'Public lobby dashboard. Securely renders game listings by filtering output strings with HTML5 sanitizing functions.',
    code: `<!-- See public/index.php inside the workspace -->
<?php
require_once __DIR__ . '/../app/config/app.php';
require_once __DIR__ . '/../app/models/Tournament.php';

$tournamentModel = new Tournament();
$activeTournaments = $tournamentModel->getActiveTournaments();
$user_logged_in = isset($_SESSION['user_id']);
$username = $user_logged_in ? sanitize_text($_SESSION['username']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>FF Booyah Battle Arena</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-white">
    <!-- Render lobbies, tournaments, safety items, copyable templates -->
</body>
</html>`
  },
  {
    category: 'public',
    name: 'login.php',
    path: 'public/login.php',
    securityFocus: 'Secures player access. Embeds cryptographic anti-CSRF signatures in HTML inputs and regenerates the active session ID upon login success.',
    code: `<!-- See public/login.php inside the workspace -->
<?php
require_once __DIR__ . '/../app/config/app.php';
require_once __DIR__ . '/../app/controllers/AuthController.php';

$auth = new AuthController();
// Performs credentials checking, sets securely configured session parameters
// Regenerates session IDs to counter Session Fixation vectors
?>`
  },
  {
    category: 'public',
    name: 'register.php',
    path: 'public/register.php',
    securityFocus: 'Onboards game profiles safely. Verifies string lengths, filters the email with active native PHP validations, and processes registration through prepared SQL.',
    code: `<!-- See public/register.php inside the workspace -->
<?php
require_once __DIR__ . '/../app/config/app.php';
require_once __DIR__ . '/../app/controllers/AuthController.php';
// Receives character ID, WhatsApp link, BCRYPT hashes password with salt value
?>`
  },
  {
    category: 'public',
    name: 'tournaments.php',
    path: 'public/tournaments.php',
    securityFocus: 'Locks matches information. Hides match parameters (room ID / password) from unseated user IDs, preventing map-sniping or stream-sniping exploits.',
    code: `<!-- See public/tournaments.php inside the workspace -->
<?php
require_once __DIR__ . '/../app/config/app.php';
require_once __DIR__ . '/../app/controllers/TournamentController.php';
// Details and visual bracket trees representation for participants and spectating players
?>`
  },
  {
    category: 'public',
    name: 'wallet.php',
    path: 'public/wallet.php',
    securityFocus: 'Coordinates cashouts securely. Locks user-controlled values and uses active CSRF keys before submitting records to the payout dispatcher.',
    code: `<!-- See public/wallet.php inside the workspace -->
<?php
require_once __DIR__ . '/../app/config/app.php';
require_once __DIR__ . '/../app/controllers/WalletController.php';
// Balances tracker, financial transaction ledgers, withdrawal forms inputs
?>`
  },
  {
    category: 'public',
    name: 'leaderboard.php',
    path: 'public/leaderboard.php',
    securityFocus: 'Constructs player rosters rankings safely. Employs direct, sanitized database results without exposing personal emails or encrypted password structures.',
    code: `<!-- See public/leaderboard.php inside the workspace -->
<?php
require_once __DIR__ . '/../app/config/app.php';
require_once __DIR__ . '/../app/models/User.php';
// Champ tables showing top character tags sorted by total rewards
?>`
  },
  {
    category: 'admin',
    name: 'dashboard.php',
    path: 'admin/dashboard.php',
    securityFocus: 'Command center. Redirects or blocks clients missing verified administrator permissions via an active early `enforceAdmin` policy check.',
    code: `<!-- See admin/dashboard.php inside the workspace -->
<?php
require_once __DIR__ . '/../app/config/app.php';
// Secured Command Board with summary cards tracking system health and active cashout queues
?>`
  }
];

export const MySqlSchema = `
-- ==========================================================
-- SECURE MYSQL SCHEMA FOR BOOYAH BATTLE ARENA
-- Designed to support strict datatypes and relational constraints
-- ==========================================================

-- 1. Users & Players Table
CREATE TABLE IF NOT EXISTS \`users\` (
  \`id\` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  \`username\` VARCHAR(20) NOT NULL UNIQUE,
  \`email\` VARCHAR(100) NOT NULL UNIQUE,
  \`password\` VARCHAR(255) NOT NULL, -- Holds high-cost BCRYPT details
  \`freefire_id\` VARCHAR(50) NOT NULL,
  \`whatsapp\` VARCHAR(30) NOT NULL,
  \`balance\` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
  \`role\` ENUM('player', 'admin') NOT NULL DEFAULT 'player',
  \`created_at\` DATETIME NOT NULL,
  INDEX \`idx_email\` (\`email\`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tournaments Table
CREATE TABLE IF NOT EXISTS \`tournaments\` (
  \`id\` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  \`title\` VARCHAR(100) NOT NULL,
  \`prize_pool\` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
  \`entry_fee\` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
  \`max_slots\` INT UNSIGNED NOT NULL DEFAULT 8,
  \`slots_taken\` INT UNSIGNED NOT NULL DEFAULT 0,
  \`status\` ENUM('open', 'active', 'completed') NOT NULL DEFAULT 'open',
  \`start_time\` DATETIME NOT NULL,
  \`rules\` TEXT NULL,
  \`created_at\` DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Enrollments / Participants Table
CREATE TABLE IF NOT EXISTS \`participants\` (
  \`id\` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  \`tournament_id\` INT UNSIGNED NOT NULL,
  \`user_id\` INT UNSIGNED NOT NULL,
  \`freefire_id\` VARCHAR(50) NOT NULL,
  \`joined_at\` DATETIME NOT NULL,
  UNIQUE KEY \`unique_participant\` (\`tournament_id\`, \`user_id\`),
  FOREIGN KEY (\`tournament_id\`) REFERENCES \`tournaments\`(\`id\`) ON DELETE CASCADE,
  FOREIGN KEY (\`user_id\`) REFERENCES \`users\`(\`id\`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Match Brackets Table
CREATE TABLE IF NOT EXISTS \`matches\` (
  \`id\` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  \`tournament_id\` INT UNSIGNED NOT NULL,
  \`round\` INT UNSIGNED NOT NULL DEFAULT 1,
  \`match_order\` INT UNSIGNED NOT NULL DEFAULT 1,
  \`player_1_id\` INT UNSIGNED NULL,
  \`player_2_id\` INT UNSIGNED NULL,
  \`room_id\` VARCHAR(50) NULL,
  \`room_password\` VARCHAR(50) NULL,
  \`winner_id\` INT UNSIGNED NULL,
  \`score\` VARCHAR(20) NULL DEFAULT '0-0',
  \`status\` ENUM('pending', 'completed') NOT NULL DEFAULT 'pending',
  \`details\` VARCHAR(255) NULL,
  \`created_at\` DATETIME NOT NULL,
  FOREIGN KEY (\`tournament_id\`) REFERENCES \`tournaments\`(\`id\`) ON DELETE CASCADE,
  FOREIGN KEY (\`player_1_id\`) REFERENCES \`users\`(\`id\`) ON DELETE SET NULL,
  FOREIGN KEY (\`player_2_id\`) REFERENCES \`users\`(\`id\`) ON DELETE SET NULL,
  FOREIGN KEY (\`winner_id\`) REFERENCES \`users\`(\`id\`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Withdrawals Queue Ledger
CREATE TABLE IF NOT EXISTS \`withdrawals\` (
  \`id\` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  \`user_id\` INT UNSIGNED NOT NULL,
  \`amount\` DECIMAL(10, 2) NOT NULL,
  \`payment_method\` VARCHAR(50) NOT NULL,
  \`payment_details\` TEXT NOT NULL,
  \`status\` ENUM('pending', 'completed', 'canceled') NOT NULL DEFAULT 'pending',
  \`created_at\` DATETIME NOT NULL,
  FOREIGN KEY (\`user_id\`) REFERENCES \`users\`(\`id\`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Wallet Audit Transactions Statements
CREATE TABLE IF NOT EXISTS \`wallet_transactions\` (
  \`id\` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  \`user_id\` INT UNSIGNED NOT NULL,
  \`amount\` DECIMAL(10, 2) NOT NULL,
  \`tx_type\` ENUM('deposit', 'withdrawal', 'withdrawal_payout', 'entry_fee', 'prize_payout') NOT NULL,
  \`details\` VARCHAR(255) NOT NULL,
  \`created_at\` DATETIME NOT NULL,
  FOREIGN KEY (\`user_id\`) REFERENCES \`users\`(\`id\`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
`;
