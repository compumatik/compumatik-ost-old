<?php
/*********************************************************************
    admin_mfa_smtp.php

    Gestion des configurations SMTP pour MFA
    
    Compumatik - 2025
**********************************************************************/

require_once('staff.inc.php');

if(!$thisuser->isAdmin()) {
    Header('Location: login.php');
    exit;
}

// Traitement des actions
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
            
            $sql = "INSERT INTO ost_mfa_credential 
                    (host, port, username, password, encryption, from_email, from_name, reply_to_email, reply_to_name, timeout, active) 
                    VALUES (".db_input($host).", ".db_input($port).", ".db_input($username).", ".db_input($password).", 
                    ".db_input($encryption).", ".db_input($from_email).", ".db_input($from_name).", 
                    ".db_input($reply_to_email).", ".db_input($reply_to_name).", ".db_input($timeout).", 0)";
            
            if(db_query($sql)) {
                $msg = 'Configuration SMTP ajoutée avec succès';
            } else {
                $error = 'Erreur lors de l\'ajout de la configuration';
            }
        }
        break;
        
    case 'edit':
        if($_POST) {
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
            
            $sql = "UPDATE ost_mfa_credential SET 
                    host=".db_input($host).", port=".db_input($port).", username=".db_input($username).", 
                    password=".db_input($password).", encryption=".db_input($encryption).", 
                    from_email=".db_input($from_email).", from_name=".db_input($from_name).", 
                    reply_to_email=".db_input($reply_to_email).", reply_to_name=".db_input($reply_to_name).", 
                    timeout=".db_input($timeout).", updated=NOW() 
                    WHERE id=".db_input($id);
            
            if(db_query($sql)) {
                $msg = 'Configuration SMTP mise à jour avec succès';
            } else {
                $error = 'Erreur lors de la mise à jour de la configuration';
            }
        }
        break;
        
    case 'activate':
        $id = (int)$_GET['id'];
        // Désactiver toutes les configurations
        db_query("UPDATE ost_mfa_credential SET active=0");
        // Activer la configuration sélectionnée
        if(db_query("UPDATE ost_mfa_credential SET active=1 WHERE id=".db_input($id))) {
            $msg = 'Configuration SMTP activée avec succès';
        } else {
            $error = 'Erreur lors de l\'activation de la configuration';
        }
        break;
        
    case 'delete':
        $id = (int)$_GET['id'];
        if(db_query("DELETE FROM ost_mfa_credential WHERE id=".db_input($id))) {
            $msg = 'Configuration SMTP supprimée avec succès';
        } else {
            $error = 'Erreur lors de la suppression de la configuration';
        }
        break;
        
    case 'test':
        $id = (int)$_GET['id'];
        $test_email = $_POST['test_email'] ?? 'test@example.com';
        
        // Récupérer la configuration
        $sql = "SELECT * FROM ost_mfa_credential WHERE id=".db_input($id);
        $res = db_query($sql);
        if($config = db_fetch_array($res)) {
            // Créer un test d'envoi
            require_once(INCLUDE_DIR . 'phpmailer/src/PHPMailer.php');
            require_once(INCLUDE_DIR . 'phpmailer/src/SMTP.php');
            require_once(INCLUDE_DIR . 'phpmailer/src/Exception.php');
            
            try {
                $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
                $mail->isSMTP();
                $mail->Host = $config['host'];
                $mail->SMTPAuth = true;
                $mail->Username = $config['username'];
                $mail->Password = $config['password'];
                $mail->Port = $config['port'];
                $mail->Timeout = $config['timeout'];
                
                switch ($config['encryption']) {
                    case 'ssl':
                        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
                        break;
                    case 'tls':
                        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                        break;
                    default:
                        $mail->SMTPSecure = false;
                }
                
                $mail->AuthType = 'PLAIN';
                $mail->CharSet = 'UTF-8';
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
}

$page_title = 'Gestion SMTP MFA';
include_once(INCLUDE_DIR.'staff/header.inc.php');
?>

<div class="msg">
    <?php if($msg) { ?>
        <p style="color: green;"><?php echo $msg; ?></p>
    <?php } ?>
    <?php if($error) { ?>
        <p style="color: red;"><?php echo $error; ?></p>
    <?php } ?>
</div>

<h2>Gestion des Configurations SMTP MFA</h2>

<!-- Formulaire d'ajout/modification -->
<div class="tab_content" id="config">
    <h3><?php echo $edit_config ? 'Modifier la configuration' : 'Ajouter une nouvelle configuration'; ?></h3>
    
    <form method="post" action="admin_mfa_smtp.php">
        <input type="hidden" name="action" value="<?php echo $edit_config ? 'edit' : 'add'; ?>">
        <?php if($edit_config) { ?>
            <input type="hidden" name="id" value="<?php echo $edit_config['id']; ?>">
        <?php } ?>
        
        <table width="100%" cellpadding="1" cellspacing="0" border="0">
            <tr>
                <td width="20%"><strong>Serveur SMTP:</strong></td>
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
                <td><input type="text" name="username" value="<?php echo $edit_config['username'] ?? ''; ?>" size="40" required></td>
            </tr>
            <tr>
                <td><strong>Mot de passe:</strong></td>
                <td><input type="password" name="password" value="<?php echo $edit_config['password'] ?? ''; ?>" size="40" required></td>
            </tr>
            <tr>
                <td><strong>Chiffrement:</strong></td>
                <td>
                    <select name="encryption">
                        <option value="none" <?php echo ($edit_config['encryption'] ?? 'tls') == 'none' ? 'selected' : ''; ?>>Aucun</option>
                        <option value="tls" <?php echo ($edit_config['encryption'] ?? 'tls') == 'tls' ? 'selected' : ''; ?>>TLS/STARTTLS</option>
                        <option value="ssl" <?php echo ($edit_config['encryption'] ?? 'tls') == 'ssl' ? 'selected' : ''; ?>>SSL</option>
                    </select>
                </td>
            </tr>
            <tr>
                <td><strong>Email expéditeur:</strong></td>
                <td><input type="email" name="from_email" value="<?php echo $edit_config['from_email'] ?? ''; ?>" size="40" required></td>
            </tr>
            <tr>
                <td><strong>Nom expéditeur:</strong></td>
                <td><input type="text" name="from_name" value="<?php echo $edit_config['from_name'] ?? 'Compumatik MFA'; ?>" size="40"></td>
            </tr>
            <tr>
                <td><strong>Email de réponse:</strong></td>
                <td><input type="email" name="reply_to_email" value="<?php echo $edit_config['reply_to_email'] ?? ''; ?>" size="40"></td>
            </tr>
            <tr>
                <td><strong>Nom de réponse:</strong></td>
                <td><input type="text" name="reply_to_name" value="<?php echo $edit_config['reply_to_name'] ?? 'Compumatik Support'; ?>" size="40"></td>
            </tr>
            <tr>
                <td><strong>Timeout (secondes):</strong></td>
                <td><input type="number" name="timeout" value="<?php echo $edit_config['timeout'] ?? 30; ?>" min="10" max="120" required></td>
            </tr>
        </table>
        
        <br>
        <input type="submit" value="<?php echo $edit_config ? 'Mettre à jour' : 'Ajouter'; ?>" class="button">
        <?php if($edit_config) { ?>
            <a href="admin_mfa_smtp.php" class="button">Annuler</a>
        <?php } ?>
    </form>
</div>

<!-- Liste des configurations -->
<div class="tab_content" id="configs">
    <h3>Configurations existantes</h3>
    
    <table width="100%" border="0" cellspacing="1" cellpadding="2" class="tform">
        <thead>
            <tr>
                <th>ID</th>
                <th>Serveur</th>
                <th>Port</th>
                <th>Utilisateur</th>
                <th>Chiffrement</th>
                <th>Email expéditeur</th>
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
                    <td><?php echo $config['active'] ? '<strong style="color: green;">ACTIVE</strong>' : 'Inactive'; ?></td>
                    <td><?php echo date('d/m/Y H:i', strtotime($config['updated'])); ?></td>
                    <td>
                        <a href="admin_mfa_smtp.php?action=edit&id=<?php echo $config['id']; ?>">Modifier</a> |
                        <?php if(!$config['active']) { ?>
                            <a href="admin_mfa_smtp.php?action=activate&id=<?php echo $config['id']; ?>" onclick="return confirm('Activer cette configuration ?');">Activer</a> |
                        <?php } ?>
                        <a href="admin_mfa_smtp.php?action=test&id=<?php echo $config['id']; ?>" onclick="var email = prompt('Adresse email pour le test:', '<?php echo $thisuser->getEmail(); ?>'); if(email) { var form = document.createElement('form'); form.method = 'POST'; form.action = this.href; var input = document.createElement('input'); input.type = 'hidden'; input.name = 'test_email'; input.value = email; form.appendChild(input); document.body.appendChild(form); form.submit(); } return false;">Tester</a> |
                        <a href="admin_mfa_smtp.php?action=delete&id=<?php echo $config['id']; ?>" onclick="return confirm('Supprimer cette configuration ?');" style="color: red;">Supprimer</a>
                    </td>
                </tr>
            <?php } ?>
        </tbody>
    </table>
</div>

<div class="msg">
    <p><strong>Instructions:</strong></p>
    <ul>
        <li>Seule une configuration peut être active à la fois</li>
        <li>Utilisez le bouton "Tester" pour vérifier qu'une configuration fonctionne avant de l'activer</li>
        <li>La configuration active est utilisée pour tous les envois de codes MFA</li>
        <li>En cas d'échec d'envoi, le système utilisera automatiquement le mode de secours</li>
    </ul>
</div>

<?php include_once(INCLUDE_DIR.'staff/footer.inc.php'); ?> 