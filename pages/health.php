<?php
session_start();
include '../includes/db_connect.php';

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch user data for header and weight
$stmt = $pdo->prepare('SELECT full_name, user_type, weight, profile_photo FROM users WHERE id = ?');
$stmt->execute([$user_id]);
$user = $stmt->fetch();
$userName = $user['full_name'] ?? $_SESSION['full_name'] ?? 'Zewelanji';
$userInitials = implode('', array_map(function($name) { return strtoupper($name[0]); }, explode(' ', $userName)));
$userType = $user['user_type'] ?? 'child';
$userTypeDisplay = ucfirst($userType);
$profile_weight = $user['weight'] ?? null;
$profilePhoto = $user['profile_photo'] ?? null;

// Handle AJAX request for deleting an activity
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_activity' && isset($_POST['activity_id'])) {
    try {
        $activity_id = (int)$_POST['activity_id'];
        $stmt = $pdo->prepare('DELETE FROM activity_logs WHERE id = ? AND user_id = ?');
        $stmt->execute([$activity_id, $user_id]);
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        error_log('Activity delete error: ' . $e->getMessage());
        echo json_encode(['success' => false, 'error' => 'Database error']);
    }
    exit;
}

// Fetch today's health logs for steps
$stmt = $pdo->prepare('SELECT steps FROM health_logs WHERE user_id = ? AND DATE(log_date) = CURDATE() ORDER BY log_date DESC LIMIT 1');
$stmt->execute([$user_id]);
$today_steps = $stmt->fetchColumn() ?: 0;

// Fetch last 7 days' steps for chart
$stmt = $pdo->prepare('SELECT steps, log_date FROM health_logs WHERE user_id = ? ORDER BY log_date DESC LIMIT 7');
$stmt->execute([$user_id]);
$health_logs = $stmt->fetchAll();
$chart_labels = [];
$chart_steps = [];
foreach ($health_logs as $log) {
    $chart_labels[] = date('M d', strtotime($log['log_date']));
    $chart_steps[] = $log['steps'] ?: 0;
}
$chart_labels = array_reverse($chart_labels);
$chart_steps = array_reverse($chart_steps);

// Fetch today's activities
$stmt = $pdo->prepare('SELECT id, activity, details FROM activity_logs WHERE user_id = ? AND DATE(log_date) = CURDATE()');
$stmt->execute([$user_id]);
$healthActivities = $stmt->fetchAll();

// Placeholder data for sleep and heart rate
$sleep_hours = 8.2;
$heart_rate = 72;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Health Monitoring - Happy Health</title>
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

        <div class="section">
            <div class="section-header">
                <h2 class="section-title">Today's Health Metrics</h2>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon primary">
                        <i class="fas fa-walking"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo number_format($today_steps); ?></div>
                        <div class="stat-label">Steps</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon secondary">
                        <i class="fas fa-bed"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo number_format($sleep_hours, 1); ?> hrs</div>
                        <div class="stat-label">Sleep</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon accent">
                        <i class="fas fa-heartbeat"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo $heart_rate; ?> bpm</div>
                        <div class="stat-label">Heart Rate</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon secondary">
                        <i class="fas fa-weight"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo $profile_weight ? number_format($profile_weight, 1) : '-'; ?> kg</div>
                        <div class="stat-label">Weight</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="section">
            <div class="section-header">
                <h3 class="section-title">Today's Activities</h3>
                <a href="add_activity.php" class="btn btn-outline">Add Activity</a>
            </div>
            <div class="meal-list">
                <?php if (empty($healthActivities)): ?>
                    <p>No activities logged for today.</p>
                <?php else: ?>
                    <?php foreach ($healthActivities as $activity): ?>
                        <div class="meal-card" data-activity-id="<?php echo $activity['id']; ?>">
                            <div class="meal-time"><?php echo htmlspecialchars($activity['activity']); ?></div>
                            <div class="meal-details">
                                <div class="meal-name"><?php echo htmlspecialchars($activity['details']); ?></div>
                                <button class="btn btn-small delete-activity" data-action="delete_activity">Delete</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="section">
            <div class="section-header">
                <h3 class="section-title">Activity Trends</h3>
                <a href="#" class="btn btn-outline">View All</a>
            </div>
            <div class="growth-chart-container">
                <canvas id="stepsChart"></canvas>
            </div>
        </div>
    </main>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

            // Handle delete activity
            $('.delete-activity').on('click', function(e) {
                e.preventDefault();
                const button = $(this);
                const activityCard = button.closest('.meal-card');
                const activityId = activityCard.data('activity-id');

                if (confirm('Are you sure you want to delete this activity?')) {
                    $.ajax({
                        url: window.location.href,
                        method: 'POST',
                        data: { action: 'delete_activity', activity_id: activityId },
                        dataType: 'json',
                        success: function(response) {
                            if (response.success) {
                                activityCard.remove();
                                // Show empty message if no activities remain
                                if ($('.meal-list').children('.meal-card').length === 0) {
                                    $('.meal-list').html('<p>No activities logged for today.</p>');
                                }
                            } else {
                                alert(response.error || 'Failed to delete activity. Please try again.');
                            }
                        },
                        error: function(xhr) {
                            alert('Network error: ' + xhr.statusText);
                        }
                    });
                }
            });

            // Steps chart
            const ctx = document.getElementById('stepsChart').getContext('2d');
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: <?php echo json_encode($chart_labels); ?>,
                    datasets: [{
                        label: 'Steps',
                        data: <?php echo json_encode($chart_steps); ?>,
                        backgroundColor: 'rgba(76, 175, 80, 0.6)',
                        borderColor: 'rgba(76, 175, 80, 1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: { display: true, text: 'Steps' },
                            ticks: { color: '#666' }
                        },
                        x: {
                            title: { display: true, text: 'Date' },
                            ticks: { color: '#666' }
                        }
                    },
                    plugins: {
                        legend: { display: true }
                    }
                }
            });
        });
    </script>
</body>
</html>