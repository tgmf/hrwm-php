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
        $this->tableExecutions = $this->getFromConfig('tables.bulk_message_executions');
        $this->tableRecipients = $this->getFromConfig('tables.bulk_message_recipients');
        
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
                 WHERE id_bulk_message = bm.id) as execution_count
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
            WHERE id_bulk_message = :id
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
            WHERE id_bulk_message = :id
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
            WHERE id_bulk_message = :id
        ";
        
        $result = $this->objDatabase->Query($query, ['id' => $id], 1, 0);
        return !empty($result) && $result['exec_count'] > 0;
    }
}