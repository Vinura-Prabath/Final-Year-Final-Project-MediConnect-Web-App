<?php
// Get analytics data
$totalRevenue = $conn->query("SELECT SUM(consultation_fee) as total FROM appointments WHERE payment_status = 'paid'")->fetch()['total'] ?? 0;
$totalAppointments = $conn->query("SELECT COUNT(*) as count FROM appointments")->fetch()['count'];
$completedAppointments = $conn->query("SELECT COUNT(*) as count FROM appointments WHERE status = 'completed'")->fetch()['count'];
$cancelledAppointments = $conn->query("SELECT COUNT(*) as count FROM appointments WHERE status = 'cancelled'")->fetch()['count'];

// Top doctors
$topDoctors = $conn->query("
    SELECT d.name, COUNT(a.appointment_id) as appointment_count, SUM(a.consultation_fee) as revenue
    FROM doctors_tbl d
    LEFT JOIN appointments a ON d.id = a.doctor_id
    GROUP BY d.id
    ORDER BY appointment_count DESC
    LIMIT 5
")->fetchAll();

// Payment methods breakdown
$paymentMethods = $conn->query("
    SELECT payment_method, COUNT(*) as count, SUM(consultation_fee) as revenue
    FROM appointments
    WHERE payment_status = 'paid'
    GROUP BY payment_method
")->fetchAll();

// Monthly revenue
$monthlyRevenue = $conn->query("
    SELECT DATE_FORMAT(appointmentDate, '%Y-%m') as month, SUM(consultation_fee) as revenue
    FROM appointments
    WHERE payment_status = 'paid'
    GROUP BY DATE_FORMAT(appointmentDate, '%Y-%m')
    ORDER BY month DESC
    LIMIT 12
")->fetchAll();
?>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon doctors">
            <i class="fas fa-dollar-sign"></i>
        </div>
        <div class="stat-content">
            <h3>Total Revenue</h3>
            <div class="number">LKR<?php echo number_format($totalRevenue, 2); ?></div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon patients">
            <i class="fas fa-calendar-check"></i>
        </div>
        <div class="stat-content">
            <h3>Completed</h3>
            <div class="number"><?php echo $completedAppointments; ?></div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon appointments">
            <i class="fas fa-calendar-times"></i>
        </div>
        <div class="stat-content">
            <h3>Cancelled</h3>
            <div class="number"><?php echo $cancelledAppointments; ?></div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon admins">
            <i class="fas fa-calendar"></i>
        </div>
        <div class="stat-content">
            <h3>Total Appointments</h3>
            <div class="number"><?php echo $totalAppointments; ?></div>
        </div>
    </div>
</div>

<div class="table-container" style="margin-top: 30px;">
    <div class="table-header">
        <h2>Top Doctors</h2>
    </div>
    <table>
        <thead>
            <tr>
                <th>Doctor Name</th>
                <th>Appointments</th>
                <th>Revenue</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($topDoctors as $doctor): ?>
            <tr>
                <td><?php echo htmlspecialchars($doctor['name']); ?></td>
                <td><?php echo $doctor['appointment_count']; ?></td>
                <td>LKR<?php echo number_format($doctor['revenue'] ?? 0, 2); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="table-container" style="margin-top: 30px;">
    <div class="table-header">
        <h2>Payment Methods</h2>
    </div>
    <table>
        <thead>
            <tr>
                <th>Payment Method</th>
                <th>Count</th>
                <th>Revenue</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($paymentMethods as $method): ?>
            <tr>
                <td><?php echo ucfirst(htmlspecialchars($method['payment_method'])); ?></td>
                <td><?php echo $method['count']; ?></td>
                <td>LKR<?php echo number_format($method['revenue'] ?? 0, 2); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="table-container" style="margin-top: 30px;">
    <div class="table-header">
        <h2>Payment Trends</h2>
    </div>
    
    <div style="background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
        <form method="POST" id="paymentChartForm" style="display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap;">
            <div style="flex: 1; min-width: 200px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">Start Date</label>
                <input type="date" name="start_date" id="start_date" value="<?php echo date('Y-m-01'); ?>" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px;">
            </div>
            <div style="flex: 1; min-width: 200px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">End Date</label>
                <input type="date" name="end_date" id="end_date" value="<?php echo date('Y-m-d'); ?>" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px;">
            </div>
            <button type="button" onclick="generatePaymentChart()" style="padding: 10px 20px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: 600;">
                Generate Chart
            </button>
        </form>
    </div>

    <div style="background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
        <canvas id="paymentChart" style="max-height: 400px;"></canvas>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    let paymentChartInstance = null;

    function generatePaymentChart() {
        const startDate = document.getElementById('start_date').value;
        const endDate = document.getElementById('end_date').value;

        if (!startDate || !endDate) {
            alert('Please select both start and end dates');
            return;
        }

        fetch('get_payment_chart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'start_date=' + startDate + '&end_date=' + endDate
        })
        .then(response => response.json())
        .then(data => {
            const ctx = document.getElementById('paymentChart').getContext('2d');
            
            if (paymentChartInstance) {
                paymentChartInstance.destroy();
            }

            paymentChartInstance = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: data.dates,
                    datasets: [
                        {
                            label: 'Daily Revenue',
                            data: data.revenues,
                            borderColor: '#667eea',
                            backgroundColor: 'rgba(102, 126, 234, 0.1)',
                            borderWidth: 2,
                            fill: true,
                            tension: 0.4,
                            pointRadius: 5,
                            pointBackgroundColor: '#667eea',
                            pointBorderColor: '#fff',
                            pointBorderWidth: 2,
                            pointHoverRadius: 7
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top',
                            labels: {
                                font: {
                                    size: 14,
                                    weight: 600
                                },
                                padding: 15,
                                usePointStyle: true
                            }
                        },
                        tooltip: {
                            backgroundColor: 'rgba(0, 0, 0, 0.8)',
                            padding: 12,
                            titleFont: {
                                size: 14,
                                weight: 600
                            },
                            bodyFont: {
                                size: 13
                            },
                            callbacks: {
                                label: function(context) {
                                    return 'Revenue: $' + context.parsed.y.toFixed(2);
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return 'LKR' + value.toFixed(2);
                                },
                                font: {
                                    size: 12
                                }
                            },
                            grid: {
                                color: 'rgba(0, 0, 0, 0.05)'
                            }
                        },
                        x: {
                            ticks: {
                                font: {
                                    size: 12
                                }
                            },
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to generate chart');
        });
    }

    // Generate chart on page load with default dates
    window.addEventListener('load', function() {
        generatePaymentChart();
    });
</script>
