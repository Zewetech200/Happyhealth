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
                <a class="logo" href="index.php">Happy Healthy</a>
                <div class="nav-links">
                    <a href="about.php">About</a>
                    <a href="auth.php" class="login-btn">Log In</a>
                </div>
            </div>
        </nav>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-content container text-center">
            <h1>About Happy Healthy</h1>
            <p>Learn more about our mission, policies, and ethical commitments</p>
        </div>
    </section>

    <!-- Information Section -->
    <section class="about-info">
        <div class="container">
            <h2 class="text-center">Who We Are</h2>
            <div class="about-content">
                <p>Happy Healthy is a web application dedicated to supporting the health and development of children, pregnant women, and adolescents. Our platform provides tools for nutrition tracking, growth monitoring, and personalized health recommendations.</p>
                <p>Founded in 2025, our mission is to empower families with data-driven insights to foster healthy lifestyles. We combine modern technology with evidence-based health practices to deliver a seamless and supportive user experience.</p>
            </div>
        </div>
    </section>

    <!-- Policies Section -->
    <section class="about-policies">
        <div class="container">
            <h2 class="text-center">Our Policies</h2>
            <div class="about-content">
                <h3>Privacy Policy</h3>
                <p>We are committed to protecting your personal information. All data collected, including health logs, nutrition records, and personal details, is encrypted and stored securely. We do not share your data with third parties without explicit consent, except as required by law.</p>
                <h3>Data Usage</h3>
                <p>Your data is used solely to provide personalized health insights and recommendations. We analyze trends to improve our services but ensure all data is anonymized for any research purposes.</p>
                <h3>User Responsibilities</h3>
                <p>Users are responsible for providing accurate information to ensure the effectiveness of our recommendations. Misuse of the platform, including falsifying data, may lead to account suspension.</p>
            </div>
        </div>
    </section>

    <!-- Ethical Considerations Section -->
    <section class="about-ethics">
        <div class="container">
            <h2 class="text-center">Ethical Considerations</h2>
            <div class="about-content">
                <h3>Data Integrity</h3>
                <p>We ensure that all health recommendations are based on verified scientific research and comply with international health guidelines. Our algorithms are regularly reviewed by health professionals to maintain accuracy.</p>
                <h3>User Autonomy</h3>
                <p>We respect user autonomy by providing options to control data sharing and visibility. Users can delete their data at any time through their profile settings.</p>
                <h3>Inclusivity</h3>
                <p>Happy Healthy is designed to be inclusive, supporting diverse user groups such as children, pregnant women, and adolescents, with tailored recommendations that respect cultural and dietary differences.</p>
            </div>
        </div>
    </section>

    <!-- Login CTA Section -->
    <section class="login-cta">
        <div class="container text-center">
            <div class="content">
                <h2>Join Happy Healthy Today</h2>
                <p>Start tracking your health journey with personalized insights and recommendations.</p>
                <a href="auth.php" class="btn btn-primary">Get Started</a>
            </div>
        </div>
    </section>

<?php include './includes/footer.php'; ?>