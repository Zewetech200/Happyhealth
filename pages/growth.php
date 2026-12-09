<?php
session_start();
include '../includes/db_connect.php';

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header('Location: /happyhealth/auth.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $height_cm = filter_input(INPUT_POST, 'height_cm', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $weight_kg = filter_input(INPUT_POST, 'weight_kg', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $measurement_date = $_POST['measurement_date'] ?: date('Y-m-d');
    $notes = filter_input(INPUT_POST, 'notes', FILTER_SANITIZE_STRING) ?: null;

    // Calculate BMI
    $bmi = null;
    if ($height_cm && $weight_kg && $height_cm > 0) {
        $height_m = $height_cm / 100;
        $bmi = round($weight_kg / ($height_m * $height_m), 1);
    }

    // Validate input
    if (empty($height_cm) || empty($weight_kg) || empty($measurement_date)) {
        $error = 'Please fill in all required fields (height, weight, date).';
    } elseif ($height_cm <= 0 || $weight_kg <= 0) {
        $error = 'Height and weight must be greater than 0.';
    } else {
        // Save measurement to database
        $stmt = $pdo->prepare('INSERT INTO growth_measurements (user_id, height_cm, weight_kg, bmi, measurement_date, notes) VALUES (?, ?, ?, ?, ?, ?)');
        try {
            $stmt->execute([$user_id, $height_cm, $weight_kg, $bmi, $measurement_date, $notes]);
            $success = 'Measurement logged successfully!';
        } catch (PDOException $e) {
            $error = 'An error occurred. Please try again.';
        }
    }
}

// Fetch all measurements
$stmt = $pdo->prepare('SELECT height_cm, weight_kg, bmi, measurement_date, notes FROM growth_measurements WHERE user_id = ? ORDER BY measurement_date DESC');
$stmt->execute([$user_id]);
$measurements = $stmt->fetchAll();

// Fetch user profile data for fallback
$stmt = $pdo->prepare('SELECT height, weight FROM users WHERE id = ?');
$stmt->execute([$user_id]);
$user = $stmt->fetch();
$profile_height = $user['height'] ?? null;
$profile_weight = $user['weight'] ?? null;

// Calculate changes since last month
$last_month_height = null;
$last_month_weight = null;
$last_month_bmi = null;
$current_height = null;
$current_weight = null;
$current_bmi = null;

if (count($measurements) >= 1) {
    $current_height = $measurements[0]['height_cm'];
    $current_weight = $measurements[0]['weight_kg'];
    $current_bmi = $measurements[0]['bmi'];
} elseif ($profile_height && $profile_weight) {
    // Use profile data if no measurements exist
    $current_height = $profile_height;
    $current_weight = $profile_weight;
    $current_bmi = $profile_height && $profile_weight ? round($profile_weight / (($profile_height / 100) * ($profile_height / 100)), 1) : null;
}

if (count($measurements) >= 2) {
    $last_month_height = $measurements[1]['height_cm'];
    $last_month_weight = $measurements[1]['weight_kg'];
    $last_month_bmi = $measurements[1]['bmi'];
}

$height_change = $last_month_height ? ($current_height - $last_month_height) : 0;
$weight_change = $last_month_weight ? ($current_weight - $last_month_weight) : 0;
$bmi_change = $last_month_bmi ? ($current_bmi - $last_month_bmi) : 0;

// Prepare data for Chart.js
$chart_labels = [];
$chart_height = [];
$chart_weight = [];
foreach ($measurements as $m) {
    $chart_labels[] = date('M d, Y', strtotime($m['measurement_date']));
    $chart_height[] = $m['height_cm'];
    $chart_weight[] = $m['weight_kg'];
}
// Add profile data as the first point if no measurements
if (empty($measurements) && $profile_height && $profile_weight) {
    $chart_labels[] = 'Profile Entry';
    $chart_height[] = $profile_height;
    $chart_weight[] = $profile_weight;
}
$chart_labels = array_reverse($chart_labels);
$chart_height = array_reverse($chart_height);
$chart_weight = array_reverse($chart_weight);

// Fetch user data for display
$stmt = $pdo->prepare('SELECT full_name, user_type, profile_photo FROM users WHERE id = ?');
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Use full_name from session or database, fall back to 'Zewe'
$userName = $user['full_name'] ?? $_SESSION['full_name'] ?? 'Zewe';
$userInitials = implode('', array_map(function($name) { return $name[0]; }, explode(' ', $userName)));
$userType = $user['user_type'] ?? 'child';
$userTypeDisplay = ucfirst($userType);
$profilePhoto = $user['profile_photo'] ?? null;

// Set current date and time
$currentDateTime = date('l, F j, Y');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Growth Tracking - Happy Health</title>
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
            <a href="growth.php" class="menu-item active">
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
            <div class="date-display"><?php echo htmlspecialchars($currentDateTime); ?></div>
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
        
        <section class="section">
            <div class="section-header">
                <h2 class="section-title">Growth Overview</h2>
                <a href="#add-measurement" class="btn btn-outline">Add Measurement</a>
            </div>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon primary">
                        <i class="fas fa-ruler-vertical"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo $current_height ? number_format($current_height, 1) : '-'; ?> cm</div>
                        <div class="stat-label">Current Height</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon secondary">
                        <i class="fas fa-weight"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo $current_weight ? number_format($current_weight, 1) : '-'; ?> kg</div>
                        <div class="stat-label">Current Weight</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon accent">
                        <i class="fas fa-calculator"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo $current_bmi ? number_format($current_bmi, 1) : '-'; ?></div>
                        <div class="stat-label">BMI</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon primary">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo count($measurements); ?></div>
                        <div class="stat-label">Measurements Today</div>
                    </div>
                </div>
            </div>
        </section>

        <section class="section">
            <div class="section-header">
                <h2 class="section-title">Growth Metrics</h2>
            </div>
            <div class="nutrition-summary">
                <div class="nutrition-item">
                    <div class="nutrition-value"><?php echo $height_change != 0 ? number_format($height_change, 1) : 'No'; ?> cm</div>
                    <div class="nutrition-label">Height Change</div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?php echo $height_change != 0 ? min(abs($height_change) / 10 * 100, 100) : 0; ?>%;"></div>
                    </div>
                </div>
                <div class="nutrition-item">
                    <div class="nutrition-value"><?php echo $weight_change != 0 ? number_format($weight_change, 1) : 'No'; ?> kg</div>
                    <div class="nutrition-label">Weight Change</div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?php echo $weight_change != 0 ? min(abs($weight_change) / 10 * 100, 100) : 0; ?>%;"></div>
                    </div>
                </div>
                <div class="nutrition-item">
                    <div class="nutrition-value"><?php echo $bmi_change != 0 ? number_format($bmi_change, 1) : 'No'; ?></div>
                    <div class="nutrition-label">BMI Change</div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?php echo $bmi_change != 0 ? min(abs($bmi_change) / 50 * 100, 100) : 0; ?>%;"></div>
                    </div>
                </div>
            </div>
        </section>

        <section class="section" id="add-measurement">
            <div class="section-header">
                <h2 class="section-title">Add Measurement</h2>
                <a href="#" class="btn btn-outline">Edit</a>
            </div>
            <?php if (!empty($measurements)): ?>
            <div class="measurement-chart-container">
                <canvas id="measurementChart"></canvas>
            </div>
            <?php endif; ?>
            <form method="POST" action="">
                <div class="measurement-form-grid">
                    <div class="form-group">
                        <label for="measurement_date">Date</label>
                        <input type="date" id="measurement_date" name="measurement_date" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="height_cm">Height (cm)</label>
                        <input type="number" step="0.1" id="height_cm" name="height_cm" value="<?php echo isset($_POST['height_cm']) ? htmlspecialchars($_POST['height_cm']) : ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="weight_kg">Weight (kg)</label>
                        <input type="number" step="0.1" id="weight_kg" name="weight_kg" value="<?php echo isset($_POST['weight_kg']) ? htmlspecialchars($_POST['weight_kg']) : ''; ?>" required>
                    </div>
                    <div class="form-group full-width">
                        <label for="notes">Notes</label>
                        <textarea id="notes" name="notes" rows="3"><?php echo isset($_POST['notes']) ? htmlspecialchars($_POST['notes']) : ''; ?></textarea>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn add-measurement-btn">Add Measurement</button>
                </div>
            </form>
        </section>

        <section class="section">
            <div class="section-header">
                <h2 class="section-title">Growth History</h2>
                <a href="export_growth_pdf.php" class="btn btn-outline" onclick="return confirm('Do you want to export your growth history as a PDF?');">Export Data</a>
            </div>
            <?php if (empty($measurements)): ?>
                <p>No measurements logged yet.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Height</th>
                                <th>Weight</th>
                                <th>BMI</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($measurements as $m): ?>
                                <tr>
                                    <td><?php echo date('M d, Y', strtotime($m['measurement_date'])); ?></td>
                                    <td><?php echo number_format($m['height_cm'], 1); ?> cm</td>
                                    <td><?php echo number_format($m['weight_kg'], 1); ?> kg</td>
                                    <td><?php echo $m['bmi'] ? number_format($m['bmi'], 1) : '-'; ?></td>
                                    <td><?php echo $m['notes'] ? htmlspecialchars($m['notes']) : '-'; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <?php if (!empty($measurements) || ($profile_height && $profile_weight)): ?>
        <section class="section">
            <div class="section-header">
                <h2 class="section-title">Growth Percentiles</h2>
            </div>
            <div class="growth-chart-container">
                <canvas id="growthChart"></canvas>
            </div>
            <div class="card">
                <div class="card-body">
                    <p>Your growth is being compared to WHO growth standards for children and adults of the same age and gender.</p>
                </div>
            </div>
        </section>
        <?php endif; ?>
    </main>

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

            // Real-time BMI calculation
            document.querySelector('form').addEventListener('input', function() {
                const height = parseFloat(document.getElementById('height_cm').value);
                const weight = parseFloat(document.getElementById('weight_kg').value);
                const submitButton = document.querySelector('button[type="submit"]');
                if (height > 0 && weight > 0) {
                    const heightM = height / 100;
                    const bmi = (weight / (heightM * heightM)).toFixed(1);
                    submitButton.textContent = `Add Measurement (BMI: ${bmi})`;
                } else {
                    submitButton.textContent = 'Add Measurement';
                }
            });

            // Chart.js for Measurement Preview (in Add Measurement card)
            <?php if (!empty($measurements) || ($profile_height && $profile_weight)): ?>
                const ctxMeasurement = document.getElementById('measurementChart')?.getContext('2d');
                if (ctxMeasurement) {
                    new Chart(ctxMeasurement, {
                        type: 'line',
                        data: {
                            labels: <?php echo json_encode($chart_labels); ?>,
                            datasets: [
                                {
                                    label: 'Height (cm)',
                                    data: <?php echo json_encode($chart_height); ?>,
                                    borderColor: '#4CAF50',
                                    backgroundColor: 'rgba(76, 175, 80, 0.1)',
                                    fill: true,
                                    tension: 0.4,
                                    pointRadius: 2
                                },
                                {
                                    label: 'Weight (kg)',
                                    data: <?php echo json_encode($chart_weight); ?>,
                                    borderColor: '#8BC34A',
                                    backgroundColor: 'rgba(139, 195, 74, 0.1)',
                                    fill: true,
                                    tension: 0.4,
                                    pointRadius: 2
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                y: {
                                    beginAtZero: false,
                                    title: { display: false },
                                    ticks: { font: { size: 10 } }
                                },
                                x: {
                                    title: { display: false },
                                    ticks: { font: { size: 10 } }
                                }
                            },
                            plugins: {
                                legend: { 
                                    display: true,
                                    labels: { font: { size: 10 } },
                                    position: 'bottom'
                                }
                            }
                        }
                    });
                }
            <?php endif; ?>

            // Chart.js for Growth Percentiles
            <?php if (!empty($measurements) || ($profile_height && $profile_weight)): ?>
                const ctxGrowth = document.getElementById('growthChart').getContext('2d');
                new Chart(ctxGrowth, {
                    type: 'line',
                    data: {
                        labels: <?php echo json_encode($chart_labels); ?>,
                        datasets: [
                            {
                                label: 'Height (cm)',
                                data: <?php echo json_encode($chart_height); ?>,
                                borderColor: '#4CAF50',
                                backgroundColor: 'rgba(76, 175, 80, 0.1)',
                                fill: true,
                                tension: 0.4
                            },
                            {
                                label: 'Weight (kg)',
                                data: <?php echo json_encode($chart_weight); ?>,
                                borderColor: '#8BC34A',
                                backgroundColor: 'rgba(139, 195, 74, 0.1)',
                                fill: true,
                                tension: 0.4
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        scales: {
                            y: {
                                beginAtZero: false,
                                title: { display: true, text: 'Measurement' }
                            },
                            x: {
                                title: { display: true, text: 'Date' }
                            }
                        },
                        plugins: {
                            legend: { display: true }
                        }
                    }
                });
            <?php endif; ?>
        });
    </script>
</body>
</html>