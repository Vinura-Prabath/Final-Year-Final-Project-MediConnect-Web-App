<?php
include 'dbConnection.php';

// Check if user is logged in and is a doctor
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'doctor') {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $appointment_id = intval($_POST['appointment_id']);
    $appointment_date = $_POST['appointmentDate'];
    $appointment_time = $_POST['appointment_time'];
    $status = $_POST['status'];
    $notes = $_POST['notes'];
    $prescription = $_POST['prescription'];
    $doctor_id = $_SESSION['user_id'];

    // Verify the appointment belongs to this doctor
    $verify_sql = "SELECT doctor_id FROM appointments WHERE appointment_id = ?";
    $verify_stmt = $conn->prepare($verify_sql);
    $verify_stmt->bind_param("i", $appointment_id);
    $verify_stmt->execute();
    $verify_result = $verify_stmt->get_result();
    
    if ($verify_result->num_rows == 0) {
        header("Location: my-bookings.php?error=Appointment not found");
        exit();
    }

    $appointment = $verify_result->fetch_assoc();
    if ($appointment['doctor_id'] != $doctor_id) {
        header("Location: my-bookings.php?error=Unauthorized");
        exit();
    }
    $verify_stmt->close();

    // Update appointment
    $update_sql = "UPDATE appointments SET appointmentDate = ?, appointment_time = ?, status = ?, notes = ?, prescription = ? WHERE appointment_id = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("sssssi", $appointment_date, $appointment_time, $status, $notes, $prescription, $appointment_id);
    
    if ($update_stmt->execute()) {
        header("Location: my-bookings.php?success=Appointment updated successfully");
    } else {
        header("Location: my-bookings.php?error=Failed to update appointment");
    }
    $update_stmt->close();
}
?>
