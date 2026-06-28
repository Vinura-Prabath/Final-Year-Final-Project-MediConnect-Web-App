<?php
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

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $query = "SELECT * FROM appointments WHERE appointment_id = :id";
    $stmt = $conn->prepare($query);
    $stmt->execute([':id' => $id]);
    $appointment = $stmt->fetch();
    
    header('Content-Type: application/json');
    echo json_encode($appointment);
}
?>
