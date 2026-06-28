<?php
// profile.php
session_start();
include 'dbConnection.php';

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];
$user_type = $_SESSION['user_type']; // 'patient' or 'doctor'

// Determine table
$table = ($user_type === 'patient') ? 'patients' : 'doctors_tbl';

// Handle POST -> update profile
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    // Basic sanitization
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    // Validate minimal fields
    $errors = [];
    if ($name === '') $errors[] = "Name is required.";
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "A valid email is required.";
    if ($phone === '') $errors[] = "Phone is required.";

    if (empty($errors)) {
        if ($user_type === 'patient') {
            $sql = "UPDATE patients SET name = ?, email = ?, phone = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssi", $name, $email, $phone, $user_id);
        } else { // doctor
            $medical_license_number = trim($_POST['medical_license_number'] ?? '');
            $specialty = trim($_POST['specialty'] ?? '');
            $qualification = trim($_POST['qualification'] ?? '');
            $hospital_clinic_name = trim($_POST['hospital_clinic_name'] ?? '');
            $consultation_fee = trim($_POST['consultation_fee'] ?? '0');

            // Keep consultation_fee as string (or cast/validate as needed)
            $sql = "UPDATE doctors_tbl 
                    SET name = ?, email = ?, phone = ?, medical_license_number = ?, specialty = ?, qualification = ?, hospital_clinic_name = ?, consultation_fee = ?
                    WHERE id = ?";
            $stmt = $conn->prepare($sql);
            // 8 strings then id
            $stmt->bind_param(
                "ssssssssi",
                $name,
                $email,
                $phone,
                $medical_license_number,
                $specialty,
                $qualification,
                $hospital_clinic_name,
                $consultation_fee,
                $user_id
            );
        }

        if ($stmt->execute()) {
            $stmt->close();
            // Redirect to avoid resubmission and show view mode
            header("Location: profile.php?updated=1");
            exit();
        } else {
            $errors[] = "Database error: " . htmlspecialchars($stmt->error);
            $stmt->close();
        }
    }
}

// Fetch user data for display / form
$sql = "SELECT * FROM $table WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// Determine if in edit mode
$edit_mode = isset($_GET['edit']) && $_GET['edit'] == 1;
$updated = isset($_GET['updated']) && $_GET['updated'] == 1;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>My Profile - MediConnect</title>
<link rel="stylesheet" href="style.css">
<style>
/* minimal inline styles to keep layout neat if needed */
.container.profile-container { max-width: 820px; margin: 40px auto; }
.profile-box { background:#fff; border-radius:10px; padding:30px; box-shadow:0 6px 12px rgba(0,0,0,0.08); }
.profile-content { display:flex; gap:30px; align-items:flex-start; }
.profile-avatar { width:140px; text-align:center; font-size:68px; }
.profile-info { flex:1; }
.info-group { margin-bottom:18px; }
.info-group label { display:block; color:#0b66c2; font-weight:700; margin-bottom:6px; }
.info-group p, .info-group input, .info-group textarea { margin:0; font-size:16px; color:#222; }
.form-actions { margin-top:22px; display:flex; gap:12px; }
.btn { padding:12px 20px; border-radius:8px; text-decoration:none; display:inline-block; }
.btn-primary { background:#0b66c2; color:#fff; border:none; }
.btn-danger { background:#d94b4b; color:#fff; border:none; }
.btn-secondary { background:#ddd; color:#222; border:none; }
input[type="text"], input[type="email"], input[type="number"] { width:100%; padding:10px; border-radius:6px; border:1px solid #ccc; }
.small-note { color:green; margin-bottom:12px; }
.error { color:#d8000c; margin-bottom:12px; }
</style>
</head>
<body>
<?php include 'navigation.php'; ?>

<div class="container profile-container">
    <div class="profile-box">
        <h2>My Profile</h2>

        <?php if ($updated): ?>
            <p class="small-note">Profile updated successfully.</p>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="error">
                <?php foreach ($errors as $e) echo htmlspecialchars($e) . "<br>"; ?>
            </div>
        <?php endif; ?>

        <?php if ($edit_mode): ?>
            <!-- EDIT FORM -->
            <form method="POST" action="profile.php" novalidate>
                <input type="hidden" name="action" value="update_profile">
                <div class="profile-content">
                    <div class="profile-avatar">👤</div>
                    <div class="profile-info">
                        <div class="info-group">
                            <label for="name">Full Name:</label>
                            <input id="name" name="name" type="text" value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>" required>
                        </div>

                        <div class="info-group">
                            <label for="email">Email:</label>
                            <input id="email" name="email" type="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required>
                        </div>

                        <div class="info-group">
                            <label for="phone">Phone:</label>
                            <input id="phone" name="phone" type="text" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" required>
                        </div>

                        <?php if ($user_type === 'doctor'): ?>
                            <div class="info-group">
                                <label for="medical_license_number">Medical License:</label>
                                <input id="medical_license_number" name="medical_license_number" type="text" value="<?php echo htmlspecialchars($user['medical_license_number'] ?? ''); ?>">
                            </div>

                            <div class="info-group">
                                <label for="specialty">Specialty:</label>
                                <input id="specialty" name="specialty" type="text" value="<?php echo htmlspecialchars($user['specialty'] ?? ''); ?>">
                            </div>

                            <div class="info-group">
                                <label for="qualification">Qualification:</label>
                                <input id="qualification" name="qualification" type="text" value="<?php echo htmlspecialchars($user['qualification'] ?? ''); ?>">
                            </div>

                            <div class="info-group">
                                <label for="hospital_clinic_name">Hospital/Clinic Name:</label>
                                <input id="hospital_clinic_name" name="hospital_clinic_name" type="text" value="<?php echo htmlspecialchars($user['hospital_clinic_name'] ?? ''); ?>">
                            </div>

                            <div class="info-group">
                                <label for="consultation_fee">Consultation Fee (LKR):</label>
                                <input id="consultation_fee" name="consultation_fee" type="number" step="0.01" value="<?php echo htmlspecialchars($user['consultation_fee'] ?? '0'); ?>">
                            </div>
                        <?php endif; ?>

                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                    <a href="profile.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>

        <?php else: ?>
            <!-- VIEW MODE -->
            <div class="profile-content">
                <div class="profile-avatar">👤</div>

                <div class="profile-info">
                    <div class="info-group">
                        <label>Full Name:</label>
                        <p><?php echo htmlspecialchars($user['name'] ?? '-'); ?></p>
                    </div>

                    <div class="info-group">
                        <label>Email:</label>
                        <p><?php echo htmlspecialchars($user['email'] ?? '-'); ?></p>
                    </div>

                    <div class="info-group">
                        <label>Phone:</label>
                        <p><?php echo htmlspecialchars($user['phone'] ?? '-'); ?></p>
                    </div>

                    <?php if ($user_type === 'doctor'): ?>
                        <div class="info-group">
                            <label>Medical License:</label>
                            <p><?php echo htmlspecialchars($user['medical_license_number'] ?? '-'); ?></p>
                        </div>

                        <div class="info-group">
                            <label>Specialty:</label>
                            <p><?php echo htmlspecialchars($user['specialty'] ?? '-'); ?></p>
                        </div>

                        <div class="info-group">
                            <label>Qualification:</label>
                            <p><?php echo htmlspecialchars($user['qualification'] ?? '-'); ?></p>
                        </div>

                        <div class="info-group">
                            <label>Hospital:</label>
                            <p><?php echo htmlspecialchars($user['hospital_clinic_name'] ?? '-'); ?></p>
                        </div>

                        <div class="info-group">
                            <label>Consultation Fee:</label>
                            <p>LKR <?php echo htmlspecialchars($user['consultation_fee'] ?? '0'); ?></p>
                        </div>
                    <?php endif; ?>

                    <div class="info-group">
                        <label>Member Since:</label>
                        <p><?php echo !empty($user['created_at']) ? date('F j, Y', strtotime($user['created_at'])) : '-'; ?></p>
                    </div>
                </div>
            </div>

            <div class="profile-actions" style="margin-top:20px;">
                <!-- Edit opens same page but with ?edit=1 -->
                <a href="profile.php?edit=1" class="btn btn-primary">Edit Profile</a>
                <a href="logout.php" class="btn btn-danger">Log Out</a>
            </div>
        <?php endif; ?>

    </div>
</div>

<footer class="footer" style="margin-top:30px;">
    <div class="container">
        <p>&copy; 2025 MediConnect. All rights reserved.</p>
    </div>
</footer>
</body>
</html>
