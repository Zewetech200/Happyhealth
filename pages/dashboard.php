<?php
session_start();

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header("Location: /happyhealth/auth.php");
    exit();
}

// Fetch user data to check profile completion and additional fields
require_once __DIR__ . '/../includes/db_connect.php';

$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare('SELECT full_name, weight, height, profile_complete, gender, user_type, diet_type, allergies, food_preferences, activity_level, medical_conditions, medications, profile_photo FROM users WHERE id = ?');
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Redirect to profile if not complete
if (!$user || !($user['profile_complete'] ?? 0)) {
    header("Location: /happyhealth/pages/profile.php");
    exit();
}

// Use full_name from session or database, fall back to 'John Doe' if not set
$userName = $user['full_name'] ?? $_SESSION['full_name'] ?? 'John Doe';
$userInitials = implode('', array_map(function($name) { return $name[0]; }, explode(' ', $userName)));
$userType = $user['user_type'] ?? 'child';
$userTypeDisplay = ucfirst($userType);
$weight = $user['weight'] ?? '42.5'; // Use profile weight if available
$height = $user['height'] ?? '152';  // Use profile height if available

// Fetch today's steps from health_logs
$stmt = $pdo->prepare('SELECT steps FROM health_logs WHERE user_id = ? AND DATE(log_date) = CURDATE()');
$stmt->execute([$user_id]);
$healthLog = $stmt->fetch();
$stepsToday = $healthLog['steps'] ?? 0;

// Fetch today's meals and calculate totals
$stmt = $pdo->prepare('SELECT SUM(calories) as total_calories, SUM(protein) as total_protein, SUM(carbs) as total_carbs, SUM(fats) as total_fats FROM nutrition_logs WHERE user_id = ? AND DATE(log_date) = CURDATE()');
$stmt->execute([$user_id]);
$totals = $stmt->fetch();
$caloriesToday = $totals['total_calories'] ?? 0;
$proteinToday = $totals['total_protein'] ?? 0;
$carbsToday = $totals['total_carbs'] ?? 0;
$fatsToday = $totals['total_fats'] ?? 0;

// Fetch today's meals for display
$stmt = $pdo->prepare('SELECT id, food_name, meal_type, calories, protein, carbs, fats, quantity_grams, notes FROM nutrition_logs WHERE user_id = ? AND DATE(log_date) = CURDATE()');
$stmt->execute([$user_id]);
$nutritionItems = $stmt->fetchAll();

// Format nutrition items for display
$nutritionItems = array_map(function($item) {
    $stats = sprintf('%d kcal', $item['calories']);
    if (!is_null($item['protein'])) $stats .= sprintf(' | %dg protein', $item['protein']);
    if (!is_null($item['carbs'])) $stats .= sprintf(' | %dg carbs', $item['carbs']);
    if (!is_null($item['fats'])) $stats .= sprintf(' | %dg fat', $item['fats']);
    if (!is_null($item['quantity_grams'])) $stats .= sprintf(' | %dg', $item['quantity_grams']);
    if (!empty($item['notes'])) $stats .= sprintf(' | Notes: %s', htmlspecialchars($item['notes']));
    return [
        'id' => $item['id'],
        'meal' => ucfirst($item['meal_type']),
        'description' => $item['food_name'],
        'stats' => $stats
    ];
}, $nutritionItems);

// Handle meal deletion
if (isset($_POST['delete_meal'])) {
    $meal_id = $_POST['meal_id'] ?? 0;
    $stmt = $pdo->prepare('DELETE FROM nutrition_logs WHERE id = ? AND user_id = ?');
    $stmt->execute([$meal_id, $user_id]);
    $_SESSION['success'] = "Meal deleted successfully!";
    header("Location: /happyhealth/pages/dashboard.php");
    exit();
}

// Fetch recommendations
$recommendations = [];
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

    $stmt = $pdo->prepare('SELECT bmi FROM growth_measurements WHERE user_id = ? ORDER BY measurement_date DESC LIMIT 1');
    $stmt->execute([$user_id]);
    $growth = $stmt->fetch();

    $stmt = $pdo->prepare('SELECT id, condition_type, condition_field, condition_operator, condition_value, message, priority 
        FROM recommendations 
        WHERE user_type IN (?, "general") 
        ORDER BY priority DESC LIMIT 3');
    $stmt->execute([$user['user_type']]);

    foreach ($stmt->fetchAll() as $rule) {
        $add = false;
        $value = null;

        if ($rule['condition_type'] === 'nutrition' && $nutrition) {
            $value = $nutrition[$rule['condition_field']] ?? null;
        } elseif ($rule['condition_type'] === 'growth' && $growth) {
            $value = $growth[$rule['condition_field']] ?? null;
        } elseif ($rule['condition_type'] === 'general') {
            $add = true;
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
                'message' => $rule['message'],
                'status' => $status ?: 'unread'
            ];
        }
    }
} catch (PDOException $e) {
    error_log('Recommendations fetch error: ' . $e->getMessage());
    $recommendations = [];
}

// Check for success message and clear it after displaying
$success = $_SESSION['success'] ?? null;
if ($success) {
    unset($_SESSION['success']);
}

// Set current date
$currentDate = date('l, F j, Y');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - Happy Health</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="/happyhealth/assets/css/style1.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            <a href="dashboard.php" class="menu-item active">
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
                    <div class="user-name"><?php echo htmlspecialchars($userName); ?></div>
                    <div class="user-type"><?php echo htmlspecialchars($userTypeDisplay); ?></div>
                </div>
            </div>
            <div class="date-display"><?php echo htmlspecialchars($currentDate); ?></div>
        </div>
        
        <?php if ($success): ?>
        <div class="success-message">
            <?php echo htmlspecialchars($success); ?>
        </div>
        <?php endif; ?>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon primary">
                    <i class="fas fa-fire"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo number_format($caloriesToday); ?></div>
                    <div class="stat-label">Calories Today</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon secondary">
                    <i class="fas fa-weight"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $weight ? number_format($weight, 1) : '-'; ?> kg</div>
                    <div class="stat-label">Current Weight</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon accent">
                    <i class="fas fa-ruler-vertical"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $height ? number_format($height, 1) : '-'; ?> cm</div>
                    <div class="stat-label">Current Height</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon primary">
                    <i class="fas fa-walking"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo number_format($stepsToday); ?></div>
                    <div class="stat-label">Steps Today</div>
                </div>
            </div>
        </div>
        
        <div class="section">
            <div class="section-header">
                <h3 class="section-title">Today's Nutrition</h3>
                <button class="btn" id="addMealBtn" onclick="window.location.href='nutrition.php'">Add Meal</button>
            </div>
            <div class="nutrition-summary">
                <div class="nutrition-item">
                    <div class="nutrition-value"><?php echo number_format($proteinToday, 1); ?>g</div>
                    <div class="nutrition-label">Protein</div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?php echo min(100, ($proteinToday / 50) * 100); ?>%"></div>
                    </div>
                </div>
                <div class="nutrition-item">
                    <div class="nutrition-value"><?php echo number_format($carbsToday, 1); ?>g</div>
                    <div class="nutrition-label">Carbs</div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?php echo min(100, ($carbsToday / 300) * 100); ?>%"></div>
                    </div>
                </div>
                <div class="nutrition-item">
                    <div class="nutrition-value"><?php echo number_format($fatsToday, 1); ?>g</div>
                    <div class="nutrition-label">Fats</div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?php echo min(100, ($fatsToday / 65) * 100); ?>%"></div>
                    </div>
                </div>
            </div>
            <div class="meal-list">
                <?php if (empty($nutritionItems)): ?>
                    <p>No meals logged for today.</p>
                <?php else: ?>
                    <?php foreach ($nutritionItems as $item): ?>
                    <div class="meal-card">
                        <div class="meal-time"><?php echo htmlspecialchars($item['meal']); ?></div>
                        <div class="meal-details">
                            <div class="meal-name"><?php echo htmlspecialchars($item['description']); ?></div>
                            <div class="meal-nutrition"><?php echo htmlspecialchars($item['stats']); ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="section">
            <div class="section-header">
                <h3 class="section-title">Profile Details</h3>
            </div>
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="profile-table">
                            <tbody>
                                <tr>
                                    <th>Diet Type</th>
                                    <td><?php echo htmlspecialchars($user['diet_type'] ?? 'Not specified'); ?></td>
                                </tr>
                                <tr>
                                    <th>Allergies</th>
                                    <td><?php echo !empty($user['allergies']) ? htmlspecialchars($user['allergies']) : 'None'; ?></td>
                                </tr>
                                <tr>
                                    <th>Food Preferences</th>
                                    <td><?php echo htmlspecialchars($user['food_preferences'] ?? 'Not specified'); ?></td>
                                </tr>
                                <tr>
                                    <th>Activity Level</th>
                                    <td><?php echo htmlspecialchars($user['activity_level'] ?? 'Not specified'); ?></td>
                                </tr>
                                <tr>
                                    <th>Medical Conditions</th>
                                    <td><?php echo htmlspecialchars($user['medical_conditions'] ?? 'None'); ?></td>
                                </tr>
                                <tr>
                                    <th>Medications</th>
                                    <td><?php echo htmlspecialchars($user['medications'] ?? 'None'); ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="section">
            <div class="section-header">
                <h3 class="section-title">Growth Progress</h3>
                <a href="growth.php" class="btn-outline" id="viewHistoryBtn">View History</a>
            </div>
            <div class="growth-chart-container">
                <canvas id="growthChart"></canvas>
            </div>
        </div>
        
        <div class="section">
            <div class="section-header">
                <h3 class="section-title">Today's Recommendations</h3>
                <a href="recommendations.php" class="btn-outline" id="viewAllBtn">View All</a>
            </div>
            <div class="recommendation">
                <?php if (empty($recommendations)): ?>
                    <div class="recommendation-item">
                        <i class="fas fa-info-circle" style="color: var(--primary); margin-right: 10px;"></i>
                        <span>No recommendations available at this time.</span>
                    </div>
                <?php else: ?>
                    <?php foreach ($recommendations as $rec): ?>
                        <div class="recommendation-item <?php echo $rec['status']; ?>">
                            <i class="fas fa-check-circle" style="color: var(--primary); margin-right: 10px;"></i>
                            <span><?php echo htmlspecialchars($rec['message']); ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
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
            
            // Growth chart
            const ctx = document.getElementById('growthChart').getContext('2d');
            const growthChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                    datasets: [
                        {
                            label: 'Height (cm)',
                            data: [145, 147, 148, 150, 151, <?php echo $height; ?>],
                            borderColor: '#4CAF50',
                            backgroundColor: 'rgba(76, 175, 80, 0.1)',
                            tension: 0.4,
                            fill: true
                        },
                        {
                            label: 'Weight (kg)',
                            data: [40, 40.5, 41, 41.8, 42.2, <?php echo $weight; ?>],
                            borderColor: '#FFC107',
                            backgroundColor: 'rgba(255, 193, 7, 0.1)',
                            tension: 0.4,
                            fill: true
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: false,
                            ticks: { color: '#666' }
                        },
                        x: {
                            ticks: { color: '#666' }
                        }
                    },
                    plugins: {
                        legend: {
                            labels: {
                                color: '#444'
                            }
                        }
                    }
                }
            });
        });
    </script>
</body>
</html>