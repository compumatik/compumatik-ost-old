<?php
if(!defined('OSTADMININC') || !$thisuser->isadmin()) die('Access Denied');

if(!class_exists('Staff')) require_once(INCLUDE_DIR.'class.staff.php');
if(!class_exists('Ticket')) require_once(INCLUDE_DIR.'class.ticket.php');

// Date range handling
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-30 days'));
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Define title after dates are set
$title = 'Technician Statistics Global (' . date('d/m/Y', strtotime($start_date)) . ' - ' . date('d/m/Y', strtotime($end_date)) . ')';

error_log("Debug - Date range: $start_date to $end_date");

// Add custom CSS for the table
?>
<style>
.technician-stats {
    width: 100%;
    border-collapse: collapse;
    margin: 20px 0;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.technician-stats th {
    background: #3498db;
    color: white;
    padding: 12px;
    text-align: left;
    font-weight: bold;
    border: 1px solid #2980b9;
}

.technician-stats td {
    padding: 10px;
    border: 1px solid #ddd;
    background: white;
}

.technician-stats tr:nth-child(even) td {
    background: #f9f9f9;
}

.technician-stats tr:hover td {
    background: #f5f5f5;
}

.highlight {
    background: #fff3cd !important;
    font-weight: bold;
}

.total-row td {
    background: #e8e8e8 !important;
    font-weight: bold;
}

.stat-header {
    position: relative;
}

.stat-header::after {
    content: '';
    position: absolute;
    bottom: -1px;
    left: 0;
    width: 100%;
    height: 3px;
    background: #2980b9;
}
</style>

<?php
// Ensure database connection
global $dblink;
if(!$dblink) {
    // Try to establish connection using osTicket's native method first
    $dblink = db_connect(DBHOST, DBUSER, DBPASS, DBNAME);
    if (!$dblink) {
        // Log the error
        error_log("Database connection failed: " . mysqli_connect_error());
        die("Erreur de connexion à la base de données. Veuillez contacter l'administrateur.");
    }
}

error_log("Debug - Database connection status: " . ($dblink ? "Connected" : "Not connected"));

// Test simple query first
$test_sql = 'SELECT COUNT(*) as count FROM ' . STAFF_TABLE;
$test_result = db_query($test_sql);
if (!$test_result) {
    error_log("Test query failed: " . db_error());
    die("Erreur lors de l'accès aux données. Veuillez contacter l'administrateur.");
}
$test_count = db_fetch_array($test_result);
error_log("Debug - Total staff in database: " . $test_count['count']);

// Get all active staff members
$staff_sql = 'SELECT staff_id, CONCAT(firstname, " ", lastname) as name 
              FROM '.STAFF_TABLE.' 
              WHERE isactive=1 
              ORDER BY lastname, firstname';
error_log("Debug - Staff query: " . $staff_sql);

$staff_result = db_query($staff_sql);
if (!$staff_result) {
    error_log("Error in staff query: " . db_error());
}

$staff_members = array();
while ($row = db_fetch_array($staff_result)) {
    $staff_members[$row['staff_id']] = $row['name'];
}
error_log("Debug - Found " . count($staff_members) . " active staff members");

// Get ticket counts per staff member
$tickets_sql = "SELECT t.staff_id, COUNT(*) as ticket_count 
                FROM ".TICKET_TABLE." t
                WHERE t.staff_id > 0 
                AND t.created BETWEEN ".db_input($start_date.' 00:00:00')." AND ".db_input($end_date.' 23:59:59')."
                GROUP BY t.staff_id";
error_log("Debug - Tickets query: " . $tickets_sql);

$tickets_result = db_query($tickets_sql);
if (!$tickets_result) {
    error_log("Error in tickets query: " . db_error());
}

$ticket_stats = array();
$total_tickets = 0;
while ($row = db_fetch_array($tickets_result)) {
    $ticket_stats[$row['staff_id']] = $row['ticket_count'];
    $total_tickets += $row['ticket_count'];
}
error_log("Debug - Found tickets for " . count($ticket_stats) . " staff members, total tickets: " . $total_tickets);

// Get time logged per staff member
$time_sql = "SELECT tl.staff_id, SUM(timelogged) as total_time 
             FROM ".TIME_LOG_TABLE." tl
             JOIN ".TICKET_TABLE." t ON t.ticket_id = tl.ticket_id
             WHERE t.created BETWEEN ".db_input($start_date.' 00:00:00')." AND ".db_input($end_date.' 23:59:59')."
             GROUP BY tl.staff_id";
error_log("Debug - Time log query: " . $time_sql);

$time_result = db_query($time_sql);
if (!$time_result) {
    error_log("Error in time log query: " . db_error());
}

$time_stats = array();
while ($row = db_fetch_array($time_result)) {
    $time_stats[$row['staff_id']] = $row['total_time'];
}

// Debug data arrays
error_log("Debug - Staff members: " . print_r($staff_members, true));
error_log("Debug - Ticket stats: " . print_r($ticket_stats, true));
error_log("Debug - Time stats: " . print_r($time_stats, true));

// Find maximum values for highlighting
$max_tickets = 0;
$max_hours = 0;
$max_average = 0;
$staff_stats = array();

// Process statistics and find maximums
foreach ($staff_members as $staff_id => $name) {
    $tickets = isset($ticket_stats[$staff_id]) ? $ticket_stats[$staff_id] : 0;
    $total_time = isset($time_stats[$staff_id]) ? $time_stats[$staff_id] : 0;
    
    // Convert seconds to hours for display
    $hours = round($total_time / 3600, 2);
    
    // Calculate average hours per ticket
    $avg_hours = $tickets > 0 ? round($total_time / 3600 / $tickets, 2) : 0;
    
    $staff_stats[$staff_id] = array(
        'name' => $name,
        'tickets' => $tickets,
        'hours' => $hours,
        'average' => $avg_hours
    );
    
    // Update maximums
    $max_tickets = max($max_tickets, $tickets);
    $max_hours = max($max_hours, $hours);
    $max_average = max($max_average, $avg_hours);
}

?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="msg">Technician Statistics Global</div>

<div style="margin: 20px 0; padding: 10px; background: #f7f7f7; border-radius: 5px;">
    <form action="admin.php" method="GET" id="dateForm">
        <input type="hidden" name="t" value="statistics">
        <input type="hidden" name="a" value="technicians">
        
        <div style="display: flex; gap: 20px; align-items: center;">
            <div>
                <label for="start_date">Start Date:</label>
                <input type="date" id="start_date" name="start_date" value="<?php echo $start_date; ?>" required>
            </div>
            
            <div>
                <label for="end_date">End Date:</label>
                <input type="date" id="end_date" name="end_date" value="<?php echo $end_date; ?>" required>
            </div>
            
            <div>
                <button type="submit" class="button">Update</button>
            </div>
        </div>
    </form>
</div>

<div style="display: flex; justify-content: space-between; margin: 20px;">
    <div style="width: 45%;">
        <canvas id="pieChart"></canvas>
    </div>
    <div style="width: 45%;">
        <canvas id="barChart"></canvas>
    </div>
</div>

<div style="padding: 20px;">
    <h3 style="color: #2c3e50; margin-bottom: 20px; border-bottom: 2px solid #3498db; padding-bottom: 10px;">
        <?php echo $title; ?> 
    </h3>

    <table class="technician-stats">
        <thead>
            <tr>
                <th class="stat-header">Technician Name</th>
                <th class="stat-header">Tickets Handled</th>
                <th class="stat-header">Hours Logged</th>
                <th class="stat-header">Average Hours per Ticket</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($staff_stats as $staff_id => $stats): ?>
            <tr>
                <td><?php echo htmlspecialchars($stats['name']); ?></td>
                <td class="<?php echo ($stats['tickets'] == $max_tickets) ? 'highlight' : ''; ?>">
                    <?php echo $stats['tickets']; ?>
                </td>
                <td class="<?php echo ($stats['hours'] == $max_hours) ? 'highlight' : ''; ?>">
                    <?php echo $stats['hours']; ?>
                </td>
                <td class="<?php echo ($stats['average'] == $max_average) ? 'highlight' : ''; ?>">
                    <?php echo $stats['average']; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <tr class="total-row">
                <td>Total</td>
                <td><?php echo array_sum(array_column($staff_stats, 'tickets')); ?></td>
                <td><?php echo round(array_sum(array_column($staff_stats, 'hours')), 2); ?></td>
                <td><?php echo round(array_sum(array_column($staff_stats, 'hours')) / array_sum(array_column($staff_stats, 'tickets')), 2); ?></td>
            </tr>
        </tbody>
    </table>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var startDate = '<?php echo date('d/m/Y', strtotime($start_date)); ?>';
    var endDate = '<?php echo date('d/m/Y', strtotime($end_date)); ?>';
    
    // Prepare data for charts
    var techNames = [];
    var ticketCounts = [];
    var backgroundColors = [
        '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF',
        '#FF9F40', '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0'
    ];

    <?php foreach ($staff_stats as $stats): ?>
        techNames.push('<?php echo addslashes($stats['name']); ?>');
        ticketCounts.push(<?php echo $stats['tickets']; ?>);
    <?php endforeach; ?>

    // Pie Chart
    var ctxPie = document.getElementById('pieChart').getContext('2d');
    new Chart(ctxPie, {
        type: 'pie',
        data: {
            labels: techNames,
            datasets: [{
                data: ticketCounts,
                backgroundColor: backgroundColors
            }]
        },
        options: {
            responsive: true,
            plugins: {
                title: {
                    display: true,
                    text: 'Ticket Distribution by Technician (' + startDate + ' - ' + endDate + ')',
                    font: { size: 16 }
                },
                legend: {
                    position: 'right'
                }
            }
        }
    });

    // Bar Chart
    var ctxBar = document.getElementById('barChart').getContext('2d');
    new Chart(ctxBar, {
        type: 'bar',
        data: {
            labels: techNames,
            datasets: [{
                label: 'Tickets Handled',
                data: ticketCounts,
                backgroundColor: '#36A2EB'
            }]
        },
        options: {
            responsive: true,
            plugins: {
                title: {
                    display: true,
                    text: 'Tickets Handled by Technician (' + startDate + ' - ' + endDate + ')',
                    font: { size: 16 }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Number of Tickets'
                    }
                }
            }
        }
    });
});
</script> 