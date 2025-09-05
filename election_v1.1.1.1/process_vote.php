<?php
// Include the database connection
require_once 'db_connect.php';

// --- CSRF Protection ---
if (!isset($_POST['csrf_token']) || !isset($_SESSION['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    $_SESSION['error_message'] = "Invalid CSRF token. Please try again.";
    header("Location: index.php");
    exit;
}

// Regenerate session ID to prevent fixation
session_regenerate_id(true);

// --- SECURITY: Only allow POST requests ---
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    // Not a POST request, unauthorized access attempt.
    header("HTTP/1.0 405 Method Not Allowed");
    exit;
}

// --- 1. VALIDATE INCOMING DATA ---
// Check if voter_id and votes are set and are in the expected format.
if (!isset($_POST['voter_id']) || !is_numeric($_POST['voter_id']) || !isset($_POST['votes']) || !is_array($_POST['votes'])) {
    $_SESSION['error_message'] = "Invalid submission. Please try voting again.";
    header("Location: index.php");
    exit;
}

$voter_id = (int)$_POST['voter_id'];
$votes = $_POST['votes'];

// Validate votes array
foreach ($votes as $position => $candidate_id) {
    if (!preg_match('/^[A-Za-z\s\-]{2,100}$/', $position) || !is_numeric($candidate_id)) {
        $_SESSION['error_message'] = "Invalid vote data.";
        header("Location: index.php");
        exit;
    }
}

// --- 2. START A SECURE DATABASE TRANSACTION ---
// A transaction ensures data integrity. All queries must succeed, or none will be saved.
$mysqli->begin_transaction();

try {
    // --- STEP A: FINAL VERIFICATION (Anti-Duplicate Vote Check) ---
    // Lock the voter's row for the duration of the transaction to prevent race conditions.
    $sql_check = "SELECT has_voted FROM voters WHERE id = ? FOR UPDATE";
    $stmt_check = $mysqli->prepare($sql_check);
    $stmt_check->bind_param("i", $voter_id);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    
    if ($result_check->num_rows !== 1) {
        throw new Exception("Voter ID not found. Possible tampering attempt.");
    }

    $voter = $result_check->fetch_assoc();
    if ($voter['has_voted'] == 1) {
        // This person has already voted. This could happen if they double-clicked the submit button.
        throw new Exception("This voter has already cast their vote.");
    }
    $stmt_check->close();

    // --- STEP B: INSERT THE VOTES ---
    // Prepare a statement for inserting votes to be used in a loop.
    $sql_insert = "INSERT INTO votes (voter_id, candidate_id, position) VALUES (?, ?, ?)";
    $stmt_insert = $mysqli->prepare($sql_insert);

    foreach ($votes as $position => $candidate_id) {
        // Sanitize data before inserting
        $clean_position = htmlspecialchars(strip_tags($position));
        $clean_candidate_id = (int)$candidate_id;

        $stmt_insert->bind_param("iis", $voter_id, $clean_candidate_id, $clean_position);
        $stmt_insert->execute();
    }
    $stmt_insert->close();
    
    // --- STEP C: MARK THE VOTER AS HAVING VOTED ---
    $sql_update = "UPDATE voters SET has_voted = 1 WHERE id = ?";
    $stmt_update = $mysqli->prepare($sql_update);
    $stmt_update->bind_param("i", $voter_id);
    $stmt_update->execute();

    if ($stmt_update->affected_rows !== 1) {
        // If for some reason the update failed, we must roll back.
        throw new Exception("Failed to update voter status.");
    }
    $stmt_update->close();

    // --- 3. COMMIT THE TRANSACTION ---
    // If all steps were successful, save all the changes to the database.
    $mysqli->commit();

    // --- 4. TRIGGER GOOGLE SHEETS SYNC ---
    // Call the sync function after the vote has been successfully committed.
    require_once 'sync_to_google_sheets.php';
    syncResultsToGoogleSheet();


    // --- 5. REDIRECT TO THANK YOU PAGE ---
    header("Location: thank_you.php");
    exit;

} catch (Exception $e) {
    // --- HANDLE ERRORS AND ROLLBACK ---
    // An error occurred in one of the steps. Undo all database changes from this transaction.
    $mysqli->rollback();

    // For debugging, you might log the error: error_log($e->getMessage());
    
    // Send the user back to the home page with a generic error
    $_SESSION['error_message'] = "A critical error occurred while casting your vote. Please try again.";
    header("Location: index.php");
    exit;
} finally {
    // Close the database connection
    $mysqli->close();
}

?>

