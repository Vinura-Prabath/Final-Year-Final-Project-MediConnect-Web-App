<?php
include 'dbConnection.php';

// Get specialty from URL parameter
$specialty = isset($_GET['specialty']) ? $_GET['specialty'] : '';

// Validate specialty
$allowed_specialties = ['Cardiology', 'Neurology', 'Orthopedics', 'Dermatology', 'Pediatrics', 'Gynecology', 'Gastroenterology', 'Ophthalmology', 'ENT', 'Psychiatry'];

// Specialty details for display
$specialty_details = [
    'Cardiology' => ['icon' => 'fa-heartbeat', 'description' => 'Heart & Cardiovascular'],
    'Neurology' => ['icon' => 'fa-brain', 'description' => 'Brain & Nervous System'],
    'Orthopedics' => ['icon' => 'fa-bone', 'description' => 'Bones & Joints'],
    'Dermatology' => ['icon' => 'fa-spa', 'description' => 'Skin & Hair Care'],
    'Pediatrics' => ['icon' => 'fa-child', 'description' => "Children's Health"],
    'Gynecology' => ['icon' => 'fa-venus', 'description' => "Women's Health"],
    'Gastroenterology' => ['icon' => 'fa-stomach', 'description' => 'Digestive System'],
    'Ophthalmology' => ['icon' => 'fa-eye', 'description' => 'Eye Care'],
    'ENT' => ['icon' => 'fa-ear', 'description' => 'Ear, Nose & Throat'],
    'Psychiatry' => ['icon' => 'fa-head-side-virus', 'description' => 'Mental Health']
];

// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']);
$user_type = isset($_SESSION['user_type']) ? $_SESSION['user_type'] : '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $specialty ? htmlspecialchars($specialty) . ' Doctors' : 'Find Specialists'; ?> - MediConnect</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navigation.php'; ?>

    <!-- Show specialty cards on initial load, or doctors list if specialty is selected -->
    <?php if (empty($specialty)): ?>
        <!-- Specialty Selection Page -->
        <section class="find-doctors-page">
            <div class="container">
                <div class="page-header">
                    <h1>Find Specialists by Category</h1>
                    <p>Select a specialty to view available doctors</p>
                </div>

                <div class="specialties-grid">
                    <?php foreach ($allowed_specialties as $spec): ?>
                        <div class="specialty-card" onclick="selectSpecialty('<?php echo $spec; ?>')">
                            <i class="fas <?php echo $specialty_details[$spec]['icon']; ?>"></i>
                            <h3><?php echo $spec; ?></h3>
                            <p><?php echo $specialty_details[$spec]['description']; ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

    <?php else: ?>
        <!-- Doctors List Page -->
        <?php if (!in_array($specialty, $allowed_specialties)): ?>
            <?php header('Location: find-doctors.php'); exit(); ?>
        <?php endif; ?>

        <section class="find-doctors-page">
            <div class="container">
                <div class="page-header">
                    <a href="find-doctors.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Specialties</a>
                    <h1><?php echo htmlspecialchars($specialty); ?> Specialists</h1>
                </div>

                <div class="doctors-grid">
                    <?php
                    $sql = "SELECT id, name, email, phone, hospital_clinic_name, consultation_fee, qualification, professional_bio FROM doctors_tbl WHERE specialty = ? AND is_active = 1";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("s", $specialty);
                    $stmt->execute();
                    $result = $stmt->get_result();

                    if ($result->num_rows > 0) {
                        while ($row = $result->fetch_assoc()) {
                            echo '<div class="doctor-card-detailed">';
                            echo '<div class="doctor-header">';
                            echo '<div class="doctor-avatar"><i class="fas fa-user-md"></i></div>';
                            echo '<div class="doctor-basic-info">';
                            echo '<h3>' . htmlspecialchars($row['name']) . '</h3>';
                            echo '<p class="specialty"><i class="fas fa-stethoscope"></i> ' . htmlspecialchars($specialty) . '</p>';
                            echo '<p class="email"><i class="fas fa-envelope"></i> ' . htmlspecialchars($row['email']) . '</p>';
                            echo '</div>';
                            echo '</div>';
                            
                            echo '<div class="doctor-details">';
                            echo '<p><i class="fas fa-phone"></i> <strong>Phone:</strong> ' . htmlspecialchars($row['phone']) . '</p>';
                            echo '<p><i class="fas fa-hospital"></i> <strong>Hospital:</strong> ' . htmlspecialchars($row['hospital_clinic_name']) . '</p>';
                            echo '<p><i class="fas fa-money-bill"></i> <strong>Consultation Fee:</strong> Rs. ' . htmlspecialchars($row['consultation_fee']) . '</p>';
                            if (!empty($row['qualification'])) {
                                echo '<p><i class="fas fa-certificate"></i> <strong>Qualification:</strong> ' . htmlspecialchars($row['qualification']) . '</p>';
                            }
                            echo '</div>';

                            if ($is_logged_in && $user_type == 'patient') {
                                echo '<a href="appointment.php?doctor_id=' . $row['id'] . '" class="btn btn-secondary btn-full">Create Appointment</a>';
                            } else {
                                echo '<a href="login.php" class="btn btn-secondary btn-full">Login to Book</a>';
                            }
                            echo '</div>';
                        }
                    } else {
                        echo '<div class="no-doctors"><p>No doctors available in this specialty at the moment.</p></div>';
                    }
                    $stmt->close();
                    ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <footer class="footer">
        <div class="container">
            <p>&copy; 2025 MediConnect. All rights reserved.</p>
        </div>
    </footer>

    <script>
        function selectSpecialty(specialty) {
            window.location.href = 'find-doctors.php?specialty=' + encodeURIComponent(specialty);
        }
    </script>
</body>
</html>
