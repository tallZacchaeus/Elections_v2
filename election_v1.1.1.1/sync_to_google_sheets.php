<?php
// --- Google Sheets Sync Script ---
// This script is intended to be triggered after a successful vote.
// It will be called via an include in process_vote.php.

// IMPORTANT: You will need to set up Google Cloud Platform, enable the 
// Google Sheets API, and create service account credentials.
// Download the JSON credentials file and place it securely on your server.
// Then, install the Google API client for PHP via Composer:
// composer require google/apiclient:^2.0

// require_once __DIR__ . '/vendor/autoload.php'; // Path to Composer's autoload file

function syncResultsToGoogleSheet() {
    
    // --- Configuration ---
    // $credentialsPath = '/path/to/your/secure/credentials.json';
    // $spreadsheetId = 'YOUR_SPREADSHEET_ID'; // Found in the URL of your Google Sheet
    // $range = 'Sheet1!A1'; // The sheet and starting cell to write to
    
    // --- Database Connection (create new connection for this function) ---
    // Create a new connection to avoid conflicts with the calling script
    $sync_mysqli = new mysqli('localhost', 'root', '', 'election_db', 3306, '/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock');
    
    if ($sync_mysqli->connect_error) {
        error_log("Sync connection failed: " . $sync_mysqli->connect_error);
        return false;
    }
    
    $sync_mysqli->set_charset("utf8mb4");

    // --- Fetch Aggregated Results ---
    $sql = "SELECT 
                c.position, 
                c.name, 
                COUNT(v.id) as vote_count
            FROM 
                candidates c
            LEFT JOIN 
                votes v ON c.id = v.candidate_id
            GROUP BY 
                c.position, c.name
            ORDER BY 
                c.position, vote_count DESC";
    
    $result = $sync_mysqli->query($sql);
    
    if (!$result) {
        error_log("Sync query failed: " . $sync_mysqli->error);
        $sync_mysqli->close();
        return false;
    }
    
    $values = [
        ['Position', 'Candidate Name', 'Vote Count', 'Last Updated: ' . date('Y-m-d H:i:s')]
    ];
    
    while ($row = $result->fetch_assoc()) {
        $values[] = [$row['position'], $row['name'], $row['vote_count']];
    }
    
    $sync_mysqli->close();

    /*
    // --- GOOGLE SHEETS API LOGIC ---
    // This is where you would put the code to interact with the Google Sheets API.
    // The commented-out code below is a template for how it would work.
    
    try {
        $client = new Google_Client();
        $client->setApplicationName('Faculty Election Sync');
        $client->setScopes([Google_Service_Sheets::SPREADSHEETS]);
        $client->setAuthConfig($credentialsPath);
        $client->setAccessType('offline');

        $service = new Google_Service_Sheets($client);
        
        // Clear existing data in the sheet to prevent old data from remaining
        $clearBody = new Google_Service_Sheets_ClearValuesRequest();
        $service->spreadsheets_values->clear($spreadsheetId, 'Sheet1', $clearBody);

        // Prepare the body for the update request
        $body = new Google_Service_Sheets_ValueRange([
            'values' => $values
        ]);
        
        $params = [
            'valueInputOption' => 'USER_ENTERED'
        ];
        
        // Execute the update
        $updateResult = $service->spreadsheets_values->update(
            $spreadsheetId,
            $range,
            $body,
            $params
        );

        // Optionally, log success
        // error_log('Google Sheet sync successful.');

    } catch (Exception $e) {
        // Log the error to your server's error log for debugging
        // error_log('Error syncing to Google Sheets: ' . $e->getMessage());
    }
    */
    
    // For this project, since we cannot use Composer, we will just log to a file
    // as a simulation of the sync.
    $log_data = "";
    foreach ($values as $row) {
        $log_data .= implode(", ", $row) . "\n";
    }
    // Ensure log file is stored outside web root in production
    file_put_contents(__DIR__ . '/../google_sheet_sync_log.txt', $log_data);

    return true;
}

?>
