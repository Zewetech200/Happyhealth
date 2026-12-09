<?php
session_start();
include '../includes/db_connect.php';

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch user data for header
$stmt = $pdo->prepare('SELECT full_name, user_type, profile_photo FROM users WHERE id = ?');
$stmt->execute([$user_id]);
$user = $stmt->fetch();
$userName = $user['full_name'] ?? $_SESSION['full_name'] ?? 'Zewelanji';
$userInitials = implode('', array_map(function($name) { return strtoupper($name[0]); }, explode(' ', $userName)));
$userType = $user['user_type'] ?? 'child';
$userTypeDisplay = ucfirst($userType);
$profilePhoto = $user['profile_photo'] ?? null;

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $activity = filter_input(INPUT_POST, 'activity', FILTER_SANITIZE_STRING);
    $details = filter_input(INPUT_POST, 'details', FILTER_SANITIZE_STRING);
    $log_date = $_POST['log_date'] ?: date('Y-m-d');

    // Validate input
    if (empty($activity) || empty($log_date)) {
        $error = 'Activity name and date are required.';
    } else {
        try {
            $stmt = $pdo->prepare('INSERT INTO activity_logs (user_id, activity, details, log_date) VALUES (?, ?, ?, ?)');
            $stmt->execute([$user_id, $activity, $details, $log_date]);
            $success = 'Activity logged successfully!';
            // Redirect to health.php after success
            header('Location: health.php');
            exit;
        } catch (PDOException $e) {
            error_log('Activity insert error: ' . $e->getMessage());
            $error = 'An error occurred. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Activity - Happy Health</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="/happyhealth/assets/css/style1.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
    <style>
    .user-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background-color: #ddd;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        font-weight: 500;
        color: #fff;
        overflow: hidden;
    }
    .user-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
</style>
</head>
<body>
    <button class="toggle-menu" id="toggleMenu">
        <i class="fas fa-bars"></i>
    </button>
    
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h2 class="sidebar-title">Happy Health</h2>
            <p class="sidebar-subtitle">Nutrition and Growth Tracker</p>
        </div>
        <div class="sidebar-menu">
            <a href="dashboard.php" class="menu-item">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </a>
            <a href="nutrition.php" class="menu-item">
                <i class="fas fa-utensils"></i>
                <span>Nutrition Tracking</span>
            </a>
            <a href="growth.php" class="menu-item">
                <i class="fas fa-chart-line"></i>
                <span>Growth Tracking</span>
            </a>
            <a href="recommendations.php" class="menu-item">
                <i class="fas fa-lightbulb"></i>
                <span>Recommendations</span>
            </a>
            <a href="health.php" class="menu-item active">
                <i class="fas fa-heartbeat"></i>
                <span>Health Monitoring</span>
            </a>
            <a href="profile.php" class="menu-item">
                <i class="fas fa-user"></i>
                <span>My Profile</span>
            </a>
            <a href="../logout.php" class="menu-item" id="logout">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </div>
    </aside>

    <main class="main-content">
        <div class="header">
            <div class="user-info">
                <div class="user-avatar">
                    <?php if ($profilePhoto && file_exists(__DIR__ . '/../uploads/' . $profilePhoto)): ?>
                          <img src="../uploads/<?php echo htmlspecialchars($profilePhoto); ?>" alt="Profile Photo">
                         <?php else: ?>
                        <i class="fas fa-user"></i>
                    <?php endif; ?>
                </div>   
            <div class="user-details">
                    <div class="user-name"><?php echo htmlspecialchars($userName); ?></div>
                    <div class="user-type"><?php echo htmlspecialchars($userTypeDisplay); ?></div>
                </div>
            </div>
            <div class="date-display"><?php echo date('l, F j, Y'); ?></div>
        </div>

        <section class="section">
            <div class="section-header">
                <h2 class="section-title">Add Activity</h2>
                <a href="health.php" class="btn btn-outline">Back to Health</a>
            </div>

            <?php if ($error): ?>
                <div class="success-message error-message">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="success-message">
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="measurement-form-grid">
                    <div class="form-group">
                        <label for="activity">Activity Name</label>
                        <input type="text" id="activity" name="activity" value="<?php echo isset($_POST['activity']) ? htmlspecialchars($_POST['activity']) : ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="log_date">Date</label>
                        <input type="date" id="log_date" name="log_date" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="form-group full-width">
                        <label for="details">Details</label>
                        <textarea id="details" name="details" rows="4"><?php echo isset($_POST['details']) ? htmlspecialchars($_POST['details']) : ''; ?></textarea>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn add-measurement-btn">Add Activity</button>
                </div>
            </form>
        </section>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Toggle sidebar on mobile
            document.getElementById('toggleMenu').addEventListener('click', function() {
                document.getElementById('sidebar').classList.toggle('active');
            });

            // Logout confirmation
            document.getElementById('logout').addEventListener('click', function(e) {
                e.preventDefault();
                if (confirm('Are you sure you want to logout?')) {
                    window.location.href = '../logout.php';
                }
            });
        });
    </script>
</body>
</html>