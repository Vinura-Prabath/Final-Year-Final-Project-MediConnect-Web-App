<?php
session_start();

// Database connection
$host = 'localhost';
$db_name = 'doctor_channeling_system';
$db_username = 'root';
$db_password = '';

$error = '';
$success = '';

try {
    $conn = new PDO(
        "mysql:host=$host;dbname=$db_name;charset=utf8mb4",
        $db_username,
        $db_password
    );
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $exception) {
    die('Connection error: ' . $exception->getMessage());
}

// Redirect if already logged in
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: admin/index.php');
    exit();
}

// ---------------- Handle Registration ----------------
if (isset($_POST['register'])) {
    $username_input = trim($_POST['reg_username']);
    $email_input = trim($_POST['reg_email']);
    $phone_input = trim($_POST['reg_phone']);
    $department_input = trim($_POST['reg_department']);
    $password_input = $_POST['reg_password'];
    $confirm_password = $_POST['reg_confirm_password'];
    $registration_key = trim($_POST['registration_key']);
    
    // Admin-only registration key
    $REGISTRATION_KEY = 'MEDICONNECT_ADMIN_2024';
    
    if (empty($username_input) || empty($email_input) || empty($phone_input) || empty($department_input) || empty($password_input) || empty($confirm_password)) {
        $error = 'Please fill in all fields';
    } elseif ($registration_key !== $REGISTRATION_KEY) {
        $error = 'Invalid registration key';
    } elseif ($password_input !== $confirm_password) {
        $error = 'Passwords do not match';
    } elseif (strlen($password_input) < 6) {
        $error = 'Password must be at least 6 characters long';
    } elseif (!filter_var($email_input, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format';
    } else {
        try {
            // Check if username or email already exists
            $query = "SELECT id FROM admin_tbl WHERE username = :username OR email = :email";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':username', $username_input);
            $stmt->bindParam(':email', $email_input);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $error = 'Username or email already exists';
            } else {
                // Hash password
                $hashed_password = password_hash($password_input, PASSWORD_DEFAULT);
                
                // Insert admin record
                $query = "INSERT INTO admin_tbl (username, password, email, phone_number, department, registration_key) 
                          VALUES (:username, :password, :email, :phone, :department, :reg_key)";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':username', $username_input);
                $stmt->bindParam(':password', $hashed_password);
                $stmt->bindParam(':email', $email_input);
                $stmt->bindParam(':phone', $phone_input);
                $stmt->bindParam(':department', $department_input);
                $stmt->bindParam(':reg_key', $registration_key);
                
                if ($stmt->execute()) {
                    $success = 'Registration successful! Redirecting to dashboard...';
                    
                    // Auto-login new admin
                    $_SESSION['admin_id'] = $conn->lastInsertId();
                    $_SESSION['admin_username'] = $username_input;
                    $_SESSION['admin_email'] = $email_input;
                    $_SESSION['admin_phone'] = $phone_input;
                    $_SESSION['admin_department'] = $department_input;
                    $_SESSION['admin_logged_in'] = true;
                    
                    header('refresh:2;url=admin/index.php');
                } else {
                    $error = 'Registration failed. Please try again.';
                }
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// ---------------- Handle Login ----------------
if (isset($_POST['login'])) {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password';
    } else {
        try {
            $stmt = $conn->prepare("SELECT * FROM admin_tbl WHERE username = :username OR email = :username");
            $stmt->bindParam(':username', $username);
            $stmt->execute();
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password'])) {
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_username'] = $admin['username'];
                $_SESSION['admin_email'] = $admin['email'];
                $_SESSION['admin_phone'] = $admin['phone_number'];
                $_SESSION['admin_department'] = $admin['department'];
                header('Location: admin/index.php');
                exit();
            } else {
                $error = 'Invalid username or password';
            }
        } catch (PDOException $e) {
            $error = 'Login error: ' . $e->getMessage();
        }
    }
}
?>  <!-- ✅ close PHP before HTML -->

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Portal - MediConnect</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh; display: flex; justify-content: center; align-items: center;
        }
        .login-container {
            background: white; padding: 40px; border-radius: 10px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            width: 100%; max-width: 420px;
        }
        .login-header { text-align: center; margin-bottom: 30px; }
        .login-header h1 { color: #333; font-size: 28px; margin-bottom: 10px; }
        .login-header p { color: #666; font-size: 14px; }
        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; color: #333; margin-bottom: 6px; }
        .form-group input {
            width: 100%; padding: 10px; border: 1px solid #ccc;
            border-radius: 5px; font-size: 14px;
        }
        .login-btn {
            width: 100%; padding: 12px; background: linear-gradient(135deg, #667eea, #764ba2);
            color: white; border: none; border-radius: 5px; font-size: 15px; cursor: pointer;
        }
        .login-btn:hover { background: linear-gradient(135deg, #5a6fe3, #6a3e98); }
        .toggle-link {
            display: block; text-align: center; margin-top: 12px;
            color: #667eea; text-decoration: none;
        }
        .toggle-link:hover { text-decoration: underline; }
        .error-message {
            background: #fee; color: #c33; padding: 10px; border-radius: 5px;
            margin-bottom: 15px; border-left: 4px solid #c33;
        }
        .success-message {
            background: #efe; color: #3c3; padding: 10px; border-radius: 5px;
            margin-bottom: 15px; border-left: 4px solid #3c3;
        }
    </style>
    <script>
        function toggleForm(type) {
            document.getElementById('loginForm').style.display = (type === 'login') ? 'block' : 'none';
            document.getElementById('registerForm').style.display = (type === 'register') ? 'block' : 'none';
        }
    </script>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h1><i class="fas fa-hospital"></i> MediConnect</h1>
            <p>Admin Portal</p>
        </div>

        <?php if ($error): ?>
            <div class="error-message"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="success-message"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <!-- Login Form -->
        <form id="loginForm" method="POST" style="display:block;">
            <div class="form-group">
                <label>Username or Email</label>
                <input type="text" name="username" required>
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required>
            </div>

            <button type="submit" name="login" class="login-btn">Login</button>
            <a href="#" class="toggle-link" onclick="toggleForm('register')">Don't have an account? Register</a>
        </form>

        <!-- Register Form -->
        <form id="registerForm" method="POST" style="display:none;">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="reg_username" required>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="reg_email" required>
            </div>
            <div class="form-group">
                <label>Phone Number</label>
                <input type="text" name="reg_phone" required>
            </div>
            <div class="form-group">
                <label>Department</label>
                <input type="text" name="reg_department" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="reg_password" required>
            </div>
            <div class="form-group">
                <label>Confirm Password</label>
                <input type="password" name="reg_confirm_password" required>
            </div>
            <div class="form-group">
                <label>Registration Key</label>
                <input type="text" name="registration_key" required placeholder="Enter admin registration key">
            </div>

            <button type="submit" name="register" class="login-btn">Register</button>
            <a href="#" class="toggle-link" onclick="toggleForm('login')">Already have an account? Login</a>
        </form>
    </div>
</body>
</html>
