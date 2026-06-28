<?php
$message = '';
$messageType = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = $_POST['name'] ?? '';
        $email = $_POST['email'] ?? '';
        $specialty = $_POST['specialty'] ?? '';
        $qualification = $_POST['qualification'] ?? '';
        $consultation_fee = $_POST['consultation_fee'] ?? '';
        $hospital_clinic_name = $_POST['hospital_clinic_name'] ?? '';
        $license = $_POST['medical_license_number'] ?? '';
        $password = $_POST['password'] ?? '';

        if (empty($name) || empty($email) || empty($specialty) || empty($qualification) || empty($consultation_fee) || empty($hospital_clinic_name) || empty($license) || empty($password)) {
            $message = 'Please fill in all required fields';
            $messageType = 'error';
        } else {
            try {
                $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $conn->prepare("INSERT INTO doctors_tbl (name, email, specialty, qualification, consultation_fee, hospital_clinic_name, medical_license_number, password) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$name, $email, $specialty, $qualification, $consultation_fee, $hospital_clinic_name, $license, $hashedPassword]);
                $message = 'Doctor added successfully';
                $messageType = 'success';
            } catch(PDOException $e) {
                $message = 'Error adding doctor: ' . $e->getMessage();
                $messageType = 'error';
            }
        }
    } elseif ($action === 'update') {
        $id = $_POST['id'] ?? '';
        $name = $_POST['name'] ?? '';
        $email = $_POST['email'] ?? '';
        $specialty = $_POST['specialty'] ?? '';
        $qualification = $_POST['qualification'] ?? '';
        $consultation_fee = $_POST['consultation_fee'] ?? '';
        $hospital_clinic_name = $_POST['hospital_clinic_name'] ?? '';
        $license = $_POST['medical_license_number'] ?? '';

        if (empty($id) || empty($name) || empty($email) || empty($specialty) || empty($qualification) || empty($consultation_fee) || empty($hospital_clinic_name) || empty($license)) {
            $message = 'Please fill in all required fields';
            $messageType = 'error';
        } else {
            try {
                $stmt = $conn->prepare("UPDATE doctors_tbl SET name = ?, email = ?, specialty = ?, qualification = ?, consultation_fee = ?, hospital_clinic_name = ?, medical_license_number = ? WHERE id = ?");
                $stmt->execute([$name, $email, $specialty, $qualification, $consultation_fee, $hospital_clinic_name, $license, $id]);
                $message = 'Doctor updated successfully';
                $messageType = 'success';
            } catch(PDOException $e) {
                $message = 'Error updating doctor: ' . $e->getMessage();
                $messageType = 'error';
            }
        }
    } elseif ($action === 'delete') {
        $id = $_POST['id'] ?? '';
        try {
            $stmt = $conn->prepare("DELETE FROM doctors_tbl WHERE id = ?");
            $stmt->execute([$id]);
            $message = 'Doctor deleted successfully';
            $messageType = 'success';
        } catch(PDOException $e) {
            $message = 'Error deleting doctor: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Get all doctors
$doctors = $conn->query("SELECT * FROM doctors_tbl ORDER BY id DESC")->fetchAll();
?>

<div class="message <?php echo $messageType; ?>" id="message">
    <?php echo $message; ?>
</div>

<div class="table-container">
    <div class="table-header">
        <h2>Manage Doctors</h2>
        <button class="add-btn" onclick="openModal('addDoctorModal')">
            <i class="fas fa-plus"></i> Add Doctor
        </button>
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Specialty</th>
                <th>Qualification</th>
                <th>License</th>
                <th>Consultation Fee</th>
                <th>hospital Name</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($doctors as $doctor): ?>
            <tr>
                <td>#<?php echo $doctor['id']; ?></td>
                <td><?php echo htmlspecialchars($doctor['name']); ?></td>
                <td><?php echo htmlspecialchars($doctor['email']); ?></td>
                <td><?php echo htmlspecialchars($doctor['specialty']); ?></td>
                <td><?php echo htmlspecialchars($doctor['qualification']); ?></td>
                <td><?php echo htmlspecialchars($doctor['medical_license_number']); ?></td>
                <td><?php echo htmlspecialchars($doctor['consultation_fee']); ?></td>
                <td><?php echo htmlspecialchars($doctor['hospital_clinic_name']); ?></td>
                <td>
                    <div class="action-buttons">
                        <button class="edit-btn" onclick="editDoctor(<?php echo $doctor['id']; ?>)">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?php echo $doctor['id']; ?>">
                            <button type="submit" class="delete-btn" onclick="return confirm('Are you sure Delete Doctor?')">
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

<!-- Add/Edit Doctor Modal -->
<div id="addDoctorModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Add Doctor</h2>
            <button class="close-btn" onclick="closeModal('addDoctorModal')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="id" id="doctorId">

            <div class="form-group">
                <label>Name</label>
                <input type="text" name="name" id="doctorName" class="form-input" required>
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" id="doctorEmail" class="form-input" required>
            </div>

            <div class="form-group">
                <label>Specialty</label>
                <input type="text" name="specialty" id="doctorSpecialty" class="form-input" required>
            </div>

            <div class="form-group">
                <label>Qualification</label>
                <input type="text" name="qualification" id="doctorQualification" class="form-input" required>
            </div>

             <div class="form-group">
                <label>Consultation Fee</label>
                <input type="text" name="consultation_fee" id="doctorConsultation Fee" class="form-input" required>
            </div>

            <div class="form-group">
                <label>Hospital Name</label>
                <input type="text" name="hospital_clinic_name" id="doctorHospital Name" class="form-input" required>
            </div>

            <div class="form-group">
                <label>Medical License Number</label>
                <input type="text" name="medical_license_number" id="doctorLicense" class="form-input" required>
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" id="doctorPassword" class="form-input">
            </div>

            <div class="form-buttons">
                <button type="button" class="cancel-btn" onclick="closeModal('addDoctorModal')">Cancel</button>
                <button type="submit" class="submit-btn">Save Doctor</button>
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
            document.getElementById('doctorId').value = data.id;
            document.getElementById('doctorName').value = data.name;
            document.getElementById('doctorEmail').value = data.email;
            document.getElementById('doctorSpecialty').value = data.specialty;
            document.getElementById('doctorQualification').value = data.qualification;
            document.getElementById('doctorLicense').value = data.medical_license_number;
            document.getElementById('doctorConsultation Fee').value = data.consultation_fee;
            document.getElementById('doctorHospital Name').value = data.hospital_clinic_name;
            document.querySelector('#addDoctorModal .modal-header h2').textContent = 'Edit Doctor';
            document.querySelector('#addDoctorModal form').action = '';
            document.querySelector('#addDoctorModal input[name="action"]').value = 'update';
            openModal('addDoctorModal');
        });
}
</script>
