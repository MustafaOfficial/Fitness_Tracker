<?php
/**
 * User Activities - Log Workout, Meal, Water
 * All logging functionality in one page with tabs
 */
require_once __DIR__ . '/../../includes/init.php';

// Require user authentication
requireRole('user');

$pageTitle = 'Log Activities - ' . APP_NAME;
$userId = getCurrentUserId();
$db = Database::getInstance();

$errors = [];
$success = false;
$activeTab = $_GET['tab'] ?? 'workout'; // workout, meal, water

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'log_workout') {
        $workoutDate = sanitize($_POST['workout_date'] ?? date('Y-m-d'));
        $workoutType = sanitize($_POST['workout_type'] ?? '');
        $duration = (int)($_POST['duration_minutes'] ?? 0);
        $calories = !empty($_POST['calories_burned']) ? (int)$_POST['calories_burned'] : null;
        $routineId = !empty($_POST['routine_id']) ? (int)$_POST['routine_id'] : null;
        $intensity = sanitize($_POST['intensity'] ?? null);
        $notes = sanitize($_POST['notes'] ?? '');
        
        // Validation
        if (empty($workoutType)) {
            $errors[] = 'Workout type is required.';
        }
        if ($duration <= 0) {
            $errors[] = 'Duration must be greater than 0 minutes.';
        }
        
        if (empty($errors)) {
            $query = "INSERT INTO workout_logs 
                     (user_id, routine_id, workout_date, workout_type, duration_minutes, 
                      calories_burned, intensity, notes, created_at) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            $params = [$userId, $routineId, $workoutDate, $workoutType, $duration, $calories, $intensity, $notes];
            
            if ($db->execute($query, $params)) {
                logActivity($userId, 'log_workout', "Logged workout: $workoutType");
                setFlashMessage('success', 'Workout logged successfully!');
                redirect(APP_URL . '/modules/user/activities.php?tab=workout');
            } else {
                $errors[] = 'Failed to log workout. Please try again.';
            }
        }
        $activeTab = 'workout';
        
    } elseif ($action === 'log_meal') {
        $mealDate = sanitize($_POST['meal_date'] ?? date('Y-m-d'));
        $mealType = sanitize($_POST['meal_type'] ?? '');
        $mealName = sanitize($_POST['meal_name'] ?? '');
        $calories = !empty($_POST['calories']) ? (int)$_POST['calories'] : null;
        $protein = !empty($_POST['protein_grams']) ? (float)$_POST['protein_grams'] : null;
        $carbs = !empty($_POST['carbs_grams']) ? (float)$_POST['carbs_grams'] : null;
        $fats = !empty($_POST['fats_grams']) ? (float)$_POST['fats_grams'] : null;
        $notes = sanitize($_POST['notes'] ?? '');
        
        // Validation
        if (empty($mealType)) {
            $errors[] = 'Meal type is required.';
        }
        if (empty($mealName)) {
            $errors[] = 'Meal name is required.';
        }
        
        if (empty($errors)) {
            $query = "INSERT INTO meal_logs 
                     (user_id, meal_date, meal_type, meal_name, calories, 
                      protein_grams, carbs_grams, fats_grams, notes, created_at) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            $params = [$userId, $mealDate, $mealType, $mealName, $calories, $protein, $carbs, $fats, $notes];
            
            if ($db->execute($query, $params)) {
                logActivity($userId, 'log_meal', "Logged meal: $mealName");
                setFlashMessage('success', 'Meal logged successfully!');
                redirect(APP_URL . '/modules/user/activities.php?tab=meal');
            } else {
                $errors[] = 'Failed to log meal. Please try again.';
            }
        }
        $activeTab = 'meal';
        
    } elseif ($action === 'log_water') {
        $logDate = sanitize($_POST['log_date'] ?? date('Y-m-d'));
        $intakeMl = (int)($_POST['intake_ml'] ?? 0);
        $targetMl = !empty($_POST['target_ml']) ? (int)$_POST['target_ml'] : 2000;
        
        // Validation
        if ($intakeMl <= 0) {
            $errors[] = 'Water intake must be greater than 0 ml.';
        }
        
        if (empty($errors)) {
            // Check if entry exists for this date
            $existing = $db->selectOne(
                "SELECT water_log_id FROM water_intake_logs WHERE user_id = ? AND log_date = ?",
                [$userId, $logDate]
            );
            
            if ($existing) {
                // Update existing entry
                $query = "UPDATE water_intake_logs SET intake_ml = intake_ml + ?, target_ml = ? 
                         WHERE user_id = ? AND log_date = ?";
                $params = [$intakeMl, $targetMl, $userId, $logDate];
            } else {
                // Insert new entry
                $query = "INSERT INTO water_intake_logs 
                         (user_id, log_date, intake_ml, target_ml, created_at) 
                         VALUES (?, ?, ?, ?, NOW())";
                $params = [$userId, $logDate, $intakeMl, $targetMl];
            }
            
            if ($db->execute($query, $params)) {
                logActivity($userId, 'log_water', "Logged water intake: {$intakeMl}ml");
                setFlashMessage('success', 'Water intake logged successfully!');
                redirect(APP_URL . '/modules/user/activities.php?tab=water');
            } else {
                $errors[] = 'Failed to log water intake. Please try again.';
            }
        }
        $activeTab = 'water';
    }
    
    if (!empty($errors)) {
        setFlashMessage('error', implode('<br>', $errors));
    }
}

// Get user's active routines for workout logging
$userRoutines = $db->select("
    SELECT ur.routine_id, wr.title 
    FROM user_routines ur
    INNER JOIN workout_routines wr ON ur.routine_id = wr.routine_id
    WHERE ur.user_id = ? AND ur.is_active = TRUE AND wr.status = 'active'
    ORDER BY wr.title
", [$userId]);

// Get recent logs for display
$recentWorkouts = $db->select("
    SELECT wl.*, wr.title as routine_name
    FROM workout_logs wl
    LEFT JOIN workout_routines wr ON wl.routine_id = wr.routine_id
    WHERE wl.user_id = ?
    ORDER BY wl.workout_date DESC, wl.created_at DESC
    LIMIT 5
", [$userId]);

$recentMeals = $db->select("
    SELECT * FROM meal_logs
    WHERE user_id = ?
    ORDER BY meal_date DESC, created_at DESC
    LIMIT 5
", [$userId]);

$recentWater = $db->select("
    SELECT * FROM water_intake_logs
    WHERE user_id = ?
    ORDER BY log_date DESC
    LIMIT 7
", [$userId]);

// Get today's water intake
$todayWater = $db->selectOne("
    SELECT intake_ml, target_ml FROM water_intake_logs
    WHERE user_id = ? AND log_date = CURDATE()
", [$userId]);

include __DIR__ . '/../../includes/header.php';
?>

<!-- Keep .container horizontal gutter by setting only top/bottom padding -->
<div class="container" style="padding-top: 2rem; padding-bottom: 2rem;">
    <!-- Page Header -->
    <div style="margin-bottom: 2rem;">
        <h1 style="font-size: 2rem; color: var(--dark-color); margin-bottom: 0.5rem;">
            <i class="fas fa-running"></i> Log Activities
        </h1>
        <p style="color: #6b7280;">Track your workouts, meals, and water intake</p>
    </div>
    
    <!-- Tabs Navigation -->
    <!-- Limit equal-width mobile controls to the activity switcher while preserving the desktop row. -->
    <div class="activity-tabs" style="display: flex; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 2rem; border-bottom: 2px solid #e5e7eb;">
        <a href="?tab=workout" 
           style="padding: 1rem 1.5rem; text-decoration: none; color: <?php echo $activeTab === 'workout' ? 'var(--primary-color)' : '#6b7280'; ?>; 
                  border-bottom: 2px solid <?php echo $activeTab === 'workout' ? 'var(--primary-color)' : 'transparent'; ?>; 
                  margin-bottom: -2px; font-weight: <?php echo $activeTab === 'workout' ? '600' : '400'; ?>;">
            <i class="fas fa-dumbbell"></i> Workout
        </a>
        <a href="?tab=meal" 
           style="padding: 1rem 1.5rem; text-decoration: none; color: <?php echo $activeTab === 'meal' ? 'var(--primary-color)' : '#6b7280'; ?>; 
                  border-bottom: 2px solid <?php echo $activeTab === 'meal' ? 'var(--primary-color)' : 'transparent'; ?>; 
                  margin-bottom: -2px; font-weight: <?php echo $activeTab === 'meal' ? '600' : '400'; ?>;">
            <i class="fas fa-utensils"></i> Meal
        </a>
        <a href="?tab=water" 
           style="padding: 1rem 1.5rem; text-decoration: none; color: <?php echo $activeTab === 'water' ? 'var(--primary-color)' : '#6b7280'; ?>; 
                  border-bottom: 2px solid <?php echo $activeTab === 'water' ? 'var(--primary-color)' : 'transparent'; ?>; 
                  margin-bottom: -2px; font-weight: <?php echo $activeTab === 'water' ? '600' : '400'; ?>;">
            <i class="fas fa-tint"></i> Water
        </a>
    </div>
    
    <!-- layout-sidebar: main form + 400px sidebar on desktop, stacks at <=1024px -->
    <div class="layout-sidebar">
        <!-- Main Form Area -->
        <div>
            <!-- Workout Tab -->
            <?php if ($activeTab === 'workout'): ?>
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-dumbbell"></i> Log Workout
                        </h3>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="log_workout">
                            
                            <div class="form-group">
                                <label for="workout_date">Date <span class="required">*</span></label>
                                <input type="date" id="workout_date" name="workout_date" 
                                       value="<?php echo date('Y-m-d'); ?>" required class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="workout_type">Workout Type <span class="required">*</span></label>
                                <input type="text" id="workout_type" name="workout_type" 
                                       placeholder="e.g., Running, Gym, Yoga, Cycling" required class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="routine_id">Routine (Optional)</label>
                                <select id="routine_id" name="routine_id" class="form-control">
                                    <option value="">-- Select Routine --</option>
                                    <?php foreach ($userRoutines as $routine): ?>
                                        <option value="<?php echo $routine['routine_id']; ?>">
                                            <?php echo sanitize($routine['title']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <!-- grid-2: side-by-side on desktop, stacks to 1 column on phones -->
                            <div class="grid-2">
                                <div class="form-group">
                                    <label for="duration_minutes">Duration (minutes) <span class="required">*</span></label>
                                    <input type="number" id="duration_minutes" name="duration_minutes" 
                                           min="1" required class="form-control">
                                </div>
                                
                                <div class="form-group">
                                    <label for="calories_burned">Calories Burned</label>
                                    <input type="number" id="calories_burned" name="calories_burned" 
                                           min="0" class="form-control">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="intensity">Intensity</label>
                                <select id="intensity" name="intensity" class="form-control">
                                    <option value="">-- Select Intensity --</option>
                                    <option value="low">Low</option>
                                    <option value="moderate">Moderate</option>
                                    <option value="high">High</option>
                                    <option value="very_high">Very High</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="notes">Notes</label>
                                <textarea id="notes" name="notes" rows="3" 
                                          placeholder="Any additional notes about your workout..." 
                                          class="form-control"></textarea>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Log Workout
                            </button>
                        </form>
                    </div>
                </div>
            
            <!-- Meal Tab -->
            <?php elseif ($activeTab === 'meal'): ?>
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-utensils"></i> Log Meal
                        </h3>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="log_meal">
                            
                            <div class="form-group">
                                <label for="meal_date">Date <span class="required">*</span></label>
                                <input type="date" id="meal_date" name="meal_date" 
                                       value="<?php echo date('Y-m-d'); ?>" required class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="meal_type">Meal Type <span class="required">*</span></label>
                                <select id="meal_type" name="meal_type" required class="form-control">
                                    <option value="">-- Select Meal Type --</option>
                                    <option value="breakfast">Breakfast</option>
                                    <option value="lunch">Lunch</option>
                                    <option value="dinner">Dinner</option>
                                    <option value="snack">Snack</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="meal_name">Meal Name <span class="required">*</span></label>
                                <input type="text" id="meal_name" name="meal_name" 
                                       placeholder="e.g., Grilled Chicken Salad" required class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="calories">Calories</label>
                                <input type="number" id="calories" name="calories" 
                                       min="0" class="form-control">
                            </div>
                            
                            <!-- grid-3: 3 columns on desktop, stacks to 1 column on phones -->
                            <div class="grid-3">
                                <div class="form-group">
                                    <label for="protein_grams">Protein (g)</label>
                                    <input type="number" id="protein_grams" name="protein_grams" 
                                           min="0" step="0.1" class="form-control">
                                </div>
                                
                                <div class="form-group">
                                    <label for="carbs_grams">Carbs (g)</label>
                                    <input type="number" id="carbs_grams" name="carbs_grams" 
                                           min="0" step="0.1" class="form-control">
                                </div>
                                
                                <div class="form-group">
                                    <label for="fats_grams">Fats (g)</label>
                                    <input type="number" id="fats_grams" name="fats_grams" 
                                           min="0" step="0.1" class="form-control">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="notes">Notes</label>
                                <textarea id="notes" name="notes" rows="3" 
                                          placeholder="Any additional notes..." 
                                          class="form-control"></textarea>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Log Meal
                            </button>
                        </form>
                    </div>
                </div>
            
            <!-- Water Tab -->
            <?php elseif ($activeTab === 'water'): ?>
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-tint"></i> Log Water Intake
                        </h3>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="log_water">
                            
                            <div class="form-group">
                                <label for="log_date">Date <span class="required">*</span></label>
                                <input type="date" id="log_date" name="log_date" 
                                       value="<?php echo date('Y-m-d'); ?>" required class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="intake_ml">Water Intake (ml) <span class="required">*</span></label>
                                <input type="number" id="intake_ml" name="intake_ml" 
                                       min="1" placeholder="e.g., 250, 500, 1000" required class="form-control">
                                <small style="color: #6b7280;">Common amounts: 250ml (glass), 500ml (bottle), 1000ml (liter)</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="target_ml">Daily Target (ml)</label>
                                <input type="number" id="target_ml" name="target_ml" 
                                       value="<?php echo $todayWater['target_ml'] ?? 2000; ?>" 
                                       min="0" class="form-control">
                            </div>
                            
                            <?php if ($todayWater): ?>
                                <div style="background-color: #e0f2fe; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                                    <p style="margin: 0; font-weight: 600; color: #0369a1;">
                                        Today's Total: <?php echo $todayWater['intake_ml']; ?>ml / <?php echo $todayWater['target_ml']; ?>ml
                                    </p>
                                    <div style="background-color: #bae6fd; border-radius: 4px; height: 8px; margin-top: 0.5rem;">
                                        <div style="background-color: #0284c7; border-radius: 4px; height: 100%; 
                                                 width: <?php echo min(100, ($todayWater['intake_ml'] / $todayWater['target_ml']) * 100); ?>%;"></div>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Log Water Intake
                            </button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Recent Logs Sidebar -->
        <div>
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title" style="font-size: 1rem;">
                        <i class="fas fa-history"></i> Recent Logs
                    </h3>
                </div>
                <div class="card-body">
                    <!-- Recent Workouts -->
                    <div style="margin-bottom: 1.5rem;">
                        <h4 style="font-size: 0.875rem; color: #6b7280; margin-bottom: 0.5rem; text-transform: uppercase;">
                            Workouts
                        </h4>
                        <?php if (empty($recentWorkouts)): ?>
                            <p style="color: #9ca3af; font-size: 0.875rem;">No workouts logged yet</p>
                        <?php else: ?>
                            <?php foreach ($recentWorkouts as $workout): ?>
                                <div style="padding: 0.75rem; background-color: #f9fafb; border-radius: 6px; margin-bottom: 0.5rem;">
                                    <div style="display: flex; justify-content: space-between; align-items: start;">
                                        <div>
                                            <p style="margin: 0; font-weight: 600; font-size: 0.875rem;">
                                                <?php echo sanitize($workout['workout_type']); ?>
                                            </p>
                                            <p style="margin: 0.25rem 0 0; font-size: 0.75rem; color: #6b7280;">
                                                <?php echo $workout['duration_minutes']; ?> mins
                                                <?php if ($workout['calories_burned']): ?>
                                                    • <?php echo $workout['calories_burned']; ?> cal
                                                <?php endif; ?>
                                            </p>
                                        </div>
                                        <span style="font-size: 0.75rem; color: #9ca3af;">
                                            <?php echo date('M d', strtotime($workout['workout_date'])); ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Recent Meals -->
                    <div style="margin-bottom: 1.5rem;">
                        <h4 style="font-size: 0.875rem; color: #6b7280; margin-bottom: 0.5rem; text-transform: uppercase;">
                            Meals
                        </h4>
                        <?php if (empty($recentMeals)): ?>
                            <p style="color: #9ca3af; font-size: 0.875rem;">No meals logged yet</p>
                        <?php else: ?>
                            <?php foreach ($recentMeals as $meal): ?>
                                <div style="padding: 0.75rem; background-color: #f9fafb; border-radius: 6px; margin-bottom: 0.5rem;">
                                    <div style="display: flex; justify-content: space-between; align-items: start;">
                                        <div>
                                            <p style="margin: 0; font-weight: 600; font-size: 0.875rem;">
                                                <?php echo sanitize($meal['meal_name']); ?>
                                            </p>
                                            <p style="margin: 0.25rem 0 0; font-size: 0.75rem; color: #6b7280;">
                                                <?php echo ucfirst($meal['meal_type']); ?>
                                                <?php if ($meal['calories']): ?>
                                                    • <?php echo $meal['calories']; ?> cal
                                                <?php endif; ?>
                                            </p>
                                        </div>
                                        <span style="font-size: 0.75rem; color: #9ca3af;">
                                            <?php echo date('M d', strtotime($meal['meal_date'])); ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Recent Water -->
                    <div>
                        <h4 style="font-size: 0.875rem; color: #6b7280; margin-bottom: 0.5rem; text-transform: uppercase;">
                            Water (Last 7 Days)
                        </h4>
                        <?php if (empty($recentWater)): ?>
                            <p style="color: #9ca3af; font-size: 0.875rem;">No water logged yet</p>
                        <?php else: ?>
                            <?php foreach ($recentWater as $water): ?>
                                <div style="padding: 0.75rem; background-color: #f9fafb; border-radius: 6px; margin-bottom: 0.5rem;">
                                    <div style="display: flex; justify-content: space-between; align-items: center;">
                                        <div>
                                            <p style="margin: 0; font-weight: 600; font-size: 0.875rem;">
                                                <?php echo $water['intake_ml']; ?>ml
                                            </p>
                                            <p style="margin: 0.25rem 0 0; font-size: 0.75rem; color: #6b7280;">
                                                Target: <?php echo $water['target_ml']; ?>ml
                                            </p>
                                        </div>
                                        <span style="font-size: 0.75rem; color: #9ca3af;">
                                            <?php echo date('M d', strtotime($water['log_date'])); ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

