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

// Handle Add Patient
if (isset($_POST['add_patient'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $dob = $_POST['date_of_birth'];
    $gender = $_POST['gender'];
    $address = trim($_POST['address']);
    $emergency_contact = trim($_POST['emergency_contact']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    if (empty($name) || empty($email)) {
        $message = 'Please fill in all required fields';
        $messageType = 'error';
    } else {
        try {
            $query = "INSERT INTO patients (name, email, phone, date_of_birth, gender, address, emergency_contact, password) 
                      VALUES (:name, :email, :phone, :dob, :gender, :address, :emergency, :password)";
            $stmt = $conn->prepare($query);
            $stmt->execute([
                ':name' => $name,
                ':email' => $email,
                ':phone' => $phone,
                ':dob' => $dob,
                ':gender' => $gender,
                ':address' => $address,
                ':emergency' => $emergency_contact,
                ':password' => $password
            ]);
            $message = 'Patient added successfully!';
            $messageType = 'success';
        } catch (PDOException $e) {
            $message = 'Error adding patient: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Handle Update Patient
if (isset($_POST['update_patient'])) {
    $id = $_POST['patient_id'];
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $gender = $_POST['gender'];
    $address = trim($_POST['address']);

    try {
        $query = "UPDATE patients SET name = :name, email = :email, phone = :phone, gender = :gender, address = :address WHERE id = :id";
        $stmt = $conn->prepare($query);
        $stmt->execute([
            ':name' => $name,
            ':email' => $email,
            ':phone' => $phone,
            ':gender' => $gender,
            ':address' => $address,
            ':id' => $id
        ]);
        $message = 'Patient updated successfully!';
        $messageType = 'success';
    } catch (PDOException $e) {
        $message = 'Error updating patient: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Handle Delete Patient
if (isset($_GET['delete_patient'])) {
    $id = $_GET['delete_patient'];
    try {
        $query = "DELETE FROM patients WHERE id = :id";
        $stmt = $conn->prepare($query);
        $stmt->execute([':id' => $id]);
        $message = 'Patient deleted successfully!';
        $messageType = 'success';
    } catch (PDOException $e) {
        $message = 'Error deleting patient: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Fetch all patients
$patients = $conn->query("SELECT * FROM patients ORDER BY created_at DESC")->fetchAll();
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
                    <th>Gender</th>
                    <th>Date of Birth</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($patients as $patient): ?>
                    <tr>
                        <td><?php echo $patient['id']; ?></td>
                        <td><?php echo htmlspecialchars($patient['name']); ?></td>
                        <td><?php echo htmlspecialchars($patient['email']); ?></td>
                        <td><?php echo htmlspecialchars($patient['phone'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($patient['gender'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($patient['date_of_birth'] ?? 'N/A'); ?></td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn-sm btn-edit" onclick="editPatient(<?php echo $patient['id']; ?>)">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <a href="?page=patient_management&delete_patient=<?php echo $patient['id']; ?>" class="btn-sm btn-delete" onclick="return confirm('Are you sure?')">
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

<!-- Add/Edit Patient Modal -->
<div id="patient_management-modal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 id="modalTitle">Add New Patient</h2>
            <button class="close-btn" onclick="closeModal('patient_management-modal')">&times;</button>
        </div>
        <form method="POST" action="">
            <input type="hidden" id="patient_id" name="patient_id">
            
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
                <label for="date_of_birth">Date of Birth</label>
                <input type="date" id="date_of_birth" name="date_of_birth" class="form-input">
            </div>

            <div class="form-group">
                <label for="gender">Gender</label>
                <select id="gender" name="gender" class="form-input">
                    <option value="">Select Gender</option>
                    <option value="male">Male</option>
                    <option value="female">Female</option>
                    <option value="other">Other</option>
                </select>
            </div>

            <div class="form-group">
                <label for="address">Address</label>
                <textarea id="address" name="address" class="form-input" rows="3"></textarea>
            </div>

            <div class="form-group">
                <label for="emergency_contact">Emergency Contact</label>
                <input type="tel" id="emergency_contact" name="emergency_contact" class="form-input">
            </div>

            <div class="form-group" id="passwordGroup">
                <label for="password">Password *</label>
                <input type="password" id="password" name="password" class="form-input" required>
            </div>

            <div style="display: flex; gap: 10px;">
                <button type="submit" name="add_patient" id="submitBtn" class="btn btn-primary" style="flex: 1;">Add Patient</button>
                <button type="button" class="btn btn-secondary" onclick="closeModal('patient_management-modal')" style="flex: 1;">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
    function editPatient(id) {
        fetch(`get_patient.php?id=${id}`)
            .then(response => response.json())
            .then(data => {
                document.getElementById('patient_id').value = data.id;
                document.getElementById('name').value = data.name;
                document.getElementById('email').value = data.email;
                document.getElementById('phone').value = data.phone || '';
                document.getElementById('date_of_birth').value = data.date_of_birth || '';
                document.getElementById('gender').value = data.gender || '';
                document.getElementById('address').value = data.address || '';
                document.getElementById('emergency_contact').value = data.emergency_contact || '';
                document.getElementById('passwordGroup').style.display = 'none';
                document.getElementById('modalTitle').textContent = 'Edit Patient';
                document.getElementById('submitBtn').name = 'update_patient';
                document.getElementById('submitBtn').textContent = 'Update Patient';
                openAddModal();
            });
    }
</script>
