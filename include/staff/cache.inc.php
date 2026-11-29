<?php
$page='cache.inc.php';
$nav->setTabActive('admin');
$ost->setPageTitle('Cache Management');
require(STAFFINC_DIR.'header.inc.php');
?>

<h2>Cache ATERA Management</h2>

<?php if($msg) { ?>
    <div class="success-banner"><?=$msg?></div>
<?php } ?>

<div class="row">
    <div class="col-md-6">
        <h3>Statistiques Globales</h3>
        <?php if($stats) { ?>
            <table class="table">
                <tr><td>Cache Hits:</td><td><?=$stats['cache_hits']?></td></tr>
                <tr><td>Cache Misses:</td><td><?=$stats['cache_misses']?></td></tr>
                <tr><td>API Calls:</td><td><?=$stats['api_calls']?></td></tr>
                <?php 
                $total = $stats['cache_hits'] + $stats['cache_misses'];
                if ($total > 0) {
                    $hit_rate = round(($stats['cache_hits'] / $total) * 100, 2);
                ?>
                <tr><td>Taux de Hit:</td><td><?=$hit_rate?>%</td></tr>
                <?php } ?>
            </table>
        <?php } ?>
    </div>
    
    <div class="col-md-6">
        <h3>Actions</h3>
        <form method="post">
            <div class="form-group">
                <label>Client ID (optionnel):</label>
                <input type="text" name="client_id" class="form-control" placeholder="Laissez vide pour tout vider">
            </div>
            
            <button type="submit" name="do" value="clear" class="btn btn-warning">
                Vider le cache
            </button>
            
            <button type="submit" name="do" value="update" class="btn btn-primary">
                Mettre à jour le cache
            </button>
            
            <button type="submit" name="do" value="cleanup" class="btn btn-info">
                Nettoyer ancien cache
            </button>
        </form>
    </div>
</div>

<?php if($client_stats) { ?>
<div class="row">
    <div class="col-md-12">
        <h3>Cache par Client</h3>
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>Client ID</th>
                    <th>Type</th>
                    <th>Cache Hits</th>
                    <th>Dernière mise à jour</th>
                    <th>Créé le</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($client_stats as $stat) { ?>
                <tr>
                    <td><?=$stat['client_id']?></td>
                    <td><?=$stat['data_type']?></td>
                    <td><?=$stat['cache_hits']?></td>
                    <td><?=$stat['last_updated']?></td>
                    <td><?=$stat['created_at']?></td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>
<?php } ?>

<?php require(STAFFINC_DIR.'footer.inc.php'); ?> 