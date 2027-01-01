<?php
/**
 * User Progress - View Charts and Progress Tracking
 * Simple charts for weekly/monthly progress
 */
require_once __DIR__ . '/../../includes/init.php';

// Require user authentication
requireRole('user');

$pageTitle = 'My Progress - ' . APP_NAME;
$userId = getCurrentUserId();
$db = Database::getInstance();

// Get period (week or month)
$period = $_GET['period'] ?? 'week';
$chartType = $_GET['chart'] ?? 'workouts'; // workouts, calories, meals, water

// Calculate date range
if ($period === 'week') {
    $startDate = date('Y-m-d', strtotime('monday this week'));
    $endDate = date('Y-m-d', strtotime('sunday this week'));
    $days = 7;
} else {
    $startDate = date('Y-m-01'); // First day of current month
    $endDate = date('Y-m-t'); // Last day of current month
    $days = (int)date('t'); // Days in current month
}

// Generate date labels
$dateLabels = [];
$currentDate = strtotime($startDate);
$endTimestamp = strtotime($endDate);
while ($currentDate <= $endTimestamp) {
    $dateLabels[] = date('M d', $currentDate);
    $currentDate = strtotime('+1 day', $currentDate);
}

// Get workout data
$workoutData = [];
$workoutQuery = "SELECT workout_date, 
                        COUNT(*) as count, 
                        SUM(duration_minutes) as total_duration,
                        SUM(calories_burned) as total_calories
                 FROM workout_logs 
                 WHERE user_id = ? AND workout_date BETWEEN ? AND ?
                 GROUP BY workout_date
                 ORDER BY workout_date";
$workouts = $db->select($workoutQuery, [$userId, $startDate, $endDate]) ?: [];

// Create arrays for chart data
$workoutCounts = array_fill(0, $days, 0);
$workoutDurations = array_fill(0, $days, 0);
$workoutCalories = array_fill(0, $days, 0);

foreach ($workouts as $workout) {
    $dayIndex = (int)((strtotime($workout['workout_date']) - strtotime($startDate)) / 86400);
    if ($dayIndex >= 0 && $dayIndex < $days) {
        $workoutCounts[$dayIndex] = (int)$workout['count'];
        $workoutDurations[$dayIndex] = (int)$workout['total_duration'];
        $workoutCalories[$dayIndex] = (int)$workout['total_calories'];
    }
}

// Get meal data
$mealData = [];
$mealQuery = "SELECT meal_date, 
                     COUNT(*) as count,
                     SUM(calories) as total_calories
              FROM meal_logs 
              WHERE user_id = ? AND meal_date BETWEEN ? AND ?
              GROUP BY meal_date
              ORDER BY meal_date";
$meals = $db->select($mealQuery, [$userId, $startDate, $endDate]) ?: [];

$mealCounts = array_fill(0, $days, 0);
$mealCalories = array_fill(0, $days, 0);

foreach ($meals as $meal) {
    $dayIndex = (int)((strtotime($meal['meal_date']) - strtotime($startDate)) / 86400);
    if ($dayIndex >= 0 && $dayIndex < $days) {
        $mealCounts[$dayIndex] = (int)$meal['count'];
        $mealCalories[$dayIndex] = (int)$meal['total_calories'];
    }
}

// Get water intake data
$waterQuery = "SELECT log_date, intake_ml, target_ml
              FROM water_intake_logs 
              WHERE user_id = ? AND log_date BETWEEN ? AND ?
              ORDER BY log_date";
$waterLogs = $db->select($waterQuery, [$userId, $startDate, $endDate]) ?: [];

$waterIntake = array_fill(0, $days, 0);
$waterTarget = array_fill(0, $days, 2000);

foreach ($waterLogs as $water) {
    $dayIndex = (int)((strtotime($water['log_date']) - strtotime($startDate)) / 86400);
    if ($dayIndex >= 0 && $dayIndex < $days) {
        $waterIntake[$dayIndex] = (int)$water['intake_ml'];
        $waterTarget[$dayIndex] = (int)$water['target_ml'];
    }
}

// Calculate summary statistics
$totalWorkouts = array_sum($workoutCounts);
$totalWorkoutMinutes = array_sum($workoutDurations);
$totalCaloriesBurned = array_sum($workoutCalories);
$totalMeals = array_sum($mealCounts);
$totalMealCalories = array_sum($mealCalories);
$totalWater = array_sum($waterIntake);
$avgWater = $days > 0 ? round($totalWater / $days) : 0;

include __DIR__ . '/../../includes/header.php';
?>

<!-- Keep .container horizontal gutter by setting only top/bottom padding -->
<div class="container" style="padding-top: 2rem; padding-bottom: 2rem;">
    <!-- Page Header -->
    <div style="margin-bottom: 2rem;">
        <h1 style="font-size: 2rem; color: var(--dark-color); margin-bottom: 0.5rem;">
            <i class="fas fa-chart-line"></i> My Progress
        </h1>
        <p style="color: #6b7280;">Track your fitness journey with detailed charts and statistics</p>
    </div>
    
    <!-- Scope the phone grid to the selector so summary cards and the chart keep their existing layout. -->
    <div class="card progress-controls" style="margin-bottom: 2rem;">
        <div class="card-body">
            <div style="display: flex; gap: 1rem; align-items: center; flex-wrap: wrap;">
                <div>
                    <label style="display: block; margin-bottom: 0.5rem; color: #6b7280; font-size: 0.875rem;">Period:</label>
                    <div class="progress-options" style="display: flex; gap: 0.5rem;"><!-- Keep both periods in one equal-width row. -->
                        <a href="?period=week&chart=<?php echo $chartType; ?>" 
                           class="btn <?php echo $period === 'week' ? 'btn-primary' : 'btn-outline'; ?> btn-sm">
                            Week
                        </a>
                        <a href="?period=month&chart=<?php echo $chartType; ?>" 
                           class="btn <?php echo $period === 'month' ? 'btn-primary' : 'btn-outline'; ?> btn-sm">
                            Month
                        </a>
                    </div>
                </div>
                
                <div>
                    <label style="display: block; margin-bottom: 0.5rem; color: #6b7280; font-size: 0.875rem;">Chart Type:</label>
                    <div class="progress-options" style="display: flex; gap: 0.5rem; flex-wrap: wrap;"><!-- Use the same phone columns for the four chart links. -->
                        <a href="?period=<?php echo $period; ?>&chart=workouts" 
                           class="btn <?php echo $chartType === 'workouts' ? 'btn-primary' : 'btn-outline'; ?> btn-sm">
                            Workouts
                        </a>
                        <a href="?period=<?php echo $period; ?>&chart=calories" 
                           class="btn <?php echo $chartType === 'calories' ? 'btn-primary' : 'btn-outline'; ?> btn-sm">
                            Calories
                        </a>
                        <a href="?period=<?php echo $period; ?>&chart=meals" 
                           class="btn <?php echo $chartType === 'meals' ? 'btn-primary' : 'btn-outline'; ?> btn-sm">
                            Meals
                        </a>
                        <a href="?period=<?php echo $period; ?>&chart=water" 
                           class="btn <?php echo $chartType === 'water' ? 'btn-primary' : 'btn-outline'; ?> btn-sm">
                            Water
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Summary Cards -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
        <div class="card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none;">
            <div style="text-align: center;">
                <p style="opacity: 0.9; margin-bottom: 0.5rem; font-size: 0.875rem;">Total Workouts</p>
                <h2 style="font-size: 2.5rem; margin: 0;"><?php echo $totalWorkouts; ?></h2>
                <p style="opacity: 0.8; margin-top: 0.5rem; font-size: 0.875rem;">
                    <?php echo $totalWorkoutMinutes; ?> minutes
                </p>
            </div>
        </div>
        
        <div class="card" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: white; border: none;">
            <div style="text-align: center;">
                <p style="opacity: 0.9; margin-bottom: 0.5rem; font-size: 0.875rem;">Calories Burned</p>
                <h2 style="font-size: 2.5rem; margin: 0;"><?php echo number_format($totalCaloriesBurned); ?></h2>
                <p style="opacity: 0.8; margin-top: 0.5rem; font-size: 0.875rem;">kcal</p>
            </div>
        </div>
        
        <div class="card" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; border: none;">
            <div style="text-align: center;">
                <p style="opacity: 0.9; margin-bottom: 0.5rem; font-size: 0.875rem;">Meals Logged</p>
                <h2 style="font-size: 2.5rem; margin: 0;"><?php echo $totalMeals; ?></h2>
                <p style="opacity: 0.8; margin-top: 0.5rem; font-size: 0.875rem;">
                    <?php echo number_format($totalMealCalories); ?> kcal
                </p>
            </div>
        </div>
        
        <div class="card" style="background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); color: white; border: none;">
            <div style="text-align: center;">
                <p style="opacity: 0.9; margin-bottom: 0.5rem; font-size: 0.875rem;">Water Intake</p>
                <h2 style="font-size: 2.5rem; margin: 0;"><?php echo number_format($totalWater / 1000, 1); ?></h2>
                <p style="opacity: 0.8; margin-top: 0.5rem; font-size: 0.875rem;">
                    liters (avg: <?php echo number_format($avgWater / 1000, 1); ?>L/day)
                </p>
            </div>
        </div>
    </div>
    
    <!-- Chart -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-chart-bar"></i> 
                <?php echo ucfirst($chartType); ?> Progress - 
                <?php echo $period === 'week' ? 'This Week' : 'This Month'; ?>
            </h3>
        </div>
        <div class="card-body progress-plot"><!-- Give Chart.js a dedicated sizing parent without changing other panels. -->
            <canvas id="progressChart" style="max-height: 400px;"></canvas>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<script>
const ctx = document.getElementById('progressChart').getContext('2d');
const dateLabels = <?php echo json_encode($dateLabels); ?>;

function drawProgressChart() { // Build fresh options at the breakpoint so desktop defaults never inherit mobile settings.
<?php if ($chartType === 'workouts'): ?>
return createProgressPlot({ // Apply the shared phone layout without changing the series or desktop axes.
    type: 'bar',
    data: {
        labels: dateLabels,
        datasets: [{
            label: 'Workouts',
            data: <?php echo json_encode($workoutCounts); ?>,
            backgroundColor: 'rgba(102, 126, 234, 0.8)',
            borderColor: 'rgba(102, 126, 234, 1)',
            borderWidth: 1
        }, {
            label: 'Duration (minutes)',
            data: <?php echo json_encode($workoutDurations); ?>,
            backgroundColor: 'rgba(118, 75, 162, 0.8)',
            borderColor: 'rgba(118, 75, 162, 1)',
            borderWidth: 1,
            yAxisID: 'y1'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        scales: {
            y: {
                beginAtZero: true,
                title: {
                    display: true,
                    text: 'Number of Workouts'
                }
            },
            y1: {
                type: 'linear',
                display: true,
                position: 'right',
                beginAtZero: true,
                title: {
                    display: true,
                    text: 'Duration (minutes)'
                },
                grid: {
                    drawOnChartArea: false
                }
            }
        }
    }
});
<?php elseif ($chartType === 'calories'): ?>
return createProgressPlot({ // Apply the shared phone layout without changing the series or desktop axes.
    type: 'line',
    data: {
        labels: dateLabels,
        datasets: [{
            label: 'Calories Burned',
            data: <?php echo json_encode($workoutCalories); ?>,
            borderColor: 'rgba(245, 158, 11, 1)',
            backgroundColor: 'rgba(245, 158, 11, 0.1)',
            borderWidth: 2,
            fill: true,
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        scales: {
            y: {
                beginAtZero: true,
                title: {
                    display: true,
                    text: 'Calories (kcal)'
                }
            }
        }
    }
});
<?php elseif ($chartType === 'meals'): ?>
return createProgressPlot({ // Apply the shared phone layout without changing the series or desktop axes.
    type: 'bar',
    data: {
        labels: dateLabels,
        datasets: [{
            label: 'Meals Logged',
            data: <?php echo json_encode($mealCounts); ?>,
            backgroundColor: 'rgba(16, 185, 129, 0.8)',
            borderColor: 'rgba(16, 185, 129, 1)',
            borderWidth: 1
        }, {
            label: 'Calories Consumed',
            data: <?php echo json_encode($mealCalories); ?>,
            backgroundColor: 'rgba(5, 150, 105, 0.8)',
            borderColor: 'rgba(5, 150, 105, 1)',
            borderWidth: 1,
            yAxisID: 'y1'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        scales: {
            y: {
                beginAtZero: true,
                title: {
                    display: true,
                    text: 'Number of Meals'
                }
            },
            y1: {
                type: 'linear',
                display: true,
                position: 'right',
                beginAtZero: true,
                title: {
                    display: true,
                    text: 'Calories (kcal)'
                },
                grid: {
                    drawOnChartArea: false
                }
            }
        }
    }
});
<?php elseif ($chartType === 'water'): ?>
return createProgressPlot({ // Apply the shared phone layout without changing the series or desktop axes.
    type: 'bar',
    data: {
        labels: dateLabels,
        datasets: [{
            label: 'Water Intake (ml)',
            data: <?php echo json_encode($waterIntake); ?>,
            backgroundColor: 'rgba(59, 130, 246, 0.8)',
            borderColor: 'rgba(59, 130, 246, 1)',
            borderWidth: 1
        }, {
            label: 'Daily Target (ml)',
            data: <?php echo json_encode($waterTarget); ?>,
            backgroundColor: 'rgba(37, 99, 235, 0.3)',
            borderColor: 'rgba(37, 99, 235, 1)',
            borderWidth: 1,
            borderDash: [5, 5]
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        scales: {
            y: {
                beginAtZero: true,
                title: {
                    display: true,
                    text: 'Water Intake (ml)'
                }
            }
        }
    }
});
<?php endif; ?>
} // End the server-selected chart configuration.

const phonePlot = window.matchMedia('(max-width: 768px)'); // Match the dedicated phone container height.
function createProgressPlot(config) { // Apply the same spacing rules to every chart type.
    if (phonePlot.matches) { // Keep desktop Chart.js settings intact.
        config.options.maintainAspectRatio = false; // Use the panel height instead of shrinking in proportion to width.
        config.options.plugins = { legend: { labels: { boxWidth: 12, padding: 8 } } }; // Reserve more width for the full series names.
        config.options.scales.x = { ticks: { maxRotation: 0, maxTicksLimit: 3, autoSkipPadding: 10 } }; // Space dates apart on dual-axis plots while retaining every data point.
        for (const axis of Object.values(config.options.scales)) { // Limit tick density on both vertical scales.
            if (axis.beginAtZero) axis.ticks = { precision: 0, maxTicksLimit: 6 }; // Keep empty count scales free of fractional labels.
        } // Leave date labels independent of numeric formatting.
    } // End phone-only options.
    return new Chart(ctx, config); // Render with the original data and tooltip values.
} // End shared chart setup.

let chart = drawProgressChart(); // Keep the instance for rotation across the phone breakpoint.
phonePlot.addEventListener('change', () => { // Chart.js handles ordinary resizes within either layout.
    if (!chart) return; // Ignore unsupported chart selections without touching the canvas.
    const visible = chart.data.datasets.map((_, i) => chart.isDatasetVisible(i)); // Preserve user legend choices across rotation.
    chart.destroy(); // Release the old resize observer and restore the original canvas dimensions.
    chart = drawProgressChart(); // Recalculate sizing with the new layout's aspect ratio.
    visible.forEach((show, i) => chart.setDatasetVisibility(i, show)); // Retain hidden series when returning to desktop.
    chart.update('none'); // Avoid replaying the initial animation during rotation.
}); // End breakpoint handling.
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

