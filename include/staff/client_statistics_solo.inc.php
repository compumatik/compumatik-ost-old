<?php
if(!defined('OSTADMININC') || !$thisuser->isadmin()) die('Access Denied');

if(!class_exists('Staff')) require_once(INCLUDE_DIR.'class.staff.php');
if(!class_exists('Ticket')) require_once(INCLUDE_DIR.'class.ticket.php');

// Default dates if not specified
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-1 month'));
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
$view_mode = isset($_GET['view_mode']) ? $_GET['view_mode'] : 'daily';

// Get client_id from URL parameters and ensure it's an integer
$client_id = isset($_GET['client_id']) ? intval($_GET['client_id']) : 0;

// Get client name for title if client_id exists
$title = '';
if ($client_id) {
    $sql = 'SELECT account_name FROM ost_clients WHERE client_id = ' . db_input($client_id);
    $result = db_query($sql);
    $client_name = db_fetch_array($result)['account_name'];
    $title = 'Client Statistics Solo - ' . $client_name . ' (' . date('d/m/Y', strtotime($start_date)) . ' - ' . date('d/m/Y', strtotime($end_date)) . ')';
}

// Functions for contract analysis
function getClientContracts($client_id) {
    // Get all current contracts
    $sql = 'SELECT c.*, cl.contract_id as client_contract_id 
            FROM ost_clients cl
            LEFT JOIN ost_contracts c ON FIND_IN_SET(c.contract_id, cl.contract_id)
            WHERE cl.client_id = '.db_input($client_id).'
            AND c.contract_id IS NOT NULL
            ORDER BY c.contract_name ASC';
            
    $result = db_query($sql);
    $contracts = array();
    
    while ($row = db_fetch_array($result)) {
        $contracts[] = $row;
    }
    
    return $contracts;
}

function categorizeContract($contract_name) {
    if (strpos($contract_name, 'CompuCARE') !== false) {
        if (strpos($contract_name, 'SRV') !== false) {
            return 'Server Care';
        } elseif (strpos($contract_name, 'PC') !== false) {
            return 'PC Care';
        } elseif (strpos($contract_name, 'CYBER') !== false) {
            return 'Cyber Security';
        }
        return 'CompuCare Services';
    } elseif (strpos($contract_name, 'BACKUP') !== false) {
        return 'Backup Solutions';
    } elseif (strpos($contract_name, 'NETWORK') !== false || strpos($contract_name, 'LAN') !== false || strpos($contract_name, 'WAN') !== false) {
        return 'Network Services';
    } elseif (strpos($contract_name, 'Office') !== false) {
        return 'Microsoft Services';
    } elseif (strpos($contract_name, 'VOIP') !== false) {
        return 'Communication Services';
    } elseif (strpos($contract_name, 'NAS') !== false || strpos($contract_name, 'QNAP') !== false) {
        return 'Storage Solutions';
    }
    return 'Other Services';
}

function getContractAnalysis($client_id, $start_date, $end_date) {
    $sql = "SELECT 
        t.ticket_id,
        tl.timein,
        tl.timeout,
        tl.reason,
        tl.assistance,
        tl.trip,
        TIMESTAMPDIFF(MINUTE, tl.timein, tl.timeout) as duration_minutes,
        t.status,
        t.isoverdue,
        t.source,
        t.priority_id,
        t.dept_id,
        t.topic_id,
        t.staff_id
    FROM ost_ticket t
    JOIN ost_timelog tl ON t.ticket_id = tl.ticket_id
    WHERE t.client_id = " . db_input($client_id) . "
    AND tl.timein >= '" . db_input($start_date) . "'
    AND tl.timein <= '" . db_input($end_date) . "'
    ORDER BY tl.timein DESC";
    
    return db_query($sql);
}

function getContractUsage($client_id, $start_date, $end_date) {
    $sql = 'SELECT 
                SUM(TIMESTAMPDIFF(MINUTE, timein, timeout)) as total_minutes,
                COUNT(CASE WHEN isInContract(client_id, reason, assistance) THEN 1 END) as included_interventions,
                COUNT(CASE WHEN NOT isInContract(client_id, reason, assistance) THEN 1 END) as excluded_interventions,
                COUNT(CASE WHEN flatrate = 1 THEN 1 END) as flatrate_count,
                COUNT(CASE WHEN assistance IN (12, 16) AND trip IS NOT NULL AND trip != 15 THEN 1 END) as onsite_visits
            FROM '.TICKET_EVENT_TABLE.'
            WHERE client_id = '.db_input($client_id).'
            AND timein >= '.db_input($start_date).'
            AND timeout <= '.db_input($end_date);
    $result = db_query($sql);
    return db_fetch_array($result);
}

// Ensure database connection
global $dblink;
if(!$dblink) {
    $dblink = db_connect(DBHOST, DBUSER, DBPASS, DBNAME);
    if (!$dblink) {
        error_log("Database connection failed: " . mysqli_connect_error());
        die("Database connection error");
    }
}

?>

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<style>
.view-mode-buttons button {
    border: 1px solid #007bff;
    background: white;
    color: #007bff;
    border-radius: 4px;
}

.view-mode-buttons button.active {
    background: #007bff;
    color: white;
}

.view-mode-buttons button:hover {
    background: #0056b3;
    color: white;
}

.select2-container {
    width: 100% !important;
}

.select2-container--default .select2-selection--single {
    border: 1px solid #ddd;
    height: 36px;
    border-radius: 4px;
}

.select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 36px;
    padding-left: 12px;
}

.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 34px;
}

.client-option {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 5px;
}

.client-name {
    font-weight: 500;
}

.client-active-badge {
    background: #28a745;
    color: white;
    padding: 2px 8px;
    border-radius: 12px;
    font-size: 11px;
    margin-left: 10px;
}

.select2-container--default .select2-results__option--highlighted[aria-selected] {
    background-color: #007bff;
}

.select2-results__option {
    padding: 8px 12px;
}

.select2-search--dropdown .select2-search__field {
    padding: 8px;
    border-radius: 4px;
}

.contracts-tabs {
    display: flex;
    gap: 2px;
    margin: 20px 0;
    border-bottom: 2px solid #000;
    overflow-x: auto;
    padding-bottom: 1px;
}

.contract-tab {
    padding: 10px 20px;
    background: #f8f9fa;
    border: 2px solid #000;
    border-bottom: none;
    border-radius: 4px 4px 0 0;
    cursor: pointer;
    white-space: nowrap;
    position: relative;
    bottom: -2px;
}

.contract-tab.active {
    background: white;
    border-bottom: 2px solid white;
    font-weight: bold;
}

.contract-tab:hover {
    background: #e9ecef;
}

.contract-content {
    display: none;
    padding: 20px;
    border: 2px solid #000;
    border-top: none;
    background: white;
}

.contract-content.active {
    display: block;
}

.contract-header {
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 2px solid #000;
}

.contract-header h2 {
    margin: 0;
    color: #007bff;
}

.contract-header .contract-id {
    color: #666;
    font-size: 14px;
    margin-top: 5px;
}

/* Existing styles remain unchanged */

/* Services Section Styling */
.services-container {
    display: flex;
    gap: 30px;
    margin: 30px 0;
    padding: 25px;
    background: #ffffff;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
}

.services-section {
    flex: 1;
}

.services-section h3 {
    color: #2c3e50;
    font-size: 1.4em;
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 2px solid #3498db;
}

.service-category {
    background: #f8f9fa;
    border-radius: 6px;
    padding: 20px;
    margin-bottom: 20px;
}

.service-category h4 {
    color: #34495e;
    font-size: 1.1em;
    margin-bottom: 15px;
}

.service-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.service-list li {
    padding: 8px 12px;
    margin-bottom: 8px;
    background: white;
    border-left: 3px solid #3498db;
    border-radius: 4px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
    transition: all 0.2s ease;
}

.service-list li:hover {
    transform: translateX(5px);
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
}

/* Analysis Section Styling */
.analysis-container {
    margin: 30px 0;
    padding: 25px;
    background: #ffffff;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
}

.analysis-container h3 {
    color: #2c3e50;
    font-size: 1.4em;
    margin-bottom: 25px;
    padding-bottom: 10px;
    border-bottom: 2px solid #e74c3c;
}

.analysis-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.analysis-card {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 8px;
    text-align: center;
    transition: all 0.3s ease;
    border: 1px solid #e0e0e0;
}

.analysis-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
}

.analysis-label {
    color: #7f8c8d;
    font-size: 0.9em;
    margin-bottom: 10px;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.analysis-value {
    color: #2c3e50;
    font-size: 1.8em;
    font-weight: bold;
}

/* Add color coding for different metrics */
.analysis-card.total-hours .analysis-value { color: #3498db; }
.analysis-card.included-hours .analysis-value { color: #2ecc71; }
.analysis-card.extra-hours .analysis-value { color: #e74c3c; }
.analysis-card.usage-rate .analysis-value { color: #f39c12; }

/* Responsive adjustments */
@media (max-width: 768px) {
    .services-container {
        flex-direction: column;
    }
    
    .analysis-grid {
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    }
}
</style>

<div style="width: 100%; margin: 0 0 20px 0; padding: 15px; background: #f8f9fa; border: 2px solid #000; border-radius: 4px;">
    <form action="admin.php" method="GET" style="margin: 0;">
        <input type="hidden" name="t" value="statistics">
        <input type="hidden" name="a" value="client_solo">
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; align-items: end;">
            <div>
                <label style="display: block; margin-bottom: 5px;">Select Client:</label>
                <select name="client_id" style="width: 100%; padding: 5px;">
                    <option value="">-- Select a Client --</option>
                    <?php
                    // Simple query to get all clients
                    $sql = 'SELECT client_id, account_name 
                           FROM ost_clients 
                           ORDER BY account_name ASC';
                    
                    $result = db_query($sql);
                    while ($row = db_fetch_array($result)) {
                        $selected = (isset($_GET['client_id']) && $_GET['client_id'] == $row['client_id']) ? 'selected="selected"' : '';
                        echo sprintf(
                            '<option value="%d" %s>%s</option>', 
                            $row['client_id'],
                            $selected,
                            htmlspecialchars($row['account_name'])
                        );
                    }
                    ?>
                </select>
            </div>

            <div>
                <label style="display: block; margin-bottom: 5px;">Start Date:</label>
                <input type="date" name="start_date" value="<?php echo $start_date; ?>" style="width: 100%; padding: 5px;">
            </div>

            <div>
                <label style="display: block; margin-bottom: 5px;">End Date:</label>
                <input type="date" name="end_date" value="<?php echo $end_date; ?>" style="width: 100%; padding: 5px;">
            </div>

            <div>
                <label style="display: block; margin-bottom: 5px;">View Mode:</label>
                <div class="view-mode-buttons" style="display: flex; gap: 5px;">
                    <button type="button" onclick="setViewMode('auto')" class="<?php echo $view_mode === 'auto' ? 'active' : ''; ?>" style="flex: 1; padding: 5px;">Auto</button>
                    <button type="button" onclick="setViewMode('daily')" class="<?php echo $view_mode === 'daily' ? 'active' : ''; ?>" style="flex: 1; padding: 5px;">Daily</button>
                    <button type="button" onclick="setViewMode('monthly')" class="<?php echo $view_mode === 'monthly' ? 'active' : ''; ?>" style="flex: 1; padding: 5px;">Monthly</button>
                </div>
                <input type="hidden" name="view_mode" id="view_mode" value="<?php echo $view_mode; ?>">
            </div>

            <div>
                <button type="submit" style="width: 100%; padding: 5px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer;">Apply</button>
            </div>
        </div>
    </form>
</div>

<script>
$(document).ready(function() {
    $('#client_select').select2({
        placeholder: 'Select a client',
        allowClear: true,
        templateResult: formatClient,
        templateSelection: formatClient
    });
});

function formatClient(client) {
    if (!client.id) {
        return client.text;
    }

    var $client = $(
        '<div class="client-option">' +
            '<span class="client-name">' + client.text.replace(' (Active)', '') + '</span>' +
            ($(client.element).data('active') ? '<span class="client-active-badge">Active</span>' : '') +
        '</div>'
    );

    return $client;
}

function setViewMode(mode) {
    document.getElementById('view_mode').value = mode;
    document.querySelectorAll('.view-mode-buttons button').forEach(btn => {
        btn.classList.remove('active');
    });
    event.target.classList.add('active');
}
</script>

<?php
if (!$client_id) {
    echo '<div class="info-message" style="padding: 15px; margin: 20px 0; background-color: #e3f2fd; border: 1px solid #bbdefb; border-radius: 4px; color: #1976d2;">Please select a client to view statistics.</div>';
    return;
}

// Get contract information
$contracts = getClientContracts($client_id);

if ($contracts) {
    ?>
    <div class="contracts-container">
        <div class="contracts-tabs">
            <?php 
            $first = true;
            foreach ($contracts as $contract): 
                $tabId = 'contract-' . $contract['contract_id'];
            ?>
                <div class="contract-tab <?php echo $first ? 'active' : ''; ?>" 
                     onclick="switchTab('<?php echo $tabId; ?>', '<?php echo htmlspecialchars($contract['contract_name']); ?>')" 
                     data-tab="<?php echo $tabId; ?>">
                    <?php echo htmlspecialchars($contract['contract_nicename'] ?: $contract['contract_name']); ?>
                </div>
            <?php 
                $first = false;
            endforeach; 
            ?>
        </div>

        <?php 
        $first = true;
        foreach ($contracts as $contract): 
            $tabId = 'contract-' . $contract['contract_id'];
        ?>
            <div id="<?php echo $tabId; ?>" class="contract-content <?php echo $first ? 'active' : ''; ?>">
                <div class="contract-info">
                    <h3>Contract Information</h3>
                    <div class="contract-details">
                        <table>
                            <tr>
                                <th>Contract Name:</th>
                                <td><?php echo htmlspecialchars($contract['contract_name']); ?></td>
                            </tr>
                            <tr>
                                <th>Contract ID:</th>
                                <td><?php echo htmlspecialchars($contract['contract_id']); ?></td>
                            </tr>
                            <?php if ($contract['contract_nicename']): ?>
                            <tr>
                                <th>Nicename:</th>
                                <td><?php echo htmlspecialchars($contract['contract_nicename']); ?></td>
                            </tr>
                            <?php endif; ?>
                            <tr>
                                <th>Hours Limitation:</th>
                                <td><?php echo ($contract['contract_hours'] ? $contract['contract_hours'] . ' hours' : 'Unlimited'); ?></td>
                            </tr>
                            <?php if ($contract['contract_description']): ?>
                            <tr>
                                <th>Description:</th>
                                <td><?php echo htmlspecialchars($contract['contract_description']); ?></td>
                            </tr>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>

                <!-- Services Section -->
                <div class="services-container">
                    <div class="services-section">
                        <h3>Service Categories</h3>
                        <div class="service-category">
                            <ul class="service-list">
                                <?php
                                if ($contract['contract_reason']) {
                                    $sql = 'SELECT lr.reason_name 
                                           FROM ost_logreason lr
                                           WHERE lr.type = "reason" 
                                           AND FIND_IN_SET(lr.reason_id, ' . db_input($contract['contract_reason']) . ')
                                           ORDER BY lr.reason_name ASC';
                                    $result = db_query($sql);
                                    while ($row = db_fetch_array($result)) {
                                        echo '<li>' . htmlspecialchars($row['reason_name']) . '</li>';
                                    }
                                } else {
                                    echo '<li>No specific service categories defined</li>';
                                }
                                ?>
                            </ul>
                        </div>
                    </div>

                    <div class="services-section">
                        <h3>Assistance Types</h3>
                        <div class="service-category">
                            <ul class="service-list">
                                <?php
                                if ($contract['contract_assistance']) {
                                    $sql = 'SELECT lr.reason_name 
                                           FROM ost_logreason lr
                                           WHERE lr.type = "assistance" 
                                           AND FIND_IN_SET(lr.reason_id, ' . db_input($contract['contract_assistance']) . ')
                                           ORDER BY lr.reason_name ASC';
                                    $result = db_query($sql);
                                    while ($row = db_fetch_array($result)) {
                                        echo '<li>' . htmlspecialchars($row['reason_name']) . '</li>';
                                    }
                                } else {
                                    echo '<li>No specific assistance types defined</li>';
                                }
                                ?>
                            </ul>
                        </div>
                    </div>
                </div>

                <?php
                // Calculate usage statistics for this specific contract
                $sql = 'SELECT 
                    tl.timein,
                    tl.timeout,
                    tl.reason,
                    tl.assistance,
                    TIMESTAMPDIFF(MINUTE, tl.timein, tl.timeout) as duration_minutes,
                    CASE 
                        WHEN FIND_IN_SET(tl.reason, ' . db_input($contract['contract_reason']) . ') 
                        AND FIND_IN_SET(tl.assistance, ' . db_input($contract['contract_assistance']) . ')
                        THEN 1 
                        ELSE 0 
                    END as is_included
                FROM ost_ticket t
                JOIN ost_timelog tl ON t.ticket_id = tl.ticket_id
                WHERE t.client_id = ' . db_input($client_id) . '
                AND tl.timein >= ' . db_input($start_date) . '
                AND tl.timein <= ' . db_input($end_date);

                $result = db_query($sql);
                
                $total_minutes = 0;
                $included_minutes = 0;
                $total_interventions = 0;
                $included_interventions = 0;

                while ($row = db_fetch_array($result)) {
                    $duration = $row['duration_minutes'];
                    $total_minutes += $duration;
                    $total_interventions++;
                    
                    if ($row['is_included']) {
                        $included_minutes += $duration;
                        $included_interventions++;
                    }
                }

                $total_hours = $total_minutes / 60;
                $included_hours = $included_minutes / 60;
                $extra_hours = $total_hours - $included_hours;
                $usage_rate = ($contract['contract_hours'] > 0) ? 
                            ($included_hours / $contract['contract_hours']) * 100 : 
                            ($included_interventions > 0 ? 100 : 0);
                ?>

                <!-- Analysis Section -->
                <div class="analysis-container">
                    <h3>Contract Usage Analysis</h3>
                    <div class="analysis-grid">
                        <div class="analysis-card total-hours">
                            <div class="analysis-label">Total Hours</div>
                            <div class="analysis-value"><?php echo number_format($total_hours, 1); ?></div>
                        </div>
                        <div class="analysis-card included-hours">
                            <div class="analysis-label">Included Hours</div>
                            <div class="analysis-value"><?php echo number_format($included_hours, 1); ?></div>
                        </div>
                        <div class="analysis-card extra-hours">
                            <div class="analysis-label">Extra Hours</div>
                            <div class="analysis-value"><?php echo number_format($extra_hours, 1); ?></div>
                        </div>
                        <div class="analysis-card usage-rate">
                            <div class="analysis-label">Usage Rate</div>
                            <div class="analysis-value"><?php echo number_format($usage_rate, 1); ?>%</div>
                        </div>
                    </div>
                </div>
            </div>
        <?php 
            $first = false;
        endforeach; 
        ?>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        console.log('Contract tabs initialized');
        
        // Hide all contract contents initially
        document.querySelectorAll('.contract-content').forEach(content => {
            content.style.display = 'none';
        });
        
        // Get the first tab and display its content by default
        const firstTab = document.querySelector('.contract-tab');
        if (firstTab) {
            const tabId = firstTab.getAttribute('data-tab');
            const contractName = firstTab.textContent.trim();
            console.log('Initial contract displayed:', contractName);
            showContractContent(tabId);
        }
    });

    function switchTab(tabId, contractName) {
        console.log('Switching to contract:', contractName);
        console.log('Tab ID:', tabId);

        // Hide all contract contents first
        document.querySelectorAll('.contract-content').forEach(content => {
            content.style.display = 'none';
            content.classList.remove('active');
        });

        // Remove active class from all tabs
        document.querySelectorAll('.contract-tab').forEach(tab => {
            const wasActive = tab.classList.contains('active');
            tab.classList.remove('active');
            if (wasActive) {
                console.log('Deactivating tab:', tab.textContent.trim());
            }
        });

        // Add active class to selected tab and show its content
        const selectedTab = document.querySelector(`[data-tab="${tabId}"]`);
        const selectedContent = document.getElementById(tabId);

        if (selectedTab && selectedContent) {
            selectedTab.classList.add('active');
            selectedContent.classList.add('active');
            selectedContent.style.display = 'block';
            console.log('Contract content displayed:', contractName);
        } else {
            console.error('Could not find tab or content elements:', tabId);
        }
    }

    function showContractContent(tabId) {
        // Hide all contract contents first
        document.querySelectorAll('.contract-content').forEach(content => {
            content.style.display = 'none';
            content.classList.remove('active');
        });

        // Show selected content
        const content = document.getElementById(tabId);
        if (content) {
            content.style.display = 'block';
            content.classList.add('active');
        }
    }
    </script>
    <?php
} else {
    echo '<div class="info-message">No contract information found for this client.</div>';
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

$selected_client = isset($_GET['client_id']) ? intval($_GET['client_id']) : 0;

// Get client name if selected
$client_name = '';
if ($selected_client) {
    $client_name_sql = 'SELECT account_name FROM '.CLIENT_TABLE.' WHERE client_id = '.db_input($selected_client);
    $client_name_result = db_query($client_name_sql);
    if ($row = db_fetch_array($client_name_result)) {
        $client_name = ' - ' . $row['account_name'];
    }
}

// Get all active clients for the dropdown
$clients_sql = 'SELECT client_id, account_name, account_id 
                FROM '.CLIENT_TABLE.' 
                WHERE status NOT IN ("2", "3") 
                ORDER BY account_name ASC';
$clients_result = db_query($clients_sql);
$clients = array();
while ($row = db_fetch_array($clients_result)) {
    $clients[$row['client_id']] = $row['account_name'] . ' [' . $row['account_id'] . ']';
}

$title = 'Client Statistics Solo' . $client_name . ' (' . date('d/m/Y', strtotime($start_date)) . ' - ' . date('d/m/Y', strtotime($end_date)) . ')';
?>

<!-- Add Chart.js from CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.7.1/dist/chart.min.js"></script>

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
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    margin-bottom: 30px;
}

.stats-form select,
.stats-form input[type="date"] {
    padding: 8px;
    margin: 5px;
    border: 1px solid #ddd;
    border-radius: 4px;
}

.stats-form input[type="submit"] {
    background: #3498db;
    color: white;
    border: none;
    padding: 8px 15px;
    border-radius: 4px;
    cursor: pointer;
}

.stats-form input[type="submit"]:hover {
    background: #2980b9;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stats-card {
    background: white;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    text-align: center;
}

.stats-card h3 {
    color: #2c3e50;
    margin-bottom: 10px;
    font-size: 16px;
}

.stats-number {
    font-size: 24px;
    font-weight: bold;
    color: #3498db;
}

.chart-container {
    background: white;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    margin-bottom: 30px;
}

.charts-row {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    margin-bottom: 30px;
}

.pie-chart {
    min-height: 300px;
}

.line-chart {
    min-height: 400px;
}

.chart-title {
    text-align: center;
    color: #2c3e50;
    margin-bottom: 20px;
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

/* Styles pour les statistiques de contrat */
.contract-stats {
    background: white;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    margin-bottom: 20px;
}

.contract-stats h3 {
    color: #2c3e50;
    margin-bottom: 15px;
    padding-bottom: 10px;
    border-bottom: 1px solid #eee;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 20px;
}

.stat-card {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 6px;
    text-align: center;
}

.stat-card.warning {
    background: #fff3cd;
    border: 1px solid #ffeeba;
}

.stat-value {
    font-size: 24px;
    font-weight: bold;
    color: #3498db;
    margin: 10px 0;
}

.stat-label {
    font-size: 14px;
    color: #666;
}

.warning-text {
    color: #856404;
    background-color: #fff3cd;
    border: 1px solid #ffeeba;
    padding: 8px;
    border-radius: 4px;
    margin-top: 10px;
    font-size: 13px;
}

.contract-info {
    background: #e8f4f8;
    padding: 15px;
    border-radius: 6px;
    margin-bottom: 15px;
}

.contract-info p {
    margin: 5px 0;
    color: #2c3e50;
}
</style>

<div class="stats-container">

    <div class="stats-form">
        <form method="get" action="admin.php" id="statsForm">
            <input type="hidden" name="t" value="statistics">
            <input type="hidden" name="a" value="client_solo">
            <input type="hidden" name="view_mode" id="view_mode" value="<?php echo $view_mode; ?>">
            
            <select name="client_id" onchange="this.form.submit()">
                <option value="">Select a Client</option>
                <?php foreach($clients as $id => $name) { ?>
                    <option value="<?php echo $id; ?>" <?php echo ($selected_client == $id) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($name); ?>
                    </option>
                <?php } ?>
            </select>
            
            <input type="date" name="start_date" value="<?php echo $start_date; ?>">
            <input type="date" name="end_date" value="<?php echo $end_date; ?>">
            <input type="submit" value="Apply">

            <div class="view-mode-buttons">
                <button type="button" onclick="setViewMode('auto')" class="<?php echo $view_mode === 'auto' ? 'active' : ''; ?>">Auto</button>
                <button type="button" onclick="setViewMode('daily')" class="<?php echo $view_mode === 'daily' ? 'active' : ''; ?>">Daily</button>
                <button type="button" onclick="setViewMode('monthly')" class="<?php echo $view_mode === 'monthly' ? 'active' : ''; ?>">Monthly</button>
            </div>
        </form>
    </div>

    <?php if ($selected_client): 
        $contract_data = getClientContracts($selected_client);
        $usage_data = getContractUsage($selected_client, $start_date, $end_date);
        
        if ($contract_data) {
            $contract_minutes = $contract_data['contract_hours'] * 60;
            $usage_percentage = $usage_data['total_minutes'] > 0 ? 
                ($usage_data['total_minutes'] / $contract_minutes) * 100 : 0;
            
            $total_interventions = $usage_data['included_interventions'] + $usage_data['excluded_interventions'];
            $included_percentage = $total_interventions > 0 ? 
                ($usage_data['included_interventions'] / $total_interventions) * 100 : 0;
    ?>
        
    <?php 
        }
    endif; 
    ?>

    <?php if ($selected_client) {
        error_log("=== CLIENT STATISTICS SOLO - START ===");
        error_log("Selected client ID: " . $selected_client);
        
        // Get client details
        $client_details_sql = "SELECT * FROM ".CLIENT_TABLE." WHERE client_id = ".db_input($selected_client);
        $client_details_result = db_query($client_details_sql);
        $client_details = db_fetch_array($client_details_result);
        
        // Get ticket statistics
        $ticket_stats_sql = "SELECT 
            COUNT(*) as total_tickets,
            SUM(CASE WHEN status='open' THEN 1 ELSE 0 END) as open_tickets,
            SUM(CASE WHEN status='closed' THEN 1 ELSE 0 END) as closed_tickets,
            SUM(CASE WHEN isoverdue=1 THEN 1 ELSE 0 END) as overdue_tickets,
            SUM(CASE WHEN flatrate=1 THEN 1 ELSE 0 END) as flatrate_tickets
        FROM ".TICKET_TABLE."
        WHERE client_id=".db_input($selected_client)."
        AND created BETWEEN ".db_input($start_date.' 00:00:00')." AND ".db_input($end_date.' 23:59:59');
        
        $ticket_result = db_query($ticket_stats_sql);
        $ticket_stats = db_fetch_array($ticket_result);

        // Get time logged statistics with proper grouping
        $group_by = $should_show_monthly ? 
            "DATE_FORMAT(t.created, '%Y-%m-01')" : 
            "DATE(t.created)";
            
        $time_sql = "SELECT 
            SUM(tl.timelogged) as total_time,
            COUNT(DISTINCT tl.staff_id) as total_techs,
            SUM(CASE WHEN tl.trip = 1 THEN 1 ELSE 0 END) as total_trips,
            {$group_by} as date
        FROM ".TIME_LOG_TABLE." tl
        JOIN ".TICKET_TABLE." t ON t.ticket_id = tl.ticket_id
        WHERE t.client_id=".db_input($selected_client)."
        AND t.created BETWEEN ".db_input($start_date.' 00:00:00')." AND ".db_input($end_date.' 23:59:59')."
        GROUP BY {$group_by}
        ORDER BY date";

        $time_result = db_query($time_sql);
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

        // Get priority distribution
        $priority_sql = "SELECT 
            tp.priority_desc,
            COUNT(*) as count
        FROM ".TICKET_TABLE." t
        JOIN ".TICKET_PRIORITY_TABLE." tp ON t.priority_id = tp.priority_id
        WHERE t.client_id=".db_input($selected_client)."
        AND t.created BETWEEN ".db_input($start_date.' 00:00:00')." AND ".db_input($end_date.' 23:59:59')."
        GROUP BY t.priority_id, tp.priority_desc";
        
        $priority_result = db_query($priority_sql);
        $priority_stats = array();
        while ($row = db_fetch_array($priority_result)) {
            $priority_stats[$row['priority_desc']] = $row['count'];
        }

        // Get department distribution
        $dept_sql = "SELECT 
            d.dept_name,
            COUNT(*) as count
        FROM ".TICKET_TABLE." t
        JOIN ".DEPT_TABLE." d ON t.dept_id = d.dept_id
        WHERE t.client_id = ".db_input($selected_client)."
        AND t.created BETWEEN ".db_input($start_date.' 00:00:00')." AND ".db_input($end_date.' 23:59:59')."
        GROUP BY d.dept_id";

        $dept_result = db_query($dept_sql);
        $dept_stats = array();
        while ($row = db_fetch_array($dept_result)) {
            $dept_stats[$row['dept_name']] = $row['count'];
        }

        // Get GFI stats
        $gfi_counts = getGfiCounts($client_details['gfi_id']);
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
            <?php if ($gfi_counts) { ?>
            <div class="stats-card">
                <h3>Servers Monitored</h3>
                <div class="stats-number"><?php echo $gfi_counts['server']; ?></div>
            </div>
            <div class="stats-card">
                <h3>Workstations Monitored</h3>
                <div class="stats-number"><?php echo $gfi_counts['workstation']; ?></div>
            </div>
            <?php } ?>
        </div>

        <div class="chart-container line-chart">
            <h3 class="chart-title">Activity Overview <?php echo $should_show_monthly ? '(Monthly)' : '(Daily)'; ?></h3>
            <canvas id="activityChart"></canvas>
        </div>

        <div class="charts-row">
            <div class="chart-container pie-chart">
                <h3 class="chart-title">Ticket Status Distribution</h3>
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

        <script type="text/javascript">
        function setViewMode(mode) {
            // Get current URL parameters
            const urlParams = new URLSearchParams(window.location.search);
            
            // Update view_mode parameter
            urlParams.set('view_mode', mode);
            
            // Keep other parameters
            const client_id = urlParams.get('client_id');
            const start_date = urlParams.get('start_date');
            const end_date = urlParams.get('end_date');
            
            // Redirect to updated URL
            window.location.href = 'admin.php?t=statistics&a=client_solo&' + 
                'view_mode=' + mode + 
                '&client_id=' + client_id +
                '&start_date=' + start_date +
                '&end_date=' + end_date;
        }

        function changeViewMode(mode) {
            document.getElementById('view_mode').value = mode;
            document.getElementById('statsForm').submit();
        }

        document.addEventListener('DOMContentLoaded', function() {
            // Activity Chart
            new Chart(document.getElementById('activityChart'), {
                type: 'line',
                data: {
                    labels: <?php echo json_encode($dates); ?>,
                    datasets: [{
                        label: 'Hours Logged',
                        data: <?php echo json_encode($hours); ?>,
                        borderColor: '#3498db',
                        backgroundColor: 'rgba(52,152,219,0.1)',
                        fill: true,
                        tension: 0.4
                    }, {
                        label: 'On-Site Visits',
                        data: <?php echo json_encode($trips); ?>,
                        borderColor: '#2ecc71',
                        backgroundColor: 'rgba(46,204,113,0.1)',
                        fill: true,
                        tension: 0.4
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
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });

            // Ticket Status Chart
            new Chart(document.getElementById('ticketStatusChart'), {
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

            // Priority Chart
            new Chart(document.getElementById('priorityChart'), {
                type: 'pie',
                data: {
                    labels: <?php echo json_encode(array_keys($priority_stats)); ?>,
                    datasets: [{
                        data: <?php echo json_encode(array_values($priority_stats)); ?>,
                        backgroundColor: [
                            'rgba(231,76,60,0.8)',
                            'rgba(241,196,15,0.8)',
                            'rgba(46,204,113,0.8)',
                            'rgba(52,152,219,0.8)'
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

            // Department Chart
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
        });
        </script>
    <?php } else {
        echo '<div class="alert alert-info">Please select a client to view their statistics.</div>';
    } ?>
</div> 