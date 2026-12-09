<?php
session_start();
include '../includes/db_connect.php';

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch user data
try {
    $stmt = $pdo->prepare('SELECT user_type, full_name, profile_photo FROM users WHERE id = ?');
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    if (!$user) {
        header('Location: logout.php'); // Invalid user, force logout
        exit;
    }

    // Store full_name in session if not already set
    if (!isset($_SESSION['full_name']) && isset($user['full_name'])) {
        $_SESSION['full_name'] = $user['full_name'];
    }
} catch (PDOException $e) {
    error_log('User fetch error: ' . $e->getMessage());
    die('Database error. Please try again later.');
}

// Handle AJAX requests for marking read, unmarking read, or dismissing
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['recommendation_id'])) {
    try {
        $action = $_POST['action'];
        $recommendation_id = (int)$_POST['recommendation_id'];
        $status = $action === 'mark_read' ? 'read' : ($action === 'unmark_read' ? 'unread' : 'dismissed');

        $stmt = $pdo->prepare('INSERT INTO user_recommendations (user_id, recommendation_id, status) VALUES (?, ?, ?) 
            ON DUPLICATE KEY UPDATE status = ?, updated_at = CURRENT_TIMESTAMP');
        $stmt->execute([$user_id, $recommendation_id, $status, $status]);
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        error_log('Recommendation update error: ' . $e->getMessage());
        echo json_encode(['success' => false, 'error' => 'Database error']);
    }
    exit;
}

// Fetch today's nutrition totals
try {
    $stmt = $pdo->prepare('SELECT 
        SUM(calories) as total_calories, 
        SUM(protein) as total_protein, 
        SUM(carbs) as total_carbs, 
        SUM(fats) as total_fats 
        FROM nutrition_logs 
        WHERE user_id = ? AND DATE(log_date) = CURDATE()');
    $stmt->execute([$user_id]);
    $nutrition = $stmt->fetch();
} catch (PDOException $e) {
    error_log('Nutrition fetch error: ' . $e->getMessage());
    $nutrition = null;
}

// Fetch latest growth measurement
try {
    $stmt = $pdo->prepare('SELECT bmi FROM growth_measurements WHERE user_id = ? ORDER BY measurement_date DESC LIMIT 1');
    $stmt->execute([$user_id]);
    $growth = $stmt->fetch();
} catch (PDOException $e) {
    error_log('Growth fetch error: ' . $e->getMessage());
    $growth = null;
}

// Generate recommendations
$recommendations = [];
try {
    $stmt = $pdo->prepare('SELECT id, condition_type, condition_field, condition_operator, condition_value, message, priority 
        FROM recommendations 
        WHERE user_type IN (?, "general") 
        ORDER BY priority DESC');
    $stmt->execute([$user['user_type']]);

    foreach ($stmt->fetchAll() as $rule) {
        $add = false;
        $value = null;

        if ($rule['condition_type'] === 'nutrition' && $nutrition) {
            $value = $nutrition[$rule['condition_field']] ?? null;
        } elseif ($rule['condition_type'] === 'growth' && $growth) {
            $value = $growth[$rule['condition_field']] ?? null;
        } elseif ($rule['condition_type'] === 'general') {
            $add = true; // General tips always apply
        }

        if ($value !== null) {
            switch ($rule['condition_operator']) {
                case '<': $add = $value < $rule['condition_value']; break;
                case '>': $add = $value > $rule['condition_value']; break;
                case '=': $add = $value == $rule['condition_value']; break;
                case '<=': $add = $value <= $rule['condition_value']; break;
                case '>=': $add = $value >= $rule['condition_value']; break;
            }
        }

        if ($add) {
            $stmt = $pdo->prepare('SELECT status FROM user_recommendations WHERE user_id = ? AND recommendation_id = ?');
            $stmt->execute([$user_id, $rule['id']]);
            $status = $stmt->fetchColumn();

            $recommendations[] = [
                'id' => $rule['id'],
                'message' => $rule['message'],
                'priority' => $rule['priority'],
                'type' => $rule['condition_type'],
                'timestamp' => date('Y-m-d', strtotime('-' . rand(0, 7) . ' days')),
                'status' => $status ?: 'unread'
            ];
        }
    }
} catch (PDOException $e) {
    error_log('Recommendations fetch error: ' . $e->getMessage());
    $recommendations = [];
}

// Separate recommendations by type
$nutrition_recs = array_filter($recommendations, fn($r) => $r['type'] === 'nutrition' || $r['type'] === 'general');
$growth_recs = array_filter($recommendations, fn($r) => $r['type'] === 'growth');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recommendations - Happy Health</title>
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
            <a href="recommendations.php" class="menu-item active">
                <i class="fas fa-lightbulb"></i>
                <span>Recommendations</span>
            </a>
            <a href="health.php" class="menu-item">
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
                    <?php if ($user['profile_photo'] && file_exists(__DIR__ . '/../uploads/' . $user['profile_photo'])): ?>
                        <img src="../uploads/<?php echo htmlspecialchars($user['profile_photo']); ?>" alt="Profile Photo">
                    <?php else: ?>
                        <i class="fas fa-user"></i>
                    <?php endif; ?>
                </div>
                <div class="user-details">
                    <span class="user-name"><?php echo isset($_SESSION['full_name']) ? htmlspecialchars($_SESSION['full_name']) : 'Unknown User'; ?></span>
                    <span class="user-type"><?php echo htmlspecialchars($user['user_type'] ?? 'Child'); ?></span>
                </div>
            </div>
            <div class="date-display"><?php echo date('l, F d, Y'); ?></div>
        </div>

        <section class="section">
            <div class="section-header">
                <h2 class="section-title">Your Recommendations</h2>
            </div>

            <div class="recommendation-cards">
                <?php if (!empty($nutrition_recs)): ?>
                    <div class="card">
                        <div class="card-header">
                            <i class="fas fa-utensils card-header-icon"></i>
                            Nutrition Recommendations
                        </div>
                        <div class="card-body">
                            <?php foreach ($nutrition_recs as $rec): ?>
                                <div class="recommendation-item <?php echo $rec['status']; ?>" data-priority="<?php echo $rec['priority']; ?>" data-id="<?php echo $rec['id']; ?>" data-status="<?php echo $rec['status']; ?>">
                                    <div class="recommendation-icon">
                                        <i class="fas fa-lightbulb"></i>
                                    </div>
                                    <div class="recommendation-content">
                                        <div class="recommendation-header">
                                            <span class="recommendation-category"><?php echo $rec['type'] === 'nutrition' ? 'Nutrition' : 'General'; ?></span>
                                            <span class="priority-badge">Priority <?php echo $rec['priority']; ?></span>
                                        </div>
                                        <div class="recommendation-title"><?php echo htmlspecialchars($rec['message']); ?></div>
                                        <div class="recommendation-meta">Updated on <?php echo $rec['timestamp']; ?></div>
                                        <div class="recommendation-actions">
                                            <button class="btn btn-small mark-read" data-action="mark_read" <?php echo $rec['status'] === 'read' ? 'disabled' : ''; ?>>Mark as Read</button>
                                            <button class="btn btn-small unmark-read" data-action="unmark_read" <?php echo $rec['status'] === 'unread' ? 'disabled' : ''; ?>>Unmark as Read</button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($growth_recs)): ?>
                    <div class="card">
                        <div class="card-header">
                            <i class="fas fa-chart-line card-header-icon"></i>
                            Growth Recommendations
                        </div>
                        <div class="card-body">
                            <?php foreach ($growth_recs as $rec): ?>
                                <div class="recommendation-item <?php echo $rec['status']; ?>" data-priority="<?php echo $rec['priority']; ?>" data-id="<?php echo $rec['id']; ?>" data-status="<?php echo $rec['status']; ?>">
                                    <div class="recommendation-icon">
                                        <i class="fas fa-lightbulb"></i>
                                    </div>
                                    <div class="recommendation-content">
                                        <div class="recommendation-header">
                                            <span class="recommendation-category">Growth</span>
                                            <span class="priority-badge">Priority <?php echo $rec['priority']; ?></span>
                                        </div>
                                        <div class="recommendation-title"><?php echo htmlspecialchars($rec['message']); ?></div>
                                        <div class="recommendation-meta">Updated on <?php echo $rec['timestamp']; ?></div>
                                        <div class="recommendation-actions">
                                            <button class="btn btn-small mark-read" data-action="mark_read" <?php echo $rec['status'] === 'read' ? 'disabled' : ''; ?>>Mark as Read</button>
                                            <button class="btn btn-small dismiss" data-action="dismiss" <?php echo $rec['status'] === 'dismissed' ? 'disabled' : ''; ?>>Dismiss</button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (empty($recommendations)): ?>
                    <div class="card empty-card">
                        <div class="card-body">
                            <p class="no-recommendations">
                                <i class="fas fa-info-circle"></i> No recommendations available at this time.
                            </p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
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

            // Handle mark as read, unmark as read, and dismiss actions
            $('.mark-read, .unmark-read, .dismiss').on('click', function(e) {
                e.preventDefault();
                const button = $(this);
                const action = button.data('action');
                const recommendationItem = button.closest('.recommendation-item');
                const recommendationId = recommendationItem.data('id');
                const currentStatus = recommendationItem.data('status');

                // Prevent action if already in desired state
                if (
                    (action === 'mark_read' && currentStatus === 'read') ||
                    (action === 'unmark_read' && currentStatus === 'unread') ||
                    (action === 'dismiss' && currentStatus === 'dismissed')
                ) {
                    return;
                }

                $.ajax({
                    url: window.location.href,
                    method: 'POST',
                    data: { action: action, recommendation_id: recommendationId },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            // Update button states and item status
                            const markReadButton = recommendationItem.find('.mark-read');
                            const unmarkReadButton = recommendationItem.find('.unmark-read');
                            const dismissButton = recommendationItem.find('.dismiss');

                            if (action === 'mark_read') {
                                recommendationItem.removeClass('unread').addClass('read');
                                recommendationItem.data('status', 'read');
                                markReadButton.prop('disabled', true);
                                if (unmarkReadButton.length) {
                                    unmarkReadButton.prop('disabled', false);
                                }
                                if (dismissButton.length) {
                                    dismissButton.prop('disabled', false);
                                }
                            } else if (action === 'unmark_read') {
                                recommendationItem.removeClass('read').addClass('unread');
                                recommendationItem.data('status', 'unread');
                                markReadButton.prop('disabled', false);
                                unmarkReadButton.prop('disabled', true);
                                if (dismissButton.length) {
                                    dismissButton.prop('disabled', false);
                                }
                            } else if (action === 'dismiss') {
                                recommendationItem.remove();
                                const cardBody = button.closest('.card-body');
                                if (cardBody.children().length === 0) {
                                    cardBody.closest('.card').remove();
                                }
                                // Show empty state if no recommendations remain
                                if ($('.recommendation-cards .card').length === 0) {
                                    $('.recommendation-cards').append(`
                                        <div class="card empty-card">
                                            <div class="card-body">
                                                <p class="no-recommendations">
                                                    <i class="fas fa-info-circle"></i> No recommendations available at this time.
                                                </p>
                                            </div>
                                        </div>
                                    `);
                                }
                            }
                        } else {
                            alert(response.error || 'Action failed. Please try again.');
                        }
                    },
                    error: function(xhr) {
                        alert('Network error: ' + xhr.statusText);
                    }
                });
            });
        });
    </script>
</body>
</html>