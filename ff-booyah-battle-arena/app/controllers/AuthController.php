<?php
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

    /**
     * Coordinate user registrations
     */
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

        // Form requirements check
        if (strlen($username) < 3 || strlen($username) > 20) {
            return ['status' => 'error', 'message' => 'Username must be between 3 and 20 alphanumeric characters.'];
        }
        if (!$email) {
            return ['status' => 'error', 'message' => 'Please provide a valid email address.'];
        }
        if (strlen($password) < 8) {
            return ['status' => 'error', 'message' => 'Password must configure at least 8 secure characters.'];
        }
        if (empty($ff_id)) {
            return ['status' => 'error', 'message' => 'Free Fire ID field cannot be left blank.'];
        }

        // Check if user already exists
        if ($this->userModel->findByEmail($email)) {
            return ['status' => 'error', 'message' => 'This email is already registered on Booyah Arena.'];
        }

        // Execute registration on the DB safely
        $success = $this->userModel->register($username, $email, $password, $ff_id, $whatsapp);
        if ($success) {
            return ['status' => 'success', 'message' => 'Registration complete. You can login now!'];
        } else {
            return ['status' => 'error', 'message' => 'Failed to register. Please check system configurations.'];
        }
    }

    /**
     * Coordinate user login authentication
     */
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

        // Fetch user safely with prepared query matching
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

    /**
     * Log user out
     */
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
}
