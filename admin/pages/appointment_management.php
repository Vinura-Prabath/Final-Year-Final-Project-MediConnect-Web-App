<?php
$message = '';
$messageType = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $patient_id = $_POST['patient_id'] ?? '';
        $doctor_id = $_POST['doctor_id'] ?? '';
        $appointmentDate = $_POST['appointmentDate'] ?? '';
        $appointment_time = $_POST['appointment_time'] ?? '';
        $consultation_fee = $_POST['consultation_fee'] ?? '';

        if (empty($patient_id) || empty($doctor_id) || empty($appointmentDate) || empty($appointment_time)) {
            $message = 'Please fill in all required fields';
            $messageType = 'error';
        } else {
            try {
                $stmt = $conn->prepare("INSERT INTO appointments (patient_id, doctor_id, appointmentDate, appointment_time, consultation_fee, status) VALUES (?, ?, ?, ?, ?, 'scheduled')");
                $stmt->execute([$patient_id, $doctor_id, $appointmentDate, $appointment_time, $consultation_fee]);
                $message = 'Appointment added successfully';
                $messageType = 'success';
            } catch(PDOException $e) {
                $message = 'Error adding appointment: ' . $e->getMessage();
                $messageType = 'error';
            }
        }
    } elseif ($action === 'update') {
        $id = $_POST['id'] ?? '';
        $patient_id = $_POST['patient_id'] ?? '';
        $doctor_id = $_POST['doctor_id'] ?? '';
        $appointmentDate = $_POST['appointmentDate'] ?? '';
        $appointment_time = $_POST['appointment_time'] ?? '';
        $status = $_POST['status'] ?? '';

        if (empty($id) || empty($patient_id) || empty($doctor_id)) {
            $message = 'Please fill in all required fields';
            $messageType = 'error';
        } else {
            try {
                $stmt = $conn->prepare("UPDATE appointments SET patient_id = ?, doctor_id = ?, appointmentDate = ?, appointment_time = ?, status = ? WHERE appointment_id = ?");
                $stmt->execute([$patient_id, $doctor_id, $appointmentDate, $appointment_time, $status, $id]);
                $message = 'Appointment updated successfully';
                $messageType = 'success';
            } catch(PDOException $e) {
                $message = 'Error updating appointment: ' . $e->getMessage();
                $messageType = 'error';
            }
        }
    } elseif ($action === 'delete') {
        $id = $_POST['id'] ?? '';
        try {
            $stmt = $conn->prepare("DELETE FROM appointments WHERE appointment_id = ?");
            $stmt->execute([$id]);
            $message = 'Appointment deleted successfully';
            $messageType = 'success';
        } catch(PDOException $e) {
            $message = 'Error deleting appointment: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Get all appointments
$appointments = $conn->query("
    SELECT a.*, p.name as patient_name, d.name as doctor_name
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    JOIN doctors_tbl d ON a.doctor_id = d.id
    ORDER BY a.appointmentDate DESC
")->fetchAll();

// Get patients and doctors for dropdowns
$patients = $conn->query("SELECT id, name FROM patients ORDER BY name")->fetchAll();
$doctors = $conn->query("SELECT id, name FROM doctors_tbl ORDER BY name")->fetchAll();
?>

<div class="message <?php echo $messageType; ?>" id="message">
    <?php echo $message; ?>
</div>

<div class="table-container">
    <div class="table-header">
        <h2>Manage Appointments</h2>
        <button class="add-btn" onclick="openModal('addAppointmentModal')">
            <i class="fas fa-plus"></i> Add Appointment
        </button>
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Patient</th>
                <th>Doctor</th>
                <th>Date</th>
                <th>Time</th>
                <th>Status</th>
                <th>Payment</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($appointments as $apt): ?>
            <tr>
                <td>#<?php echo $apt['appointment_id']; ?></td>
                <td><?php echo htmlspecialchars($apt['patient_name']); ?></td>
                <td><?php echo htmlspecialchars($apt['doctor_name']); ?></td>
                <td><?php echo date('M d, Y', strtotime($apt['appointmentDate'])); ?></td>
                <td><?php echo date('h:i A', strtotime($apt['appointment_time'])); ?></td>
                <td><span style="background: #e3f2fd; color: #1976d2; padding: 4px 8px; border-radius: 3px;"><?php echo ucfirst($apt['status']); ?></span></td>
                <td><span style="background: <?php echo $apt['payment_status'] === 'paid' ? '#c8e6c9' : '#fff9c4'; ?>; color: <?php echo $apt['payment_status'] === 'paid' ? '#2e7d32' : '#f57f17'; ?>; padding: 4px 8px; border-radius: 3px;"><?php echo ucfirst($apt['payment_status']); ?></span></td>
                <td>
                    <div class="action-buttons">
                        <button class="edit-btn" onclick="editAppointment(<?php echo $apt['appointment_id']; ?>)">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?php echo $apt['appointment_id']; ?>">
                            <button type="submit" class="delete-btn" onclick="return confirm('Are you sure?')">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Add/Edit Appointment Modal -->
<div id="addAppointmentModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Add Appointment</h2>
            <button class="close-btn" onclick="closeModal('addAppointmentModal')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="id" id="appointmentId">

            <div class="form-group">
                <label>Patient</label>
                <select name="patient_id" id="appointmentPatient" class="form-input" required>
                    <option value="">Select Patient</option>
                    <?php foreach ($patients as $patient): ?>
                    <option value="<?php echo $patient['id']; ?>"><?php echo htmlspecialchars($patient['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Doctor</label>
                <select name="doctor_id" id="appointmentDoctor" class="form-input" required>
                    <option value="">Select Doctor</option>
                    <?php foreach ($doctors as $doctor): ?>
                    <option value="<?php echo $doctor['id']; ?>"><?php echo htmlspecialchars($doctor['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Date</label>
                <input type="date" name="appointmentDate" id="appointmentDate" class="form-input" required>
            </div>

            <div class="form-group">
                <label>Time</label>
                <input type="time" name="appointment_time" id="appointmentTime" class="form-input" required>
            </div>

            <div class="form-group">
                <label>Consultation Fee</label>
                <input type="number" name="consultation_fee" id="appointmentFee" class="form-input" step="0.01">
            </div>

            <div class="form-buttons">
                <button type="button" class="cancel-btn" onclick="closeModal('addAppointmentModal')">Cancel</button>
                <button type="submit" class="submit-btn">Save Appointment</button>
            </div>
        </form>
    </div>
</div>

<script>
function editAppointment(id) {
    fetch(`get_appointment.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            document.getElementById('appointmentId').value = data.appointment_id;
            document.getElementById('appointmentPatient').value = data.patient_id;
            document.getElementById('appointmentDoctor').value = data.doctor_id;
            document.getElementById('appointmentDate').value = data.appointmentDate;
            document.getElementById('appointmentTime').value = data.appointment_time;
            document.getElementById('appointmentFee').value = data.consultation_fee;
            document.querySelector('#addAppointmentModal .modal-header h2').textContent = 'Edit Appointment';
            document.querySelector('#addAppointmentModal input[name="action"]').value = 'update';
            openModal('addAppointmentModal');
        });
}
</script>
