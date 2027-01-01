<?php
/**
 * Trainer - Create/Edit Routine
 * Simple form to create or edit a workout routine
 */
require_once __DIR__ . '/../../includes/init.php';

// Require trainer authentication
requireRole('trainer');

$pageTitle = 'Create Routine - ' . APP_NAME;
$userId = getCurrentUserId();
$db = Database::getInstance();

// Get routine for editing
$editRoutine = null;
$existingExercises = [];
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $routineId = (int)$_GET['id'];
    $editRoutine = $db->selectOne("
        SELECT * 
        FROM workout_routines 
        WHERE routine_id = ? AND creator_id = ?
    ", [$routineId, $userId]);
    
    if (!$editRoutine) {
        setFlashMessage('error', 'Routine not found or you do not have permission to edit it.');
        redirect(APP_URL . '/modules/trainer/routines.php');
    }
    
    // Load existing exercises
    $existingExercises = $db->select("
        SELECT * FROM routine_exercises 
        WHERE routine_id = ? 
        ORDER BY order_position ASC, exercise_id ASC
    ", [$routineId]);
    
    $pageTitle = 'Edit Routine - ' . APP_NAME;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $routineId = (int)($_POST['routine_id'] ?? 0);
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $difficulty = sanitize($_POST['difficulty_level']);
    $category = sanitize($_POST['category']);
    $duration = (int)$_POST['duration_minutes'];
    $equipment = sanitize($_POST['equipment_needed'] ?? '');
    $targetMuscles = sanitize($_POST['target_muscle_groups'] ?? '');
    $caloriesEstimate = !empty($_POST['calories_burned_estimate']) ? (int)$_POST['calories_burned_estimate'] : null;
    $isPublic = isset($_POST['is_public']) ? 1 : 0;
    $status = sanitize($_POST['status']);
    
    $errors = [];
    
    // Validation
    if (empty($title)) $errors[] = 'Title is required.';
    if (empty($description)) $errors[] = 'Description is required.';
    if (empty($difficulty)) $errors[] = 'Difficulty level is required.';
    if (empty($category)) $errors[] = 'Category is required.';
    if ($duration <= 0) $errors[] = 'Duration must be greater than 0.';
    
    if (empty($errors)) {
        if ($routineId === 0) {
            // Create new routine
            $query = "INSERT INTO workout_routines 
                     (title, description, creator_id, difficulty_level, duration_minutes, category, 
                      equipment_needed, target_muscle_groups, calories_burned_estimate, is_public, status, created_at) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            $params = [$title, $description, $userId, $difficulty, $duration, $category, 
                      $equipment, $targetMuscles, $caloriesEstimate, $isPublic, $status];
            
            if ($db->execute($query, $params)) {
                $newRoutineId = $db->lastInsertId();
                
                // Save exercises
                if (isset($_POST['exercises']) && is_array($_POST['exercises'])) {
                    $exerciseErrors = saveExercises($db, $newRoutineId, $_POST['exercises']);
                    if (!empty($exerciseErrors)) {
                        $errors = array_merge($errors, $exerciseErrors);
                    }
                }
                
                if (empty($errors)) {
                    logActivity($userId, 'create_routine', "Created routine: $title");
                    setFlashMessage('success', 'Routine created successfully.');
                    redirect(APP_URL . '/modules/trainer/routines.php');
                }
            } else {
                $errors[] = 'Failed to create routine.';
            }
        } else {
            // Update existing routine - verify ownership
            $existingRoutine = $db->selectOne("
                SELECT routine_id 
                FROM workout_routines 
                WHERE routine_id = ? AND creator_id = ?
            ", [$routineId, $userId]);
            
            if ($existingRoutine) {
                $query = "UPDATE workout_routines SET 
                         title = ?, description = ?, difficulty_level = ?, duration_minutes = ?, 
                         category = ?, equipment_needed = ?, target_muscle_groups = ?, 
                         calories_burned_estimate = ?, is_public = ?, status = ? 
                         WHERE routine_id = ?";
                $params = [$title, $description, $difficulty, $duration, $category, 
                          $equipment, $targetMuscles, $caloriesEstimate, $isPublic, $status, $routineId];
                
                if ($db->execute($query, $params)) {
                    // Delete existing exercises and save new ones
                    $db->execute("DELETE FROM routine_exercises WHERE routine_id = ?", [$routineId]);
                    
                    // Save exercises
                    if (isset($_POST['exercises']) && is_array($_POST['exercises'])) {
                        $exerciseErrors = saveExercises($db, $routineId, $_POST['exercises']);
                        if (!empty($exerciseErrors)) {
                            $errors = array_merge($errors, $exerciseErrors);
                        }
                    }
                    
                    if (empty($errors)) {
                        logActivity($userId, 'update_routine', "Updated routine: $title");
                        setFlashMessage('success', 'Routine updated successfully.');
                        redirect(APP_URL . '/modules/trainer/routines.php');
                    }
                } else {
                    $errors[] = 'Failed to update routine.';
                }
            } else {
                $errors[] = 'Routine not found or you do not have permission to edit it.';
            }
        }
    }
    
    if (!empty($errors)) {
        setFlashMessage('error', implode('<br>', $errors));
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<!-- Keep .container horizontal gutter by setting only top/bottom padding -->
<div class="container" style="padding-top: 2rem; padding-bottom: 2rem;">
    <!-- flex-wrap-mobile: allows title and back button to stack neatly on phones -->
    <div class="flex-wrap-mobile" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
        <h1 style="font-size: 2rem; color: var(--dark-color); margin: 0;">
            <i class="fas fa-<?php echo $editRoutine ? 'edit' : 'plus'; ?>"></i> 
            <?php echo $editRoutine ? 'Edit Routine' : 'Create New Routine'; ?>
        </h1>
        <a href="<?php echo APP_URL; ?>/modules/trainer/routines.php" class="btn btn-outline">
            <i class="fas fa-arrow-left"></i> Back to My Routines
        </a>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Routine Information</h3>
        </div>
        <div class="card-body">
            <form method="POST" action="" id="routine-form">
                <input type="hidden" name="routine_id" value="<?php echo $editRoutine['routine_id'] ?? 0; ?>">
                
                <div class="form-group" style="margin-bottom: 1.5rem;">
                    <label class="form-label" for="title">Title *</label>
                    <input type="text" class="form-control" id="title" name="title" 
                           value="<?php echo sanitize($editRoutine['title'] ?? ''); ?>" 
                           placeholder="e.g., Full Body Strength Training" required>
                </div>
                
                <div class="form-group" style="margin-bottom: 1.5rem;">
                    <label class="form-label" for="description">Description *</label>
                    <textarea class="form-control" id="description" name="description" rows="5" 
                              placeholder="Describe the routine, its benefits, and what users can expect..." required><?php echo sanitize($editRoutine['description'] ?? ''); ?></textarea>
                </div>
                
                <!-- grid-3: 3 columns on desktop, stacks to 1 column on phones -->
                <div class="form-row grid-3" style="gap: 1.5rem; margin-bottom: 1.5rem;">
                    <div class="form-group">
                        <label class="form-label" for="difficulty_level">Difficulty Level *</label>
                        <select class="form-control" id="difficulty_level" name="difficulty_level" required>
                            <option value="">Select difficulty</option>
                            <option value="beginner" <?php echo ($editRoutine['difficulty_level'] ?? '') === 'beginner' ? 'selected' : ''; ?>>Beginner</option>
                            <option value="intermediate" <?php echo ($editRoutine['difficulty_level'] ?? '') === 'intermediate' ? 'selected' : ''; ?>>Intermediate</option>
                            <option value="advanced" <?php echo ($editRoutine['difficulty_level'] ?? '') === 'advanced' ? 'selected' : ''; ?>>Advanced</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="category">Category *</label>
                        <select class="form-control" id="category" name="category" required>
                            <option value="">Select category</option>
                            <option value="cardio" <?php echo ($editRoutine['category'] ?? '') === 'cardio' ? 'selected' : ''; ?>>Cardio</option>
                            <option value="strength" <?php echo ($editRoutine['category'] ?? '') === 'strength' ? 'selected' : ''; ?>>Strength</option>
                            <option value="flexibility" <?php echo ($editRoutine['category'] ?? '') === 'flexibility' ? 'selected' : ''; ?>>Flexibility</option>
                            <option value="hiit" <?php echo ($editRoutine['category'] ?? '') === 'hiit' ? 'selected' : ''; ?>>HIIT</option>
                            <option value="yoga" <?php echo ($editRoutine['category'] ?? '') === 'yoga' ? 'selected' : ''; ?>>Yoga</option>
                            <option value="mixed" <?php echo ($editRoutine['category'] ?? '') === 'mixed' ? 'selected' : ''; ?>>Mixed</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="duration_minutes">Duration (minutes) *</label>
                        <input type="number" class="form-control" id="duration_minutes" name="duration_minutes" 
                               value="<?php echo $editRoutine['duration_minutes'] ?? 30; ?>" 
                               min="1" max="300" required>
                    </div>
                </div>
                
                <!-- grid-2: 2 columns on desktop, stacks to 1 column on phones -->
                <div class="form-row grid-2" style="gap: 1.5rem; margin-bottom: 1.5rem;">
                    <div class="form-group">
                        <label class="form-label" for="equipment_needed">Equipment Needed</label>
                        <input type="text" class="form-control" id="equipment_needed" name="equipment_needed" 
                               value="<?php echo sanitize($editRoutine['equipment_needed'] ?? ''); ?>" 
                               placeholder="e.g., Dumbbells, Resistance Bands, Yoga Mat">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="target_muscle_groups">Target Muscle Groups</label>
                        <input type="text" class="form-control" id="target_muscle_groups" name="target_muscle_groups" 
                               value="<?php echo sanitize($editRoutine['target_muscle_groups'] ?? ''); ?>" 
                               placeholder="e.g., Chest, Back, Legs, Core">
                    </div>
                </div>
                
                <!-- grid-2: 2 columns on desktop, stacks to 1 column on phones -->
                <div class="form-row grid-2" style="gap: 1.5rem; margin-bottom: 1.5rem;">
                    <div class="form-group">
                        <label class="form-label" for="calories_burned_estimate">Estimated Calories Burned</label>
                        <input type="number" class="form-control" id="calories_burned_estimate" name="calories_burned_estimate" 
                               value="<?php echo $editRoutine['calories_burned_estimate'] ?? ''; ?>" 
                               min="0" placeholder="Optional">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="status">Status *</label>
                        <select class="form-control" id="status" name="status" required>
                            <option value="active" <?php echo ($editRoutine['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="draft" <?php echo ($editRoutine['status'] ?? '') === 'draft' ? 'selected' : ''; ?>>Draft</option>
                            <option value="archived" <?php echo ($editRoutine['status'] ?? '') === 'archived' ? 'selected' : ''; ?>>Archived</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group" style="margin-bottom: 1.5rem;">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <input type="checkbox" id="is_public" name="is_public" 
                               <?php echo ($editRoutine['is_public'] ?? 1) ? 'checked' : ''; ?>>
                        <label for="is_public" style="margin: 0; cursor: pointer;">Make this routine public (visible to all users)</label>
                    </div>
                </div>
                
                <!-- Exercises Section -->
                <div style="margin-top: 2rem; padding-top: 2rem; border-top: 2px solid #e5e7eb;">
                    <!-- flex-wrap-mobile: keeps Exercises heading and Add Exercise button from colliding -->
                    <div class="flex-wrap-mobile" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                        <h3 style="margin: 0; color: var(--dark-color);">
                            <i class="fas fa-dumbbell"></i> Exercises
                        </h3>
                        <button type="button" class="btn btn-sm btn-primary" onclick="addExercise()">
                            <i class="fas fa-plus"></i> Add Exercise
                        </button>
                    </div>
                    <p style="color: #6b7280; font-size: 0.875rem; margin-bottom: 1.5rem;">
                        Add exercises to your routine. Each exercise should have either sets/reps or duration. Rest time is optional.
                    </p>
                    <div id="exercises-container">
                <?php if (!empty($existingExercises)): ?>
                    <?php foreach ($existingExercises as $index => $exercise): ?>
                        <div class="exercise-item" style="padding: 1.5rem; border: 1px solid #e5e7eb; border-radius: 8px; margin-bottom: 1rem; background-color: #f9fafb;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                                <h4 style="margin: 0; color: var(--dark-color);">
                                    <i class="fas fa-grip-vertical" style="color: #9ca3af; margin-right: 0.5rem;"></i>
                                    Exercise <?php echo $index + 1; ?>
                                </h4>
                                <button type="button" class="btn btn-sm btn-danger" onclick="removeExercise(this)">
                                    <i class="fas fa-trash"></i> Remove
                                </button>
                            </div>
                            <div class="form-row" style="display: grid; grid-template-columns: 1fr; gap: 1rem;">
                                <div class="form-group">
                                    <label class="form-label">Exercise Name *</label>
                                    <input type="text" class="form-control" name="exercises[<?php echo $index; ?>][exercise_name]" 
                                           value="<?php echo htmlspecialchars($exercise['exercise_name']); ?>" 
                                           placeholder="e.g., Push-ups" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Description</label>
                                    <textarea class="form-control" name="exercises[<?php echo $index; ?>][description]" 
                                              rows="2" placeholder="Instructions on how to perform this exercise..."><?php echo htmlspecialchars($exercise['description'] ?? ''); ?></textarea>
                                </div>
                                <!-- grid-4: 4 columns on desktop, 2 on tablet, 1 on small phone -->
                <div class="form-row grid-4">
                                    <div class="form-group">
                                        <label class="form-label">Sets</label>
                                        <input type="number" class="form-control" name="exercises[<?php echo $index; ?>][sets]" 
                                               value="<?php echo $exercise['sets'] ?? ''; ?>" 
                                               min="0" placeholder="e.g., 3">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Reps</label>
                                        <input type="number" class="form-control" name="exercises[<?php echo $index; ?>][reps]" 
                                               value="<?php echo $exercise['reps'] ?? ''; ?>" 
                                               min="0" placeholder="e.g., 12">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Duration (seconds)</label>
                                        <input type="number" class="form-control" name="exercises[<?php echo $index; ?>][duration_seconds]" 
                                               value="<?php echo $exercise['duration_seconds'] ?? ''; ?>" 
                                               min="0" placeholder="e.g., 60">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Rest (seconds)</label>
                                        <input type="number" class="form-control" name="exercises[<?php echo $index; ?>][rest_seconds]" 
                                               value="<?php echo $exercise['rest_seconds'] ?? ''; ?>" 
                                               min="0" placeholder="e.g., 30">
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
                    <?php if (empty($existingExercises)): ?>
                        <div style="text-align: center; padding: 2rem; color: #9ca3af;">
                            <i class="fas fa-dumbbell" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.3;"></i>
                            <p style="margin: 0;">No exercises added yet. Click "Add Exercise" to get started.</p>
                        </div>
                    <?php endif; ?>
                    </div>
                </div>
                
                <!-- Form Actions -->
                <!-- flex-wrap-mobile: allows Save and Cancel buttons to wrap cleanly on phones -->
                <div class="flex-wrap-mobile" style="margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid #e5e7eb; display: flex; gap: 1rem;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> <?php echo $editRoutine ? 'Update Routine' : 'Create Routine'; ?>
                    </button>
                    <a href="<?php echo APP_URL; ?>/modules/trainer/routines.php" class="btn btn-outline">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let exerciseCount = <?php echo count($existingExercises); ?>;
const exercisesContainer = document.getElementById('exercises-container');

function addExercise() {
    const exerciseHtml = `
        <div class="exercise-item" style="padding: 1.5rem; border: 1px solid #e5e7eb; border-radius: 8px; margin-bottom: 1rem; background-color: #f9fafb;">
            <!-- flex-wrap-mobile: keeps exercise label and remove button neat on narrow screens -->
            <div class="flex-wrap-mobile" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                <h4 style="margin: 0; color: var(--dark-color);">
                    <i class="fas fa-grip-vertical" style="color: #9ca3af; margin-right: 0.5rem;"></i>
                    Exercise ${exerciseCount + 1}
                </h4>
                <button type="button" class="btn btn-sm btn-danger" onclick="removeExercise(this)">
                    <i class="fas fa-trash"></i> Remove
                </button>
            </div>
            <div class="form-row" style="display: grid; grid-template-columns: 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label">Exercise Name *</label>
                    <input type="text" class="form-control" name="exercises[${exerciseCount}][exercise_name]" 
                           placeholder="e.g., Push-ups" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea class="form-control" name="exercises[${exerciseCount}][description]" 
                              rows="2" placeholder="Instructions on how to perform this exercise..."></textarea>
                </div>
                <!-- grid-4: 4 columns on desktop, 2 on tablet, 1 on small phone -->
                <div class="form-row grid-4">
                    <div class="form-group">
                        <label class="form-label">Sets</label>
                        <input type="number" class="form-control" name="exercises[${exerciseCount}][sets]" 
                               min="0" placeholder="e.g., 3">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Reps</label>
                        <input type="number" class="form-control" name="exercises[${exerciseCount}][reps]" 
                               min="0" placeholder="e.g., 12">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Duration (seconds)</label>
                        <input type="number" class="form-control" name="exercises[${exerciseCount}][duration_seconds]" 
                               min="0" placeholder="e.g., 60">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Rest (seconds)</label>
                        <input type="number" class="form-control" name="exercises[${exerciseCount}][rest_seconds]" 
                               min="0" placeholder="e.g., 30">
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Remove empty state message if it exists
    const emptyState = exercisesContainer.querySelector('div[style*="text-align: center"]');
    if (emptyState) {
        emptyState.remove();
    }
    
    exercisesContainer.insertAdjacentHTML('beforeend', exerciseHtml);
    exerciseCount++;
    updateExerciseNumbers();
}

function removeExercise(button) {
    const exerciseItem = button.closest('.exercise-item');
    exerciseItem.remove();
    updateExerciseNumbers();
    
    // Show empty state if no exercises remain
    if (exercisesContainer.children.length === 0) {
        exercisesContainer.innerHTML = `
            <div style="text-align: center; padding: 2rem; color: #9ca3af;">
                <i class="fas fa-dumbbell" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.3;"></i>
                <p style="margin: 0;">No exercises added yet. Click "Add Exercise" to get started.</p>
            </div>
        `;
    }
}

function updateExerciseNumbers() {
    const exerciseItems = exercisesContainer.querySelectorAll('.exercise-item');
    exerciseItems.forEach((item, index) => {
        const heading = item.querySelector('h4');
        if (heading) {
            heading.innerHTML = `<i class="fas fa-grip-vertical" style="color: #9ca3af; margin-right: 0.5rem;"></i>Exercise ${index + 1}`;
        }
    });
}

// Form is already set up, exercises will be submitted automatically
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

