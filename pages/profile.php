<?php
ob_start();
session_start();

require_once __DIR__ . '/../includes/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$error = '';

// Fetch user data including profile_complete status
$stmt = $pdo->prepare('SELECT full_name, email, user_type, date_of_birth, gender, height, weight, diet_type, allergies, food_preferences, activity_level, medical_conditions, medications, profile_photo, profile_complete FROM users WHERE id = ?');
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Check if profile is complete
$profileComplete = $user['profile_complete'] ?? 0;

// Handle profile photo upload
$uploadError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_photo']) && $_FILES['profile_photo']['size'] > 0) {
    $targetDir = __DIR__ . '/../uploads/';
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }
    $imageFileName = uniqid('profile_') . '_' . basename($_FILES['profile_photo']['name']);
    $targetFile = $targetDir . $imageFileName;
    $imageFileType = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));
    $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'];

    if (!in_array($imageFileType, $allowedTypes)) {
        $uploadError = 'Sorry, only JPG, JPEG, PNG, and GIF files are allowed.';
    } elseif ($_FILES['profile_photo']['size'] > 5000000) {
        $uploadError = 'Sorry, your file is too large (max 5MB).';
    } else {
        if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $targetFile)) {
            $stmt = $pdo->prepare('UPDATE users SET profile_photo = ? WHERE id = ?');
            $stmt->execute([$imageFileName, $user_id]);

            // Store success message and trigger popup
            $_SESSION['success'] = 'Successful';
            ob_end_clean();
            header('Location: ' . $_SERVER['PHP_SELF'] . '?popup=1');
            exit();
        } else {
            $uploadError = 'Sorry, there was an error uploading your file.';
        }
    }
}

// Handle regular form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (!isset($_FILES['profile_photo']) || $_FILES['profile_photo']['size'] == 0)) {
    $full_name = filter_input(INPUT_POST, 'full_name', FILTER_SANITIZE_STRING);
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $date_of_birth = $_POST['date_of_birth'] ?: null;
    $gender = $_POST['gender'] ?: null;
    $height = filter_input(INPUT_POST, 'height', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION) ?: null;
    $weight = filter_input(INPUT_POST, 'weight', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION) ?: null;
    $diet_type = $_POST['diet_type'] ?: null;
    $allergies = !empty($_POST['allergies']) ? implode(',', $_POST['allergies']) : null;
    $food_preferences = filter_input(INPUT_POST, 'food_preferences', FILTER_SANITIZE_STRING) ?: null;
    $activity_level = $_POST['activity_level'] ?: null;
    $medical_conditions = filter_input(INPUT_POST, 'medical_conditions', FILTER_SANITIZE_STRING) ?: null;
    $medications = filter_input(INPUT_POST, 'medications', FILTER_SANITIZE_STRING) ?: null;

    if (empty($full_name) || empty($email)) {
        $error = 'Please fill in all required fields (full name, email).';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ?');
        $stmt->execute([$email, $user_id]);
        if ($stmt->fetch()) {
            $error = 'Email is already in use by another account.';
        } else {
            $query = 'UPDATE users SET full_name = ?, email = ?, date_of_birth = ?, gender = ?, height = ?, weight = ?, diet_type = ?, allergies = ?, food_preferences = ?, activity_level = ?, medical_conditions = ?, medications = ? WHERE id = ?';
            $params = [$full_name, $email, $date_of_birth, $gender, $height, $weight, $diet_type, $allergies, $food_preferences, $activity_level, $medical_conditions, $medications, $user_id];

            try {
                $stmt = $pdo->prepare($query);
                $stmt->execute($params);

                // Mark profile as complete
                $stmt = $pdo->prepare('UPDATE users SET profile_complete = 1 WHERE id = ?');
                $stmt->execute([$user_id]);

                // Update session name
                $_SESSION['full_name'] = $full_name;

                // Store success message and trigger popup
                $_SESSION['success'] = 'Successful';
                ob_end_clean();
                header('Location: ' . $_SERVER['PHP_SELF'] . '?popup=1');
                exit();
            } catch (PDOException $e) {
                $error = 'An error occurred. Please try again.';
                error_log('Profile Update Error: ' . $e->getMessage());
            }
        }
    }
}

ob_end_flush();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NutriGrow - Profile Setup</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Complete Your Profile</h1>
            <p>Help us personalize your nutrition and growth recommendations</p>
        </div>
        
        <?php if ($error): ?>
            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($uploadError): ?>
            <div class="error-message"><?php echo htmlspecialchars($uploadError); ?></div>
        <?php endif; ?>
        
        <div class="progress-bar">
            <div>
                <div class="progress-step active">1</div>
                <div class="step-label">BASIC INFO</div>
            </div>
            <div class="progress-line"></div>
            <div>
                <div class="progress-step">2</div>
                <div class="step-label">MEASUREMENTS</div>
            </div>
            <div class="progress-line"></div>
            <div>
                <div class="progress-step">3</div>
                <div class="step-label">DIET PREFERENCES</div>
            </div>
            <div class="progress-line"></div>
            <div>
                <div class="progress-step">4</div>
                <div class="step-label">HEALTH INFO</div>
            </div>
        </div>

        <div class="profile-card">
            <form method="POST" action="" id="profileForm" enctype="multipart/form-data">
                <!-- Step 1: Basic Info -->
                <div class="step active" id="step-1">
                    <h2>Basic Info</h2>
                    <div class="profile-avatar">
                        <?php 
                        $profilePhoto = !empty($user['profile_photo']) ? '../uploads/' . htmlspecialchars($user['profile_photo']) : '';
                        if ($profilePhoto && file_exists(__DIR__ . '/../uploads/' . $user['profile_photo'])) {
                            echo '<img src="' . $profilePhoto . '" alt="Profile Photo" class="avatar-image">';
                        } else {
                            $initials = '';
                            if (!empty($user['full_name'])) {
                                $nameParts = explode(' ', $user['full_name']);
                                $initials = strtoupper(substr($nameParts[0], 0, 1));
                                if (count($nameParts) > 1) {
                                    $initials .= strtoupper(substr(end($nameParts), 0, 1));
                                }
                            }
                            echo $initials ?: 'U';
                        }
                        ?>
                    </div>
                    <div class="form-group">
                        <label for="profile_photo">Upload Photo</label>
                        <input type="file" name="profile_photo" id="profile_photo" class="form-control file-input" accept="image/*">
                        <label for="profile_photo" class="file-input-label">Choose File</label>
                    </div>
                    <div class="form-group">
                        <label for="full_name">Full Name</label>
                        <input type="text" id="full_name" name="full_name" class="form-control" 
                               value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" class="form-control" 
                               value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required>
                    </div>
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="date_of_birth">Date of Birth</label>
                                <input type="date" id="date_of_birth" name="date_of_birth" class="form-control" 
                                       value="<?php echo $user['date_of_birth'] ? htmlspecialchars($user['date_of_birth']) : ''; ?>">
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="gender">Gender</label>
                                <select id="gender" name="gender" class="form-control">
                                    <option value="">Select</option>
                                    <option value="male" <?php echo $user['gender'] === 'male' ? 'selected' : ''; ?>>Male</option>
                                    <option value="female" <?php echo $user['gender'] === 'female' ? 'selected' : ''; ?>>Female</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Step 2: Measurements -->
                <div class="step" id="step-2">
                    <h2>Body Measurements</h2>
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="height">Height (cm)</label>
                                <input type="number" id="height" name="height" class="form-control" 
                                       value="<?php echo $user['height'] ? htmlspecialchars($user['height']) : ''; ?>" step="0.1">
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="weight">Weight (kg)</label>
                                <input type="number" id="weight" name="weight" class="form-control" 
                                       value="<?php echo $user['weight'] ? htmlspecialchars($user['weight']) : ''; ?>" step="0.1">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Step 3: Diet Preferences -->
                <div class="step" id="step-3">
                    <h2>Dietary Preferences</h2>
                    <div class="form-group">
                        <label for="diet_type">Diet Type</label>
                        <select id="diet_type" name="diet_type" class="form-control">
                            <option value="">Select diet type</option>
                            <option value="vegetarian" <?php echo $user['diet_type'] === 'vegetarian' ? 'selected' : ''; ?>>Vegetarian</option>
                            <option value="vegan" <?php echo $user['diet_type'] === 'vegan' ? 'selected' : ''; ?>>Vegan</option>
                            <option value="keto" <?php echo $user['diet_type'] === 'keto' ? 'selected' : ''; ?>>Keto</option>
                            <option value="paleo" <?php echo $user['diet_type'] === 'paleo' ? 'selected' : ''; ?>>Paleo</option>
                            <option value="omnivore" <?php echo $user['diet_type'] === 'omnivore' ? 'selected' : ''; ?>>Omnivore</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Food Allergies (select all that apply)</label>
                        <?php $user_allergies = $user['allergies'] ? explode(',', $user['allergies']) : []; ?>
                        <div>
                            <input type="checkbox" name="allergies[]" value="dairy" <?php echo in_array('dairy', $user_allergies) ? 'checked' : ''; ?>> Dairy<br>
                            <input type="checkbox" name="allergies[]" value="nuts" <?php echo in_array('nuts', $user_allergies) ? 'checked' : ''; ?>> Nuts<br>
                            <input type="checkbox" name="allergies[]" value="gluten" <?php echo in_array('gluten', $user_allergies) ? 'checked' : ''; ?>> Gluten<br>
                            <input type="checkbox" name="allergies[]" value="eggs" <?php echo in_array('eggs', $user_allergies) ? 'checked' : ''; ?>> Eggs<br>
                            <input type="checkbox" name="allergies[]" value="seafood" <?php echo in_array('seafood', $user_allergies) ? 'checked' : ''; ?>> Seafood<br>
                            <input type="checkbox" name="allergies[]" value="soy" <?php echo in_array('soy', $user_allergies) ? 'checked' : ''; ?>> Soy<br>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="food_preferences">Food Preferences</label>
                        <textarea id="food_preferences" name="food_preferences" class="form-control" placeholder="Any specific food preferences or dislikes?"><?php echo htmlspecialchars($user['food_preferences'] ?? ''); ?></textarea>
                    </div>
                </div>

                <!-- Step 4: Health Info -->
                <div class="step" id="step-4">
                    <h2>Health Information</h2>
                    <div class="form-group">
                        <label for="activity_level">Activity Level</label>
                        <select id="activity_level" name="activity_level" class="form-control">
                            <option value="">Select activity level</option>
                            <option value="sedentary" <?php echo $user['activity_level'] === 'sedentary' ? 'selected' : ''; ?>>Sedentary (little or no exercise)</option>
                            <option value="light" <?php echo $user['activity_level'] === 'light' ? 'selected' : ''; ?>>Light (light exercise/sports 1-3 days/week)</option>
                            <option value="moderate" <?php echo $user['activity_level'] === 'moderate' ? 'selected' : ''; ?>>Moderate (moderate exercise/sports 3-5 days/week)</option>
                            <option value="active" <?php echo $user['activity_level'] === 'active' ? 'selected' : ''; ?>>Active (hard exercise/sports 6-7 days/week)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="medical_conditions">Any existing medical conditions?</label>
                        <textarea id="medical_conditions" name="medical_conditions" class="form-control" placeholder="e.g., diabetes, hypertension, etc."><?php echo htmlspecialchars($user['medical_conditions'] ?? ''); ?></textarea>
                    </div>
                    <div class="form-group">
                        <label for="medications">Medications</label>
                        <textarea id="medications" name="medications" class="form-control" placeholder="List any medications you're currently taking"><?php echo htmlspecialchars($user['medications'] ?? ''); ?></textarea>
                    </div>
                </div>

                <div class="navigation">
                    <button type="button" class="btn btn-previous" id="prevBtn" disabled>Previous</button>
                    <button type="button" class="btn btn-next" id="nextBtn">Next</button>
                    <button type="submit" class="btn btn-submit" id="submitBtn" style="display: none;">Complete Profile</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Show popup if success is set
        <?php if (isset($_GET['popup']) && $_SESSION['success']): ?>
            alert('<?php echo $_SESSION['success']; ?>');
            <?php unset($_SESSION['success']); ?>
            window.location.href = 'dashboard.php';
        <?php endif; ?>

        // Prevent dashboard access if profile is incomplete
        document.addEventListener('DOMContentLoaded', function() {
            const goToDashboardBtn = document.getElementById('goToDashboardBtn');
            const profileComplete = <?php echo $profileComplete ? 'true' : 'false'; ?>;

            if (goToDashboardBtn && !profileComplete) {
                goToDashboardBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    alert('Please complete your profile before proceeding to the dashboard.');
                });
            }
        });
    </script>
    <script src="../assets/js/main.js"></script>
</body>
</html>