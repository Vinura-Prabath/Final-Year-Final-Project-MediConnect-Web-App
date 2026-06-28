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

// Handle Add Doctor
if (isset($_POST['add_doctor'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $specialty = trim($_POST['specialty']);
    $medical_license = trim($_POST['medical_license_number']);
    $qualification = trim($_POST['qualification']);
    $consultation_fee  = trim($_POST['consultation_fee']);
    $hospital_clinic_name = trim($_POST['hospital_clinic_name']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    if (empty($name) || empty($email) || empty($specialty) || empty($medical_license || empty($qualification) || empty($consultation_fee) || empty($hospital_clinic_name))) {
        $message = 'Please fill in all required fields';
        $messageType = 'error';
    } else {
        try {
            $query = "INSERT INTO doctors_tbl (name, email, phone, specialty, medical_license_number, qualification, consultation_fee, hospital_clinic_name, password) 
                      VALUES (:name, :email, :phone, :specialty, :license, :qualification, :consultation_fee, :hospital_clinic_name, :password)";
            $stmt = $conn->prepare($query);
            $stmt->execute([
                ':name' => $name,
                ':email' => $email,
                ':phone' => $phone,
                ':specialty' => $specialty,
                ':license' => $medical_license,
                ':qualification' => $qualification,
                ':consultation_fee' => $consultation_fee,
                ':hospital_clinic_name' => $hospital_clinic_name,
                ':password' => $password
            ]);
            $message = 'Doctor added successfully!';
            $messageType = 'success';
        } catch (PDOException $e) {
            $message = 'Error adding doctor: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Handle Update Doctor
if (isset($_POST['update_doctor'])) {
    $id = $_POST['doctor_id'];
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $specialty = trim($_POST['specialty']);
    $qualification = trim($_POST['qualification']);
    $consultation_fee = trim($_POST['consultation_fee']);
    $hospital_clinic_name = trim($_POST['hospital_clinic_name']);

    try {
        $query = "UPDATE doctors_tbl SET name = :name, email = :email, phone = :phone, specialty = :specialty, qualification = :qualification, consultation_fee = :consultation_fee, hospital_clinic_name = :hospital_clinic_name WHERE id = :id";
        $stmt = $conn->prepare($query);
        $stmt->execute([
            ':name' => $name,
            ':email' => $email,
            ':phone' => $phone,
            ':specialty' => $specialty,
            ':qualification' => $qualification,
            ':consultation_fee' => $consultation_fee,
            ':hospital_clinic_name' => $hospital_clinic_name,
            ':id' => $id
        ]);
        $message = 'Doctor updated successfully!';
        $messageType = 'success';
    } catch (PDOException $e) {
        $message = 'Error updating doctor: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Handle Delete Doctor
if (isset($_GET['delete_doctor'])) {
    $id = $_GET['delete_doctor'];
    try {
        $query = "DELETE FROM doctors_tbl WHERE id = :id";
        $stmt = $conn->prepare($query);
        $stmt->execute([':id' => $id]);
        $message = 'Doctor deleted successfully!';
        $messageType = 'success';
    } catch (PDOException $e) {
        $message = 'Error deleting doctor: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Fetch all doctors
$doctors = $conn->query("SELECT * FROM doctors_tbl ORDER BY created_at DESC")->fetchAll();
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
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Specialty</th>
                    <th>qualification</th>
                    <th>Consultation Fee</th>
                    <th>Hospital Name</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($doctors as $doctor): ?>
                    <tr>
                        <td><?php echo $doctor['id']; ?></td>
                        <td><?php echo htmlspecialchars($doctor['name']); ?></td>
                        <td><?php echo htmlspecialchars($doctor['email']); ?></td>
                        <td><?php echo htmlspecialchars($doctor['phone'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($doctor['specialty']); ?></td>
                        <td><?php echo htmlspecialchars($doctor['qualification']); ?></td>
                        <td>$<?php echo number_format($doctor['consultation_fee'], 2); ?></td>
                        <td><?php echo htmlspecialchars($doctor['hospital_clinic_name']); ?></td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn-sm btn-edit" onclick="editDoctor(<?php echo $doctor['id']; ?>)">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <a href="?page=doctor_management&delete_doctor=<?php echo $doctor['id']; ?>" class="btn-sm btn-delete" onclick="return confirm('Are you sure Delete Doctor?')">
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

<!-- Add/Edit Doctor Modal -->
<div id="doctor_management-modal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 id="modalTitle">Add New Doctor</h2>
            <button class="close-btn" onclick="closeModal('doctor_management-modal')">&times;</button>
        </div>
        <form method="POST" action="">
            <input type="hidden" id="doctor_id" name="doctor_id">
            
            <div class="form-group">
                <label for="name">Full Name *</label>
                <input type="text" id="name" name="name" class="form-input" required>
            </div>

            <div class="form-group">
                <label for="email">Email *</label>
                <input type="email" id="email" name="email" class="form-input" required>
            </div>

            <div class="form-group">
                <label for="phone">Phone</label>
                <input type="tel" id="phone" name="phone" class="form-input">
            </div>

            <div class="form-group">
                <label for="specialty">Specialty *</label>
                <input type="text" id="specialty" name="specialty" class="form-input" required>
            </div>

            <div class="form-group">
                <label for="medical_license_number">Medical License Number *</label>
                <input type="text" id="medical_license_number" name="medical_license_number" class="form-input" required>
            </div>

            <div class="form-group">
                <label for="qualification">Qualification</label>
                <input type="text" id="qualification" name="qualification" class="form-input">
            </div>

            <div class="form-group">
                <label for="hospital_clinic_name">Hospital/Clinic Name</label>
                <input type="text" id="hospital_clinic_name" name="hospital_clinic_name" class="form-input">
            </div>

            <div class="form-group">
                <label for="consultation_fee">Consultation Fee</label>
                <input type="number" id="consultation_fee" name="consultation_fee" class="form-input" step="0.01">
            </div>

            <div class="form-group" id="passwordGroup">
                <label for="password">Password *</label>
                <input type="password" id="password" name="password" class="form-input" required>
            </div>

            <div style="display: flex; gap: 10px;">
                <button type="submit" name="add_doctor" id="submitBtn" class="btn btn-primary" style="flex: 1;">Add Doctor</button>
                <button type="button" class="btn btn-secondary" onclick="closeModal('doctor_management-modal')" style="flex: 1;">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
    function editDoctor(id) {
        // Fetch doctor data and populate form
        fetch(`get_doctor.php?id=${id}`)
            .then(response => response.json())
            .then(data => {
                document.getElementById('doctor_id').value = data.id;
                document.getElementById('name').value = data.name;
                document.getElementById('email').value = data.email;
                document.getElementById('phone').value = data.phone || '';
                document.getElementById('specialty').value = data.specialty;
                document.getElementById('medical_license_number').value = data.medical_license_number;
                document.getElementById('qualification').value = data.qualification || '';
                document.getElementById('consultation_fee').value = data.consultation_fee;
                document.getElementById('hospital_clinic_name').value = data.hospital_clinic_name || '';
                document.getElementById('passwordGroup').style.display = 'none';
                document.getElementById('modalTitle').textContent = 'Edit Doctor';
                document.getElementById('submitBtn').name = 'update_doctor';
                document.getElementById('submitBtn').textContent = 'Update Doctor';
                openAddModal();
            });
    }
</script>
