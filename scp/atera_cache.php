<?php

/*********************************************************************

    atera_cache.php

    

    Système de cache MySQL pour les données ATERA

    Optimise les performances en réduisant les appels API

**********************************************************************/



class AteraCache {

    private $cache_duration = 3600; // 1 heure

    private $db_cache_duration = 7200; // 2 heures

    

    /**

     * Récupère les données ATERA avec cache

     */

    public function getAteraAgents($client_id) {

        if (!$client_id) return array();

        

        // 1. Essayer le cache DB

        $db_data = $this->getFromDB($client_id);

        if ($db_data !== false) {

            $this->incrementCacheHits($client_id);

            $this->incrementStats('cache_hits');

            return $db_data;

        }

        

        // 2. Récupérer depuis l'API ATERA

        $this->incrementStats('cache_misses');

        $this->incrementStats('api_calls');

        

        $api_data = $this->getFromAteraAPI($client_id);

        

        // 3. Sauvegarder dans le cache

        if ($api_data) {

            $this->setToDB($client_id, $api_data);

        }

        

        return $api_data;

    }

    

    /**

     * Récupère depuis la base de données

     */

    private function getFromDB($client_id) {

        $sql = "SELECT data_json, last_updated FROM ost_atera_cache 

                WHERE client_id = ? AND data_type = 'agents' 

                AND last_updated > DATE_SUB(NOW(), INTERVAL ? SECOND)

                ORDER BY last_updated DESC LIMIT 1";

        

        $result = db_squery($sql, $client_id, $this->db_cache_duration);

        

        if ($result && db_num_rows($result)) {

            $row = db_fetch_array($result);

            return json_decode($row['data_json'], true);

        }

        

        return false;

    }

    

    /**

     * Sauvegarde dans la base de données

     */

    private function setToDB($client_id, $data) {

        $sql = "INSERT INTO ost_atera_cache (client_id, data_type, data_json, cache_hits) 
                VALUES (".$client_id.", 'agents', '".json_encode(stripslashes($data))."', 0) 
                ON DUPLICATE KEY UPDATE data_json = '".json_encode(stripslashes($data))."', last_updated = CURRENT_TIMESTAMP, cache_hits = cache_hits + 1";
		return db_squery($sql);
		

        /*olfak$sql = "INSERT INTO ost_atera_cache (client_id, data_type, data_json, cache_hits)
                VALUES (?, 'agents', ?, 0) 
                ON DUPLICATE KEY UPDATE 
                data_json = data_json, 
                last_updated = CURRENT_TIMESTAMP,
                cache_hits = cache_hits + 1";
        return db_squery($sql, $client_id, json_encode($data));*/

    }

    

    /**

     * Incrémente les hits de cache pour un client

     */

    private function incrementCacheHits($client_id) {

        $sql = "UPDATE ost_atera_cache 

                SET cache_hits = cache_hits + 1 

                WHERE client_id = ? AND data_type = 'agents'";

        

        return db_squery($sql, $client_id);

    }

    

    /**

     * Récupère depuis l'API ATERA (fonction originale optimisée)

     */

    private function getFromAteraAPI($client_id) {

        $display = array();

        if (!$client_id) return $display;

        

        try {

            $i = 0;

            do { 

                $i++;

                $agents = CallAtera('GET', 'https://app.atera.com/api/v3/agents/customer/'.$client_id.'?page='.$i.'&itemsInPage=50');

                $agents = json_decode($agents);

                

                if (!$agents || !isset($agents->items)) {

                    error_log("ATERA API error for client $client_id: Invalid response");

                    break;

                }

                

                foreach($agents->items as $agent) { 

                    if($agent->CustomerName && $agent->CustomerName != $display['CustomerName']) {

                        $display['CustomerName'] = $agent->CustomerName;

                    }

                    $os_type = $agent->OSType ? $agent->OSType : 'No Name(s)';

                    $display['OSType'][$os_type] = ($display['OSType'][$os_type] ?? 0) + 1; 

                    $display['AgentName'][$os_type] = ($display['AgentName'][$os_type] ?? '') . 

                        (($display['AgentName'][$os_type] ? ', ' : '') . $agent->AgentName);

                }

                $totalPages = $agents->totalPages;

            } while ($i < $totalPages);

            

        } catch (Exception $e) {

            error_log("ATERA API exception for client $client_id: " . $e->getMessage());

        }

        

        return $display;

    }

    

    /**

     * Incrémente les statistiques

     */

    private function incrementStats($field) {

        $sql = "UPDATE ost_atera_cache_stats SET $field = $field + 1 WHERE id = 1";

        db_query($sql);

    }

    

    /**

     * Récupère les statistiques de cache

     */

    public function getStats() {

        $sql = "SELECT * FROM ost_atera_cache_stats WHERE id = 1";

        $result = db_query($sql);

        

        if ($result && db_num_rows($result)) {

            return db_fetch_array($result);

        }

        

        return null;

    }

    

    /**

     * Récupère les statistiques détaillées par client

     */

    public function getClientStats() {

        $sql = "SELECT 

                    client_id,

                    data_type,

                    cache_hits,

                    last_updated,

                    created_at

                FROM ost_atera_cache 

                ORDER BY last_updated DESC";

        

        $result = db_query($sql);

        $stats = array();

        

        if ($result && db_num_rows($result)) {

            while ($row = db_fetch_array($result)) {

                $stats[] = $row;

            }

        }

        

        return $stats;

    }

    

    /**

     * Vide le cache pour un client spécifique

     */

    public function clearCache($client_id) {

        $sql = "DELETE FROM ost_atera_cache WHERE client_id = ? AND data_type = 'agents'";

        db_squery($sql, $client_id);

        

        return true;

    }

    

    /**

     * Vide tout le cache

     */

    public function clearAllCache() {

        $sql = "DELETE FROM ost_atera_cache";

        db_query($sql);

        

        return true;

    }

    

    /**

     * Met à jour le cache pour tous les clients

     */

    public function updateAllClients() {

        $clients = db_query('SELECT client_id, atera_id FROM '.CLIENT_TABLE.' WHERE atera_id IS NOT NULL');

        

        $updated = 0;

        $errors = 0;

        

        while($client = mysqli_fetch_array($clients)) {

            try {

                $data = $this->getFromAteraAPI($client['client_id']);

                if ($data) {

                    $this->setToDB($client['client_id'], $data);

                    $updated++;

                }

            } catch (Exception $e) {

                error_log("Error updating cache for client {$client['client_id']}: " . $e->getMessage());

                $errors++;

            }

        }

        

        return ['updated' => $updated, 'errors' => $errors];

    }

    

    /**

     * Nettoie les anciens cache (plus de 24h)

     */

    public function cleanupOldCache() {

        $sql = "DELETE FROM ost_atera_cache 

                WHERE last_updated < DATE_SUB(NOW(), INTERVAL 24 HOUR)";

        

        $result = db_query($sql);

        

        return mysqli_affected_rows($GLOBALS['dblink']);

    }

    

    /**

     * Récupère les informations d'un client avec cache

     */

    public function getClientInfo($client_id) {

        $sql = "SELECT c.client_id, c.account_name, c.atera_id, 

                       ac.cache_hits, ac.last_updated, ac.created_at

                FROM ".CLIENT_TABLE." c

                LEFT JOIN ost_atera_cache ac ON c.client_id = ac.client_id 

                    AND ac.data_type = 'agents'

                WHERE c.client_id = ?";

        

        $result = db_squery($sql, $client_id);

        

        if ($result && db_num_rows($result)) {

            return db_fetch_array($result);

        }

        

        return null;

    }

}

?>