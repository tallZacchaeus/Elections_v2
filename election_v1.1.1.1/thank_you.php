<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vote Submitted - Faculty Election</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .card { animation: popIn 0.5s cubic-bezier(0.68, -0.55, 0.27, 1.55); }
        @keyframes popIn {
            0% { transform: scale(0.5); opacity: 0; }
            100% { transform: scale(1); opacity: 1; }
        }
    </style>
</head>
<body class="bg-gray-100 dark:bg-gray-900 flex items-center justify-center min-h-screen">

    <div class="card w-full max-w-lg p-8 md:p-12 space-y-6 bg-white dark:bg-gray-800 rounded-2xl shadow-xl text-center">
        
        <div class="w-20 h-20 bg-green-100 dark:bg-green-900 rounded-full flex items-center justify-center mx-auto">
            <svg class="w-12 h-12 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
        </div>

        <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Thank You!</h1>
        <p class="text-gray-700 dark:text-gray-300 text-lg">
            Your vote has been successfully and securely recorded.
        </p>
        <p class="text-sm text-gray-500 dark:text-gray-400">
            The integrity of this election is our priority. Your participation is greatly appreciated. Results will be announced by the electoral committee at the appropriate time.
        </p>
        
        <div class="pt-4">
            <a href="index.php" class="inline-block px-6 py-3 bg-indigo-600 text-white font-medium rounded-lg hover:bg-indigo-700 transition-colors">
                Return to Accreditation Portal
            </a>
        </div>

    </div>

</body>
</html>
