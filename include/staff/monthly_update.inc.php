<?php
if(!defined('OSTADMININC') || !$thisuser->isadmin()) die('Access Denied');

// Pas de titre ici car il est déjà affiché dans invoicing.inc.php
?>

<!-- Monthly Update - Display of all active clients -->
<div>
	<h2>Monthly Update - All Active Clients</h2>
	<p>This page displays information for all active clients with their service counters.</p>
	
	<!-- Save All Button -->
	<div style="text-align: center; margin: 20px 0; padding: 15px; background: #f8f9fa; border-radius: 5px;">
		<button id="save-all-btn" onclick="saveAllChanges()" style="background: #28a745; color: white; padding: 12px 30px; border: none; border-radius: 5px; font-size: 16px; font-weight: bold; cursor: pointer;">
			💾 SAVE ALL CHANGES
		</button>
		<div id="save-status" style="margin-top: 10px; font-size: 14px;"></div>
	</div>
</div>

<style>
/* Table styling to match the image */
.monthly-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12px;
    margin-bottom: 20px;
}

.monthly-table th {
    border: 1px solid #000;
    padding: 8px;
    background: #f8f9fa;
    font-weight: bold;
    text-align: center;
    font-size: 11px;
}

.monthly-table td {
    border: 1px solid #000;
    padding: 6px;
    text-align: center;
    vertical-align: middle;
}

.monthly-table input[type="text"] {
    width: 100%;
    padding: 2px;
    font-size: 11px;
    border: none;
    text-align: center;
    background: transparent;
}

.monthly-table input[type="text"]:focus {
    background: #fff;
    border: 1px solid #007bff;
    outline: none;
}

.company-name {
    font-weight: bold;
    text-align: left;
    padding-left: 10px;
}

@media print {
    #save-all-btn, .monthly-table input[type="text"] {
        display: none !important;
    }
    
    .monthly-table td {
        background: white !important;
    }
}
</style>

<script>
// Variables pour stocker les changements
let changes = {};

// Fonction pour détecter les changements
function detectChanges() {
    const inputs = document.querySelectorAll('input[type="text"]');
    inputs.forEach(input => {
        const originalValue = input.getAttribute('data-original');
        const currentValue = input.value;
        const fieldId = input.id;
        
        if (originalValue !== currentValue) {
            changes[fieldId] = {
                field: fieldId.split('-')[0],
                clientId: fieldId.split('-')[2],
                value: currentValue,
                original: originalValue
            };
        } else {
            delete changes[fieldId];
        }
    });
    
    // Mettre à jour le bouton SAVE ALL
    const saveBtn = document.getElementById('save-all-btn');
    const saveStatus = document.getElementById('save-status');
    
    if (Object.keys(changes).length > 0) {
        saveBtn.style.background = '#dc3545';
        saveBtn.textContent = `💾 SAVE ALL CHANGES (${Object.keys(changes).length})`;
        saveStatus.innerHTML = `<span style="color: #dc3545;">⚠️ ${Object.keys(changes).length} changes detected</span>`;
    } else {
        saveBtn.style.background = '#28a745';
        saveBtn.textContent = '💾 SAVE ALL CHANGES';
        saveStatus.innerHTML = '<span style="color: #28a745;">✅ All changes saved</span>';
    }
}

// Fonction pour sauvegarder tous les changements
function saveAllChanges() {
    if (Object.keys(changes).length === 0) {
        alert('No changes to save!');
        return;
    }
    
    const saveBtn = document.getElementById('save-all-btn');
    const saveStatus = document.getElementById('save-status');
    
    saveBtn.disabled = true;
    saveBtn.textContent = '⏳ Saving...';
    saveStatus.innerHTML = '<span style="color: #ffc107;">⏳ Saving changes...</span>';
    
    let savedCount = 0;
    let errorCount = 0;
    const totalChanges = Object.keys(changes).length;
    
    // Sauvegarder chaque changement
    const promises = Object.values(changes).map(change => {
        return new Promise((resolve) => {
            const xhr = new XMLHttpRequest();
            xhr.open('POST', 'admin.php?t=invoicing&a=update_field', true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4) {
                    if (xhr.status === 200 && xhr.responseText === 'success') {
                        savedCount++;
                        // Mettre à jour la valeur originale
                        const input = document.getElementById(`${change.field}-input-${change.clientId}`);
                        if (input) {
                            input.setAttribute('data-original', change.value);
                        }
                    } else {
                        errorCount++;
                    }
                    resolve();
                }
            };
            xhr.send(`field=${change.field}&value=${encodeURIComponent(change.value)}&client_id=${change.clientId}`);
        });
    });
    
    // Attendre que tous les changements soient sauvegardés
    Promise.all(promises).then(() => {
        saveBtn.disabled = false;
        
        if (errorCount === 0) {
            saveBtn.style.background = '#28a745';
            saveBtn.textContent = '💾 SAVE ALL CHANGES';
            saveStatus.innerHTML = `<span style="color: #28a745;">✅ Successfully saved ${savedCount} changes!</span>`;
            changes = {};
        } else {
            saveBtn.style.background = '#dc3545';
            saveBtn.textContent = '💾 SAVE ALL CHANGES';
            saveStatus.innerHTML = `<span style="color: #dc3545;">❌ Error: ${errorCount} changes failed to save</span>`;
        }
        
        // Réinitialiser le statut après 3 secondes
        setTimeout(() => {
            if (Object.keys(changes).length === 0) {
                saveStatus.innerHTML = '<span style="color: #28a745;">✅ All changes saved</span>';
            }
        }, 3000);
    });
}

// Écouter les changements sur les inputs
document.addEventListener('input', function(e) {
    if (e.target.tagName === 'INPUT' && e.target.type === 'text') {
        detectChanges();
    }
});

// Solution pour masquer les inputs lors de l'impression
window.originalSmartPrint = window.SmartPrint;

window.SmartPrint = function(elementId) {
    // Masquer les inputs avant l'impression
    var element = document.getElementById(elementId);
    if (element) {
        var inputs = element.querySelectorAll('input[type="text"]');
        inputs.forEach(function(input) {
            input.style.display = 'none';
        });
    }
    
    // Appeler la fonction SmartPrint originale
    window.originalSmartPrint(elementId);
};

// Intercepter l'ouverture de l'aperçu d'impression (Ctrl+P)
window.addEventListener('keydown', function(e) {
    if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
        e.preventDefault();
        var inputs = document.querySelectorAll('input[type="text"]');
        inputs.forEach(function(input) {
            input.style.display = 'none';
        });
        setTimeout(function() {
            window.print();
        }, 100);
    }
});

// Écouter les événements d'impression
window.addEventListener('beforeprint', function() {
    var inputs = document.querySelectorAll('input[type="text"]');
    inputs.forEach(function(input) {
        input.style.display = 'none';
    });
});

window.addEventListener('afterprint', function() {
    var inputs = document.querySelectorAll('input[type="text"]');
    inputs.forEach(function(input) {
        input.style.display = 'inline';
    });
});
</script>

<!-- Main table structure -->
<table class="monthly-table">
	<thead>
		<tr>
			<th>Company</th>
			<th>Server(s)</th>
			<th>Workstation(s)</th>
			<th>No Name(s)</th>
			<th>Guardz</th>
			<th>VoIP</th>
			<th>Storage</th>
		</tr>
	</thead>
	<tbody>
		<?php
		// Récupérer tous les clients actifs
		$active_clients = db_query('SELECT client_id, account_name, atera_id FROM '.CLIENT_TABLE.' WHERE status!="0" AND status!="2" AND status!="3" ORDER BY account_name ASC');

		while($client = mysqli_fetch_array($active_clients)){
			$client_id = $client['client_id'];
			$account_name = $client['account_name'];
			$atera_id = $client['atera_id'];
			
			// Récupérer les données ATERA pour ce client
			$summary3 = array();
			if($atera_id){
				$summary3 = getAteraAgentsFull($atera_id);
			}
			
			// Récupérer les valeurs des champs éditables
			$voip_value = getClientVoIP($client_id);
			$guardz_value = getClientGuardz($client_id);
			$storage_value = getClientStorage($client_id);
			
			// Vérifier si on doit afficher cette ligne (au moins une valeur non-nulle)
			$show_row = ($voip_value != '0' && $voip_value != '') || 
						($guardz_value != '0' && $guardz_value != '') || 
						($storage_value != '0' && $storage_value != '');
			
			// Si toutes les valeurs sont 0, on skip cette ligne
			if (!$show_row) {
				continue;
			}
		?>
		<tr>
			<td class="company-name"><?=htmlspecialchars($account_name)?></td>
			<td><?=$summary3['OSType']['Server']||$summary3['OSType']['Domain Controller']?$summary3['OSType']['Server']+$summary3['OSType']['Domain Controller']:0?></td>
			<td><?=$summary3['OSType']['Work Station']?$summary3['OSType']['Work Station']:0?></td>
			<td><?=$summary3['OSType']['No Name(s)']?$summary3['OSType']['No Name(s)'].' ('.$summary3['AgentName']['No Name(s)'].')':0?></td>
			<td>
				<input type="text" id="guardz-input-<?=$client_id?>" value="<?=htmlspecialchars($guardz_value)?>" data-original="<?=htmlspecialchars($guardz_value)?>" />
			</td>
			<td>
				<input type="text" id="voip-input-<?=$client_id?>" value="<?=htmlspecialchars($voip_value)?>" data-original="<?=htmlspecialchars($voip_value)?>" />
			</td>
			<td>
				<input type="text" id="storage-input-<?=$client_id?>" value="<?=htmlspecialchars($storage_value)?>" data-original="<?=htmlspecialchars($storage_value)?>" />
			</td>
		</tr>
		<?php
		}
		?>
	</tbody>
</table>

<!-- Print button -->
<div style="text-align: right; margin: 15px 0;">
	<a href="#" onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('monthly-print')" style="color:#FFF;">Print Monthly Update</a>
	<img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0" onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('monthly-print')" />
</div>

<!-- Print container -->
<div id="monthly-print" style="display: none;">
	<table class="monthly-table">
		<thead>
			<tr>
				<th>Company</th>
				<th>Server(s)</th>
				<th>Workstation(s)</th>
				<th>No Name(s)</th>
				<th>Guardz</th>
				<th>VoIP</th>
				<th>Storage</th>
			</tr>
		</thead>
		<tbody>
			<?php
			// Récupérer à nouveau tous les clients actifs pour l'impression
			$active_clients_print = db_query('SELECT client_id, account_name, atera_id FROM '.CLIENT_TABLE.' WHERE status!="0" AND status!="2" AND status!="3" ORDER BY account_name ASC');
			
			while($client = mysqli_fetch_array($active_clients_print)){
				$client_id = $client['client_id'];
				$account_name = $client['account_name'];
				$atera_id = $client['atera_id'];
				
				// Récupérer les données ATERA pour ce client
				$summary3 = array();
				if($atera_id){
					$summary3 = getAteraAgentsFull($atera_id);
				}
				
				// Récupérer les valeurs des champs éditables
				$voip_value = getClientVoIP($client_id);
				$guardz_value = getClientGuardz($client_id);
				$storage_value = getClientStorage($client_id);
				
				// Vérifier si on doit afficher cette ligne (au moins une valeur non-nulle)
				$show_row = ($voip_value != '0' && $voip_value != '') || 
							($guardz_value != '0' && $guardz_value != '') || 
							($storage_value != '0' && $storage_value != '');
				
				// Si toutes les valeurs sont 0, on skip cette ligne
				if (!$show_row) {
					continue;
				}
			?>
			<tr>
				<td class="company-name"><?=htmlspecialchars($account_name)?></td>
				<td><?=$summary3['OSType']['Server']||$summary3['OSType']['Domain Controller']?$summary3['OSType']['Server']+$summary3['OSType']['Domain Controller']:0?></td>
				<td><?=$summary3['OSType']['Work Station']?$summary3['OSType']['Work Station']:0?></td>
				<td><?=$summary3['OSType']['No Name(s)']?$summary3['OSType']['No Name(s)'].' ('.$summary3['AgentName']['No Name(s)'].')':0?></td>
				<td><?=htmlspecialchars($guardz_value)?></td>
				<td><?=htmlspecialchars($voip_value)?></td>
				<td><?=htmlspecialchars($storage_value)?></td>
			</tr>
			<?php
			}
			?>
		</tbody>
	</table>
</div> 