<?php
include 'dbConnection.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (isset($_GET['appointment_id'])) {
    $appointment_id = intval($_GET['appointment_id']);
    $user_id = $_SESSION['user_id'];
    $user_type = $_SESSION['user_type'];

    // Verify the appointment belongs to this user
    if ($user_type == 'patient') {
        $verify_sql = "SELECT patient_id FROM appointments WHERE appointment_id = ?";
    } else {
        $verify_sql = "SELECT doctor_id FROM appointments WHERE appointment_id = ?";
    }

    $verify_stmt = $conn->prepare($verify_sql);
    $verify_stmt->bind_param("i", $appointment_id);
    $verify_stmt->execute();
    $verify_result = $verify_stmt->get_result();
    
    if ($verify_result->num_rows == 0) {
        header("Location: my-bookings.php?error=Appointment not found");
        exit();
    }

    $appointment = $verify_result->fetch_assoc();
    $owner_id = $user_type == 'patient' ? $appointment['patient_id'] : $appointment['doctor_id'];
    
    if ($owner_id != $user_id) {
        header("Location: my-bookings.php?error=Unauthorized");
        exit();
    }
    $verify_stmt->close();

    // Cancel appointment
    $cancel_sql = "UPDATE appointments SET status = 'cancelled' WHERE appointment_id = ?";
    $cancel_stmt = $conn->prepare($cancel_sql);
    $cancel_stmt->bind_param("i", $appointment_id);
    
    if ($cancel_stmt->execute()) {
        header("Location: my-bookings.php?success=Appointment cancelled successfully");
    } else {
        header("Location: my-bookings.php?error=Failed to cancel appointment");
    }
    $cancel_stmt->close();
}
?>
