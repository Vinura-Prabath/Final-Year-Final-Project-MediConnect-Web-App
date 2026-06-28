<?php
include 'dbConnection.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'] ?? '';

// Redirect if neither patient nor doctor
if ($user_type != 'patient' && $user_type != 'doctor') {
    header("Location: login.php");
    exit();
}

// Fetch appointments based on user type
if ($user_type == 'patient') {
    $sql = "SELECT a.appointment_id, a.doctor_id, a.appointmentDate, a.appointment_time, 
            a.consultation_fee, a.payment_status, a.payment_method, a.symptoms, a.status, 
            a.notes, a.prescription, d.name as doctor_name, d.specialty
            FROM appointments a
            JOIN doctors_tbl d ON a.doctor_id = d.id
            WHERE a.patient_id = ?
            ORDER BY a.appointmentDate DESC";
} else {
    // Doctor view
    $sql = "SELECT a.appointment_id, a.patient_id, a.appointmentDate, a.appointment_time, 
            a.consultation_fee, a.payment_status, a.payment_method, a.symptoms, a.status, 
            a.notes, a.prescription, p.name as patient_name, p.email as patient_email, p.phone as patient_phone
            FROM appointments a
            JOIN patients p ON a.patient_id = p.id
            WHERE a.doctor_id = ?
            ORDER BY a.appointmentDate DESC";
}

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$appointments = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - MediConnect</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .bookings-container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .bookings-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .bookings-header h2 {
            font-size: 28px;
            color: #333;
        }

        .user-type-badge {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
            text-transform: capitalize;
        }

        .bookings-list {
            display: grid;
            gap: 20px;
        }

        .appointment-card {
            background: white;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }

        .appointment-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        .appointment-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
        }

        .appointment-title {
            font-size: 18px;
            font-weight: 600;
            color: #333;
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: capitalize;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-completed {
            background: #d4edda;
            color: #155724;
        }

        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        .payment-status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .payment-status-paid {
            background: #d4edda;
            color: #155724;
        }

        .payment-status-refunded {
            background: #e2e3e5;
            color: #383d41;
        }

        .appointment-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }

        .detail-item {
            display: flex;
            flex-direction: column;
        }

        .detail-label {
            font-size: 12px;
            color: #666;
            text-transform: uppercase;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .detail-value {
            font-size: 14px;
            color: #333;
        }

        .appointment-notes {
            background: #f8f9fa;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 15px;
            border-left: 4px solid #667eea;
        }

        .appointment-notes-label {
            font-size: 12px;
            color: #666;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .appointment-notes-content {
            font-size: 14px;
            color: #333;
            line-height: 1.5;
        }

        .appointment-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 10px 16px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }

        .btn-secondary {
            background: #e0e0e0;
            color: #333;
        }

        .btn-secondary:hover {
            background: #d0d0d0;
        }

        .btn-danger {
            background: #f8d7da;
            color: #721c24;
        }

        .btn-danger:hover {
            background: #f5c6cb;
        }

        .info-message {
            text-align: center;
            padding: 40px 20px;
            color: #666;
            font-size: 16px;
        }

        .info-message a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }

        .info-message a:hover {
            text-decoration: underline;
        }

        /* Modal styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }

        /* Scrollable Edit Appointment form modal */
.modal-content {
    background-color: white;
    margin: 5% auto;
    padding: 30px;
    border-radius: 8px;
    width: 90%;
    max-width: 600px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.3);
    max-height: 80vh; /* limit modal height */
    overflow-y: auto; /* enable scrolling inside */
}

/* Optional: make scrollbar smooth and nice */
.modal-content::-webkit-scrollbar {
    width: 8px;
}

.modal-content::-webkit-scrollbar-thumb {
    background-color: #888;
    border-radius: 4px;
}

.modal-content::-webkit-scrollbar-thumb:hover {
    background-color: #555;
}


        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .modal-header h3 {
            margin: 0;
            font-size: 20px;
            color: #333;
        }

        .close-btn {
            background: none;
            border: none;
            font-size: 28px;
            cursor: pointer;
            color: #666;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #333;
            font-size: 14px;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            font-family: inherit;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .form-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <?php include 'navigation.php'; ?>

    <div class="container bookings-container">
        <div class="bookings-header">
            <h2>My Bookings</h2>
            <span class="user-type-badge"><?php echo ucfirst($user_type); ?></span>
        </div>
        
        <div class="bookings-list">
            <?php if (empty($appointments)): ?>
                <p class="info-message">
                    <?php if ($user_type == 'patient'): ?>
                        You don't have any bookings yet. <a href="find-doctors.php">Find a doctor and book an appointment</a>
                    <?php else: ?>
                        You don't have any appointments yet.
                    <?php endif; ?>
                </p>
            <?php else: ?>
                <?php foreach ($appointments as $appointment): ?>
                    <div class="appointment-card">
                        <div class="appointment-header">
                            <div>
                                <div class="appointment-title">
                                    <?php if ($user_type == 'patient'): ?>
                                        Dr. <?php echo htmlspecialchars($appointment['doctor_name']); ?>
                                    <?php else: ?>
                                        <?php echo htmlspecialchars($appointment['patient_name']); ?>
                                    <?php endif; ?>
                                </div>
                                <?php if ($user_type == 'patient'): ?>
                                    <div class="detail-label" style="margin-top: 5px;">
                                        <?php echo htmlspecialchars($appointment['specialty']); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div style="display: flex; gap: 10px;">
                                <span class="status-badge status-<?php echo $appointment['status']; ?>">
                                    <?php echo ucfirst($appointment['status']); ?>
                                </span>
                                <span class="status-badge payment-status-<?php echo $appointment['payment_status']; ?>">
                                    <?php echo ucfirst($appointment['payment_status']); ?>
                                </span>
                            </div>
                        </div>

                        <div class="appointment-details">
                            <div class="detail-item">
                                <span class="detail-label">Date</span>
                                <span class="detail-value"><?php echo date('M d, Y', strtotime($appointment['appointmentDate'])); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Time</span>
                                <span class="detail-value"><?php echo date('h:i A', strtotime($appointment['appointment_time'])); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Consultation Fee</span>
                                <span class="detail-value">LKR<?php echo number_format($appointment['consultation_fee'], 2); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Payment Method</span>
                                <span class="detail-value"><?php echo ucfirst($appointment['payment_method']); ?></span>
                            </div>
                            <?php if ($user_type == 'patient' && !empty($appointment['patient_phone'])): ?>
                                <div class="detail-item">
                                    <span class="detail-label">Doctor Contact</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($appointment['patient_phone']); ?></span>
                                </div>
                            <?php elseif ($user_type == 'doctor' && !empty($appointment['patient_phone'])): ?>
                                <div class="detail-item">
                                    <span class="detail-label">Patient Contact</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($appointment['patient_phone']); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($appointment['symptoms']) || !empty($appointment['notes']) || !empty($appointment['prescription'])): ?>
                            <div class="appointment-notes">
                                <div class="appointment-notes-label">Additional Information</div>
                                <div class="appointment-notes-content">
                                    <?php if (!empty($appointment['symptoms'])): ?>
                                        <strong>Symptoms:</strong> <?php echo htmlspecialchars($appointment['symptoms']); ?><br>
                                    <?php endif; ?>
                                    <?php if (!empty($appointment['notes'])): ?>
                                        <strong>Notes:</strong> <?php echo htmlspecialchars($appointment['notes']); ?><br>
                                    <?php endif; ?>
                                    <?php if (!empty($appointment['prescription'])): ?>
                                        <strong>Prescription:</strong> <?php echo htmlspecialchars($appointment['prescription']); ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="appointment-actions">
                            <?php if ($user_type == 'patient' && $appointment['payment_status'] == 'pending'): ?>
                                <a href="payment.php?appointment_id=<?php echo $appointment['appointment_id']; ?>" class="btn btn-primary">
                                    Complete Payment
                                </a>
                            <?php endif; ?>

                            <?php if ($user_type == 'doctor'): ?>
                                <button class="btn btn-primary" onclick="openEditModal(<?php echo htmlspecialchars(json_encode($appointment)); ?>)">
                                    Edit Appointment
                                </button>
                            <?php endif; ?>

                            <?php if ($appointment['status'] != 'cancelled'): ?>
                                <button class="btn btn-danger" onclick="cancelAppointment(<?php echo $appointment['appointment_id']; ?>)">
                                    Cancel Appointment
                                </button>

                            <a href="print-booking.php?appointment_id=<?php echo $appointment['appointment_id']; ?>" 
                                class="btn btn-secondary">
                                    Download PDF
                            </a>



                                
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Edit Modal for Doctors -->
    <?php if ($user_type == 'doctor'): ?>
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit Appointment</h3>
                <button class="close-btn" onclick="closeEditModal()">&times;</button>
            </div>
            <form id="editForm" method="POST" action="update-appointment.php">
                <input type="hidden" id="appointmentId" name="appointment_id">
                
                <div class="form-group">
                    <label>Patient Name</label>
                    <input type="text" id="patientName" readonly>
                </div>

                <div class="form-group">
                    <label>Appointment Date</label>
                    <input type="date" id="appointmentDate" name="appointmentDate" required>
                </div>

                <div class="form-group">
                    <label>Appointment Time</label>
                    <input type="time" id="appointmentTime" name="appointment_time" required>
                </div>

                <div class="form-group">
                    <label>Status</label>
                    <select name="status" required>
                        <option value="pending">Pending</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Notes</label>
                    <textarea name="notes" id="notes"></textarea>
                </div>

                <div class="form-group">
                    <label>Prescription</label>
                    <textarea name="prescription" id="prescription"></textarea>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeEditModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <footer class="footer">
        <div class="container">
            <p>&copy; 2025 MediConnect. All rights reserved.</p>
        </div>
    </footer>

    <script>
        function openEditModal(appointment) {
            document.getElementById('appointmentId').value = appointment.appointment_id;
            document.getElementById('patientName').value = appointment.patient_name;
            document.getElementById('appointmentDate').value = appointment.appointmentDate;
            document.getElementById('appointmentTime').value = appointment.appointment_time;
            document.getElementById('notes').value = appointment.notes || '';
            document.getElementById('prescription').value = appointment.prescription || '';
            document.getElementById('editModal').style.display = 'block';
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        function cancelAppointment(appointmentId) {
            if (confirm('Are you sure you want to cancel this appointment?')) {
                window.location.href = 'cancel-appointment.php?appointment_id=' + appointmentId;
            }
        }

        window.onclick = function(event) {
            const modal = document.getElementById('editModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
    </script>
</body>
</html>
