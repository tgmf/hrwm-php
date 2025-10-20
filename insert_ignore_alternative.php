<?php
/*
Alternative implementation using INSERT IGNORE approach
This approach is simpler but requires the unique constraint to be added to the database first
*/

// In the saveFsmStep method, you would replace the current INSERT statement with:

/*
// Remove the entire debounce block and replace the INSERT query with:

$query = "INSERT IGNORE INTO `{$this->fsmStatesHistory}` ($columns_string) VALUES ($placeholders_string)";
$result = $this->objDatabase->Query($query, $params_for_execute, 0, 0);

// INSERT IGNORE will silently skip the insert if it violates the unique constraint
// This is cleaner but less explicit about why the insert failed
return $result ? true : false;
*/

// Or if you want to know if the record was actually inserted:
/*
$query = "INSERT IGNORE INTO `{$this->fsmStatesHistory}` ($columns_string) VALUES ($placeholders_string)";
$result = $this->objDatabase->Query($query, $params_for_execute, 0, 0);

// Check if a row was actually inserted
$affected_rows = $this->objDatabase->getLastAffectedRows(); // This method may vary depending on your Database class
if ($affected_rows > 0) {
    return true; // Record was inserted
} else {
    return false; // Record already existed (duplicate)
}
*/
?>