<?php
/*********************************************************************
    admin_mfa_help.php

    Page d'aide pour la configuration MFA SMTP
    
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
$page_title = 'Aide - Configuration MFA';
include_once(INCLUDE_DIR.'staff/header.inc.php');

?>

<div class="tab_content">
    <h2>🔐 Configuration MFA - Guide d'utilisation</h2>

    <div class="msg">
        <p><strong>Cette page explique comment utiliser l'interface de gestion des configurations MFA.</strong></p>
    </div>

    <h3>📋 Vue d'ensemble</h3>
    <p>Le système MFA SMTP permet de gérer dynamiquement les paramètres d'envoi des codes de vérification à deux facteurs (MFA). Plus besoin de modifier le code pour changer les paramètres SMTP !</p>

    <h3>🚀 Fonctionnalités principales</h3>
    <ul>
        <li><strong>Gestion multi-configurations</strong> : Stockez plusieurs configurations SMTP</li>
        <li><strong>Activation simple</strong> : Activez/désactivez les configurations en un clic</li>
        <li><strong>Test intégré</strong> : Testez vos configurations avant activation</li>
        <li><strong>Système de secours</strong> : Codes de fallback automatiques en cas d'échec</li>
        <li><strong>Contrôle de fréquence</strong> : Configurez la fréquence de demande MFA (1-365 jours)</li>
        <li><strong>Contrôle par utilisateur</strong> : Activez/désactivez MFA pour chaque utilisateur individuellement</li>
    </ul>

    <h3>🛠️ Comment utiliser</h3>
    
    <h4>1. Ajouter une nouvelle configuration</h4>
    <ol>
        <li>Remplissez le formulaire avec vos paramètres SMTP</li>
        <li>Cliquez sur "Ajouter"</li>
        <li>La configuration sera créée en mode "Inactive"</li>
    </ol>

    <h4>2. Tester une configuration</h4>
    <ol>
        <li>Cliquez sur "Tester" à côté de la configuration</li>
        <li>Entrez une adresse email de test</li>
        <li>Vérifiez que l'email de test est bien reçu</li>
    </ol>

    <h4>3. Activer une configuration</h4>
    <ol>
        <li>Une fois testée, cliquez sur "Activer"</li>
        <li>La configuration devient active (seule une peut être active à la fois)</li>
        <li>Toutes les autres configurations sont automatiquement désactivées</li>
    </ol>

    <h4>4. Configurer la fréquence MFA</h4>
    <ol>
        <li>Dans chaque configuration, définissez la "Fréquence de MFA" (1-365 jours)</li>
        <li>Cette valeur détermine combien de jours entre chaque demande de code MFA</li>
        <li>Par défaut: 7 jours</li>
    </ol>

    <h4>5. Gérer les utilisateurs MFA</h4>
    <ol>
        <li>Allez dans "Staff Members" dans le menu</li>
        <li>Utilisez les boutons "Activer"/"Désactiver" dans la colonne "MFA Status"</li>
        <li>Seuls les utilisateurs avec MFA activé recevront des codes</li>
    </ol>

    <h3>⚙️ Paramètres SMTP</h3>
    <table width="100%" border="0" cellspacing="1" cellpadding="2" class="tform">
        <thead>
            <tr>
                <th>Paramètre</th>
                <th>Description</th>
                <th>Exemple</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>Serveur SMTP</strong></td>
                <td>Adresse du serveur SMTP</td>
                <td>mail.smtp2go.com</td>
            </tr>
            <tr>
                <td><strong>Port</strong></td>
                <td>Port de connexion SMTP</td>
                <td>2525 (Alternative), 587 (Submission), 465 (SSL/TLS)</td>
            </tr>
            <tr>
                <td><strong>Nom d'utilisateur</strong></td>
                <td>Identifiant SMTP</td>
                <td>compu-mfa</td>
            </tr>
            <tr>
                <td><strong>Mot de passe</strong></td>
                <td>Mot de passe SMTP</td>
                <td>Votre mot de passe</td>
            </tr>
            <tr>
                <td><strong>Chiffrement</strong></td>
                <td>Type de chiffrement</td>
                <td>TLS/STARTTLS (recommandé), SSL, Aucun</td>
            </tr>
            <tr>
                <td><strong>Timeout</strong></td>
                <td>Délai d'attente en secondes</td>
                <td>30 (10-300)</td>
            </tr>
        </tbody>
    </table>

    <h3>🔍 Dépannage</h3>
    <h4>Problèmes courants:</h4>
    <ul>
        <li><strong>Échec d'authentification</strong> : Vérifiez le nom d'utilisateur/mot de passe</li>
        <li><strong>Connexion refusée</strong> : Vérifiez l'adresse du serveur et le port</li>
        <li><strong>Timeout</strong> : Augmentez la valeur du timeout</li>
        <li><strong>Chiffrement</strong> : Essayez TLS au lieu de SSL ou vice versa</li>
    </ul>

    <h4>Configuration SMTP2GO recommandée :</h4>
    <div class="msg">
        <p><strong>Paramètres testés :</strong></p>
        <ul>
            <li>Serveur: mail.smtp2go.com</li>
            <li>Port: 2525</li>
            <li>Chiffrement: TLS/STARTTLS</li>
            <li>Utilisateur: compu-mfa (PAS compu-mfa@compumatik.com)</li>
        </ul>
    </div>

    <h3>📊 Système de secours</h3>
    <p>En cas d'échec d'envoi email, le système génère automatiquement un code de secours affiché à l'utilisateur. Ce code :</p>
    <ul>
        <li>Est valide pendant 5 minutes</li>
        <li>Est unique par tentative</li>
        <li>Est stocké en session de manière sécurisée</li>
    </ul>

    <h3>🔐 Sécurité</h3>
    <div class="msg">
        <p><strong>Rappels de sécurité :</strong></p>
        <ul>
            <li>Seuls les administrateurs peuvent accéder à cette interface</li>
            <li>Les mots de passe SMTP sont stockés en clair dans la base de données</li>
            <li>Utilisez des comptes SMTP dédiés avec des permissions limitées</li>
            <li>Surveillez les logs d'utilisation des codes de secours</li>
            <li>La fréquence MFA est vérifiée à chaque connexion</li>
        </ul>
    </div>

    <h3>🗂️ Tables de base de données</h3>
    <p>Le système utilise ces tables :</p>
    <ul>
        <li><strong>ost_mfa_credential</strong> : Stocke les configurations SMTP</li>
        <li><strong>ost_staff</strong> : Colonnes mfa_enabled et last_mfa_check ajoutées</li>
    </ul>

    <h3>🔄 Retour à la configuration</h3>
    <p><a href="admin_mfa_wrapper.php?action=edit&id=1" class="button">Retour à la gestion MFA</a></p>
</div>

<?php include_once(INCLUDE_DIR.'staff/footer.inc.php'); ?> 