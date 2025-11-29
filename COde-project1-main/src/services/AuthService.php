<?php
/**
 * Authentication Service
 * Handles all user authentication and session management
 */

require_once CONFIG_PATH . '/config.php';

class AuthService {
    private $db;

    public function __construct() {
        global $db;
        $this->db = $db;
    }

    /**
     * Registers a new user in the system.
     * Validates that all required fields are provided, checks if the username or email already exists,
     * hashes the password using bcrypt, and inserts the new user record.
     *
     * @param string $username The desired username
     * @param string $email The email address
     * @param string $password The plain text password
     * @return array Success status and message
     */
    public function registerUser($username, $email, $password) {
        // Validate input
        if (empty($username) || empty($email) || empty($password)) {
            return ['success' => false, 'message' => 'All fields are required'];
        }

        if (!validateEmail($email)) {
            return ['success' => false, 'message' => 'Invalid email format'];
        }

        if (!validatePassword($password)) {
            return ['success' => false, 'message' => 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters with uppercase, lowercase, and numbers'];
        }

        // Check if user exists
        $sql = "SELECT id FROM users WHERE username = ? OR email = ?";
        $stmt = prepareStatement($sql, [$username, $email]);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            return ['success' => false, 'message' => 'Username or email already exists'];
        }

        // Hash password
        $hashed_pass = password_hash($password, PASSWORD_BCRYPT);

        // Insert user
        $sql = "INSERT INTO users (username, email, password) VALUES (?, ?, ?)";
        $stmt = prepareStatement($sql, [$username, $email, $hashed_pass]);

        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Registration successful'];
        } else {
            return ['success' => false, 'message' => 'Registration failed'];
        }
    }

    /**
     * Authenticates a user with username and password.
     * Validates input, retrieves user from database, verifies password,
     * and sets session variables if authentication is successful.
     *
     * @param string $username The username
     * @param string $password The plain text password
     * @return array Success status and message
     */
    public function loginUser($username, $password) {
        // Check rate limiting
        if (!RateLimiter::checkLimit("login_$username")) {
            $remaining = RateLimiter::getRemainingAttempts("login_$username");
            return ['success' => false, 'message' => 'Too many login attempts. Please try again later.'];
        }

        // Validate input
        if (empty($username) || empty($password)) {
            return ['success' => false, 'message' => 'Username and password required'];
        }

        // Get user
        $sql = "SELECT id, username, password FROM users WHERE username = ?";
        $stmt = prepareStatement($sql, [$username]);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            return ['success' => false, 'message' => 'Invalid username or password'];
        }

        $user = $result->fetch_assoc();

        // Verify password
        if (!password_verify($password, $user['password'])) {
            return ['success' => false, 'message' => 'Invalid username or password'];
        }

        // Set session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];

        return ['success' => true, 'message' => 'Login successful'];
    }

    /**
     * Checks if a user is currently logged in.
     *
     * @return bool True if logged in, false otherwise
     */
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }

    /**
     * Gets the current logged-in user's ID.
     *
     * @return int|null User ID if logged in, null otherwise
     */
    public function getCurrentUserId() {
        return $_SESSION['user_id'] ?? null;
    }

    /**
     * Logs out the current user.
     *
     * @return bool Always returns true
     */
    public function logoutUser() {
        session_destroy();
        return true;
    }

    /**
     * Checks if current user is an admin.
     *
     * @return bool True if admin, false otherwise
     */
    public function isAdmin() {
        return $this->isLoggedIn() && $this->getCurrentUserId() == 1; // User ID 1 is admin
    }
}
?>