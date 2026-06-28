<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'dbConnection.php';

$is_logged_in = isset($_SESSION['user_id']);
$user_type = isset($_SESSION['user_type']) ? $_SESSION['user_type'] : '';

// Check if user is logged in and is a patient
if (!$is_logged_in || $user_type != 'patient') {
    header('Location: login.php');
    exit();
}

$appointment_id = isset($_GET['appointment_id']) ? intval($_GET['appointment_id']) : 0;

if ($appointment_id == 0) {
    header('Location: index.php');
    exit();
}

$sql = "SELECT appointment_id, patient_id, doctor_id, consultation_fee, appointmentDate, appointment_time, payment_method, payment_status
        FROM appointments 
        WHERE appointment_id = ? AND patient_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $appointment_id, $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header('Location: index.php');
    exit();
}

$appointment = $result->fetch_assoc();
$stmt->close();

// Get doctor name
$doctor_sql = "SELECT name FROM doctors_tbl WHERE id = ?";
$doctor_stmt = $conn->prepare($doctor_sql);
$doctor_stmt->bind_param("i", $appointment['doctor_id']);
$doctor_stmt->execute();
$doctor_result = $doctor_stmt->get_result();
$doctor = $doctor_result->fetch_assoc();
$doctor_stmt->close();

$appointment['doctor_name'] = $doctor['name'] ?? 'Unknown Doctor';

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['process_payment'])) {
    $card_number = isset($_POST['card_number']) ? $_POST['card_number'] : '';
    $card_holder = isset($_POST['card_holder']) ? $_POST['card_holder'] : '';
    $expiry = isset($_POST['expiry']) ? $_POST['expiry'] : '';
    $cvv = isset($_POST['cvv']) ? $_POST['cvv'] : '';

    // Validate card details (basic validation)
    if (empty($card_number) || empty($card_holder) || empty($expiry) || empty($cvv)) {
        $error = 'Please fill in all card details.';
    } else if (strlen($card_number) < 13 || strlen($card_number) > 19) {
        $error = 'Invalid card number.';
    } else if (strlen($cvv) < 3 || strlen($cvv) > 4) {
        $error = 'Invalid CVV.';
    } else {
        $update_sql = "UPDATE appointments SET payment_status = 'paid' WHERE appointment_id = ? AND patient_id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("ii", $appointment_id, $_SESSION['user_id']);
        
        if ($update_stmt->execute()) {
            $update_stmt->close();
            header('Location: payment-success.php?appointment_id=' . $appointment_id . '&type=now');
            exit();
        } else {
            $error = 'Error processing payment. Please try again.';
        }
        $update_stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Gateway - MediConnect</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navigation.php'; ?>

    <section class="payment-gateway-container">
        <div class="container">
            <div class="gateway-wrapper">
                <div class="gateway-header">
                    <h1>Secure Payment Gateway</h1>
                    <p>Enter your card details to complete the payment</p>
                </div>

                <!-- Payment Summary -->
                <div class="gateway-summary">
                    <div class="summary-item">
                        <span>Doctor:</span>
                        <strong><?php echo htmlspecialchars($appointment['doctor_name']); ?></strong>
                    </div>
                    <div class="summary-item">
                        <span>Amount to Pay:</span>
                        <strong>LKR <?php echo htmlspecialchars($appointment['consultation_fee']); ?></strong>
                    </div>
                    <div class="summary-item">
                        <span>Payment Method:</span>
                        <strong><?php echo ucfirst(str_replace('_', ' ', htmlspecialchars($appointment['payment_method']))); ?></strong>
                    </div>
                </div>

                <!-- Card Payment Form -->
                <form method="POST" class="card-form">
                    <?php if (!empty($error)): ?>
                        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="card_holder">Cardholder Name *</label>
                        <input type="text" id="card_holder" name="card_holder" placeholder="John Doe" required>
                    </div>

                    <div class="form-group">
                        <label for="card_number">Card Number *</label>
                        <input type="text" id="card_number" name="card_number" placeholder="1234 5678 9012 3456" maxlength="19" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="expiry">Expiry Date *</label>
                            <input type="text" id="expiry" name="expiry" placeholder="MM/YY" maxlength="5" required>
                        </div>
                        <div class="form-group">
                            <label for="cvv">CVV *</label>
                            <input type="text" id="cvv" name="cvv" placeholder="123" maxlength="4" required>
                        </div>
                    </div>

                    <button type="submit" name="process_payment" class="btn btn-primary btn-full">Pay Now</button>
                </form>

                <p class="security-note"><i class="fas fa-lock"></i> Your payment information is secure and encrypted.</p>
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
