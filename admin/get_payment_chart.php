<?php
session_start(); // always at the top

$host = 'localhost';
$db_name = 'doctor_channeling_system';
$db_username = 'root';
$db_password = '';

// Connect to database
$conn = new mysqli($host, $db_username, $db_password, $db_name);

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed']);
    exit();
}

// ====== TEMPORARY: Bypass admin session check for testing ======
// Remove or comment out the below block when using in production
/*
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}
*/

// Handle POST request
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $start_date = $_POST['start_date'] ?? date('Y-m-01');
    $end_date = $_POST['end_date'] ?? date('Y-m-d');

    // Validate dates
    if (!strtotime($start_date) || !strtotime($end_date)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid dates']);
        exit();
    }

    // Fetch daily revenue
    $sql = "SELECT DATE(appointmentDate) as date, SUM(consultation_fee) as revenue
            FROM appointments
            WHERE payment_status = 'paid'
            AND appointmentDate BETWEEN ? AND ?
            GROUP BY DATE(appointmentDate)
            ORDER BY DATE(appointmentDate) ASC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();

    $dates = [];
    $revenues = [];

    while ($row = $result->fetch_assoc()) {
        $dates[] = date('M d, Y', strtotime($row['date']));
        $revenues[] = (float)$row['revenue'];
    }

    $stmt->close();
    $conn->close();

    header('Content-Type: application/json');
    echo json_encode([
        'dates' => $dates,
        'revenues' => $revenues
    ]);
}
?>
