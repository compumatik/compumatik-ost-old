<?php
if(!defined('OSTADMININC') || !$thisuser->isadmin()) die('Access Denied');

if(!class_exists('Staff')) require_once(INCLUDE_DIR.'class.staff.php');
if(!class_exists('Ticket')) require_once(INCLUDE_DIR.'class.ticket.php');

// Ensure database connection
global $dblink;
if(!$dblink) {
    $dblink = db_connect(DBHOST, DBUSER, DBPASS, DBNAME);
    if (!$dblink) {
        error_log("Database connection failed: " . mysqli_connect_error());
        die("Database connection error");
    }
}

// Date range handling with validation
$default_start = date('Y-m-d', strtotime('-1 month'));
$default_end = date('Y-m-d');

$start_date = isset($_GET['start_date']) && strtotime($_GET['start_date']) ? $_GET['start_date'] : $default_start;
$end_date = isset($_GET['end_date']) && strtotime($_GET['end_date']) ? $_GET['end_date'] : $default_end;
$view_mode = isset($_GET['view_mode']) ? $_GET['view_mode'] : 'auto';

// Calculate if we should show monthly view
$date1 = new DateTime($start_date);
$date2 = new DateTime($end_date);
$interval = $date1->diff($date2);
$months_diff = ($interval->y * 12) + $interval->m;
$should_show_monthly = ($months_diff >= 2 && $view_mode === 'auto') || $view_mode === 'monthly';

$selected_tech = isset($_GET['tech_id']) ? intval($_GET['tech_id']) : 0;

// Get technician name if selected
$tech_name = '';
if ($selected_tech) {
    $tech_name_sql = 'SELECT firstname, lastname FROM '.STAFF_TABLE.' WHERE staff_id = '.db_input($selected_tech);
    $tech_name_result = db_query($tech_name_sql);
    if ($row = db_fetch_array($tech_name_result)) {
        $tech_name = ' - ' . $row['firstname'] . ' ' . $row['lastname'];
    }
}

// Get all active technicians for the dropdown
$techs_sql = 'SELECT staff_id, firstname, lastname 
              FROM '.STAFF_TABLE.' 
              WHERE isactive = 1 
              ORDER BY firstname ASC';
$techs_result = db_query($techs_sql);
$techs = array();
while ($row = db_fetch_array($techs_result)) {
    $techs[$row['staff_id']] = $row['firstname'] . ' ' . $row['lastname'];
}

$title = 'Technician Statistics Solo' . $tech_name . ' (' . date('d/m/Y', strtotime($start_date)) . ' - ' . date('d/m/Y', strtotime($end_date)) . ')';

// Add custom CSS
?>
<style>
.stats-container {
    padding: 20px;
    background: #f8f9fa;
    min-height: 100vh;
}

.stats-header {
    margin-bottom: 30px;
    text-align: center;
}

.stats-header h2 {
    color: #2c3e50;
    font-size: 24px;
    margin-bottom: 10px;
    padding-bottom: 10px;
    border-bottom: 3px solid #3498db;
    display: inline-block;
}

.stats-form {
    background: white;
    padding: 25px;
    border-radius: 8px;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    margin-bottom: 30px;
    display: flex;
    gap: 15px;
    align-items: center;
    flex-wrap: wrap;
}

.stats-form select,
.stats-form input[type="date"] {
    padding: 10px 15px;
    border: 1px solid #e0e0e0;
    border-radius: 6px;
    font-size: 14px;
    min-width: 200px;
    background: white;
    transition: all 0.3s ease;
}

.stats-form select:hover,
.stats-form input[type="date"]:hover {
    border-color: #3498db;
}

.stats-form select:focus,
.stats-form input[type="date"]:focus {
    outline: none;
    border-color: #3498db;
    box-shadow: 0 0 0 2px rgba(52,152,219,0.2);
}

.stats-form input[type="submit"] {
    padding: 10px 20px;
    background: #3498db;
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    transition: background 0.3s ease;
}

.stats-form input[type="submit"]:hover {
    background: #2980b9;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 25px;
    margin-bottom: 30px;
}

.stats-card {
    background: white;
    padding: 25px;
    border-radius: 8px;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    text-align: center;
    transition: transform 0.3s ease;
}

.stats-card:hover {
    transform: translateY(-5px);
}

.stats-card h3 {
    color: #2c3e50;
    margin-bottom: 15px;
    font-size: 18px;
}

.stats-number {
    font-size: 32px;
    font-weight: bold;
    color: #3498db;
    margin: 15px 0;
}

.chart-container {
    background: white;
    padding: 25px;
    border-radius: 8px;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    margin-bottom: 30px;
}

.chart-container.line-chart {
    width: 80%;
    margin: 30px auto;
}

.chart-container.pie-chart {
    width: 40%;
    margin: 30px auto;
}

.chart-title {
    color: #2c3e50;
    font-size: 20px;
    margin-bottom: 20px;
    text-align: center;
}

.no-data {
    text-align: center;
    padding: 50px;
    color: #7f8c8d;
    font-size: 18px;
}

@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .stats-form {
        flex-direction: column;
    }
    
    .stats-form select,
    .stats-form input[type="date"],
    .stats-form input[type="submit"] {
        width: 100%;
    }
}

.charts-row {
    display: flex;
    justify-content: space-between;
    gap: 20px;
    margin: 30px auto;
    width: 100%;
}

.chart-container.pie-chart {
    flex: 1;
    min-width: 0; /* Permet aux flex items de rétrécir en dessous de leur taille minimale */
    max-width: 30%;
}

.view-mode-buttons {
    margin: 10px 0;
    text-align: right;
}

.view-mode-buttons button {
    padding: 6px 12px;
    margin-left: 5px;
    border: 1px solid #ddd;
    background: white;
    border-radius: 4px;
    cursor: pointer;
}

.view-mode-buttons button.active {
    background: #3498db;
    color: white;
    border-color: #2980b9;
}
</style>

<!-- Add Chart.js library -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.7.1/dist/chart.min.js"></script>

<div class="stats-container">
    <div class="stats-header">
        <h2><?php echo $title; ?></h2>
    </div>

    <div class="stats-form">
        <form method="get" action="admin.php" id="statsForm">
            <input type="hidden" name="t" value="statistics">
            <input type="hidden" name="a" value="technician_solo">
            <input type="hidden" name="view_mode" id="view_mode" value="<?php echo $view_mode; ?>">
            
            <select name="tech_id" onchange="this.form.submit()">
                <option value="">Select a Technician</option>
                <?php foreach($techs as $id => $name) { ?>
                    <option value="<?php echo $id; ?>" <?php echo ($selected_tech == $id) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($name); ?>
                    </option>
                <?php } ?>
            </select>
            
            <input type="date" name="start_date" value="<?php echo $start_date; ?>">
            <input type="date" name="end_date" value="<?php echo $end_date; ?>">
            <input type="submit" value="Apply">
        </form>

        <div class="view-mode-buttons">
            <button type="button" class="<?php echo $view_mode === 'auto' ? 'active' : ''; ?>" onclick="changeViewMode('auto')">Auto</button>
            <button type="button" class="<?php echo $view_mode === 'daily' ? 'active' : ''; ?>" onclick="changeViewMode('daily')">Daily</button>
            <button type="button" class="<?php echo $view_mode === 'monthly' ? 'active' : ''; ?>" onclick="changeViewMode('monthly')">Monthly</button>
        </div>
    </div>

    <?php if ($selected_tech) {
        error_log("=== TECHNICIAN STATISTICS SOLO - START ===");
        error_log("Database connection: " . ($dblink ? "SUCCESS" : "FAILED"));
        error_log("Date range: {$start_date} to {$end_date}");
        error_log("Selected staff ID: " . ($selected_tech ? $selected_tech : "None selected"));
        
        // Get ticket statistics with error checking
        $ticket_stats_sql = "SELECT 
            COUNT(*) as total_tickets,
            SUM(CASE WHEN status='open' THEN 1 ELSE 0 END) as open_tickets,
            SUM(CASE WHEN status='closed' THEN 1 ELSE 0 END) as closed_tickets,
            SUM(CASE WHEN isoverdue=1 THEN 1 ELSE 0 END) as overdue_tickets,
            SUM(CASE WHEN flatrate=1 THEN 1 ELSE 0 END) as flatrate_tickets
        FROM ".TICKET_TABLE."
        WHERE staff_id=".db_input($selected_tech)."
        AND created BETWEEN ".db_input($start_date.' 00:00:00')." AND ".db_input($end_date.' 23:59:59');
        
        error_log("Debug - Ticket stats query: " . $ticket_stats_sql);
        
        $ticket_result = db_query($ticket_stats_sql);
        if (!$ticket_result) {
            error_log("Ticket stats query ERROR: " . db_error());
        } else {
            $ticket_stats = db_fetch_array($ticket_result);
            error_log("Ticket stats results: " . print_r($ticket_stats, true));
        }

        // Get time logged statistics with error checking
        $group_by = $should_show_monthly ? 
            "DATE_FORMAT(t.created, '%Y-%m-01')" : 
            "DATE(t.created)";
            
        $time_sql = "SELECT 
            SUM(tl.timelogged) as total_time,
            COUNT(DISTINCT t.client_id) as total_clients,
            SUM(CASE WHEN tl.trip = 1 THEN 1 ELSE 0 END) as total_trips,
            {$group_by} as date
        FROM ".TIME_LOG_TABLE." tl
        JOIN ".TICKET_TABLE." t ON t.ticket_id = tl.ticket_id
        WHERE tl.staff_id=".db_input($selected_tech)."
        AND t.created BETWEEN ".db_input($start_date.' 00:00:00')." AND ".db_input($end_date.' 23:59:59')."
        GROUP BY {$group_by}
        ORDER BY date";

        error_log("Debug - Time log query: " . $time_sql);
        
        $time_result = db_query($time_sql);
        if (!$time_result) {
            error_log("Time stats query ERROR: " . db_error());
        }

        $time_stats = array();
        $dates = array();
        $hours = array();
        $trips = array();

        while ($row = db_fetch_array($time_result)) {
            $date_label = $should_show_monthly ? 
                date('M Y', strtotime($row['date'])) : 
                date('d M', strtotime($row['date']));
            
            $dates[] = $date_label;
            $hours[] = round($row['total_time'] / 3600, 2); // Convert seconds to hours
            $trips[] = (int)$row['total_trips'];
        }
        error_log("Daily stats count: " . count($time_stats));
        error_log("Daily stats data: " . print_r($time_stats, true));

        // Priority distribution query with logging
        $priority_sql = "SELECT 
            tp.priority_desc,
            COUNT(*) as count
        FROM ".TICKET_TABLE." t
        JOIN ".TICKET_PRIORITY_TABLE." tp ON t.priority_id = tp.priority_id
        WHERE t.staff_id=".db_input($selected_tech)."
        AND t.created BETWEEN ".db_input($start_date.' 00:00:00')." AND ".db_input($end_date.' 23:59:59')."
        GROUP BY t.priority_id, tp.priority_desc";
        
        error_log("Priority distribution query: " . $priority_sql);
        $priority_result = db_query($priority_sql);
        if (!$priority_result) {
            error_log("Priority query error: " . db_error());
        }
        
        $priority_stats = array();
        while ($row = db_fetch_array($priority_result)) {
            $priority_stats[$row['priority_desc']] = $row['count'];
        }
        error_log("Priority stats: " . print_r($priority_stats, true));

        // Average response time
        $response_time_sql = "SELECT 
            AVG(TIMESTAMPDIFF(HOUR, t.created, tr.created)) as avg_response_time,
            COUNT(DISTINCT t.ticket_id) as tickets_with_response
        FROM ".TICKET_TABLE." t
        LEFT JOIN ".TICKET_RESPONSE_TABLE." tr ON t.ticket_id = tr.ticket_id
        WHERE t.staff_id = ".db_input($selected_tech)."
        AND t.created BETWEEN ".db_input($start_date.' 00:00:00')." AND ".db_input($end_date.' 23:59:59');

        $response_result = db_query($response_time_sql);
        $response_stats = db_fetch_array($response_result);

        // Get department distribution
        $dept_sql = "SELECT 
            d.dept_name,
            COUNT(*) as count
        FROM ".TICKET_TABLE." t
        JOIN ".DEPT_TABLE." d ON t.dept_id = d.dept_id
        WHERE t.staff_id = ".db_input($selected_tech)."
        AND t.created BETWEEN ".db_input($start_date.' 00:00:00')." AND ".db_input($end_date.' 23:59:59')."
        GROUP BY d.dept_id";

        $dept_result = db_query($dept_sql);
        $dept_stats = array();
        while ($row = db_fetch_array($dept_result)) {
            $dept_stats[$row['dept_name']] = $row['count'];
        }
        ?>

        <div class="stats-grid">
            <div class="stats-card">
                <h3>Total Tickets</h3>
                <div class="stats-number"><?php echo $ticket_stats['total_tickets']; ?></div>
            </div>
            <div class="stats-card">
                <h3>Open Tickets</h3>
                <div class="stats-number"><?php echo $ticket_stats['open_tickets']; ?></div>
            </div>
            <div class="stats-card">
                <h3>Closed Tickets</h3>
                <div class="stats-number"><?php echo $ticket_stats['closed_tickets']; ?></div>
            </div>
            <div class="stats-card">
                <h3>Overdue Tickets</h3>
                <div class="stats-number"><?php echo $ticket_stats['overdue_tickets']; ?></div>
            </div>
            <div class="stats-card">
                <h3>Flatrate Tickets</h3>
                <div class="stats-number"><?php echo $ticket_stats['flatrate_tickets']; ?></div>
            </div>
            <div class="stats-card">
                <h3>Total On-Site Visits</h3>
                <div class="stats-number"><?php echo array_sum($trips); ?></div>
            </div>
            <div class="stats-card">
                <h3>Average Response Time</h3>
                <div class="stats-number"><?php echo round($response_stats['avg_response_time'], 1); ?> hours</div>
            </div>
            <div class="stats-card">
                <h3>Response Rate</h3>
                <div class="stats-number"><?php 
                    $response_rate = $ticket_stats['total_tickets'] > 0 
                        ? round(($response_stats['tickets_with_response'] / $ticket_stats['total_tickets']) * 100, 1) 
                        : 0;
                    echo $response_rate . '%'; 
                ?></div>
            </div>
        </div>

        <div class="chart-container line-chart">
            <h3 class="chart-title">Activity Overview <?php echo $should_show_monthly ? '(Monthly)' : '(Daily)'; ?></h3>
            <canvas id="activityChart"></canvas>
        </div>

        <div class="charts-row">
            <div class="chart-container pie-chart">
                <h3 class="chart-title">Ticket Status</h3>
                <canvas id="ticketStatusChart"></canvas>
            </div>
            <div class="chart-container pie-chart">
                <h3 class="chart-title">Priority Distribution</h3>
                <canvas id="priorityChart"></canvas>
            </div>
            <div class="chart-container pie-chart">
                <h3 class="chart-title">Department Distribution</h3>
                <canvas id="deptChart"></canvas>
            </div>
        </div>

        <script>
        function changeViewMode(mode) {
            document.getElementById('view_mode').value = mode;
            document.getElementById('statsForm').submit();
        }

        document.addEventListener('DOMContentLoaded', function() {
            console.log('=== CHARTS INITIALIZATION ===');
            
            // Prepare data for daily stats chart
            var dates = <?php echo json_encode($dates); ?>;
            var times = <?php echo json_encode($hours); ?>;
            var trips = <?php echo json_encode($trips); ?>;

            console.log('Chart Data:', {
                dates: dates,
                times: times, // Should now show hours correctly
                trips: trips
            });

            try {
                console.log('Initializing Activity Chart...');
                var activityCtx = document.getElementById('activityChart');
                if (!activityCtx) {
                    console.error('Activity Chart canvas not found!');
                } else {
                    new Chart(activityCtx, {
                        type: 'line',
                        data: {
                            labels: dates,
                            datasets: [{
                                label: 'Hours Logged',
                                data: times,
                                borderColor: '#3498db',
                                backgroundColor: 'rgba(52,152,219,0.1)',
                                borderWidth: 2,
                                fill: true,
                                yAxisID: 'y-axis-1'
                            }, {
                                label: 'On-Site Visits',
                                data: trips,
                                borderColor: '#2ecc71',
                                backgroundColor: 'rgba(46,204,113,0.1)',
                                borderWidth: 2,
                                fill: true,
                                yAxisID: 'y-axis-2'
                            }]
                        },
                        options: {
                            responsive: true,
                            interaction: {
                                mode: 'index',
                                intersect: false,
                            },
                            plugins: {
                                title: {
                                    display: false
                                },
                                legend: {
                                    position: 'top'
                                }
                            },
                            scales: {
                                'y-axis-1': {
                                    position: 'left',
                                    title: {
                                        display: true,
                                        text: 'Hours'
                                    },
                                    grid: {
                                        drawOnChartArea: false
                                    }
                                },
                                'y-axis-2': {
                                    position: 'right',
                                    title: {
                                        display: true,
                                        text: 'On-Site Visits'
                                    }
                                }
                            }
                        }
                    });
                    console.log('Activity Chart initialized successfully');
                }

                console.log('Initializing Ticket Status Chart...');
                var ticketStatusCtx = document.getElementById('ticketStatusChart');
                if (!ticketStatusCtx) {
                    console.error('Ticket Status Chart canvas not found!');
                } else {
                    new Chart(ticketStatusCtx, {
                        type: 'pie',
                        data: {
                            labels: ['Open', 'Closed', 'Overdue'],
                            datasets: [{
                                data: [
                                    <?php echo $ticket_stats['open_tickets']; ?>,
                                    <?php echo $ticket_stats['closed_tickets']; ?>,
                                    <?php echo $ticket_stats['overdue_tickets']; ?>
                                ],
                                backgroundColor: [
                                    'rgba(52,152,219,0.8)',
                                    'rgba(46,204,113,0.8)',
                                    'rgba(231,76,60,0.8)'
                                ],
                                borderColor: [
                                    '#3498db',
                                    '#2ecc71',
                                    '#e74c3c'
                                ],
                                borderWidth: 2
                            }]
                        },
                        options: {
                            responsive: true,
                            plugins: {
                                legend: {
                                    position: 'bottom'
                                }
                            }
                        }
                    });
                    console.log('Ticket Status Chart initialized successfully');
                }

                // Priority distribution chart with logging
                console.log('Priority stats:', <?php echo json_encode($priority_stats); ?>);
                try {
                    new Chart(document.getElementById('priorityChart'), {
                        type: 'pie',
                        data: {
                            labels: <?php echo json_encode(array_keys($priority_stats)); ?>,
                            datasets: [{
                                data: <?php echo json_encode(array_values($priority_stats)); ?>,
                                backgroundColor: [
                                    'rgba(231,76,60,0.8)',   // High
                                    'rgba(241,196,15,0.8)',  // Normal
                                    'rgba(46,204,113,0.8)'   // Low
                                ]
                            }]
                        },
                        options: {
                            responsive: true,
                            plugins: {
                                legend: {
                                    position: 'bottom'
                                }
                            }
                        }
                    });
                    console.log('Priority chart initialized successfully');
                } catch (error) {
                    console.error('Error initializing priority chart:', error);
                }

                // Department distribution chart
                new Chart(document.getElementById('deptChart'), {
                    type: 'pie',
                    data: {
                        labels: <?php echo json_encode(array_keys($dept_stats)); ?>,
                        datasets: [{
                            data: <?php echo json_encode(array_values($dept_stats)); ?>,
                            backgroundColor: [
                                'rgba(52,152,219,0.8)',
                                'rgba(155,89,182,0.8)',
                                'rgba(52,73,94,0.8)',
                                'rgba(26,188,156,0.8)'
                            ]
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                position: 'bottom'
                            }
                        }
                    }
                });
            } catch (error) {
                console.error('Error initializing charts:', error);
            }
        });
        </script>
    <?php } else {
        error_log("No technician selected - showing selection form only");
    } ?>
</div>

<?php
error_log("=== TECHNICIAN STATISTICS SOLO - END ===");
?> 