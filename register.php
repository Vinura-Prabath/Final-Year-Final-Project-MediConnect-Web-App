<?php
include 'dbConnection.php';

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_type = $_POST['user_type'] ?? '';
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $DOB = trim($_POST['date_of_birth'] ?? '');
    $gender = trim($_POST['gender'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validation
    if (empty($name) || empty($email) || empty($phone) || empty($password)) {
        $error = "All fields are required!";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match!";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters!";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // ✅ Patient Registration
        if ($user_type == "patient") {
            if (empty($address) || empty($DOB) || empty($gender)) {
                $error = "All patient fields are required!";
            } else {
                $sql = "INSERT INTO patients (name, email, address, phone, date_of_birth, gender, password, created_at, is_active)
                        VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), 1)";
                
                $stmt = $conn->prepare($sql);
                if ($stmt) {
                    $stmt->bind_param("sssssss", $name, $email, $address, $phone, $DOB, $gender, $hashed_password);
                    if ($stmt->execute()) {
                        $success = "Patient registration successful! Please login.";
                        header("refresh:2;url=index.php");
                    } else {
                        $error = "Error: " . $stmt->error;
                    }
                    $stmt->close();
                }
            }
        }

        // ✅ Doctor Registration
        elseif ($user_type == "doctor") {
            $medical_license_number = trim($_POST['medical_license_number'] ?? '');
            $specialty = trim($_POST['specialty'] ?? '');
            $qualification = trim($_POST['qualification'] ?? '');
            $hospital_clinic_name = trim($_POST['hospital_clinic_name'] ?? '');
            $consultation_fee = trim($_POST['consultation_fee'] ?? '');

            if (empty($medical_license_number) || empty($specialty) || empty($qualification) || empty($hospital_clinic_name) || empty($consultation_fee)) {
                $error = "All doctor fields are required!";
            } else {
                $sql = "INSERT INTO doctors_tbl (name, email, phone, medical_license_number, specialty, qualification, hospital_clinic_name, consultation_fee, password, created_at, is_active)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), 1)";
                
                $stmt = $conn->prepare($sql);
                if ($stmt) {
                    // Correct binding order matches the query
                    $stmt->bind_param("sssssssss", $name, $email, $phone, $medical_license_number, $specialty, $qualification, $hospital_clinic_name, $consultation_fee, $hashed_password);
                    if ($stmt->execute()) {
                        $success = "Doctor registration successful! Please login.";
                        header("refresh:2;url=index.php");
                    } else {
                        $error = "Error: " . $stmt->error;
                    }
                    $stmt->close();
                }
            }
        } 
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - MediConnect</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navigation.php'; ?>
    
    <div class="register-container">
        <div class="register-box">
            <h2>Create Account</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>

            <form method="POST" action="register.php">
                <div class="form-group">
                    <label for="user_type">Register as:</label>
                    <select id="user_type" name="user_type" required onchange="toggleDoctorFields()">
                        <option value="">Select User Type</option>
                        <option value="patient">Patient</option>
                        <option value="doctor">Doctor</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="name">Full Name:</label>
                    <input type="text" id="name" name="name" required>
                </div>

                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" required>
                </div>

                <div class="form-group">
                    <label for="phone">Phone:</label>
                    <input type="tel" id="phone" name="phone" required>
                </div>

                <!-- ✅ Patient-specific fields -->
                <div id="patient-fields">
                    <div class="form-group">
                        <label for="address">Address:</label>
                        <input type="text" id="address" name="address">
                    </div>

                    <div class="form-group">
                        <label for="date_of_birth">Date of Birth:</label>
                        <input type="date" id="date_of_birth" name="date_of_birth">
                    </div>

                    <div class="form-group">
                        <label for="gender">Gender:</label>
                        <select id="gender" name="gender">
                            <option value="">Select Gender</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                </div>

                <!-- ✅ Doctor-specific fields -->
                <div id="doctor-fields" style="display: none;">
                    <div class="form-group">
                        <label for="medical_license_number">Medical License:</label>
                        <input type="text" id="medical_license_number" name="medical_license_number">
                    </div>

                    <div class="form-group">
                        <label for="specialty">Specialty:</label>
                        <select id="specialty" name="specialty">
                            <option value="">Select Specialty</option>
                            <option value="Cardiology">Cardiology</option>
                            <option value="Neurology">Neurology</option>
                            <option value="Orthopedics">Orthopedics</option>
                            <option value="Dermatology">Dermatology</option>
                            <option value="Pediatrics">Pediatrics</option>
                            <option value="Gynecology">Gynecology</option>
                            <option value="Gastroenterology">Gastroenterology</option>
                            <option value="Ophthalmology">Ophthalmology</option>
                            <option value="ENT">ENT</option>
                            <option value="Psychiatry">Psychiatry</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="qualification">Qualification:</label>
                        <input type="text" id="qualification" name="qualification">
                    </div>

                    <div class="form-group">
                        <label for="hospital_clinic_name">Hospital/Clinic Name:</label>
                        <select id="hospital_clinic_name" name="hospital_clinic_name">
                            <option value="">Select Hospital</option>
                            <option value="Kandy">Kandy</option>
                            <option value="Colombo">Colombo</option>
                            <option value="Galle">Galle</option>
                            <option value="Jaffna">Jaffna</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="consultation_fee">Consultation Fee (LKR):</label>
                        <input type="number" id="consultation_fee" name="consultation_fee" step="0.01">
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Password:</label>
                    <input type="password" id="password" name="password" required>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm Password:</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>

                <button type="submit" class="btn btn-primary">Register</button>
            </form>

            <p class="login-link">Already have an account? <a href="index.php">Login here</a></p>
        </div>
    </div>

    <script>
        function toggleDoctorFields() {
            const userType = document.getElementById('user_type').value;
            const doctorFields = document.getElementById('doctor-fields');
            const patientFields = document.getElementById('patient-fields');
            
            if (userType === 'doctor') {
                doctorFields.style.display = 'block';
                patientFields.style.display = 'none';
            } else {
                doctorFields.style.display = 'none';
                patientFields.style.display = 'block';
            }
        }
    </script>
</body>
</html>
