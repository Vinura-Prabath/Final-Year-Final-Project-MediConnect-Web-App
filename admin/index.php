<?php
include 'check-auth.php';

// Get statistics for dashboard
$totalDoctors = $conn->query("SELECT COUNT(*) as count FROM doctors_tbl")->fetch()['count'];
$totalPatients = $conn->query("SELECT COUNT(*) as count FROM patients")->fetch()['count'];
$totalAppointments = $conn->query("SELECT COUNT(*) as count FROM appointments")->fetch()['count'];
$totalAdmins = $conn->query("SELECT COUNT(*) as count FROM admin_tbl")->fetch()['count'];
$pendingPayments = $conn->query("SELECT COUNT(*) as count FROM appointments WHERE payment_status = 'pending'")->fetch()['count'];

$currentPage = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
$adminUsername = $_SESSION['admin_username'] ?? 'Admin';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - MediConnect</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="admin-style.css">
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-hospital"></i> MediConnect</h2>
            </div>

            <nav class="sidebar-nav">
                <a href="?page=dashboard" class="nav-item <?php echo $currentPage === 'dashboard' ? 'active' : ''; ?>">
                    <i class="fas fa-chart-line"></i> Dashboard
                </a>
                <a href="?page=doctor" class="nav-item <?php echo $currentPage === 'doctor' ? 'active' : ''; ?>">
                    <i class="fas fa-user-md"></i> Manage Doctors
                </a>
                <a href="?page=patient" class="nav-item <?php echo $currentPage === 'patient' ? 'active' : ''; ?>">
                    <i class="fas fa-users"></i> Manage Patients
                </a>
                <a href="?page=appointment" class="nav-item <?php echo $currentPage === 'appointment' ? 'active' : ''; ?>">
                    <i class="fas fa-calendar"></i> Manage Appointments
                </a>
                <a href="?page=admin" class="nav-item <?php echo $currentPage === 'admin' ? 'active' : ''; ?>">
                    <i class="fas fa-user-shield"></i> Administrator
                </a>
                <a href="?page=analytics" class="nav-item <?php echo $currentPage === 'analytics' ? 'active' : ''; ?>">
                    <i class="fas fa-chart-bar"></i> Analytics
                </a>
            </nav>

            <div class="sidebar-footer">
                <a href="logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Top Bar -->
            <div class="top-bar">
                <div class="top-bar-left">
                    <h1>Admin Dashboard</h1>
                </div>
                <div class="top-bar-right">
                    <span class="admin-name">Welcome, <?php echo htmlspecialchars($adminUsername); ?></span>
                </div>
            </div>

            <!-- Content Area -->
            <div class="content">
                <?php
                switch($currentPage) {
                    case 'dashboard':
                        include 'pages/dashboard.php';
                        break;
                    case 'doctor':
                        include 'pages/doctor_management.php';
                        break;
                    case 'patient':
                        include 'pages/patient_management.php';
                        break;
                    case 'appointment':
                        include 'pages/appointment_management.php';
                        break;
                    case 'admin':
                        include 'pages/manage_admin.php';
                        break;
                    case 'analytics':
                        include 'pages/analytics.php';
                        break;
                    default:
                        include 'pages/dashboard.php';
                }
                ?>
            </div>
        </main>
    </div>

    <script src="admin-script.js"></script>
</body>
</html>
