<?php
ob_start();
require('fpdf/fpdf.php');
require('dbConnection.php');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'patient') {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['appointment_id'])) {
    die("Invalid appointment ID.");
}

$appointment_id = intval($_GET['appointment_id']);
$user_id = $_SESSION['user_id'];

// ✅ Fetch appointment + doctor + patient details
$sql = "SELECT a.*, 
               d.name AS doctor_name, d.specialty, d.email AS doctor_email,
               p.name AS patient_name, p.email AS patient_email, p.phone AS patient_phone,
               p.date_of_birth, p.gender, p.address, p.emergency_contact
        FROM appointments a
        JOIN doctors_tbl d ON a.doctor_id = d.id
        JOIN patients p ON a.patient_id = p.id
        WHERE a.appointment_id = ? AND a.patient_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $appointment_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("No appointment found.");
}

$appointment = $result->fetch_assoc();

// ✅ Custom FPDF class
class PDF extends FPDF
{
    function Header()
    {
        if (file_exists('images/MediConnect.png')) {
            $this->Image('images/MediConnect.png', 10, 8, 25);
        }
        $this->SetFont('Arial', 'B', 18);
        $this->Cell(0, 10, 'MediConnect - Appointment Summary', 0, 1, 'C');
        $this->Ln(5);
        $this->SetDrawColor(0, 102, 204);
        $this->SetLineWidth(0.8);
        $this->Line(10, 28, 200, 28);
        $this->Ln(10);
    }

    function Footer()
    {
        $this->SetY(-30);
        $this->SetFont('Arial', '', 10);
        $this->SetTextColor(80, 80, 80);
        $this->Cell(0, 6, 'MediConnect Healthcare Center', 0, 1, 'C');
        $this->Cell(0, 6, '123 Hospital Road, Colombo, Sri Lanka', 0, 1, 'C');
        $this->Cell(0, 6, 'Hotline: +94 77 123 4567 | Email: info@mediconnect.lk', 0, 1, 'C');
        $this->Ln(3);
        $this->SetFont('Arial', 'I', 9);
        $this->SetTextColor(128);
        $this->Cell(0, 6, 'Generated on ' . date('M d, Y h:i A'), 0, 0, 'C');
    }

    function SectionTitle($title)
    {
        $this->SetFont('Arial', 'B', 14);
        $this->SetTextColor(0, 102, 204);
        $this->Cell(0, 10, $title, 0, 1);
        $this->SetTextColor(0);
    }

    function LabelValue($label, $value)
    {
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(55, 8, $label, 0, 0);
        $this->SetFont('Arial', '', 12);
        $this->Cell(0, 8, $value, 0, 1);
    }
}

$pdf = new PDF();
$pdf->AddPage();

// 🩺 Patient Details Section
$pdf->SectionTitle('Patient Details');
$pdf->LabelValue('Full Name:', $appointment['patient_name']);
$pdf->LabelValue('Email:', $appointment['patient_email']);
$pdf->LabelValue('Phone:', $appointment['patient_phone']);
$pdf->LabelValue('Date of Birth:', date('M d, Y', strtotime($appointment['date_of_birth'])));
$pdf->LabelValue('Gender:', ucfirst($appointment['gender']));
$pdf->LabelValue('Address:', $appointment['address']);
if (!empty($appointment['emergency_contact']))
    $pdf->LabelValue('Emergency Contact:', $appointment['emergency_contact']);
$pdf->Ln(8);



// 📝 Additional Notes
$pdf->SectionTitle('Additional Information');
$pdf->SetFont('Arial', '', 12);
if (!empty($appointment['symptoms']))
    $pdf->MultiCell(0, 8, 'Symptoms: ' . $appointment['symptoms']);
if (!empty($appointment['notes']))
    $pdf->MultiCell(0, 8, 'Notes: ' . $appointment['notes']);
if (!empty($appointment['prescription']))
    $pdf->MultiCell(0, 8, 'Prescription: ' . $appointment['prescription']);
$pdf->Ln(10);

// ✅ Output (download)
ob_end_clean();
$pdf->Output('D', 'MediConnect_Booking_' . $appointment['appointment_id'] . '.pdf');
exit;
