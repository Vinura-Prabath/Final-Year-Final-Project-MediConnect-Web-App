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

// Handle Add Admin
if (isset($_POST['add_admin'])) {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone_number']);
    $department = trim($_POST['department']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    if (empty($username) || empty($email) || empty($password)) {
        $message = 'Please fill in all required fields';
        $messageType = 'error';
    } else {
        try {
            $query = "INSERT INTO admin_tbl (username, email, phone_number, department, password) 
                      VALUES (:username, :email, :phone, :department, :password)";
            $stmt = $conn->prepare($query);
            $stmt->execute([
                ':username' => $username,
                ':email' => $email,
                ':phone' => $phone,
                ':department' => $department,
                ':password' => $password
            ]);
            $message = 'Admin added successfully!';
            $messageType = 'success';
        } catch (PDOException $e) {
            $message = 'Error adding admin: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Handle Update Admin
if (isset($_POST['update_admin'])) {
    $id = $_POST['admin_id'];
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone_number']);
    $department = trim($_POST['department']);

    try {
        $query = "UPDATE admin_tbl SET username = :username, email = :email, phone_number = :phone, department = :department WHERE id = :id";
        $stmt = $conn->prepare($query);
        $stmt->execute([
            ':username' => $username,
            ':email' => $email,
            ':phone' => $phone,
            ':department' => $department,
            ':id' => $id
        ]);
        $message = 'Admin updated successfully!';
        $messageType = 'success';
    } catch (PDOException $e) {
        $message = 'Error updating admin: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Handle Delete Admin
if (isset($_GET['delete_admin'])) {
    $id = $_GET['delete_admin'];
    try {
        $query = "DELETE FROM admin_tbl WHERE id = :id";
        $stmt = $conn->prepare($query);
        $stmt->execute([':id' => $id]);
        $message = 'Admin deleted successfully!';
        $messageType = 'success';
    } catch (PDOException $e) {
        $message = 'Error deleting admin: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Fetch all admins
$admins = $conn->query("SELECT * FROM admin_tbl ORDER BY id DESC")->fetchAll();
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
                    <th>Username</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Department</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($admins as $admin): ?>
                    <tr>
                        <td><?php echo $admin['id']; ?></td>
                        <td><?php echo htmlspecialchars($admin['username']); ?></td>
                        <td><?php echo htmlspecialchars($admin['email']); ?></td>
                        <td><?php echo htmlspecialchars($admin['phone_number'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($admin['department'] ?? 'N/A'); ?></td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn-sm btn-edit" onclick="editAdmin(<?php echo $admin['id']; ?>)">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <a href="?page=manage_admin&delete_admin=<?php echo $admin['id']; ?>" class="btn-sm btn-delete" onclick="return confirm('Are you sure?')">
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

<!-- Add/Edit Admin Modal -->
<div id="manage_admin-modal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 id="modalTitle">Add New Administrator</h2>
            <button class="close-btn" onclick="closeModal('manage_admin-modal')">&times;</button>
        </div>
        <form method="POST" action="">
            <input type="hidden" id="admin_id" name="admin_id">
            
            <div class="form-group">
                <label for="username">Username *</label>
                <input type="text" id="username" name="username" class="form-input" required>
            </div>

            <div class="form-group">
                <label for="email">Email *</label>
                <input type="email" id="email" name="email" class="form-input" required>
            </div>

            <div class="form-group">
                <label for="phone_number">Phone Number</label>
                <input type="tel" id="phone_number" name="phone_number" class="form-input">
            </div>

            <div class="form-group">
                <label for="department">Department</label>
                <select id="department" name="department" class="form-input">
                    <option value="">Select Department</option>
                    <option value="Administration">Administration</option>
                    <option value="IT">IT / Technology</option>
                    <option value="Medical">Medical</option>
                    <option value="Operations">Operations</option>
                    <option value="Customer Support">Customer Support</option>
                </select>
            </div>

            <div class="form-group" id="passwordGroup">
                <label for="password">Password *</label>
                <input type="password" id="password" name="password" class="form-input" required>
            </div>

            <div style="display: flex; gap: 10px;">
                <button type="submit" name="add_admin" id="submitBtn" class="btn btn-primary" style="flex: 1;">Add Admin</button>
                <button type="button" class="btn btn-secondary" onclick="closeModal('manage_admin-modal')" style="flex: 1;">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
    function editAdmin(id) {
        fetch(`get_admin.php?id=${id}`)
            .then(response => response.json())
            .then(data => {
                document.getElementById('admin_id').value = data.id;
                document.getElementById('username').value = data.username;
                document.getElementById('email').value = data.email;
                document.getElementById('phone_number').value = data.phone_number || '';
                document.getElementById('department').value = data.department || '';
                document.getElementById('passwordGroup').style.display = 'none';
                document.getElementById('modalTitle').textContent = 'Edit Administrator';
                document.getElementById('submitBtn').name = 'update_admin';
                document.getElementById('submitBtn').textContent = 'Update Admin';
                openAddModal();
            });
    }
</script>
