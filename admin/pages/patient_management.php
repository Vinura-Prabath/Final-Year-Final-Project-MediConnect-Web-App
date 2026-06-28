<?php
$message = '';
$messageType = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = $_POST['name'] ?? '';
        $email = $_POST['email'] ?? '';
        $address = $_POST['address'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $password = $_POST['password'] ?? '';
        $DOB = $_POST['date_of_birth'] ?? '';
        $gender = $_POST['gender'] ?? '';

        if (empty($name) || empty($email) || empty($address) || empty($phone) || empty($DOB) || empty($gender) || empty($password)) {
            $message = 'Please fill in all required fields';
            $messageType = 'error';
        } else {
            try {
                $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $conn->prepare("INSERT INTO patients (name, email, address, phone, date_of_birth, gender, password) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$name, $email, $address, $phone, $DOB, $gender, $hashedPassword]);
                $message = 'Patient added successfully';
                $messageType = 'success';
            } catch(PDOException $e) {
                $message = 'Error adding patient: ' . $e->getMessage();
                $messageType = 'error';
            }
        }
    } elseif ($action === 'update') {
        $id = $_POST['id'] ?? '';
        $name = $_POST['name'] ?? '';
        $email = $_POST['email'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $address = $_POST['address'] ?? '';
        $DOB = $_POST['date_of_birth'] ?? '';
        $gender = $_POST['gender'] ?? '';

        if (empty($id) || empty($name) || empty($email)) {
            $message = 'Please fill in all required fields';
            $messageType = 'error';
        } else {
            try {
                $stmt = $conn->prepare("UPDATE patients SET name = ?, email = ?, phone = ?, address = ?, date_of_birth = ?, gender = ? WHERE id = ?");
                $stmt->execute([$name, $email, $phone, $address, $DOB, $gender, $id]);
                $message = 'Patient updated successfully';
                $messageType = 'success';
            } catch(PDOException $e) {
                $message = 'Error updating patient: ' . $e->getMessage();
                $messageType = 'error';
            }
        }
    } elseif ($action === 'delete') {
        $id = $_POST['id'] ?? '';
        try {
            $stmt = $conn->prepare("DELETE FROM patients WHERE id = ?");
            $stmt->execute([$id]);
            $message = 'Patient deleted successfully';
            $messageType = 'success';
        } catch(PDOException $e) {
            $message = 'Error deleting patient: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Get all patients
$patients = $conn->query("SELECT * FROM patients ORDER BY id DESC")->fetchAll();
?>

<div class="message <?php echo $messageType; ?>" id="message">
    <?php echo $message; ?>
</div>

<div class="table-container">
    <div class="table-header">
        <h2>Manage Patients</h2>
        <button class="add-btn" onclick="openModal('addPatientModal')">
            <i class="fas fa-plus"></i> Add Patient
        </button>
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Gender</th>
                <th>DOB</th>
                <th>Address</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($patients as $patient): ?>
            <tr>
                <td>#<?php echo $patient['id']; ?></td>
                <td><?php echo htmlspecialchars($patient['name']); ?></td>
                <td><?php echo htmlspecialchars($patient['email']); ?></td>
                <td><?php echo htmlspecialchars($patient['phone'] ?? 'N/A'); ?></td>
                <td><?php echo ucfirst($patient['gender'] ?? 'N/A'); ?></td>
                <td><?php echo !empty($patient['date_of_birth']) ? date('Y-m-d', strtotime($patient['date_of_birth'])) : 'N/A'; ?></td>
                <td><?php echo htmlspecialchars($patient['address'] ?? 'N/A'); ?></td>
                <td><?php echo date('M d, Y', strtotime($patient['created_at'])); ?></td>
                <td>
                    <div class="action-buttons">
                        <button class="edit-btn" onclick="editPatient(<?php echo $patient['id']; ?>)">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?php echo $patient['id']; ?>">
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

<!-- Add/Edit Patient Modal -->
<div id="addPatientModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Add Patient</h2>
            <button class="close-btn" onclick="closeModal('addPatientModal')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="id" id="patientId">

            <div class="form-group">
                <label>Name</label>
                <input type="text" name="name" id="patientName" class="form-input" required>
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" id="patientEmail" class="form-input" required>
            </div>

            <div class="form-group">
                <label>Phone</label>
                <input type="tel" name="phone" id="patientPhone" class="form-input">
            </div>

            <div class="form-group">
                <label>Address</label>
                <textarea name="address" id="patientAddress" class="form-input" rows="2"></textarea>
            </div>

            <div class="form-group">
                <label>Date of Birth</label>
                <input type="date" name="date_of_birth" id="patientDOB" class="form-input">
            </div>

            <div class="form-group">
                <label>Gender</label>
                <select name="gender" id="patientGender" class="form-input">
                    <option value="">Select Gender</option>
                    <option value="male">Male</option>
                    <option value="female">Female</option>
                    <option value="other">Other</option>
                </select>
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" id="patientPassword" class="form-input">
            </div>

            <div class="form-buttons">
                <button type="button" class="cancel-btn" onclick="closeModal('addPatientModal')">Cancel</button>
                <button type="submit" class="submit-btn">Save Patient</button>
            </div>
        </form>
    </div>
</div>

<script>
function editPatient(id) {
    fetch(`get_patient.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            document.getElementById('patientId').value = data.id;
            document.getElementById('patientName').value = data.name;
            document.getElementById('patientEmail').value = data.email;
            document.getElementById('patientPhone').value = data.phone || '';
            document.getElementById('patientAddress').value = data.address || '';
            document.getElementById('patientDOB').value = data.date_of_birth || '';
            document.getElementById('patientGender').value = data.gender || '';
            document.querySelector('#addPatientModal .modal-header h2').textContent = 'Edit Patient';
            document.querySelector('#addPatientModal input[name="action"]').value = 'update';
            openModal('addPatientModal');
        });
}
</script>
