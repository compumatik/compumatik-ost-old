<?php

if(!defined('OSTSCPINC') || !$thisuser->isAdmin()) die('Access Denied');



if(isset($_GET['a'])) {

    switch($_GET['a']) {

        case 'technicians':

            require_once(STAFFINC_DIR.'technician_statistics.inc.php');

            return;

        case 'technician_solo':

            require_once(STAFFINC_DIR.'technician_statistics_solo.inc.php');

            return;

        case 'client_solo':

            require_once(STAFFINC_DIR.'client_statistics_solo.inc.php');

            return;

    }

}



if(!class_exists('Staff')) require_once(INCLUDE_DIR.'class.staff.php');

if(!class_exists('Ticket')) require_once(INCLUDE_DIR.'class.ticket.php');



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



$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-1 month'));

$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

$view_mode = isset($_GET['view_mode']) ? $_GET['view_mode'] : 'auto';



// Debug: Afficher les dates

echo "<!-- Debug: Dates sélectionnées: $start_date to $end_date -->\n";



// Test simple query first

$test_sql = 'SELECT COUNT(*) as count FROM ' . CLIENT_TABLE;

$test_result = db_query($test_sql, $dblink);

if (!$test_result) {

    error_log("Test query failed: " . db_error());

    die("Erreur lors de l'accès aux données. Veuillez contacter l'administrateur.");

}

$test_count = db_fetch_array($test_result);

echo "<!-- Debug: Total clients in database: " . $test_count['count'] . " -->\n";



// Calculer si on doit afficher par mois ou par jour

$date1 = new DateTime($start_date);

$date2 = new DateTime($end_date);

$interval = $date1->diff($date2);

$months_diff = ($interval->y * 12) + $interval->m;

$should_show_monthly = ($months_diff >= 2 && $view_mode === 'auto') || $view_mode === 'monthly';



// Première requête pour les tickets (existante)

$sql = 'SELECT 

    c.account_name,

    ' . ($should_show_monthly ? 

        'DATE_FORMAT(t.created, "%Y-%m-01") as date,' :

        'DATE_FORMAT(t.created, "%Y-%m-%d") as date,') . '

    COUNT(*) as ticket_count

FROM ' . CLIENT_TABLE . ' c 

JOIN ' . TICKET_TABLE . ' t ON t.client_id = c.client_id

WHERE t.created BETWEEN "' . $start_date . '" AND "' . $end_date . '"

GROUP BY c.account_name, date

ORDER BY date ASC';



// Debug: Afficher la première requête

echo "<!-- Debug: First Query: " . htmlspecialchars($sql) . " -->\n";



$result = db_query($sql);

$data = array();

$clients = array();

$dates = array();



while ($row = db_fetch_array($result)) {

    if (!in_array($row['account_name'], $clients)) {

        $clients[] = $row['account_name'];

    }

    if (!in_array($row['date'], $dates)) {

        $dates[] = $row['date'];

    }

    $data[] = $row;

}



sort($dates);



// Préparer les données pour Chart.js

$datasets = array();

foreach ($clients as $index => $client) {

    $hue = ($index * 137.5) % 360;

    $clientData = array_fill(0, count($dates), 0);

    

    foreach ($data as $row) {

        if ($row['account_name'] === $client) {

            $dateIndex = array_search($row['date'], $dates);

            $clientData[$dateIndex] = (int)$row['ticket_count'];

        }

    }

    

    $datasets[] = array(

        'label' => $client,

        'data' => $clientData,

        'borderColor' => "hsl({$hue}, 70%, 50%)",

        'backgroundColor' => "hsla({$hue}, 70%, 50%, 0.1)",

        'tension' => 0.4

    );

}



// Requête pour les statistiques

$stats_sql = sprintf("SELECT 

    c.client_id,

    c.account_name,

    COUNT(DISTINCT t.ticket_id) as total_tickets,

    IFNULL(SUM(tl.timelogged), 0) as total_hours,

    IFNULL(AVG(tl.timelogged), 0) as avg_hours_per_ticket,

    s.firstname as tech_firstname,

    s.lastname as tech_lastname,

    COUNT(tl.id) as tech_contributions,

    SUM(CASE WHEN tl.trip = 1 THEN 1 ELSE 0 END) as total_trips,

    SUM(CASE WHEN t.flatrate = 1 THEN 1 ELSE 0 END) as total_flatrate,

    GROUP_CONCAT(DISTINCT CONCAT(s2.firstname, ' ', s2.lastname) SEPARATOR ', ') as all_techs

FROM %s c 

LEFT JOIN %s t ON t.client_id = c.client_id 

    AND t.created BETWEEN %s AND %s

LEFT JOIN ost_timelog tl ON t.ticket_id = tl.ticket_id

LEFT JOIN %s s ON tl.staff_id = s.staff_id

LEFT JOIN %s s2 ON tl.staff_id = s2.staff_id

GROUP BY c.client_id, c.account_name

ORDER BY c.account_name ASC",

    CLIENT_TABLE,

    TICKET_TABLE,

    db_input($start_date),

    db_input($end_date),

    STAFF_TABLE,

    STAFF_TABLE

);



// Log de la requête SQL

//olfakerror_log("SQL Query: " . $stats_sql);



// Exécution de la requête avec la connexion explicite

$stats_result = db_query($stats_sql, $dblink);

if (!$stats_result) {

    error_log("SQL Error: " . db_error());

    error_log("Last SQL Query: " . $stats_sql);

}



$client_stats = array();

if ($stats_result) {

    while ($row = db_fetch_array($stats_result)) {

        $client_stats[$row['client_id']] = $row;

    }

}



// Log du nombre de résultats

//olfakerror_log("Number of results: " . count($client_stats));



// Debug: Afficher les données brutes

//olfakerror_log("Raw data: " . print_r($client_stats, true));



// Ajout des paramètres de tri

$sort_column = isset($_GET['sort']) ? $_GET['sort'] : 'account_name';

$sort_order = isset($_GET['order']) ? $_GET['order'] : 'asc';



// Fonction de tri

function sortStats($a, $b) {

    global $sort_column, $sort_order;

    $result = 0;

    

    switch($sort_column) {

        case 'account_name':

            $result = strcmp($a['account_name'], $b['account_name']);

            break;

        case 'total_tickets':

            $result = $a['total_tickets'] - $b['total_tickets'];

            break;

        case 'total_hours':

            $result = $a['total_hours'] - $b['total_hours'];

            break;

        case 'avg_hours':

            $result = $a['avg_hours_per_ticket'] - $b['avg_hours_per_ticket'];

            break;

        case 'total_trips':

            $result = $a['total_trips'] - $b['total_trips'];

            break;

        case 'total_flatrate':

            $result = $a['total_flatrate'] - $b['total_flatrate'];

            break;

        case 'tech_contributions':

            $result = $a['tech_contributions'] - $b['tech_contributions'];

            break;

    }

    

    return $sort_order === 'asc' ? $result : -$result;

}



// Tri du tableau de résultats

if (!empty($client_stats)) {

    uasort($client_stats, 'sortStats');

}



// Fonction pour générer les liens de tri

function getSortLink($column, $label) {

    global $sort_column, $sort_order, $start_date, $end_date, $view_mode;

    $new_order = ($sort_column === $column && $sort_order === 'asc') ? 'desc' : 'asc';

    $arrow = '';

    if ($sort_column === $column) {

        $arrow = $sort_order === 'asc' ? ' ↑' : ' ↓';

    }

    return sprintf(

        '<a href="?t=statistics&sort=%s&order=%s&start_date=%s&end_date=%s&view_mode=%s" class="sort-link %s">%s%s</a>',

        $column,

        $new_order,

        $start_date,

        $end_date,

        $view_mode,

        ($sort_column === $column ? 'active ' . $sort_order : ''),

        $label,

        $arrow

    );

}



?>



<div style="width: 100%; height: 600px; padding: 20px;">

    <div class="date-selector">

        <form method="GET" action="admin.php" class="date-form" id="statsForm">

            <input type="hidden" name="t" value="statistics">

            <div class="date-inputs">

                <input type="date" name="start_date" value="<?php echo $start_date; ?>" required id="start_date">

                <input type="date" name="end_date" value="<?php echo $end_date; ?>" required id="end_date">

                <div class="view-mode">

                    <label class="view-mode-label">Vue :</label>

                    <div class="view-mode-buttons">

                        <label class="mode-button">

                            <input type="radio" name="view_mode" value="auto" <?php echo $view_mode === 'auto' ? 'checked' : ''; ?>>

                            <span>Auto</span>

                        </label>

                        <label class="mode-button">

                            <input type="radio" name="view_mode" value="daily" <?php echo $view_mode === 'daily' ? 'checked' : ''; ?>>

                            <span>Jour</span>

                        </label>

                        <label class="mode-button">

                            <input type="radio" name="view_mode" value="monthly" <?php echo $view_mode === 'monthly' ? 'checked' : ''; ?>>

                            <span>Mois</span>

                        </label>

                    </div>

                </div>

            </div>

            <button type="submit" class="action-button">Mettre à jour</button>

        </form>

    </div>



    <h2>Statistiques des tickets du <?php echo date('d/m/Y', strtotime($start_date)); ?> au <?php echo date('d/m/Y', strtotime($end_date)); ?></h2>

    <canvas id="statsChart"></canvas>

</div>



<!-- New statistics table -->

<div class="stats-container">

    <h2>Statistiques détaillées par client</h2>

    <?php if (empty($client_stats)): ?>

        <div class="alert alert-info">Aucune donnée trouvée pour la période sélectionnée.</div>

    <?php else: ?>

    <div class="stats-table-wrapper">

        <table class="stats-table">

            <thead>

                <tr>

                    <th><?php echo getSortLink('account_name', 'Client'); ?></th>

                    <th><?php echo getSortLink('total_tickets', 'Tickets'); ?></th>

                    <th><?php echo getSortLink('total_hours', 'Heures totales'); ?></th>

                    <th><?php echo getSortLink('avg_hours', 'Moyenne h/ticket'); ?></th>

                    <th><?php echo getSortLink('total_trips', 'Déplacements'); ?></th>

                    <th><?php echo getSortLink('total_flatrate', 'Flatrate'); ?></th>

                    <th>Techniciens</th>

                    <th><?php echo getSortLink('tech_contributions', 'Interventions'); ?></th>

                </tr>

            </thead>

            <tbody>

                <?php foreach ($client_stats as $stat): 

                    $avg_hours = round($stat['avg_hours_per_ticket'], 2);

                    $total_hours = round($stat['total_hours'], 2);

                ?>

                <tr>

                    <td><?php echo Format::htmlchars($stat['account_name']); ?></td>

                    <td><?php echo $stat['total_tickets']; ?></td>

                    <td><?php echo $total_hours; ?>h</td>

                    <td><?php echo $avg_hours; ?>h</td>

                    <td><?php echo $stat['total_trips']; ?></td>

                    <td class="<?php echo $stat['total_flatrate'] > 0 ? 'flatrate-count' : 'flatrate-zero'; ?>">

                        <?php echo $stat['total_flatrate']; ?>

                    </td>

                    <td><?php echo Format::htmlchars($stat['all_techs']); ?></td>

                    <td><?php echo $stat['tech_contributions']; ?></td>

                </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>

    <?php endif; ?>

</div>



<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>

document.addEventListener('DOMContentLoaded', function() {

    const ctx = document.getElementById('statsChart').getContext('2d');

    const chart = new Chart(ctx, {

        type: 'line',

        data: {

            labels: <?php echo json_encode(array_map(function($date) use ($should_show_monthly) {

                return $should_show_monthly ? 

                    date('m/Y', strtotime($date)) : 

                    date('d/m/Y', strtotime($date));

            }, $dates)); ?>,

            datasets: <?php echo json_encode($datasets); ?>

        },

        options: {

            responsive: true,

            maintainAspectRatio: false,

            plugins: {

                title: {

                    display: true,

                    text: 'Évolution des tickets par client',

                    font: {

                        size: 16

                    }

                },

                legend: {

                    position: 'right',

                    labels: {

                        boxWidth: 12

                    }

                }

            },

            scales: {

                y: {

                    beginAtZero: true,

                    title: {

                        display: true,

                        text: 'Nombre de tickets'

                    }

                },

                x: {

                    title: {

                        display: true,

                        text: <?php echo json_encode($should_show_monthly ? 'Mois' : 'Date'); ?>

                    }

                }

            }

        }

    });



    // Fonction pour calculer la différence en mois

    function getMonthsDifference(date1, date2) {

        const d1 = new Date(date1);

        const d2 = new Date(date2);

        return (d2.getFullYear() - d1.getFullYear()) * 12 + (d2.getMonth() - d1.getMonth());

    }



    // Mettre à jour automatiquement le mode de vue en fonction des dates

    function updateViewMode() {

        const startDate = document.getElementById('start_date').value;

        const endDate = document.getElementById('end_date').value;

        const monthsDiff = getMonthsDifference(startDate, endDate);

        const autoRadio = document.querySelector('input[value="auto"]');

        

        if (autoRadio.checked) {

            const viewModeText = document.querySelector('.current-view-mode');

            if (monthsDiff >= 2) {

                viewModeText.textContent = '(Vue par mois)';

            } else {

                viewModeText.textContent = '(Vue par jour)';

            }

        }

    }



    // Écouter les changements de dates

    document.getElementById('start_date').addEventListener('change', updateViewMode);

    document.getElementById('end_date').addEventListener('change', updateViewMode);

});



// Fonction pour convertir le format de date

function convertDateFormat(inputDate) {

    const parts = inputDate.split('/');

    if (parts.length === 3) {

        // Convertit DD/MM/YYYY en YYYY-MM-DD pour l'input type="date"

        return `${parts[2]}-${parts[1]}-${parts[0]}`;

    }

    return inputDate;

}



function formatDateForDisplay(inputDate) {

    const date = new Date(inputDate);

    return date.toLocaleDateString('fr-FR', {

        day: '2-digit',

        month: '2-digit',

        year: 'numeric'

    });

}



// Initialisation des inputs de date

document.addEventListener('DOMContentLoaded', function() {

    const startDateInput = document.getElementById('start_date');

    const endDateInput = document.getElementById('end_date');



    function setupDateInput(input, labelText) {

        if (!input) return;



        // Créer le conteneur principal

        const container = document.createElement('div');

        container.className = 'date-container';



        // Créer le label

        const label = document.createElement('span');

        label.className = 'date-label';

        label.textContent = labelText;



        // Créer l'élément d'affichage

        const displayElement = document.createElement('input');

        displayElement.type = 'text';

        displayElement.className = 'date-display';

        displayElement.value = formatDateForDisplay(input.value);

        displayElement.readOnly = true;



        // Créer le sélecteur de date

        const datePickerInput = document.createElement('input');

        datePickerInput.type = 'date';

        datePickerInput.value = input.value;

        datePickerInput.className = 'date-picker';



        // Cacher l'input original

        input.type = 'hidden';



        // Assembler les éléments

        container.appendChild(label);

        container.appendChild(displayElement);

        container.appendChild(datePickerInput);



        // Remplacer l'input original

        input.parentNode.replaceChild(container, input);

        container.appendChild(input);



        // Gérer les événements

        function openDatePicker() {

            datePickerInput.focus();

            datePickerInput.click();

        }



        // Ajouter les événements de clic sur le conteneur et l'affichage

        container.addEventListener('click', openDatePicker);

        displayElement.addEventListener('click', openDatePicker);



        // Gérer le changement de date

        datePickerInput.addEventListener('change', function(e) {

            const newDate = e.target.value;

            input.value = newDate;

            displayElement.value = formatDateForDisplay(newDate);

        });



        // Empêcher la propagation du clic sur le date picker

        datePickerInput.addEventListener('click', function(e) {

            e.stopPropagation();

        });

    }



    setupDateInput(startDateInput, 'Du :');

    setupDateInput(endDateInput, 'Au :');

});

</script>



<style>

h2 {

    text-align: center;

    margin-bottom: 20px;

    color: #2a2a2a;

}



.date-selector {

    margin-bottom: 30px;

    padding: 15px;

    background: #f8f9fa;

    border-radius: 8px;

}



.date-form {

    display: flex;

    align-items: center;

    gap: 20px;

}



.date-inputs {

    display: flex;

    align-items: center;

    gap: 15px;

}



.date-inputs label {

    display: flex;

    align-items: center;

    gap: 10px;

}



.date-inputs input[type="date"] {

    padding: 5px;

    border: 1px solid #ccc;

    border-radius: 4px;

}



.view-mode {

    display: flex;

    align-items: center;

    gap: 10px;

}



.view-mode-buttons {

    display: flex;

    gap: 5px;

}



.mode-button {

    cursor: pointer;

    padding: 5px 10px;

    border: 1px solid #ddd;

    border-radius: 4px;

    background: #fff;

}



.mode-button input[type="radio"] {

    display: none;

}



.mode-button input[type="radio"]:checked + span {

    font-weight: bold;

    color: #007bff;

}



.action-button {

    padding: 8px 16px;

    background: #007bff;

    color: white;

    border: none;

    border-radius: 4px;

    cursor: pointer;

}



.action-button:hover {

    background: #0056b3;

}



.current-view-mode {

    font-size: 12px;

    color: #666;

    margin-left: 5px;

}



.stats-container {

    margin: 20px;

    padding: 20px;

    background: #fff;

    border-radius: 8px;

    box-shadow: 0 2px 4px rgba(0,0,0,0.1);

}



.stats-container h2 {

    padding: 20px;

    margin: 0;

    background: #f8f9fa;

    border-bottom: 1px solid #e9ecef;

}



.stats-table-wrapper {

    overflow-x: auto;

    margin-top: 20px;

}



.stats-table {

    width: 100%;

    border-collapse: collapse;

    margin-top: 10px;

}



.stats-table th,

.stats-table td {

    padding: 12px;

    text-align: left;

    border-bottom: 1px solid #eee;

}



.stats-table th {

    background-color: #f8f9fa;

    font-weight: 600;

    color: #495057;

}



.stats-table tr:hover {

    background-color: #f8f9fa;

}



.stats-table td {

    color: #212529;

}



.alert {

    padding: 15px;

    margin-bottom: 20px;

    border: 1px solid transparent;

    border-radius: 4px;

}



.alert-info {

    color: #0c5460;

    background-color: #d1ecf1;

    border-color: #bee5eb;

}



/* Ajout des styles pour les liens de tri */

.sort-link {

    color: #495057;

    text-decoration: none;

    display: inline-flex;

    align-items: center;

    font-weight: 600;

}



.sort-link:hover {

    color: #007bff;

}



.sort-link.active {

    color: #007bff;

}



.sort-link.active.asc::after {

    content: " ↑";

}



.sort-link.active.desc::after {

    content: " ↓";

}



/* Ajout du style pour le flatrate */

.flatrate-count {

    color: #dc3545;

    font-weight: bold;

}



.flatrate-zero {

    color: inherit;

    font-weight: normal;

}



/* Styles pour les inputs de date */

.date-container {

    position: relative;

    display: inline-flex;

    align-items: center;

    cursor: pointer;

}



.date-display {

    padding: 6px 12px;

    border: 1px solid #ced4da;

    border-radius: 4px;

    background-color: #fff;

    cursor: pointer;

    width: 120px;

    user-select: none;

}



.date-display:hover {

    background-color: #f8f9fa;

}



.date-picker {

    position: absolute;

    top: 0;

    left: 0;

    width: 100%;

    height: 100%;

    opacity: 0;

    cursor: pointer;

    z-index: 1;

}



/* Icône de calendrier */

.date-container::after {

    content: "📅";

    position: absolute;

    right: 10px;

    top: 50%;

    transform: translateY(-50%);

    pointer-events: none;

    font-size: 16px;

}



.date-label {

    margin-right: 8px;

    user-select: none;

}

</style> 