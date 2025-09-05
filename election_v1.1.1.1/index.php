<?php
// Include the database connection file
require_once 'db_connect.php';

// Regenerate session ID on login page load
if (session_status() === PHP_SESSION_ACTIVE) {
    session_regenerate_id(true);
}

// Check for any error messages passed from other pages via session
$error_message = '';
if (isset($_SESSION['error_message'])) {
    $error_message = $_SESSION['error_message'];
    // Unset the session variable so it doesn't show again on refresh
    unset($_SESSION['error_message']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faculty Election - Voter Accreditation</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }
        /* Simple animation for the form */
        .form-container {
            animation: fadeIn 0.5s ease-in-out;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body class="bg-gray-100 dark:bg-gray-900 flex items-center justify-center min-h-screen">

    <div class="w-full max-w-md p-8 space-y-8 bg-white dark:bg-gray-800 rounded-2xl shadow-lg form-container">
        <div class="text-center">
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Faculty Election 2025</h1>
            <p class="mt-2 text-gray-600 dark:text-gray-400">Voter Accreditation Portal</p>
        </div>

        <!-- Display error message if it exists -->
        <?php if (!empty($error_message)): ?>
            <div id="error-alert" class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 rounded-lg" role="alert">
                <p class="font-bold">Access Denied</p>
                <p><?php echo htmlspecialchars($error_message); ?></p>
            </div>
        <?php endif; ?>

        <form class="mt-8 space-y-6" action="vote.php" method="POST">
            <div class="rounded-md shadow-sm -space-y-px">
                <div>
                    <label for="matric_number" class="sr-only">Matric Number</label>
                    <input id="matric_number" name="matric_number" type="text" required pattern="^(ND|HND)\/\d{6}[A-Z]?$" class="appearance-none rounded-none relative block w-full px-3 py-3 border border-gray-300 dark:border-gray-600 placeholder-gray-500 text-gray-900 dark:text-white dark:bg-gray-700 rounded-t-md focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 focus:z-10 sm:text-sm" placeholder="Matric Number (e.g., ND/200950, HND/200100A)">
                </div>
                <div>
                    <label for="lga" class="sr-only">Local Government of Origin</label>
                    <input id="lga" name="lga" type="text" required class="appearance-none rounded-none relative block w-full px-3 py-3 border border-gray-300 dark:border-gray-600 placeholder-gray-500 text-gray-900 dark:text-white dark:bg-gray-700 rounded-b-md focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 focus:z-10 sm:text-sm" placeholder="Local Government of Origin">
                </div>
            </div>

            <div>
                <button type="submit" class="group relative w-full flex justify-center py-3 px-4 border border-transparent text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-transform transform hover:scale-105">
                    Verify & Proceed to Vote
                </button>
            </div>
        </form>
         <p class="text-xs text-center text-gray-500 dark:text-gray-400">
            Ensure your details are entered exactly as they appear on the voter register.
        </p>
    </div>

<script>
    // Automatically hide the error message after 5 seconds
    const errorAlert = document.getElementById('error-alert');
    if (errorAlert) {
        setTimeout(() => {
            errorAlert.style.transition = 'opacity 0.5s ease';
            errorAlert.style.opacity = '0';
            setTimeout(() => errorAlert.style.display = 'none', 500);
        }, 5000);
    }
</script>

</body>
</html>
