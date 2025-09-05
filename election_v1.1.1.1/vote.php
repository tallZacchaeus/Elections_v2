<?php
// Include the database connection
require_once 'db_connect.php';

// --- CSRF Protection ---
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// --- SECURITY: Only allow POST requests to this page ---
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    // If not a POST request, redirect to the login page.
    $_SESSION['error_message'] = "Please verify your identity to vote.";
    header("Location: index.php");
    exit;
}

// --- 1. AUTHENTICATE VOTER ---
// Sanitize and retrieve POST data

// Validate and sanitize input
$matric_number = isset($_POST['matric_number']) ? trim($_POST['matric_number']) : '';
$lga = isset($_POST['lga']) ? trim($_POST['lga']) : '';

// Validate matric number format: ND/200950, HND/200950, HND/200100A, ND/230300A
if (!preg_match('/^(ND|HND)\/\d{6}[A-Z]?$/i', $matric_number)) {
    $_SESSION['error_message'] = "Invalid Matric Number format. Use ND/200950, HND/200950, HND/200100A, or ND/230300A.";
    header("Location: index.php");
    exit;
}
if (!preg_match('/^[A-Za-z\s\-]{2,100}$/', $lga)) {
    $_SESSION['error_message'] = "Invalid LGA format.";
    header("Location: index.php");
    exit;
}

// Prepare a secure statement to prevent SQL injection

// Authenticate voter using only matric_number and lga
$sql = "SELECT id FROM voters WHERE matric_number = ? AND lga = ? AND has_voted = 0";
if ($stmt = $mysqli->prepare($sql)) {
    $stmt->bind_param("ss", $param_matric, $param_lga);
    $param_matric = $matric_number;
    $param_lga = $lga;
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows == 1) {
        $stmt->bind_result($voter_id);
        $stmt->fetch();
    } else {
        $_SESSION['error_message'] = "Invalid details, or you have already cast your vote.";
        header("Location: index.php");
        exit;
    }
    $stmt->close();
} else {
    $_SESSION['error_message'] = "A server error occurred. Please try again later.";
    header("Location: index.php");
    exit;
}

// --- 2. FETCH CANDIDATES ---
// Fetch candidates with nickname and profile picture
$candidates = [];
$sql_candidates = "SELECT id, name, nickname, position, profile_picture FROM candidates ORDER BY position, name";
if ($result = $mysqli->query($sql_candidates)) {
    while ($row = $result->fetch_assoc()) {
        $candidates[$row['position']][] = $row;
    }
    $result->free();
}

// Close the main database connection as we are done with it on this page load
$mysqli->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faculty Election - Your Ballot</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .ballot-container { animation: slideUp 0.6s ease-out; }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .candidate-card { transition: all 0.2s ease-in-out; }
        .candidate-card:hover { transform: translateY(-5px); box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1), 0 4px 6px -2px rgba(0,0,0,0.05); }
        input[type="radio"]:checked + label {
            border-color: #4f46e5; /* Indigo-600 */
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.3);
        }
    </style>
</head>
<body class="bg-gray-50 dark:bg-gray-900">
    <div class="container mx-auto px-4 py-8 md:py-12 ballot-container">
        <header class="text-center mb-10">
            <h1 class="text-4xl font-bold text-gray-900 dark:text-white">Your Official Ballot</h1>
            <p class="mt-2 text-lg text-gray-600 dark:text-gray-400">Welcome, <span class="font-semibold text-indigo-600 dark:text-indigo-400"><?php echo htmlspecialchars($voter_name); ?></span>! Please make your selections.</p>
        </header>

        <form action="process_vote.php" method="POST" class="max-w-4xl mx-auto">
            <!-- CSRF Token -->
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
            <!-- IMPORTANT: Pass the voter's ID securely to the processing script -->
            <input type="hidden" name="voter_id" value="<?php echo htmlspecialchars($voter_id); ?>">

            <?php foreach ($candidates as $position => $position_candidates): ?>
                <div class="mb-12">
                    <h2 class="text-2xl font-semibold border-b-2 border-indigo-500 pb-2 mb-6 text-gray-800 dark:text-gray-200"><?php echo htmlspecialchars($position); ?></h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-6">
                        <?php foreach ($position_candidates as $candidate): ?>
                            <div class="relative">
                                <input type="radio" id="candidate_<?php echo (int)$candidate['id']; ?>" name="votes[<?php echo htmlspecialchars($position); ?>]" value="<?php echo (int)$candidate['id']; ?>" class="sr-only" required>
                                <label for="candidate_<?php echo (int)$candidate['id']; ?>" class="candidate-card cursor-pointer bg-white dark:bg-gray-800 rounded-lg shadow-md p-5 flex flex-col items-center text-center border-2 border-transparent">
                                    <?php if (!empty($candidate['profile_picture'])): ?>
                                        <img class="w-24 h-24 rounded-full object-cover mb-4" src="<?php echo htmlspecialchars($candidate['profile_picture']); ?>" alt="Photo of <?php echo htmlspecialchars($candidate['name']); ?>">
                                    <?php else: ?>
                                        <img class="w-24 h-24 rounded-full object-cover mb-4" src="https://placehold.co/100x100/E2E8F0/4A5568?text=<?php echo htmlspecialchars(substr($candidate['name'], 0, 1)); ?>" alt="Photo of <?php echo htmlspecialchars($candidate['name']); ?>">
                                    <?php endif; ?>
                                    <h3 class="text-lg font-bold text-gray-900 dark:text-white"><?php echo htmlspecialchars($candidate['name']); ?></h3>
                                    <?php if (!empty($candidate['nickname'])): ?>
                                        <span class="block text-sm text-indigo-600 dark:text-indigo-400">(<?php echo htmlspecialchars($candidate['nickname']); ?>)</span>
                                    <?php endif; ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="mt-12 text-center">
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">Please review your selections carefully. You cannot change your vote after submission.</p>
                <button type="submit" class="w-full md:w-auto bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-4 px-10 rounded-lg shadow-lg transition-transform transform hover:scale-105 focus:outline-none focus:ring-4 focus:ring-indigo-300">
                    Cast My Vote Securely
                </button>
            </div>
        </form>
    </div>
</body>
</html>
