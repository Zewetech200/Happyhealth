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
$edit_meal = null;
$is_editing = false;

// Handle AJAX request for deleting a meal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_meal' && isset($_POST['meal_id'])) {
    try {
        $meal_id = (int)$_POST['meal_id'];
        $stmt = $pdo->prepare('DELETE FROM nutrition_logs WHERE id = ? AND user_id = ?');
        $stmt->execute([$meal_id, $user_id]);
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        error_log('Meal delete error: ' . $e->getMessage());
        echo json_encode(['success' => false, 'error' => 'Database error']);
    }
    exit;
}

// Check if we're editing a meal
if (isset($_GET['edit'])) {
    $meal_id = filter_input(INPUT_GET, 'edit', FILTER_SANITIZE_NUMBER_INT);
    $stmt = $pdo->prepare('SELECT * FROM nutrition_logs WHERE id = ? AND user_id = ?');
    $stmt->execute([$meal_id, $user_id]);
    $edit_meal = $stmt->fetch();
    if ($edit_meal) {
        $is_editing = true;
    } else {
        $error = 'Meal not found or you do not have permission to edit this meal.';
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['action'])) {
    $meal_id = $_POST['meal_id'] ?? 0; // For editing
    $meal_type = $_POST['meal_type'] ?? '';
    $food_name = filter_input(INPUT_POST, 'food_name', FILTER_SANITIZE_STRING);
    $calories = filter_input(INPUT_POST, 'calories', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION) ?? 0;
    $protein = filter_input(INPUT_POST, 'protein', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION) ?: null;
    $carbs = filter_input(INPUT_POST, 'carbs', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION) ?: null;
    $fats = filter_input(INPUT_POST, 'fats', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION) ?: null;
    $quantity_grams = filter_input(INPUT_POST, 'quantity_grams', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION) ?: null;
    $log_date = $_POST['log_date'] ?: date('Y-m-d');
    $notes = filter_input(INPUT_POST, 'notes', FILTER_SANITIZE_STRING) ?: null;

    // Validate required fields
    if (empty($meal_type) || empty($food_name) || empty($calories)) {
        $error = 'Meal type, food name, and calories are required.';
    } elseif (!in_array($meal_type, ['breakfast', 'lunch', 'dinner', 'snack'])) {
        $error = 'Invalid meal type.';
    } elseif ($quantity_grams && $quantity_grams < 0) {
        $error = 'Quantity cannot be negative.';
    } else {
        if ($meal_id && $is_editing) {
            // Update existing meal
            $stmt = $pdo->prepare(
                'UPDATE nutrition_logs 
                 SET food_name = ?, meal_type = ?, calories = ?, protein = ?, carbs = ?, fats = ?, quantity_grams = ?, log_date = ?, notes = ? 
                 WHERE id = ? AND user_id = ?'
            );
            try {
                $stmt->execute([
                    $food_name,
                    $meal_type,
                    $calories,
                    $protein,
                    $carbs,
                    $fats,
                    $quantity_grams,
                    $log_date,
                    $notes,
                    $meal_id,
                    $user_id
                ]);
                $_SESSION['success'] = 'Meal updated successfully!';
                header('Location: /happyhealth/pages/nutrition.php');
                exit();
            } catch (PDOException $e) {
                $error = 'An error occurred while updating. Please try again.';
            }
        } else {
            // Insert new meal
            $stmt = $pdo->prepare(
                'INSERT INTO nutrition_logs (user_id, food_name, meal_type, calories, protein, carbs, fats, quantity_grams, log_date, notes) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            try {
                $stmt->execute([
                    $user_id,
                    $food_name,
                    $meal_type,
                    $calories,
                    $protein,
                    $carbs,
                    $fats,
                    $quantity_grams,
                    $log_date,
                    $notes
                ]);
                $success = 'Meal logged successfully!';
                // Reset form values after success
                $food_name = $calories = $protein = $carbs = $fats = $quantity_grams = $notes = '';
            } catch (PDOException $e) {
                $error = 'An error occurred while adding. Please try again.';
            }
        }
    }
}

// Fetch today's meals and calculate totals
$stmt = $pdo->prepare('SELECT SUM(calories) as total_calories, SUM(protein) as total_protein, SUM(carbs) as total_carbs, SUM(fats) as total_fats FROM nutrition_logs WHERE user_id = ? AND DATE(log_date) = CURDATE()');
$stmt->execute([$user_id]);
$totals = $stmt->fetch();
$total_calories = $totals['total_calories'] ?? 0;
$total_protein = $totals['total_protein'] ?? 0;
$total_carbs = $totals['total_carbs'] ?? 0;
$total_fats = $totals['total_fats'] ?? 0;

// Fetch today's meals for display
$stmt = $pdo->prepare('SELECT id, food_name, meal_type, calories, protein, carbs, fats, quantity_grams, notes FROM nutrition_logs WHERE user_id = ? AND DATE(log_date) = CURDATE()');
$stmt->execute([$user_id]);
$meals = $stmt->fetchAll();

// Fetch user data for display
$stmt = $pdo->prepare('SELECT full_name, weight, height, profile_complete, gender, user_type, profile_photo FROM users WHERE id = ?');
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Use full_name from session or database, fall back to 'John Doe' if not set
$userName = $user['full_name'] ?? $_SESSION['full_name'] ?? 'John Doe';
$userInitials = implode('', array_map(function($name) { return $name[0]; }, explode(' ', $userName)));
$userType = $user['user_type'] ?? 'child';
$userTypeDisplay = ucfirst($userType);
$profilePhoto = $user['profile_photo'] ?? null;

// Set current date
$currentDate = date('l, F j, Y');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nutrition Tracking - Happy Health</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="/happyhealth/assets/css/style1.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
    <style>
        .dropdown {
            position: relative;
            display: inline-block;
        }
        .dropdown-menu {
            display: none;
            position: absolute;
            right: 0;
            background-color: #fff;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            border-radius: 4px;
            z-index: 1000;
            min-width: 100px;
        }
        .dropdown-menu a, .dropdown-menu button {
            display: block;
            padding: 8px 12px;
            text-decoration: none;
            color: #333;
            font-size: 14px;
            border: none;
            background: none;
            width: 100%;
            text-align: left;
            cursor: pointer;
        }
        .dropdown-menu a:hover, .dropdown-menu button:hover {
            background-color: #f0f0f0;
        }
        .dropdown-menu.show {
            display: block;
        }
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
            <a href="nutrition.php" class="menu-item active">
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
            <div class="date-display"><?php echo htmlspecialchars($currentDate); ?></div>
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
        
        <div class="section">
            <div class="section-header">
                <h3 class="section-title"><?php echo $is_editing ? 'Edit Meal' : 'Add New Meal'; ?></h3>
            </div>
            <form method="POST" action="" class="nutrition-form-grid">
                <input type="hidden" name="meal_id" value="<?php echo $is_editing ? htmlspecialchars($edit_meal['id']) : ''; ?>">
                <div class="form-group">
                    <label for="meal_type">Meal Type</label>
                    <select name="meal_type" id="meal_type" required>
                        <option value="">Select Meal Type</option>
                        <option value="breakfast" <?php echo ($is_editing && $edit_meal['meal_type'] == 'breakfast') || (isset($_POST['meal_type']) && $_POST['meal_type'] == 'breakfast') ? 'selected' : ''; ?>>Breakfast</option>
                        <option value="lunch" <?php echo ($is_editing && $edit_meal['meal_type'] == 'lunch') || (isset($_POST['meal_type']) && $_POST['meal_type'] == 'lunch') ? 'selected' : ''; ?>>Lunch</option>
                        <option value="dinner" <?php echo ($is_editing && $edit_meal['meal_type'] == 'dinner') || (isset($_POST['meal_type']) && $_POST['meal_type'] == 'dinner') ? 'selected' : ''; ?>>Dinner</option>
                        <option value="snack" <?php echo ($is_editing && $edit_meal['meal_type'] == 'snack') || (isset($_POST['meal_type']) && $_POST['meal_type'] == 'snack') ? 'selected' : ''; ?>>Snack</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="food_name">Food Name</label>
                    <input type="text" name="food_name" id="food_name" value="<?php echo $is_editing ? htmlspecialchars($edit_meal['food_name']) : (isset($_POST['food_name']) ? htmlspecialchars($_POST['food_name']) : ''); ?>" placeholder="e.g., Oatmeal with fruits" required>
                </div>
                <div class="form-group">
                    <label for="calories">Calories (kcal)</label>
                    <input type="number" name="calories" id="calories" value="<?php echo $is_editing ? htmlspecialchars($edit_meal['calories']) : (isset($_POST['calories']) ? htmlspecialchars($_POST['calories']) : ''); ?>" placeholder="e.g., 450" required step="0.1">
                </div>
                <div class="form-group">
                    <label for="protein">Protein (g)</label>
                    <input type="number" name="protein" id="protein" value="<?php echo $is_editing ? htmlspecialchars($edit_meal['protein']) : (isset($_POST['protein']) ? htmlspecialchars($_POST['protein']) : ''); ?>" placeholder="e.g., 15" step="0.1">
                </div>
                <div class="form-group">
                    <label for="carbs">Carbs (g)</label>
                    <input type="number" name="carbs" id="carbs" value="<?php echo $is_editing ? htmlspecialchars($edit_meal['carbs']) : (isset($_POST['carbs']) ? htmlspecialchars($_POST['carbs']) : ''); ?>" placeholder="e.g., 60" step="0.1">
                </div>
                <div class="form-group">
                    <label for="fats">Fats (g)</label>
                    <input type="number" name="fats" id="fats" value="<?php echo $is_editing ? htmlspecialchars($edit_meal['fats']) : (isset($_POST['fats']) ? htmlspecialchars($_POST['fats']) : ''); ?>" placeholder="e.g., 10" step="0.1">
                </div>
                <div class="form-group">
                    <label for="quantity_grams">Quantity (grams)</label>
                    <input type="number" name="quantity_grams" id="quantity_grams" value="<?php echo $is_editing ? htmlspecialchars($edit_meal['quantity_grams']) : (isset($_POST['quantity_grams']) ? htmlspecialchars($_POST['quantity_grams']) : ''); ?>" placeholder="e.g., 200" step="0.1">
                </div>
                <div class="form-group full-width">
                    <label for="notes">Notes</label>
                    <textarea name="notes" id="notes" rows="3" placeholder="e.g., Added berries and almonds"><?php echo $is_editing ? htmlspecialchars($edit_meal['notes'] ?? '') : (isset($_POST['notes']) ? htmlspecialchars($_POST['notes']) : ''); ?></textarea>
                </div>
                <div class="form-group full-width">
                    <label for="log_date">Date</label>
                    <input type="date" name="log_date" id="log_date" value="<?php echo $is_editing ? htmlspecialchars($edit_meal['log_date']) : (isset($_POST['log_date']) ? htmlspecialchars($_POST['log_date']) : date('Y-m-d')); ?>" required>
                </div>
                <div class="form-actions">
                    <button type="submit" class="add-food-btn"><?php echo $is_editing ? 'Update Meal' : 'Save Meal'; ?></button>
                    <button type="button" class="cancel-measurement-btn" onclick="window.location.href='/happyhealth/pages/nutrition.php'">Cancel</button>
                </div>
            </form>
        </div>

        <div class="section">
            <div class="section-header">
                <h3 class="section-title">Today's Nutrition Summary</h3>
            </div>
            <div class="nutrition-summary">
                <div class="nutrition-item">
                    <div class="nutrition-value"><?php echo number_format($total_calories, 1); ?></div>
                    <div class="nutrition-label">Calories</div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?php echo min(100, ($total_calories / 2000) * 100); ?>%"></div>
                    </div>
                    <div class="nutrition-goal">0 / 2000 kcal</div>
                </div>
                <div class="nutrition-item">
                    <div class="nutrition-value"><?php echo number_format($total_protein, 1); ?></div>
                    <div class="nutrition-label">Protein</div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?php echo min(100, ($total_protein / 50) * 100); ?>%"></div>
                    </div>
                    <div class="nutrition-goal">0 / 50g</div>
                </div>
                <div class="nutrition-item">
                    <div class="nutrition-value"><?php echo number_format($total_carbs, 1); ?></div>
                    <div class="nutrition-label">Carbs</div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?php echo min(100, ($total_carbs / 300) * 100); ?>%"></div>
                    </div>
                    <div class="nutrition-goal">0 / 300g</div>
                </div>
                <div class="nutrition-item">
                    <div class="nutrition-value"><?php echo number_format($total_fats, 1); ?></div>
                    <div class="nutrition-label">Fats</div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?php echo min(100, ($total_fats / 65) * 100); ?>%"></div>
                    </div>
                    <div class="nutrition-goal">0 / 65g</div>
                </div>
            </div>
        </div>

        <?php if (!empty($meals)): ?>
        <div class="section">
            <div class="section-header">
                <h3 class="section-title">Today's Meals</h3>
            </div>
            <div class="meal-list">
                <?php foreach ($meals as $meal): ?>
                <div class="meal-card" data-meal-id="<?php echo $meal['id']; ?>">
                    <div class="meal-time"><?php echo ucfirst(htmlspecialchars($meal['meal_type'])); ?></div>
                    <div class="meal-details">
                        <div class="meal-name"><?php echo htmlspecialchars($meal['food_name']); ?></div>
                        <div class="meal-nutrition">
                            <?php
                            $stats = sprintf('%d kcal', $meal['calories']);
                            if (!is_null($meal['protein'])) $stats .= sprintf(' | %dg protein', $meal['protein']);
                            if (!is_null($meal['carbs'])) $stats .= sprintf(' | %dg carbs', $meal['carbs']);
                            if (!is_null($meal['fats'])) $stats .= sprintf(' | %dg fat', $meal['fats']);
                            if (!is_null($meal['quantity_grams'])) $stats .= sprintf(' | %dg', $meal['quantity_grams']);
                            if (!empty($meal['notes'])) $stats .= sprintf(' | Notes: %s', htmlspecialchars($meal['notes']));
                            echo $stats;
                            ?>
                        </div>
                    </div>
                    <div class="dropdown">
                        <i class="fas fa-ellipsis-v dropdown-toggle" style="cursor: pointer;"></i>
                        <div class="dropdown-menu">
                            <a href="?edit=<?php echo $meal['id']; ?>">Edit</a>
                            <button class="delete-meal" data-action="delete_meal">Delete</button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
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

            // Dropdown menu toggle
            document.querySelectorAll('.dropdown-toggle').forEach(function(toggle) {
                toggle.addEventListener('click', function(e) {
                    e.preventDefault();
                    const dropdownMenu = this.nextElementSibling;
                    const isVisible = dropdownMenu.classList.contains('show');
                    
                    // Close all dropdowns
                    document.querySelectorAll('.dropdown-menu').forEach(function(menu) {
                        menu.classList.remove('show');
                    });
                    
                    // Toggle current dropdown
                    if (!isVisible) {
                        dropdownMenu.classList.add('show');
                    }
                });
            });

            // Close dropdown when clicking outside
            document.addEventListener('click', function(e) {
                if (!e.target.closest('.dropdown')) {
                    document.querySelectorAll('.dropdown-menu').forEach(function(menu) {
                        menu.classList.remove('show');
                    });
                }
            });

            // Handle delete meal
            document.querySelectorAll('.delete-meal').forEach(function(button) {
                button.addEventListener('click', function(e) {
                    e.preventDefault();
                    const mealCard = this.closest('.meal-card');
                    const mealId = mealCard.dataset.mealId;

                    if (confirm('Are you sure you want to delete this meal?')) {
                        $.ajax({
                            url: window.location.href,
                            method: 'POST',
                            data: { action: 'delete_meal', meal_id: mealId },
                            dataType: 'json',
                            success: function(response) {
                                if (response.success) {
                                    mealCard.remove();
                                    // Show empty state if no meals remain
                                    if (document.querySelectorAll('.meal-list .meal-card').length === 0) {
                                        document.querySelector('.meal-list').closest('.section').style.display = 'none';
                                    }
                                } else {
                                    alert(response.error || 'Failed to delete meal. Please try again.');
                                }
                            },
                            error: function(xhr) {
                                alert('Network error: ' + xhr.statusText);
                            }
                        });
                    }
                });
            });
        });
    </script>
</body>
</html>