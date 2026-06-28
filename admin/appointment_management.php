<?php
// Database connection
$host = 'localhost';
$db_name = 'doctor_channeling_system';
$db_username = 'root';
$db_password = '';

try {
    $conn = new PDO(
        "mysql:host=" . $host . ";dbname=" . $db_name . ";charset=utf8mb4",
        $db_username,
        $db_password
    );
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $exception) {
    die('Connection error: ' . $exception->getMessage());
}

$message = '';
$messageType = '';

// Handle Add Appointment
if (isset($_POST['add_appointment'])) {
    $patient_id = $_POST['patient_id'];
    $doctor_id = $_POST['doctor_id'];
    $appointment_date = $_POST['appointmentDate'];
    $appointment_time = $_POST['appointment_time'];
    $symptoms = trim($_POST['symptoms']);
    $consultation_fee = $_POST['consultation_fee'];
    $payment_status = $_POST['payment_status'];
    $payment_method = $_POST['payment_method'];

    if (empty($patient_id) || empty($doctor_id) || empty($appointment_date)) {
        $message = 'Please fill in all required fields';
        $messageType = 'error';
    } else {
        try {
            $query = "INSERT INTO appointments (patient_id, doctor_id, appointmentDate, appointment_time, symptoms, consultation_fee, payment_status, payment_method, status) 
                      VALUES (:patient_id, :doctor_id, :date, :time, :symptoms, :fee, :payment_status, :payment_method, 'scheduled')";
            $stmt = $conn->prepare($query);
            $stmt->execute([
                ':patient_id' => $patient_id,
                ':doctor_id' => $doctor_id,
                ':date' => $appointment_date,
                ':time' => $appointment_time,
                ':symptoms' => $symptoms,
                ':fee' => $consultation_fee,
                ':payment_status' => $payment_status,
                ':payment_method' => $payment_method
            ]);
            $message = 'Appointment added successfully!';
            $messageType = 'success';
        } catch (PDOException $e) {
            $message = 'Error adding appointment: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Handle Update Appointment
if (isset($_POST['update_appointment'])) {
    $appointment_id = $_POST['appointment_id'];
    $payment_status = $_POST['payment_status'];
    $payment_method = $_POST['payment_method'];
    $status = $_POST['status'];

    try {
        $query = "UPDATE appointments SET payment_status = :payment_status, payment_method = :payment_method, status = :status WHERE appointment_id = :id";
        $stmt = $conn->prepare($query);
        $stmt->execute([
            ':payment_status' => $payment_status,
            ':payment_method' => $payment_method,
            ':status' => $status,
            ':id' => $appointment_id
        ]);
        $message = 'Appointment updated successfully!';
        $messageType = 'success';
    } catch (PDOException $e) {
        $message = 'Error updating appointment: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Handle Delete Appointment
if (isset($_GET['delete_appointment'])) {
    $id = $_GET['delete_appointment'];
    try {
        $query = "DELETE FROM appointments WHERE appointment_id = :id";
        $stmt = $conn->prepare($query);
        $stmt->execute([':id' => $id]);
        $message = 'Appointment deleted successfully!';
        $messageType = 'success';
    } catch (PDOException $e) {
        $message = 'Error deleting appointment: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Fetch all appointments with patient and doctor info
$appointments = $conn->query("
    SELECT a.*, p.name as patient_name, d.name as doctor_name 
    FROM appointments a 
    JOIN patients p ON a.patient_id = p.id 
    JOIN doctors_tbl d ON a.doctor_id = d.id 
    ORDER BY a.appointmentDate DESC
")->fetchAll();

$patients = $conn->query("SELECT id, name FROM patients ORDER BY name")->fetchAll();
$doctors = $conn->query("SELECT id, name FROM doctors_tbl ORDER BY name")->fetchAll();
?>

<div class="content-area">
    <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType; ?>">
            <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
            <span><?php echo htmlspecialchars($message); ?></span>
        </div>
    <?php endif; ?>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Patient</th>
                    <th>Doctor</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Payment Status</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($appointments as $appointment): ?>
                    <tr>
                        <td><?php echo $appointment['appointment_id']; ?></td>
                        <td><?php echo htmlspecialchars($appointment['patient_name']); ?></td>
                        <td><?php echo htmlspecialchars($appointment['doctor_name']); ?></td>
                        <td><?php echo htmlspecialchars($appointment['appointmentDate']); ?></td>
                        <td><?php echo htmlspecialchars($appointment['appointment_time']); ?></td>
                        <td>
                            <span style="padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600;
                                background: <?php echo $appointment['payment_status'] === 'paid' ? '#d1fae5' : '#fee2e2'; ?>;
                                color: <?php echo $appointment['payment_status'] === 'paid' ? '#065f46' : '#991b1b'; ?>;">
                                <?php echo ucfirst($appointment['payment_status']); ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($appointment['status']); ?></td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn-sm btn-edit" onclick="editAppointment(<?php echo $appointment['appointment_id']; ?>)">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <a href="?page=appointment_management&delete_appointment=<?php echo $appointment['appointment_id']; ?>" class="btn-sm btn-delete" onclick="return confirm('Are you sure?')">
                                    <i class="fas fa-trash"></i> Delete
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add/Edit Appointment Modal -->
<div id="appointment_management-modal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 id="modalTitle">Add New Appointment</h2>
            <button class="close-btn" onclick="closeModal('appointment_management-modal')">&times;</button>
        </div>
        <form method="POST" action="">
            <input type="hidden" id="appointment_id" name="appointment_id">
            
            <div class="form-group">
                <label for="patient_id">Patient *</label>
                <select id="patient_id" name="patient_id" class="form-input" required>
                    <option value="">Select Patient</option>
                    <?php foreach ($patients as $patient): ?>
                        <option value="<?php echo $patient['id']; ?>"><?php echo htmlspecialchars($patient['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="doctor_id">Doctor *</label>
                <select id="doctor_id" name="doctor_id" class="form-input" required>
                    <option value="">Select Doctor</option>
                    <?php foreach ($doctors as $doctor): ?>
                        <option value="<?php echo $doctor['id']; ?>"><?php echo htmlspecialchars($doctor['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="appointmentDate">Appointment Date *</label>
                <input type="date" id="appointmentDate" name="appointmentDate" class="form-input" required>
            </div>

            <div class="form-group">
                <label for="appointment_time">Appointment Time *</label>
                <input type="time" id="appointment_time" name="appointment_time" class="form-input" required>
            </div>

            <div class="form-group">
                <label for="symptoms">Symptoms</label>
                <textarea id="symptoms" name="symptoms" class="form-input" rows="3"></textarea>
            </div>

            <div class="form-group">
                <label for="consultation_fee">Consultation Fee</label>
                <input type="number" id="consultation_fee" name="consultation_fee" class="form-input" step="0.01">
            </div>

            <div class="form-group">
                <label for="payment_status">Payment Status</label>
                <select id="payment_status" name="payment_status" class="form-input">
                    <option value="pending">Pending</option>
                    <option value="paid">Paid</option>
                    <option value="refunded">Refunded</option>
                </select>
            </div>

            <div class="form-group">
                <label for="payment_method">Payment Method</label>
                <select id="payment_method" name="payment_method" class="form-input">
                    <option value="cash">Cash</option>
                    <option value="card">Card</option>
                    <option value="bank_transfer">Bank Transfer</option>
                    <option value="insurance">Insurance</option>
                </select>
            </div>

            <div class="form-group" id="statusGroup" style="display: none;">
                <label for="status">Status</label>
                <select id="status" name="status" class="form-input">
                    <option value="scheduled">Scheduled</option>
                    <option value="completed">Completed</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>

            <div style="display: flex; gap: 10px;">
                <button type="submit" name="add_appointment" id="submitBtn" class="btn btn-primary" style="flex: 1;">Add Appointment</button>
                <button type="button" class="btn btn-secondary" onclick="closeModal('appointment_management-modal')" style="flex: 1;">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
    function editAppointment(id) {
        fetch(`get_appointment.php?id=${id}`)
            .then(response => response.json())
            .then(data => {
                document.getElementById('appointment_id').value = data.appointment_id;
                document.getElementById('patient_id').value = data.patient_id;
                document.getElementById('doctor_id').value = data.doctor_id;
                document.getElementById('appointmentDate').value = data.appointmentDate;
                document.getElementById('appointment_time').value = data.appointment_time;
                document.getElementById('symptoms').value = data.symptoms || '';
                document.getElementById('consultation_fee').value = data.consultation_fee;
                document.getElementById('payment_status').value = data.payment_status;
                document.getElementById('payment_method').value = data.payment_method;
                document.getElementById('status').value = data.status;
                document.getElementById('patient_id').disabled = true;
                document.getElementById('doctor_id').disabled = true;
                document.getElementById('appointmentDate').disabled = true;
                document.getElementById('appointment_time').disabled = true;
                document.getElementById('statusGroup').style.display = 'block';
                document.getElementById('modalTitle').textContent = 'Edit Appointment';
                document.getElementById('submitBtn').name = 'update_appointment';
                document.getElementById('submitBtn').textContent = 'Update Appointment';
                openAddModal();
            });
    }
</script>
