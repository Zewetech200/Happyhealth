<?php
session_start();

// Use absolute path for database connection
require_once __DIR__ . '/includes/db_connect.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: pages/profile.php');
    exit;
}

$login_error = '';
$signup_error = '';
$signup_success = '';
$active_tab = 'signup'; // Default active tab set to signup
$login_popup_message = ''; // Variable to store popup message

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];

    // Validate input
    if (empty($email) || empty($password)) {
        $login_error = 'Please enter both email and password.';
        $login_popup_message = 'Login Failed';
    } else {
        // Check user credentials
        $stmt = $pdo->prepare('SELECT id, full_name, password, user_type FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Login successful
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['user_type'] = $user['user_type'];
            $login_popup_message = 'Login Successful';
            // We’ll handle redirection in JavaScript after the popup
        } else {
            $login_error = 'Invalid email or password.';
            $login_popup_message = 'Login Failed';
        }
    }
    $active_tab = 'login';
}

// Handle signup form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'signup') {
    $active_tab = 'signup';
    $full_name = filter_input(INPUT_POST, 'full_name', FILTER_SANITIZE_STRING);
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $user_type = $_POST['user_type'];

    // Validate input
    if (empty($full_name) || empty($email) || empty($password) || empty($user_type)) {
        $signup_error = 'Please fill in all required fields.';
    } elseif ($password !== $confirm_password) {
        $signup_error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $signup_error = 'Password must be at least 6 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $signup_error = 'Please enter a valid email address.';
    } else {
        // Check if email exists
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $signup_error = 'Email is already registered.';
        } else {
            // Hash password and save user
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO users (full_name, email, password, user_type) VALUES (?, ?, ?, ?)');
            try {
                $stmt->execute([$full_name, $email, $hashed_password, $user_type]);
                
                // Automatically log the user in
                $_SESSION['user_id'] = $pdo->lastInsertId();
                $_SESSION['full_name'] = $full_name;
                $_SESSION['user_type'] = $user_type;
                
                // Set signup success message and redirect after 1 second
                $signup_success = 'Signup successful!';
                header('Refresh: 1; url=pages/profile.php');
                exit;
            } catch (PDOException $e) {
                $signup_error = 'An error occurred. Please try again.';
                error_log("Signup Error: " . $e->getMessage());
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NutriGrow - Welcome</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1>Happy Health</h1>
                <p>Nutrition and growth tracking for children, pregnant women, and adolescents</p>
            </div>
            
            <div class="auth-body">
                <div class="tabs">
                    <div class="tab <?php echo ($active_tab === 'login') ? 'active' : ''; ?>" data-tab="login">Login</div>
                    <div class="tab <?php echo ($active_tab === 'signup') ? 'active' : ''; ?>" data-tab="signup">Sign Up</div>
                </div>
                
                <!-- Login Form -->
                <div id="login" class="tab-content <?php echo ($active_tab === 'login') ? 'active' : ''; ?>">
                    <?php if ($login_error): ?>
                        <div class="error-message"><?php echo htmlspecialchars($login_error); ?></div>
                    <?php endif; ?>

                    <form id="loginForm" method="POST" action="">
                        <input type="hidden" name="action" value="login">
                        <div class="form-group">
                            <label for="loginEmail">Email</label>
                            <input type="email" id="loginEmail" name="email" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label for="loginPassword">Password</label>
                            <input type="password" id="loginPassword" name="password" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Login</button>
                    </form>
                    <div class="auth-footer">
                        <p>Don't have an account? <a href="#" id="showSignup">Sign up here</a></p>
                    </div>
                </div>
                
                <!-- Signup Form -->
                <div id="signup" class="tab-content <?php echo ($active_tab === 'signup') ? 'active' : ''; ?>">
                    <?php if ($signup_error): ?>
                        <div class="error-message"><?php echo htmlspecialchars($signup_error); ?></div>
                    <?php endif; ?>
                    <?php if ($signup_success): ?>
                        <div class="success-message"><?php echo htmlspecialchars($signup_success); ?></div>
                    <?php endif; ?>

                    <form id="signupForm" method="POST" action="">
                        <input type="hidden" name="action" value="signup">
                        <div class="form-group">
                            <label>I am a:</label>
                            <div class="user-type-selector">
                                <div class="user-type <?php echo (isset($_POST['user_type']) && $_POST['user_type'] === 'child') ? 'selected' : ''; ?>" data-type="child">
                                    <i class="fas fa-child"></i>
                                    <div>Child</div>
                                </div>
                                <div class="user-type <?php echo (isset($_POST['user_type']) && $_POST['user_type'] === 'pregnant') ? 'selected' : ''; ?>" data-type="pregnant">
                                    <i class="fas fa-female"></i>
                                    <div>Pregnant</div>
                                </div>
                                <div class="user-type <?php echo (isset($_POST['user_type']) && $_POST['user_type'] === 'adolescent') ? 'selected' : ''; ?>" data-type="adolescent">
                                    <i class="fas fa-user-graduate"></i>
                                    <div>Adolescent</div>
                                </div>
                            </div>
                            <input type="hidden" id="userType" name="user_type" value="<?php echo isset($_POST['user_type']) ? htmlspecialchars($_POST['user_type']) : 'child'; ?>">
                        </div>
                        <div class="form-group">
                            <label for="signupName">Full Name</label>
                            <input type="text" id="signupName" name="full_name" class="form-control" value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="signupEmail">Email</label>
                            <input type="email" id="signupEmail" name="email" class="form-control" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="signupPassword">Password</label>
                            <input type="password" id="signupPassword" name="password" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label for="signupConfirmPassword">Confirm Password</label>
                            <input type="password" id="signupConfirmPassword" name="confirm_password" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Create Account</button>
                    </form>
                    <div class="auth-footer">
                        <p>Already have an account? <a href="#" id="showLogin">Login here</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Tab switching
            const tabs = document.querySelectorAll('.tab');
            const tabContents = document.querySelectorAll('.tab-content');
            
            tabs.forEach(tab => {
                tab.addEventListener('click', function() {
                    const tabId = this.getAttribute('data-tab');
                    
                    // Update tabs
                    tabs.forEach(t => t.classList.remove('active'));
                    this.classList.add('active');
                    
                    // Update content
                    tabContents.forEach(content => content.classList.remove('active'));
                    document.getElementById(tabId).classList.add('active');
                });
            });
            
            // Quick links between login and signup
            document.getElementById('showSignup').addEventListener('click', function(e) {
                e.preventDefault();
                tabs.forEach(t => t.classList.remove('active'));
                tabContents.forEach(content => content.classList.remove('active'));
                
                document.querySelector('.tab[data-tab="signup"]').classList.add('active');
                document.getElementById('signup').classList.add('active');
            });
            
            document.getElementById('showLogin').addEventListener('click', function(e) {
                e.preventDefault();
                tabs.forEach(t => t.classList.remove('active'));
                tabContents.forEach(content => content.classList.remove('active'));
                
                document.querySelector('.tab[data-tab="login"]').classList.add('active');
                document.getElementById('login').classList.add('active');
            });
            
            // User type selection
            const userTypes = document.querySelectorAll('.user-type');
            const userTypeInput = document.getElementById('userType');
            
            userTypes.forEach(type => {
                type.addEventListener('click', function() {
                    userTypes.forEach(t => t.classList.remove('selected'));
                    this.classList.add('selected');
                    userTypeInput.value = this.getAttribute('data-type');
                });
            });

            // Show login popup message if set
            <?php if (!empty($login_popup_message)): ?>
                alert('<?php echo $login_popup_message; ?>');
                <?php if ($login_popup_message === 'Login Successful'): ?>
                    window.location.href = 'pages/dashboard.php';
                <?php endif; ?>
            <?php endif; ?>
        });
    </script>
</body>
</html>