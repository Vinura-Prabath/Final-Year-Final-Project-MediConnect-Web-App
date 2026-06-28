<?php
$message = '';
$messageType = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $username = $_POST['username'] ?? '';
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($email) || empty($password)) {
            $message = 'Please fill in all required fields';
            $messageType = 'error';
        } else {
            try {
                $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $conn->prepare("INSERT INTO admin_tbl (username, email, password) VALUES (?, ?, ?)");
                $stmt->execute([$username, $email, $hashedPassword]);
                $message = 'Admin added successfully';
                $messageType = 'success';
            } catch(PDOException $e) {
                $message = 'Error adding admin: ' . $e->getMessage();
                $messageType = 'error';
            }
        }
    } elseif ($action === 'update') {
        $id = $_POST['id'] ?? '';
        $username = $_POST['username'] ?? '';
        $email = $_POST['email'] ?? '';

        if (empty($id) || empty($username) || empty($email)) {
            $message = 'Please fill in all required fields';
            $messageType = 'error';
        } else {
            try {
                $stmt = $conn->prepare("UPDATE admin_tbl SET username = ?, email = ? WHERE id = ?");
                $stmt->execute([$username, $email, $id]);
                $message = 'Admin updated successfully';
                $messageType = 'success';
            } catch(PDOException $e) {
                $message = 'Error updating admin: ' . $e->getMessage();
                $messageType = 'error';
            }
        }
    } elseif ($action === 'delete') {
        $id = $_POST['id'] ?? '';
        try {
            $stmt = $conn->prepare("DELETE FROM admin_tbl WHERE id = ?");
            $stmt->execute([$id]);
            $message = 'Admin deleted successfully';
            $messageType = 'success';
        } catch(PDOException $e) {
            $message = 'Error deleting admin: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Get all admins
$admins = $conn->query("SELECT id, username, email FROM admin_tbl ORDER BY id DESC")->fetchAll();
?>

<div class="message <?php echo $messageType; ?>" id="message">
    <?php echo $message; ?>
</div>

<div class="table-container">
    <div class="table-header">
        <h2>Manage Administrators</h2>
        <button class="add-btn" onclick="openModal('addAdminModal')">
            <i class="fas fa-plus"></i> Add Admin
        </button>
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Username</th>
                <th>Email</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($admins as $admin): ?>
            <tr>
                <td>#<?php echo $admin['id']; ?></td>
                <td><?php echo htmlspecialchars($admin['username']); ?></td>
                <td><?php echo htmlspecialchars($admin['email']); ?></td>
                <td>
                    <div class="action-buttons">
                        <button class="edit-btn" onclick="editAdmin(<?php echo $admin['id']; ?>)">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?php echo $admin['id']; ?>">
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

<!-- Add/Edit Admin Modal -->
<div id="addAdminModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Add Administrator</h2>
            <button class="close-btn" onclick="closeModal('addAdminModal')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="id" id="adminId">

            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" id="adminUsername" class="form-input" required>
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" id="adminEmail" class="form-input" required>
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" id="adminPassword" class="form-input">
            </div>

            <div class="form-buttons">
                <button type="button" class="cancel-btn" onclick="closeModal('addAdminModal')">Cancel</button>
                <button type="submit" class="submit-btn">Save Admin</button>
            </div>
        </form>
    </div>
</div>

<script>
function editAdmin(id) {
    fetch(`get_admin.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            document.getElementById('adminId').value = data.id;
            document.getElementById('adminUsername').value = data.username;
            document.getElementById('adminEmail').value = data.email;
            document.querySelector('#addAdminModal .modal-header h2').textContent = 'Edit Administrator';
            document.querySelector('#addAdminModal input[name="action"]').value = 'update';
            openModal('addAdminModal');
        });
}
</script>
