<?php
// Start session and include database connection
session_start();
include './includes/db_connect.php';

// Redirect to dashboard if user is logged in
if (isset($_SESSION['user_id'])) {
    header('Location: pages/dashboard.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Happy Healthy</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="./assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body class="bg-light">
    <!-- Navigation -->
    <header>
        <nav class="navbar">
            <div class="nav-content container">
                <a class="logo" href="#">Happy Healthy</a>
                <div class="nav-links">
                    <a href="#features">Features</a>
                    <a href="about.php">About</a>
                    <a href="auth.php" class="login-btn">Log In</a>
                </div>
            </div>
        </nav>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-content container text-center">
            <h1>Health Track for Nutrition, Growth, and Development</h1>
            <p>Smart nutrition and development tracking for children, pregnant women, and adolescents</p>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features" id="features">
        <div class="container">
            <h2 class="text-center">Key Features</h2>
            <div class="features-grid">
                <div class="feature-card">
                    <h3>Growth Tracking</h3>
                    <p>Monitor height, weight, and developmental milestones</p>
                </div>
                <div class="feature-card">
                    <h3>Nutrition Analysis</h3>
                    <p>Track meals and get personalized recommendations</p>
                </div>
                <div class="feature-card">
                    <h3>recommendations</h3>
                    <p>Smart predictions and health recommendations</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Login CTA Section -->
    <section class="login-cta">
        <div class="container text-center">
            <div class="content">
                <h2>Already Have an Account?</h2>
                <p>Access your personalized dashboard to continue tracking your health journey</p>
                <a href="auth.php" class="btn btn-primary">Login Now</a>
            </div>
        </div>
    </section>

    <footer class="bg-light text-center py-3 mt-4">
        <p class="mb-0">© 2025 Happy Healthy. All rights reserved.</p>
    </footer>

    <script>
        // Check authentication status
        document.addEventListener('DOMContentLoaded', function() {
            const token = localStorage.getItem('token');
            if (token) {
                window.location.href = 'pages/dashboard.php';
            }
        });
    </script>
</body>
</html>