<?php
/**
 * BulkMessagesModule.php
 * Class for managing bulk message campaigns (CRUD operations)
 */

class BulkMessagesModule extends Base
{
    protected $tableBulkMessages;
    protected $tableExecutions;
    protected $tableRecipients;
    protected $URLBulkMessages;

    public function __construct(array $config)
    {
        parent::__construct($config);
        
        // Define tables from config
        $this->tableBulkMessages = $this->getFromConfig('tables.bulk_messages');
        $this->tableExecutions = $this->getFromConfig('tables.bulk_messages_executions');
        $this->tableRecipients = $this->getFromConfig('tables.bulk_messages_recipients');
        
        // Define redirect URL for controller
        $this->URLBulkMessages = $this->getFromConfig('redirects.bulk_messages_controller_redirect_url');
    }
    
    /**
     * Get all campaigns for user
     */
    public function getAllCampaigns($id_user)
    {
        if (empty($id_user)) {
            return '';
        }
        
        $query = "
            SELECT 
                bm.*,
                sg.group_name,
                (SELECT COUNT(*) FROM {$this->tableExecutions} 
                 WHERE id_bulk_messages = bm.id) as execution_count
            FROM {$this->tableBulkMessages} bm
            LEFT JOIN subscriber_groups sg ON bm.group_id = sg.id
            WHERE bm.id_user = :id_user
            ORDER BY bm.created_at DESC
        ";
        
        $params = ['id_user' => $id_user];
        $res = $this->objDatabase->Query($query, $params, 1, 1);
        
        return empty($res) ? [] : $res;
    }
    
    /**
     * Get single campaign by ID
     */
    public function getCampaign($id, $id_user)
    {
        if (empty($id) || empty($id_user)) {
            return '';
        }
        
        $query = "
            SELECT 
                bm.*,
                sg.group_name,
                sg.filter_criteria
            FROM {$this->tableBulkMessages} bm
            LEFT JOIN subscriber_groups sg ON bm.group_id = sg.id
            WHERE bm.id = :id AND bm.id_user = :id_user
            LIMIT 1
        ";
        
        $params = ['id' => $id, 'id_user' => $id_user];
        $res = $this->objDatabase->Query($query, $params, 1, 0);
        
        return empty($res) ? '' : $res;
    }
    
    /**
     * Create new campaign
     */
    public function createCampaign($id_user, $name, $group_id, $send_type, $scheduled_date = null, $scheduled_time = null)
    {
        if (empty($id_user) || empty($name) || empty($group_id)) {
            return false;
        }
        
        // Validate send_type
        if (!in_array($send_type, ['immediate', 'scheduled'])) {
            return false;
        }
        
        // If scheduled, validate date/time
        if ($send_type === 'scheduled') {
            if (empty($scheduled_date) || empty($scheduled_time)) {
                return false;
            }
        }
        
        $query = "
            INSERT INTO {$this->tableBulkMessages}
            (id_user, name, group_id, send_type, scheduled_date, scheduled_time)
            VALUES
            (:id_user, :name, :group_id, :send_type, :scheduled_date, :scheduled_time)
        ";
        
        $params = [
            'id_user' => $id_user,
            'name' => trim($name),
            'group_id' => $group_id,
            'send_type' => $send_type,
            'scheduled_date' => $scheduled_date,
            'scheduled_time' => $scheduled_time
        ];
        
        return $this->objDatabase->Query($query, $params, 0, 0);
    }
    
    /**
     * Update campaign (only if not activated yet)
     */
    public function updateCampaign($id, $id_user, $name, $group_id, $send_type, $scheduled_date = null, $scheduled_time = null)
    {
        if (empty($id) || empty($id_user)) {
            return false;
        }
        
        // Check if campaign has executions (activated)
        $check_query = "
            SELECT COUNT(*) as exec_count 
            FROM {$this->tableExecutions}
            WHERE id_bulk_messages = :id
        ";
        $check_result = $this->objDatabase->Query($check_query, ['id' => $id], 1, 0);
        
        if (!empty($check_result) && $check_result['exec_count'] > 0) {
            // Campaign already activated - cannot edit
            return false;
        }
        
        $query = "
            UPDATE {$this->tableBulkMessages}
            SET 
                name = :name,
                group_id = :group_id,
                send_type = :send_type,
                scheduled_date = :scheduled_date,
                scheduled_time = :scheduled_time,
                updated_at = NOW()
            WHERE id = :id AND id_user = :id_user
        ";
        
        $params = [
            'id' => $id,
            'id_user' => $id_user,
            'name' => trim($name),
            'group_id' => $group_id,
            'send_type' => $send_type,
            'scheduled_date' => $scheduled_date,
            'scheduled_time' => $scheduled_time
        ];
        
        return $this->objDatabase->Query($query, $params, 0, 0);
    }
    
    /**
     * Delete campaign (only if not activated)
     */
    public function deleteCampaign($id, $id_user)
    {
        if (empty($id) || empty($id_user)) {
            return false;
        }
        
        // Check if campaign has executions
        $check_query = "
            SELECT COUNT(*) as exec_count 
            FROM {$this->tableExecutions}
            WHERE id_bulk_messages = :id
        ";
        $check_result = $this->objDatabase->Query($check_query, ['id' => $id], 1, 0);
        
        if (!empty($check_result) && $check_result['exec_count'] > 0) {
            // Campaign has executions - cannot delete
            return false;
        }
        
        $query = "
            DELETE FROM {$this->tableBulkMessages}
            WHERE id = :id AND id_user = :id_user
        ";
        
        $params = ['id' => $id, 'id_user' => $id_user];
        return $this->objDatabase->Query($query, $params, 0, 0);
    }
    
    /**
     * Check if campaign is activated (has executions)
     */
    public function isActivated($id)
    {
        if (empty($id)) {
            return false;
        }
        
        $query = "
            SELECT COUNT(*) as exec_count
            FROM {$this->tableExecutions}
            WHERE id_bulk_messages = :id
        ";
        
        $result = $this->objDatabase->Query($query, ['id' => $id], 1, 0);
        return !empty($result) && $result['exec_count'] > 0;
    }

    /**
     * Activate campaign - create executions and queue recipients
     * 
     * @param int $id_bulk_messages Campaign ID
     * @param int $id_user User ID (for security)
     * @param object $objBots For timezone lookups
     * @param object $objSubscribers For getting group members
     * @return array Result with success/error/details
     */
    public function activateCampaign($id_bulk_messages, $id_user, $objBots, $objSubscribers)
    {
        // Get campaign
        $campaign_result = $this->getCampaign($id_bulk_messages, $id_user);
        
        if (empty($campaign_result)) {
            return ['success' => false, 'error' => 'Campaign not found'];
        }
        
        // Extract campaign from result (Query returns array with object at [0])
        $campaign = $campaign_result[0];
        
        // Check if already activated
        if ($this->isActivated($id_bulk_messages)) {
            return ['success' => false, 'error' => 'Campaign already activated'];
        }
        
        // Find all scenario connections
        $sql_connections = "
            SELECT 
                fs.id_scenario,
                fs.state_key as module_state_key,
                fs.next_state as target_step_key,
                fs.next_module_id,
                s.id_bot
            FROM fsm_states fs
            JOIN scenarios s ON fs.id_scenario = s.id_scenario
            WHERE fs.module_key = 'bulkMessages'
            AND fs.next_module_id = :id_bulk_messages
            AND s.status IN ('Active', 'Подключен')
        ";
        
        $connections = $this->objDatabase->Query($sql_connections, [
            'id_bulk_messages' => $id_bulk_messages
        ], 1, 1);
        
        if (empty($connections)) {
            return [
                'success' => false,
                'error' => 'Campaign not connected to any scenario. Add module block and wire to message block first.'
            ];
        }
        
        // Process each connection (one execution per bot)
        $executions_created = 0;
        $total_recipients = 0;
        
        foreach ($connections as $connection) {
            $id_scenario = $connection['id_scenario'];
            $id_bot = $connection['id_bot'];
            $target_step_key = $connection['target_step_key'];
            
            // Validate target block exists
            if (empty($target_step_key)) {
                continue; // Skip if not wired to message block
            }
            
            // Get subscribers from group, filtered by this bot
            $subscribers = $this->getSubscribersForBot(
                $campaign->group_id,
                $id_user,
                $id_bot,
                $objSubscribers
            );
            
            if (empty($subscribers)) {
                continue; // No subscribers for this bot
            }
            
            // Calculate scheduled_datetime in UTC
            $scheduled_datetime_utc = $this->calculateScheduledDatetimeUTC(
                $campaign->send_type,
                $campaign->scheduled_date,
                $campaign->scheduled_time,
                $id_bot,
                $objBots
            );
            
            // Create execution record
            $execution_id = $this->createExecution(
                $id_bulk_messages,
                $id_scenario,
                $id_bot,
                $target_step_key,
                $scheduled_datetime_utc,
                count($subscribers)
            );
            
            if ($execution_id) {
                // Queue all recipients
                $this->queueRecipients($execution_id, $subscribers);
                
                $executions_created++;
                $total_recipients += count($subscribers);
            }
        }
        
        if ($executions_created === 0) {
            return [
                'success' => false,
                'error' => 'No subscribers found in selected group for connected bots'
            ];
        }
        
        return [
            'success' => true,
            'message' => "Campaign activated! Created {$executions_created} execution(s) for {$total_recipients} recipient(s).",
            'executions' => $executions_created,
            'recipients' => $total_recipients
        ];
    }

    /**
     * Get subscribers from group filtered by specific bot
     */
    private function getSubscribersForBot($group_id, $id_user, $id_bot, $objSubscribers)
    {
        // Get group's filter criteria
        $group = $objSubscribers->getGroup($id_user, $group_id);
        
        if (empty($group)) {
            return [];
        }
        
        // Parse filter criteria and add bot filter
        $filter_criteria = json_decode($group['filter_criteria'], true);
        if (!is_array($filter_criteria)) {
            $filter_criteria = [];
        }
        
        // Force filter by this specific bot
        $filter_criteria['id_bot'] = $id_bot;
        
        // Use existing Subscribers method to get filtered subscribers
        $subscribers = $objSubscribers->getFilteredSubscribers($id_user, $filter_criteria);
        
        return empty($subscribers) ? [] : $subscribers;
    }

    /**
     * Calculate scheduled datetime in UTC
     */
    private function calculateScheduledDatetimeUTC($send_type, $scheduled_date, $scheduled_time, $id_bot, $objBots)
    {
        if ($send_type === 'immediate') {
            // Send ASAP
            return date('Y-m-d H:i:s');
        }
        
        // Get bot's timezone
        $bot_info = $objBots->getAllAboutBot($id_bot);
        $bot_timezone = !empty($bot_info[0]['timezone']) ? $bot_info[0]['timezone'] : 'UTC';
        
        // Combine date and time
        $local_datetime = $scheduled_date . ' ' . $scheduled_time;
        
        // Convert to UTC using TimezoneHelper
        require_once __DIR__ . '/utils/TimezoneHelper.php';
        $utc_datetime = TimezoneHelper::convertToServerTimezone($local_datetime, $bot_timezone);
        
        return $utc_datetime;
    }

    /**
     * Create execution record
     */
    private function createExecution($id_bulk_messages, $id_scenario, $id_bot, $target_step_key, $scheduled_datetime_utc, $total_recipients)
    {
        $sql = "
            INSERT INTO {$this->tableExecutions}
            (id_bulk_messages, id_scenario, id_bot, target_step_key, status, scheduled_datetime, total_recipients)
            VALUES
            (:id_bulk_messages, :id_scenario, :id_bot, :target_step_key, 'ready', :scheduled_datetime, :total_recipients)
        ";
        
        $params = [
            'id_bulk_messages' => $id_bulk_messages,
            'id_scenario' => $id_scenario,
            'id_bot' => $id_bot,
            'target_step_key' => $target_step_key,
            'scheduled_datetime' => $scheduled_datetime_utc,
            'total_recipients' => $total_recipients
        ];
        
        $result = $this->objDatabase->Query($sql, $params, 0, 0);
        
        return $result ? $this->objDatabase->getPDO()->lastInsertId() : false;
    }

    /**
     * Queue recipients for execution
     */
    private function queueRecipients($execution_id, $subscribers)
    {
        // Batch insert for performance
        $values = [];
        $params = [];
        
        foreach ($subscribers as $index => $sub) {
            $values[] = "(:execution_id_{$index}, :chat_id_{$index}, 'pending')";
            $params["execution_id_{$index}"] = $execution_id;
            $params["chat_id_{$index}"] = $sub['chat_id'];
        }
        
        if (empty($values)) {
            return false;
        }
        
        $sql = "
            INSERT INTO {$this->tableRecipients}
            (id_bulk_messages_execution, chat_id, status)
            VALUES " . implode(', ', $values);
        
        return $this->objDatabase->Query($sql, $params, 0, 0);
    }

    /**
     * Get campaign execution status
     */
    public function getCampaignStatus($id_bulk_messages, $id_user)
    {
        $campaign = $this->getCampaign($id_bulk_messages, $id_user);
        
        if (empty($campaign)) {
            return null;
        }
        
        // Get all executions
        $sql = "
            SELECT 
                e.*,
                s.name as scenario_name,
                b.bot_name_user as bot_name
            FROM {$this->tableExecutions} e
            JOIN scenarios s ON e.id_scenario = s.id_scenario
            LEFT JOIN bots b ON e.id_bot = b.id_bot
            WHERE e.id_bulk_messages = :id_bulk_messages
            ORDER BY e.scheduled_datetime ASC
        ";
        
        $executions = $this->objDatabase->Query($sql, ['id_bulk_messages' => $id_bulk_messages], 1, 1);
        
        return [
            'campaign' => $campaign,
            'executions' => empty($executions) ? [] : $executions
        ];
    }
}