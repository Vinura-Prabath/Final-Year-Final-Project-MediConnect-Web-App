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

// Get doctor ID from URL
$doctor_id = isset($_GET['doctor_id']) ? intval($_GET['doctor_id']) : 0;

if ($doctor_id == 0) {
    header('Location: index.php');
    exit();
}

$sql = "SELECT id, name, specialty, hospital_clinic_name, consultation_fee FROM doctors_tbl WHERE id = ? AND is_active = 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header('Location: index.php');
    exit();
}

$doctor = $result->fetch_assoc();
$stmt->close();

// Handle appointment confirmation
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['confirm_appointment'])) {
    $appointment_date = isset($_POST['appointment_date']) ? $_POST['appointment_date'] : '';
    $appointment_time = isset($_POST['appointment_time']) ? $_POST['appointment_time'] : '';
    $symptoms = isset($_POST['symptoms']) ? $_POST['symptoms'] : '';

    // Validate inputs
    if (empty($appointment_date) || empty($appointment_time) || empty($symptoms)) {
        $error = 'Please fill in all required fields.';
    } else {
        $sql = "INSERT INTO appointments (patient_id, doctor_id, appointmentDate, appointment_time, symptoms, status, payment_status, consultation_fee) 
                VALUES (?, ?, ?, ?, ?, 'scheduled', 'pending', ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iisssd", $_SESSION['user_id'], $doctor_id, $appointment_date, $appointment_time, $symptoms, $doctor['consultation_fee']);
        
        if ($stmt->execute()) {
            $appointment_id = $stmt->insert_id;
            $stmt->close();
            
            // Redirect to payment page
            header('Location: payment.php?appointment_id=' . $appointment_id);
            exit();
        } else {
            $error = 'Error booking appointment. Please try again.';
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Appointment - MediConnect</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navigation.php'; ?>

    <section class="appointment-container">
        <div class="container">
            <div class="appointment-wrapper">
                <div class="appointment-header">
                    <a href="find-doctors.php" class="back-link"><i class="fas fa-arrow-left"></i> Back</a>
                    <h1>Book Appointment</h1>
                </div>

                <!-- Doctor Summary -->
                <div class="doctor-summary">
                    <div class="summary-header">
                        <div class="doctor-avatar"><i class="fas fa-user-md"></i></div>
                        <div class="summary-info">
                            <h3><?php echo htmlspecialchars($doctor['name']); ?></h3>
                            <p><?php echo htmlspecialchars($doctor['specialty']); ?></p>
                            <p class="hospital">Hospital: <?php echo htmlspecialchars($doctor['hospital_clinic_name']); ?></p>
                            <p class="fee">Consultation Fee: LKR <?php echo htmlspecialchars($doctor['consultation_fee']); ?></p>
                        </div>
                    </div>
                </div>

                <!-- Appointment Form -->
                <form method="POST" class="appointment-form">
                    <?php if ($error): ?>
                        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="appointment_date">Appointment Date </label>
                        <input type="date" id="appointment_date" name="appointment_date" required min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                    </div>

                    <div class="form-group">
                        <label for="appointment_time">Appointment Time </label>
                        <input type="time" id="appointment_time" name="appointment_time" required>
                    </div>

                    <!-- Removed hospital_id dropdown since it's no longer in the appointments table -->

                    <div class="form-group">
                        <label for="symptoms">Describe Your Symptoms </label>
                        <textarea id="symptoms" name="symptoms" rows="5" placeholder="Please describe your symptoms in detail..." required></textarea>
                    </div>

                    <button type="submit" name="confirm_appointment" class="btn btn-primary btn-full">Confirm Appointment</button>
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
