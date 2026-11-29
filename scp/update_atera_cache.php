<?php
/*********************************************************************
    update_atera_cache.php
    
    Script de maintenance pour mettre à jour le cache ATERA
    À exécuter via cron job ou manuellement
**********************************************************************/

require_once('staff.inc.php');
require_once('atera_cache.php');

// Configuration
$max_execution_time = 300; // 5 minutes
set_time_limit($max_execution_time);

echo "=== MISE À JOUR DU CACHE ATERA ===\n";
echo "Début: " . date('Y-m-d H:i:s') . "\n\n";

try {
    $cache = new AteraCache();
    
    // Nettoyer les anciens cache
    $cleaned = $cache->cleanupOldCache();
    echo "Cache nettoyé: $cleaned entrées supprimées\n\n";
    
    // Mettre à jour tous les clients
    $result = $cache->updateAllClients();
    
    echo "Résultats:\n";
    echo "- Clients mis à jour: {$result['updated']}\n";
    echo "- Erreurs: {$result['errors']}\n\n";
    
    // Afficher les stats
    $stats = $cache->getStats();
    if ($stats) {
        echo "Statistiques de cache:\n";
        echo "- Cache hits: {$stats['cache_hits']}\n";
        echo "- Cache misses: {$stats['cache_misses']}\n";
        echo "- API calls: {$stats['api_calls']}\n";
        $total = $stats['cache_hits'] + $stats['cache_misses'];
        if ($total > 0) {
            $hit_rate = round(($stats['cache_hits'] / $total) * 100, 2);
            echo "- Taux de hit: {$hit_rate}%\n";
        }
        echo "\n";
    }
    
    echo "Fin: " . date('Y-m-d H:i:s') . "\n";
    echo "=== MISE À JOUR TERMINÉE ===\n";
    
} catch (Exception $e) {
    echo "Erreur: " . $e->getMessage() . "\n";
    exit(1);
}
?> 