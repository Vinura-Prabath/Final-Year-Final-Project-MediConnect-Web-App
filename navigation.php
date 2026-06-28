<?php
include 'dbConnection.php';

// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']);
$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : '';
$user_type = isset($_SESSION['user_type']) ? $_SESSION['user_type'] : '';
?>

<!-- Removed duplicate HTML structure (<!DOCTYPE>, <html>, <head>, <body>) that was conflicting with pages that include this file -->
<nav class="navbar">
    <div class="nav-container">
        <div class="nav-logo">
            <a href="index.php">🩺 MediConnect</a>
        </div>

        <ul class="nav-menu">
            <li class="nav-item">
                <a href="index.php#home" class="nav-link">Home</a>
            </li>
            <li class="nav-item">
                <a href="index.php#services" class="nav-link">Services</a>
            </li>
            <li class="nav-item">
                <a href="find-doctors.php" class="nav-link">Find Doctors</a>
            </li>
            <li class="nav-item">
                <a href="index.php#about" class="nav-link">About</a>
            </li>
            <li class="nav-item">
                <a href="index.php#contact" class="nav-link">Contact</a>
            </li>

            <?php if ($is_logged_in): ?>
                <li class="nav-item profile-dropdown">
                    <button class="profile-btn">
                        <span class="profile-icon">👤</span>
                        <span class="profile-name"><?php echo htmlspecialchars($user_name); ?></span>
                    </button>
                    <div class="dropdown-menu">
                        <a href="profile.php" class="dropdown-item">My Profile</a>
                        <a href="my-bookings.php" class="dropdown-item">My Bookings</a>
                        <a href="logout.php" class="dropdown-item logout">Log Out</a>
                    </div>
                </li>
            <?php else: ?>
                <li class="nav-item">
                    <a href="login.php" class="nav-link btn-login">Login</a>
                </li>
                <li class="nav-item">
                    <a href="register.php" class="nav-link btn-signup">Sign Up</a>
                </li>
            <?php endif; ?>
        </ul>
    </div>
</nav>
