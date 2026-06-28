<?php
include 'dbConnection.php';

$appointment_id = isset($_GET['appointment_id']) ? intval($_GET['appointment_id']) : 0;
$type = isset($_GET['type']) ? $_GET['type'] : 'now';

if ($appointment_id == 0) {
    header('Location: index.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Successful - MediConnect</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navigation.php'; ?>

    <section class="success-container">
        <div class="container">
            <div class="success-wrapper">
                <div class="success-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h1>Appointment Confirmed!</h1>
                
                <?php if ($type == 'now'): ?>
                    <p class="success-message">Your payment has been processed successfully.</p>
                <?php else: ?>
                    <p class="success-message">Your appointment has been booked. You can pay at the hospital.</p>
                <?php endif; ?>

                <div class="success-details">
                    <p><strong>Appointment ID:</strong> #<?php echo htmlspecialchars($appointment_id); ?></p>
                    <p>A confirmation email has been sent to your registered email address.</p>
                </div>

                <div class="success-actions">
                    <a href="my-bookings.php" class="btn btn-primary">View My Bookings</a>
                    <a href="index.php" class="btn btn-secondary">Back to Home</a>
                </div>
            </div>
        </div>
    </section>

    <footer class="footer">
        <div class="container">
            <p>&copy; 2025 MediConnect. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>
