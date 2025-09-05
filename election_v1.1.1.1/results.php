<?php
require_once 'db_connect.php';

// --- 1. GET ELECTION STATISTICS ---

// Total number of registered voters
$total_voters_result = $mysqli->query("SELECT COUNT(id) as total FROM voters");
$total_voters = $total_voters_result->fetch_assoc()['total'];

// Number of votes cast
$votes_cast_result = $mysqli->query("SELECT COUNT(id) as cast FROM voters WHERE has_voted = 1");
$votes_cast = $votes_cast_result->fetch_assoc()['cast'];

// Calculate voter turnout
$turnout_percentage = ($total_voters > 0) ? round(($votes_cast / $total_voters) * 100, 2) : 0;


// --- 2. GET VOTE COUNTS FOR EACH CANDIDATE ---
$results = [];

$sql = "SELECT 
            c.id, 
            c.name, 
            c.nickname, 
            c.position, 
            c.profile_picture, 
            COUNT(v.id) as vote_count
        FROM 
            candidates c
        LEFT JOIN 
            votes v ON c.id = v.candidate_id
        GROUP BY 
            c.id, c.name, c.nickname, c.position, c.profile_picture
        ORDER BY 
            c.position, vote_count DESC";

if ($result = $mysqli->query($sql)) {
    while ($row = $result->fetch_assoc()) {
        $results[$row['position']][] = $row;
    }
    $result->free();
}
$mysqli->close();

// Prepare data for Chart.js
$chart_data = [];
foreach ($results as $position => $candidates) {
    $labels = [];
    $data = [];
    foreach ($candidates as $candidate) {
        $labels[] = $candidate['name'];
        $data[] = $candidate['vote_count'];
    }
    $chart_data[$position] = [
        'labels' => $labels,
        'data' => $data,
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Election Results</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .card {
            background-color: white;
            border-radius: 0.75rem;
            border: 1px solid #e2e8f0;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
        }
        .dark .card {
            background-color: #1f2937; /* gray-800 */
            border-color: #374151; /* gray-700 */
        }
        .chart-container { animation: fadeIn 1s ease-in-out; }
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
    </style>
</head>
<body class="bg-gray-100 dark:bg-gray-900">

    <div class="container mx-auto p-4 md:p-8">
        <header class="text-center mb-8">
            <h1 class="text-4xl font-extrabold text-gray-900 dark:text-white tracking-tight">Election Results Dashboard</h1>
            <p class="mt-2 text-lg text-gray-600 dark:text-gray-400">Live results as of: <?php echo date('F j, Y, g:i a'); ?> (WAT)</p>
        </header>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <!-- Voter Turnout -->
            <div class="card p-6">
                <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400">Voter Turnout</h3>
                <p class="mt-1 text-3xl font-semibold text-gray-900 dark:text-white"><?php echo $turnout_percentage; ?>%</p>
                <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2.5 mt-3">
                    <div class="bg-blue-600 h-2.5 rounded-full" style="width: <?php echo $turnout_percentage; ?>%"></div>
                </div>
            </div>
            <!-- Votes Cast -->
            <div class="card p-6">
                <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Votes Cast</h3>
                <p class="mt-1 text-3xl font-semibold text-gray-900 dark:text-white"><?php echo $votes_cast; ?></p>
            </div>
            <!-- Registered Voters -->
            <div class="card p-6">
                <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400">Registered Voters</h3>
                <p class="mt-1 text-3xl font-semibold text-gray-900 dark:text-white"><?php echo $total_voters; ?></p>
            </div>
        </div>

        <!-- Results Charts -->
        <div class="space-y-8">
            <?php foreach ($results as $position => $candidates): ?>
            <div class="card p-6 chart-container">
                <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-4"><?php echo htmlspecialchars($position); ?> Race</h2>
                <canvas id="chart-<?php echo md5($position); ?>"></canvas>
            </div>
            <?php endforeach; ?>
        </div>

    </div>

    <script>
        const chartData = <?php echo json_encode($chart_data); ?>;

        document.addEventListener('DOMContentLoaded', () => {
            for (const position in chartData) {
                const ctx = document.getElementById(`chart-${md5(position)}`).getContext('2d');
                new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: chartData[position].labels,
                        datasets: [{
                            label: 'Number of Votes',
                            data: chartData[position].data,
                            backgroundColor: 'rgba(79, 70, 229, 0.8)',
                            borderColor: 'rgba(79, 70, 229, 1)',
                            borderWidth: 1,
                            borderRadius: 5
                        }]
                    },
                    options: {
                        responsive: true,
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    stepSize: 1,
                                    color: document.body.classList.contains('dark') ? 'white' : 'black'
                                }
                            },
                            x: {
                               ticks: {
                                   color: document.body.classList.contains('dark') ? 'white' : 'black'
                               }
                            }
                        },
                        plugins: {
                            legend: {
                                display: false
                            }
                        },
                        animation: {
                            duration: 1000,
                            easing: 'easeInOutQuart'
                        }
                    }
                });
            }
        });

        // A simple utility function to match PHP's md5 for element IDs
        function md5(str) {
            // This is a simple, non-crypto hash function for demo purposes.
            // For production, you can use a more robust library if needed.
            let hash = 0;
            for (let i = 0; i < str.length; i++) {
                const char = str.charCodeAt(i);
                hash = ((hash << 5) - hash) + char;
                hash |= 0; // Convert to 32bit integer
            }
            return Math.abs(hash).toString(16);
        }
    </script>
</body>
</html>
