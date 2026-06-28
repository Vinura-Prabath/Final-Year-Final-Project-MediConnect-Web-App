<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon doctors">
            <i class="fas fa-user-md"></i>
        </div>
        <div class="stat-content">
            <h3>Total Doctors</h3>
            <div class="number"><?php echo $totalDoctors; ?></div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon patients">
            <i class="fas fa-users"></i>
        </div>
        <div class="stat-content">
            <h3>Total Patients</h3>
            <div class="number"><?php echo $totalPatients; ?></div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon appointments">
            <i class="fas fa-calendar"></i>
        </div>
        <div class="stat-content">
            <h3>Total Appointments</h3>
            <div class="number"><?php echo $totalAppointments; ?></div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon admins">
            <i class="fas fa-user-shield"></i>
        </div>
        <div class="stat-content">
            <h3>Total Admins</h3>
            <div class="number"><?php echo $totalAdmins; ?></div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon payments">
            <i class="fas fa-hourglass-half"></i>
        </div>
        <div class="stat-content">
            <h3>Pending Payments</h3>
            <div class="number"><?php echo $pendingPayments; ?></div>
        </div>
    </div>
</div>

<div class="table-container">
    <div class="table-header">
        <h2>Recent Appointments</h2>
    </div>
    <table>
        <thead>
            <tr>
                <th>Appointment ID</th>
                <th>Patient</th>
                <th>Doctor</th>
                <th>Date</th>
                <th>Status</th>
                <th>Payment</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $recentAppointments = $conn->query("
                SELECT a.appointment_id, p.name as patient_name, d.name as doctor_name, 
                       a.appointmentDate, a.status, a.payment_status
                FROM appointments a
                JOIN patients p ON a.patient_id = p.id
                JOIN doctors_tbl d ON a.doctor_id = d.id
                ORDER BY a.appointmentDate DESC
                LIMIT 5
            ")->fetchAll();

            foreach ($recentAppointments as $apt) {
                echo "<tr>";
                echo "<td>#" . $apt['appointment_id'] . "</td>";
                echo "<td>" . htmlspecialchars($apt['patient_name']) . "</td>";
                echo "<td>" . htmlspecialchars($apt['doctor_name']) . "</td>";
                echo "<td>" . date('M d, Y', strtotime($apt['appointmentDate'])) . "</td>";
                echo "<td><span style='background: #e3f2fd; color: #1976d2; padding: 4px 8px; border-radius: 3px;'>" . ucfirst($apt['status']) . "</span></td>";
                echo "<td><span style='background: " . ($apt['payment_status'] === 'paid' ? '#c8e6c9' : '#fff9c4') . "; color: " . ($apt['payment_status'] === 'paid' ? '#2e7d32' : '#f57f17') . "; padding: 4px 8px; border-radius: 3px;'>" . ucfirst($apt['payment_status']) . "</span></td>";
                echo "</tr>";
            }
            ?>
        </tbody>
    </table>
</div>
