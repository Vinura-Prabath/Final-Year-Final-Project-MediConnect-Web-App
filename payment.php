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

// Get appointment ID from URL
$appointment_id = isset($_GET['appointment_id']) ? intval($_GET['appointment_id']) : 0;

if ($appointment_id == 0) {
    header('Location: index.php');
    exit();
}

$sql = "SELECT appointment_id, patient_id, doctor_id, consultation_fee, appointmentDate, appointment_time, symptoms, status, payment_status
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

$doctor_sql = "SELECT name FROM doctors_tbl WHERE id = ?";
$doctor_stmt = $conn->prepare($doctor_sql);
$doctor_stmt->bind_param("i", $appointment['doctor_id']);
$doctor_stmt->execute();
$doctor_result = $doctor_stmt->get_result();
$doctor = $doctor_result->fetch_assoc();
$doctor_stmt->close();

$appointment['doctor_name'] = $doctor['name'] ?? 'Unknown Doctor';

$error = '';
$success = '';

// Handle payment submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $payment_method = isset($_POST['payment_method']) ? $_POST['payment_method'] : '';
    $payment_option = isset($_POST['payment_option']) ? $_POST['payment_option'] : '';

    if (empty($payment_method) || empty($payment_option)) {
        $error = 'Please select payment method and option.';
    } else {
        $payment_status = ($payment_option == 'pay_now') ? 'paid' : 'pending';
        
        $update_sql = "UPDATE appointments 
                       SET payment_method = ?, payment_status = ? 
                       WHERE appointment_id = ? AND patient_id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("ssii", $payment_method, $payment_status, $appointment_id, $_SESSION['user_id']);

        if ($update_stmt->execute()) {
            $update_stmt->close();

            if ($payment_option == 'pay_now') {
                header('Location: payment-gateway.php?appointment_id=' . $appointment_id);
            } else {
                header('Location: payment-success.php?appointment_id=' . $appointment_id . '&type=later');
            }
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
    <title>Payment - MediConnect</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navigation.php'; ?>

    <section class="payment-container">
        <div class="container">
            <div class="payment-wrapper">
                <div class="payment-header">
                    <h1>Payment</h1>
                </div>

                <!-- Appointment Summary -->
                <div class="payment-summary">
                    <h3>Appointment Summary</h3>
                    <div class="summary-item">
                        <span>Doctor:</span>
                        <strong><?php echo htmlspecialchars($appointment['doctor_name']); ?></strong>
                    </div>
                    <div class="summary-item">
                        <span>Consultation Fee:</span>
                        <strong>LKR <?php echo htmlspecialchars($appointment['consultation_fee']); ?></strong>
                    </div>
                    <div class="summary-total">
                        <span>Total Amount:</span>
                        <strong>LKR <?php echo htmlspecialchars($appointment['consultation_fee']); ?></strong>
                    </div>
                </div>

                <!-- Payment Form -->
                <form method="POST" class="payment-form">
                    <?php if ($error): ?>
                        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label>Payment Method *</label>
                        <div class="payment-methods">
                            <label class="radio-option">
                                <input type="radio" name="payment_method" value="card" required>
                                <span><i class="fas fa-credit-card"></i> Credit/Debit Card</span>
                            </label>
                            <label class="radio-option">
                                <input type="radio" name="payment_method" value="bank_transfer" required>
                                <span><i class="fas fa-university"></i> Bank Transfer</span>
                            </label>
                            <label class="radio-option">
                                <input type="radio" name="payment_method" value="cash" required>
                                <span><i class="fas fa-money-bill"></i> Cash at Hospital</span>
                            </label>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Payment Option *</label>
                        <div class="payment-options">
                            <label class="option-button">
                                <input type="radio" name="payment_option" value="pay_now" required>
                                <span class="option-content">
                                    <i class="fas fa-bolt"></i>
                                    <strong>Pay Now</strong>
                                    <p>Complete payment immediately</p>
                                </span>
                            </label>
                            <label class="option-button">
                                <input type="radio" name="payment_option" value="pay_later" required>
                                <span class="option-content">
                                    <i class="fas fa-clock"></i>
                                    <strong>Pay Later</strong>
                                    <p>Pay at the hospital</p>
                                </span>
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-full">Proceed to Payment</button>
                </form>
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
