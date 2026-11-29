<?php
/*********************************************************************
    admin_mfa_wrapper.php

    Wrapper pour intégrer la gestion MFA SMTP dans le système admin OSTicket
    
    Compumatik - 2025
**********************************************************************/

require_once('staff.inc.php');

// Vérifier que l'utilisateur est admin
if(!$thisuser->isAdmin()) {
    Header('Location: login.php');
    exit;
}

// Définir les constantes exactement comme admin.php
define('OSTADMININC',TRUE);   // checked by admin include files
define('ADMINPAGE',TRUE);     // Used by the header to swap menus.

// Recréer la navigation en mode admin (comme admin.php)
$nav = new StaffNav('admin');

// Configurer la navigation Staff avec tous les sous-menus
$nav->setTabActive('staff');
$nav->addSubMenu(array('desc'=>'Staff Members','href'=>'admin.php?t=staff','iconclass'=>'users'));
$nav->addSubMenu(array('desc'=>'Add New User','href'=>'admin.php?t=staff&a=new','iconclass'=>'newuser'));
$nav->addSubMenu(array('desc'=>'User Groups','href'=>'admin.php?t=groups','iconclass'=>'groups'));
$nav->addSubMenu(array('desc'=>'Add New Group','href'=>'admin.php?t=groups&a=new','iconclass'=>'newgroup'));
$nav->addSubMenu(array('desc'=>'Departments','href'=>'admin.php?t=depts','iconclass'=>'departments'));
$nav->addSubMenu(array('desc'=>'Add New Dept.','href'=>'admin.php?t=depts&a=new','iconclass'=>'newDepartment'));
$nav->addSubMenu(array('desc'=>'MFA','href'=>'admin_mfa_wrapper.php?action=edit&id=1','iconclass'=>'settings','title'=>'Configuration MFA'));

// Inclure le header maintenant que la navigation est configurée
$page_title = 'Configuration MFA';
include_once(INCLUDE_DIR.'staff/header.inc.php');

?>

<div class="tab_content" id="mfa_smtp_config">
    <?php
    // Traitement des actions (similaire à admin_mfa_smtp.php)
    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    $msg = '';
    $error = '';

    switch($action) {
        case 'add':
            if($_POST) {
                $host = $_POST['host'];
                $port = (int)$_POST['port'];
                $username = $_POST['username'];
                $password = $_POST['password'];
                $encryption = $_POST['encryption'];
                $from_email = $_POST['from_email'];
                $from_name = $_POST['from_name'];
                $reply_to_email = $_POST['reply_to_email'];
                $reply_to_name = $_POST['reply_to_name'];
                $timeout = (int)$_POST['timeout'];
                $mfa_frequency_days = (int)$_POST['mfa_frequency_days'];
                
                $sql = "INSERT INTO ost_mfa_credential 
                        (host, port, username, password, encryption, from_email, from_name, reply_to_email, reply_to_name, timeout, mfa_frequency_days, active) 
                        VALUES (".db_input($host).", ".db_input($port).", ".db_input($username).", ".db_input($password).", 
                        ".db_input($encryption).", ".db_input($from_email).", ".db_input($from_name).", 
                        ".db_input($reply_to_email).", ".db_input($reply_to_name).", ".db_input($timeout).", ".db_input($mfa_frequency_days).", 0)";
                
                if(db_query($sql)) {
                    $msg = 'Configuration SMTP ajoutée avec succès';
                } else {
                    $error = 'Erreur lors de l\'ajout de la configuration';
                }
            }
            break;
            
        case 'edit':
            if($_POST && isset($_POST['id'])) {
                $id = (int)$_POST['id'];
                $host = $_POST['host'];
                $port = (int)$_POST['port'];
                $username = $_POST['username'];
                $password = $_POST['password'];
                $encryption = $_POST['encryption'];
                $from_email = $_POST['from_email'];
                $from_name = $_POST['from_name'];
                $reply_to_email = $_POST['reply_to_email'];
                $reply_to_name = $_POST['reply_to_name'];
                $timeout = (int)$_POST['timeout'];
                $mfa_frequency_days = (int)$_POST['mfa_frequency_days'];
                
                $sql = "UPDATE ost_mfa_credential SET 
                        host=".db_input($host).", port=".db_input($port).", username=".db_input($username).", 
                        password=".db_input($password).", encryption=".db_input($encryption).", 
                        from_email=".db_input($from_email).", from_name=".db_input($from_name).", 
                        reply_to_email=".db_input($reply_to_email).", reply_to_name=".db_input($reply_to_name).", 
                        timeout=".db_input($timeout).", mfa_frequency_days=".db_input($mfa_frequency_days).", 
                        updated=NOW() WHERE id=".db_input($id);
                
                if(db_query($sql)) {
                    $msg = 'Configuration SMTP mise à jour avec succès';
                } else {
                    $error = 'Erreur lors de la mise à jour de la configuration';
                }
            }
            break;
            
        case 'delete':
            if(isset($_GET['id'])) {
                $id = (int)$_GET['id'];
                $sql = "DELETE FROM ost_mfa_credential WHERE id=".db_input($id);
                if(db_query($sql)) {
                    $msg = 'Configuration supprimée avec succès';
                } else {
                    $error = 'Erreur lors de la suppression de la configuration';
                }
            }
            break;
            
        case 'activate':
            if(isset($_GET['id'])) {
                $id = (int)$_GET['id'];
                // Désactiver toutes les configurations
                db_query("UPDATE ost_mfa_credential SET active=0");
                // Activer la configuration sélectionnée
                $sql = "UPDATE ost_mfa_credential SET active=1, updated=NOW() WHERE id=".db_input($id);
                if(db_query($sql)) {
                    $msg = 'Configuration activée avec succès';
                } else {
                    $error = 'Erreur lors de l\'activation de la configuration';
                }
            }
            break;
            
        case 'test':
            if(isset($_GET['id']) && isset($_POST['test_email'])) {
                $id = (int)$_GET['id'];
                $test_email = $_POST['test_email'];
                
                // Récupérer la configuration
                $sql = "SELECT * FROM ost_mfa_credential WHERE id=".db_input($id);
                $res = db_query($sql);
                $config = db_fetch_array($res);
                
                if(!$config) {
                    $error = 'Configuration non trouvée';
                    break;
                }
                
                // Tester l'envoi
                require_once(INCLUDE_DIR.'phpmailer/src/PHPMailer.php');
                require_once(INCLUDE_DIR.'phpmailer/src/SMTP.php');
                require_once(INCLUDE_DIR.'phpmailer/src/Exception.php');
                
                try {
                    $mail = new PHPMailer\PHPMailer\PHPMailer();
                    $mail->isSMTP();
                    $mail->Host = $config['host'];
                    $mail->Port = $config['port'];
                    $mail->Username = $config['username'];
                    $mail->Password = $config['password'];
                    $mail->SMTPAuth = true;
                    $mail->SMTPSecure = $config['encryption'];
                    $mail->Timeout = $config['timeout'];
                    
                    $mail->setFrom($config['from_email'], $config['from_name']);
                    $mail->addAddress($test_email);
                    
                    if ($config['reply_to_email']) {
                        $mail->addReplyTo($config['reply_to_email'], $config['reply_to_name']);
                    }
                    
                    $mail->isHTML(true);
                    $mail->Subject = 'Test Configuration SMTP MFA - ' . $config['from_name'];
                    $mail->Body = '<h2>Test de configuration SMTP</h2><p>Si vous recevez ce mail, la configuration SMTP fonctionne correctement.</p><p>Configuration testée: ' . $config['host'] . ':' . $config['port'] . '</p>';
                    
                    if($mail->send()) {
                        $msg = 'Test d\'envoi réussi ! Vérifiez votre boîte email.';
                    } else {
                        $error = 'Échec du test d\'envoi: ' . $mail->ErrorInfo;
                    }
                    
                } catch (Exception $e) {
                    $error = 'Erreur lors du test: ' . $e->getMessage();
                }
            }
            break;
    }

    // Récupérer toutes les configurations
    $sql = "SELECT * FROM ost_mfa_credential ORDER BY active DESC, updated DESC";
    $res = db_query($sql);
    $configs = [];
    while($row = db_fetch_array($res)) {
        $configs[] = $row;
    }

    // Configuration à éditer
    $edit_config = null;
    if($action == 'edit' && isset($_GET['id'])) {
        $edit_id = (int)$_GET['id'];
        $sql = "SELECT * FROM ost_mfa_credential WHERE id=".db_input($edit_id);
        $res = db_query($sql);
        $edit_config = db_fetch_array($res);
        
        // Si la configuration demandée n'existe pas, charger la première disponible
        if(!$edit_config && !empty($configs)) {
            $edit_config = $configs[0];
        }
    } elseif(!$action && !empty($configs)) {
        // Charger par défaut la première configuration (ID 1 ou la première disponible)
        $edit_config = $configs[0]; // Première configuration dans la liste
    }
    ?>

    <!-- Messages d'état -->
    <?php if($msg) { ?>
        <div class="msg">
            <p style="color: green;"><?php echo $msg; ?></p>
        </div>
    <?php } ?>
    <?php if($error) { ?>
        <div class="msg">
            <p style="color: red;"><?php echo $error; ?></p>
        </div>
    <?php } ?>

    <h2>Configuration MFA</h2>
    <em>Gérez les paramètres SMTP pour l'envoi des codes de vérification MFA</em>
    <span style="float: right;">
        <a href="admin_mfa_help.php" class="button" style="font-size: 12px;">📖 Aide</a>
    </span>
    <br><br>

    <!-- Formulaire d'ajout/modification -->
    <form method="post" action="admin_mfa_wrapper.php">
        <input type="hidden" name="action" value="<?php echo $edit_config ? 'edit' : 'add'; ?>">
        <?php if($edit_config) { ?>
            <input type="hidden" name="id" value="<?php echo $edit_config['id']; ?>">
        <?php } ?>
        
        <table width="100%" cellpadding="1" cellspacing="0" border="0" class="tform">
            <tbody>
                <tr>
                    <th colspan="2">
                        <h3><?php echo $edit_config ? 'Modifier la configuration SMTP' : 'Ajouter une nouvelle configuration'; ?></h3>
                    </th>
                </tr>
                <tr>
                    <td width="180"><strong>Serveur SMTP:</strong></td>
                    <td><input type="text" name="host" value="<?php echo $edit_config['host'] ?? 'mail.smtp2go.com'; ?>" size="40" required></td>
                </tr>
                <tr>
                    <td><strong>Port:</strong></td>
                    <td>
                        <select name="port">
                            <option value="25" <?php echo ($edit_config['port'] ?? 2525) == 25 ? 'selected' : ''; ?>>25 (Standard)</option>
                            <option value="587" <?php echo ($edit_config['port'] ?? 2525) == 587 ? 'selected' : ''; ?>>587 (Submission)</option>
                            <option value="465" <?php echo ($edit_config['port'] ?? 2525) == 465 ? 'selected' : ''; ?>>465 (SSL/TLS)</option>
                            <option value="2525" <?php echo ($edit_config['port'] ?? 2525) == 2525 ? 'selected' : ''; ?>>2525 (Alternative)</option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <td><strong>Nom d'utilisateur:</strong></td>
                    <td><input type="text" name="username" value="<?php echo $edit_config['username'] ?? ''; ?>" size="40" required placeholder="compu-mfa"></td>
                </tr>
                <tr>
                    <td><strong>Mot de passe:</strong></td>
                    <td><input type="password" name="password" value="<?php echo $edit_config['password'] ?? ''; ?>" size="40" required></td>
                </tr>
                <tr>
                    <td><strong>Chiffrement:</strong></td>
                    <td>
                        <select name="encryption">
                            <option value="tls" <?php echo ($edit_config['encryption'] ?? 'tls') == 'tls' ? 'selected' : ''; ?>>TLS/STARTTLS</option>
                            <option value="ssl" <?php echo ($edit_config['encryption'] ?? 'tls') == 'ssl' ? 'selected' : ''; ?>>SSL</option>
                            <option value="none" <?php echo ($edit_config['encryption'] ?? 'tls') == 'none' ? 'selected' : ''; ?>>Aucun</option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <td><strong>Email expéditeur:</strong></td>
                    <td><input type="email" name="from_email" value="<?php echo $edit_config['from_email'] ?? ''; ?>" size="40" required placeholder="compu-mfa@compumatik.com"></td>
                </tr>
                <tr>
                    <td><strong>Nom expéditeur:</strong></td>
                    <td><input type="text" name="from_name" value="<?php echo $edit_config['from_name'] ?? ''; ?>" size="40" required placeholder="Compumatik MFA"></td>
                </tr>
                <tr>
                    <td><strong>Email de réponse:</strong></td>
                    <td><input type="email" name="reply_to_email" value="<?php echo $edit_config['reply_to_email'] ?? ''; ?>" size="40" placeholder="noreply@compumatik.com"></td>
                </tr>
                <tr>
                    <td><strong>Nom de réponse:</strong></td>
                    <td><input type="text" name="reply_to_name" value="<?php echo $edit_config['reply_to_name'] ?? ''; ?>" size="40" placeholder="Compumatik Support"></td>
                </tr>
                <tr>
                    <td><strong>Timeout (sec):</strong></td>
                    <td><input type="number" name="timeout" value="<?php echo $edit_config['timeout'] ?? 30; ?>" min="10" max="300" required></td>
                </tr>
                <tr>
                    <td><strong>Fréquence de MFA (jours):</strong></td>
                    <td><input type="number" name="mfa_frequency_days" value="<?php echo $edit_config['mfa_frequency_days'] ?? 7; ?>" min="1" max="365" required></td>
                </tr>
                <tr>
                    <td colspan="2" style="text-align: center;">
                        <input type="submit" value="<?php echo $edit_config ? 'Modifier' : 'Ajouter'; ?>" class="button">
                        <?php if($edit_config) { ?>
                            <a href="admin_mfa_wrapper.php" class="button">Annuler</a>
                        <?php } ?>
                    </td>
                </tr>
            </tbody>
        </table>
    </form>

    <br><br>

    <!-- Liste des configurations existantes -->
    <h3>Configurations existantes</h3>
    <table width="100%" cellpadding="1" cellspacing="0" border="0" class="tform">
        <thead>
            <tr>
                <th>ID</th>
                <th>Serveur</th>
                <th>Port</th>
                <th>Utilisateur</th>
                <th>Chiffrement</th>
                <th>Email expéditeur</th>
                <th>Fréquence MFA</th>
                <th>Statut</th>
                <th>Mise à jour</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($configs as $config) { ?>
                <tr style="<?php echo $config['active'] ? 'background-color: #e8f5e8;' : ''; ?>">
                    <td><?php echo $config['id']; ?></td>
                    <td><?php echo $config['host']; ?></td>
                    <td><?php echo $config['port']; ?></td>
                    <td><?php echo $config['username']; ?></td>
                    <td><?php echo strtoupper($config['encryption']); ?></td>
                    <td><?php echo $config['from_email']; ?></td>
                    <td><?php echo $config['mfa_frequency_days']; ?> jours</td>
                    <td><?php echo $config['active'] ? '<strong style="color: green;">ACTIVE</strong>' : 'Inactive'; ?></td>
                    <td><?php echo date('d/m/Y H:i', strtotime($config['updated'])); ?></td>
                    <td>
                        <a href="admin_mfa_wrapper.php?action=edit&id=<?php echo $config['id']; ?>">Modifier</a> |
                        <?php if(!$config['active']) { ?>
                            <a href="admin_mfa_wrapper.php?action=activate&id=<?php echo $config['id']; ?>" onclick="return confirm('Activer cette configuration ?');">Activer</a> |
                        <?php } ?>
                        <a href="admin_mfa_wrapper.php?action=test&id=<?php echo $config['id']; ?>" onclick="var email = prompt('Adresse email pour le test:', '<?php echo $thisuser->getEmail(); ?>'); if(email) { var form = document.createElement('form'); form.method = 'POST'; form.action = this.href; var input = document.createElement('input'); input.type = 'hidden'; input.name = 'test_email'; input.value = email; form.appendChild(input); document.body.appendChild(form); form.submit(); } return false;">Tester</a> |
                        <a href="admin_mfa_wrapper.php?action=delete&id=<?php echo $config['id']; ?>" onclick="return confirm('Supprimer cette configuration ?');" style="color: red;">Supprimer</a>
                    </td>
                </tr>
            <?php } ?>
        </tbody>
    </table>

    <div class="msg">
        <p><strong>Instructions:</strong></p>
        <ul>
            <li>Seule une configuration peut être active à la fois</li>
            <li>Utilisez le bouton "Tester" pour vérifier qu'une configuration fonctionne avant de l'activer</li>
            <li>La configuration active est utilisée pour tous les envois de codes MFA</li>
            <li>En cas d'échec d'envoi, le système utilisera automatiquement le mode de secours</li>
        </ul>
    </div>
</div>

<?php include_once(INCLUDE_DIR.'staff/footer.inc.php'); ?> 