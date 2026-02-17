<?php
/**
 * Notice Activation Cron Job
 * Automatically activates and deactivates notices based on their scheduled times
 * 
 * This script should be run periodically (e.g., every 5-10 minutes)
 * via cron job or Windows Task Scheduler
 */

// Set time limit and error reporting
set_time_limit(60);
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include necessary files
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Log file for debugging
$logFile = __DIR__ . '/../logs/notice_activation.log';

// Ensure log directory exists
$logDir = dirname($logFile);
if (!file_exists($logDir)) {
    mkdir($logDir, 0777, true);
}

// Logging function
function logMessage($message, $type = 'INFO') {
    global $logFile;
    $timestamp = date('Y-m-d H:i:s');
    $logEntry = "[$timestamp] [$type] $message\n";
    file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
    
    // Also output to console if running from CLI
    if (php_sapi_name() === 'cli') {
        echo $logEntry;
    }
}

// Start the process
logMessage('Starting notice activation process');

try {
    global $conn;
    
    $currentTime = date('Y-m-d H:i:s');
    logMessage("Current time: $currentTime");
    
    // Process notices that should be activated
    $activateQuery = "
        SELECT id, title, scheduled_start, scheduled_end, is_active, is_scheduled 
        FROM notices 
        WHERE is_scheduled = 1 
        AND scheduled_start IS NOT NULL 
        AND scheduled_start <= NOW()
        AND is_active = 0
        AND (scheduled_end IS NULL OR scheduled_end > NOW())
    ";
    
    $stmt = $conn->prepare($activateQuery);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $activatedCount = 0;
    while ($notice = $result->fetch_assoc()) {
        // Check if there's an end time and if it's already passed
        if ($notice['scheduled_end'] && $notice['scheduled_end'] <= $currentTime) {
            logMessage("Notice {$notice['id']} has expired, skipping activation");
            continue;
        }
        
        // Activate the notice
        $updateStmt = $conn->prepare("UPDATE notices SET is_active = 1 WHERE id = ?");
        $updateStmt->bind_param("i", $notice['id']);
        
        if ($updateStmt->execute()) {
            $activatedCount++;
            logMessage("Activated notice: {$notice['title']} (ID: {$notice['id']})");
            
            // Log the activation (schema: notice_id, action, action_time, triggered_by, notes)
            $logStmt = $conn->prepare("INSERT INTO notice_schedule_log (notice_id, action, action_time, triggered_by, notes) VALUES (?, 'activated', NOW(), 'system', ?)");
            $logStmt->bind_param("is", $notice['id'], $notice['scheduled_start']);
            $logStmt->execute();
        }
    }
    
    // Get notices to deactivate (scheduled and past end time, currently active)
    $deactivateSql = "
        SELECT id, title, scheduled_end 
        FROM notices 
        WHERE is_scheduled = 1 
        AND is_active = 1 
        AND scheduled_end IS NOT NULL 
        AND scheduled_end <= NOW()
    ";
    
    $stmt = $conn->prepare($deactivateSql);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $deactivatedCount = 0;
    while ($notice = $result->fetch_assoc()) {
        // Deactivate notices
        $updateStmt = $conn->prepare("UPDATE notices SET is_active = 0 WHERE id = ?");
        $updateStmt->bind_param("i", $notice['id']);
        
        if ($updateStmt->execute()) {
            $deactivatedCount++;
            logMessage("Deactivated notice: {$notice['title']} (ID: {$notice['id']})");
            
            // Log the deactivation (schema: notice_id, action, action_time, triggered_by, notes)
            $logStmt = $conn->prepare("INSERT INTO notice_schedule_log (notice_id, action, action_time, triggered_by, notes) VALUES (?, 'deactivated', NOW(), 'system', ?)");
            $logStmt->bind_param("is", $notice['id'], $notice['scheduled_end']);
            $logStmt->execute();
        }
    }
    
    // Get notices to activate (scheduled and past start time, currently inactive)
    $activateSql = "
        SELECT id, title, scheduled_start, scheduled_end 
        FROM notices 
        WHERE is_scheduled = 1 
        AND is_active = 0 
        AND scheduled_start IS NOT NULL 
        AND scheduled_start <= NOW()
        AND (scheduled_end IS NULL OR scheduled_end > NOW())
    ";
    
    $stmt = $conn->prepare($activateSql);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($notice = $result->fetch_assoc()) {
        // Activate the notice
        $updateStmt = $conn->prepare("UPDATE notices SET is_active = 1 WHERE id = ?");
        $updateStmt->bind_param("i", $notice['id']);
        
        if ($updateStmt->execute()) {
            $activatedCount++;
            logMessage("Activated notice (no end date): {$notice['title']} (ID: {$notice['id']})");
            
            // Log the activation (schema: notice_id, action, action_time, triggered_by, notes)
            $logStmt = $conn->prepare("INSERT INTO notice_schedule_log (notice_id, action, action_time, triggered_by, notes) VALUES (?, 'activated', NOW(), 'system', ?)");
            $logStmt->bind_param("is", $notice['id'], $notice['scheduled_start']);
            $logStmt->execute();
        }
    }
    
    logMessage("Process completed. Activated: $activatedCount, Deactivated: $deactivatedCount");
    
} catch (Exception $e) {
    logMessage("Error in notice activation: " . $e->getMessage(), 'ERROR');
}

// Clean up old log entries (keep last 30 days)
$deleteOldLogs = "
    DELETE FROM notice_schedule_log 
    WHERE action_time < DATE_SUB(NOW(), INTERVAL 30 DAY)
";
$conn->query($deleteOldLogs);

logMessage('Notice activation process completed successfully');

// Close connection
$conn->close();
?>
