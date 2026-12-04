<?php
/**
 * Public Routine Details Page
 * View routine details without login required
 * Follow and feedback features require login
 */
require_once __DIR__ . '/../includes/init.php';

$db = Database::getInstance();

// Get routine ID
$routineId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($routineId === 0) {
    setFlashMessage('error', 'Invalid routine ID.');
    redirect(APP_URL . '/public/routines.php');
}

// Get routine details
$routine = $db->selectOne("
    SELECT wr.*,
           CONCAT(u.first_name, ' ', u.last_name) as creator_name,
           u.email as creator_email,
           t.trainer_id,
           t.specialization,
           t.certification,
           t.experience_years,
           t.bio as trainer_bio,
           t.rating as trainer_rating,
           t.total_reviews as trainer_reviews
    FROM workout_routines wr
    LEFT JOIN users u ON wr.creator_id = u.user_id
    LEFT JOIN trainers t ON u.user_id = t.user_id
    WHERE wr.routine_id = ? AND wr.is_public = 1 AND wr.status = 'active'
", [$routineId]);

if (!$routine) {
    setFlashMessage('error', 'Routine not found or not available.');
    redirect(APP_URL . '/public/routines.php');
}

// Get exercises for this routine
$exercises = $db->select("
    SELECT * FROM routine_exercises
    WHERE routine_id = ?
    ORDER BY order_position ASC, exercise_id ASC
", [$routineId]);

// Check if user is logged in and following this routine
$isFollowing = false;
$userFeedback = null;
$userId = null;
$userRole = null;

if (isLoggedIn()) {
    $userId = getCurrentUserId();
    $userRole = getCurrentUserRole();
    
    $isFollowing = $db->selectOne(
        "SELECT user_routine_id FROM user_routines WHERE user_id = ? AND routine_id = ? AND is_active = TRUE",
        [$userId, $routineId]
    );
    
    // Get existing feedback from this user
    $userFeedback = $db->selectOne(
        "SELECT * FROM user_feedback WHERE user_id = ? AND routine_id = ?",
        [$userId, $routineId]
    );
    
    // Handle follow/unfollow (only for logged-in users with role='user')
    if (isset($_GET['action']) && $userRole === 'user') {
        $action = $_GET['action'];
        
        if ($action === 'follow') {
            if (!$isFollowing) {
                $query = "INSERT INTO user_routines (user_id, routine_id, is_active, started_at) 
                         VALUES (?, ?, TRUE, NOW())";
                if ($db->execute($query, [$userId, $routineId])) {
                    logActivity($userId, 'follow_routine', "Started following routine: {$routine['title']}");
                    setFlashMessage('success', 'You are now following this routine!');
                    redirect(APP_URL . '/public/routine-details.php?id=' . $routineId);
                }
            }
        } elseif ($action === 'unfollow') {
            if ($isFollowing) {
                // First set is_active to FALSE
                $updateQuery = "UPDATE user_routines SET is_active = FALSE WHERE user_id = ? AND routine_id = ?";
                $db->execute($updateQuery, [$userId, $routineId]);
                
                // Then delete the record
                $query = "DELETE FROM user_routines WHERE user_id = ? AND routine_id = ?";
                if ($db->execute($query, [$userId, $routineId])) {
                    logActivity($userId, 'unfollow_routine', "Stopped following routine: {$routine['title']}");
                    setFlashMessage('success', 'You have unfollowed this routine.');
                    redirect(APP_URL . '/public/routine-details.php?id=' . $routineId);
                }
            }
        }
    }
    
    // Handle feedback submission (only for logged-in users with role='user')
    $errors = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_feedback' && $userRole === 'user') {
        $rating = (int)($_POST['rating'] ?? 0);
        $comment = sanitize($_POST['comment'] ?? '');
        
        // Validation
        if ($rating < 1 || $rating > 5) {
            $errors[] = 'Please select a valid rating (1-5 stars).';
        }
        
        if (empty($errors)) {
            // Get trainer_id if exists
            $trainerId = $routine['trainer_id'] ?? null;
            
            if ($userFeedback) {
                // Update existing feedback
                $query = "UPDATE user_feedback SET rating = ?, comment = ?, status = 'pending', updated_at = NOW() 
                         WHERE feedback_id = ?";
                if ($db->execute($query, [$rating, $comment, $userFeedback['feedback_id']])) {
                    if ($trainerId) {
                        updateTrainerRating($db, $trainerId);
                    }
                    logActivity($userId, 'update_feedback', "Updated feedback for routine: {$routine['title']}");
                    setFlashMessage('success', 'Your feedback has been updated!');
                    redirect(APP_URL . '/public/routine-details.php?id=' . $routineId);
                } else {
                    $errors[] = 'Failed to update feedback. Please try again.';
                }
            } else {
                // Insert new feedback
                $query = "INSERT INTO user_feedback 
                         (user_id, routine_id, trainer_id, rating, comment, status, created_at) 
                         VALUES (?, ?, ?, ?, ?, 'pending', NOW())";
                if ($db->execute($query, [$userId, $routineId, $trainerId, $rating, $comment])) {
                    // Update trainer rating if trainer exists
                    if ($trainerId) {
                        updateTrainerRating($db, $trainerId);
                    }
                    
                    logActivity($userId, 'submit_feedback', "Submitted feedback for routine: {$routine['title']}");
                    setFlashMessage('success', 'Thank you for your feedback!');
                    redirect(APP_URL . '/public/routine-details.php?id=' . $routineId);
                } else {
                    $errors[] = 'Failed to submit feedback. Please try again.';
                }
            }
        }
        
        if (!empty($errors)) {
            setFlashMessage('error', implode('<br>', $errors));
        }
    }
}

// Get all feedback for this routine (for display)
$allFeedback = $db->select("
    SELECT uf.*,
           CONCAT(u.first_name, ' ', u.last_name) as user_name,
           tr.response_text,
           tr.suggestions,
           tr.created_at as response_date
    FROM user_feedback uf
    INNER JOIN users u ON uf.user_id = u.user_id
    LEFT JOIN trainer_responses tr ON uf.feedback_id = tr.feedback_id
    WHERE uf.routine_id = ?
    ORDER BY uf.created_at DESC
    LIMIT 10
", [$routineId]);

// Get feedback statistics
$feedbackStats = $db->selectOne("
    SELECT 
        COUNT(*) as total_feedback,
        COALESCE(AVG(rating), 0) as avg_rating,
        COUNT(CASE WHEN rating = 5 THEN 1 END) as five_star,
        COUNT(CASE WHEN rating = 4 THEN 1 END) as four_star,
        COUNT(CASE WHEN rating = 3 THEN 1 END) as three_star,
        COUNT(CASE WHEN rating = 2 THEN 1 END) as two_star,
        COUNT(CASE WHEN rating = 1 THEN 1 END) as one_star
    FROM user_feedback
    WHERE routine_id = ?
", [$routineId]);

// Update view count
$db->execute("UPDATE workout_routines SET views = views + 1 WHERE routine_id = ?", [$routineId]);

$pageTitle = sanitize($routine['title']) . ' - ' . APP_NAME;

include __DIR__ . '/../includes/header.php';
?>

<div class="container" style="padding: 2rem 0;">
    <!-- Back Button -->
    <div style="margin-bottom: 1rem;">
        <a href="<?php echo APP_URL; ?>/public/routines.php" class="btn btn-outline btn-sm">
            <i class="fas fa-arrow-left"></i> Back to Routines
        </a>
    </div>
    
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem;">
        <!-- Main Content -->
        <div>
            <!-- Routine Header -->
            <div class="card" style="margin-bottom: 2rem;">
                <div class="card-body">
                    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem;">
                        <div style="flex: 1;">
                            <h1 style="font-size: 2rem; color: var(--dark-color); margin: 0 0 0.5rem;">
                                <?php echo sanitize($routine['title']); ?>
                            </h1>
                            <p style="color: #6b7280; margin: 0;">
                                Created by <strong><?php echo $routine['creator_name'] ? sanitize($routine['creator_name']) : 'Trainer No Longer Available'; ?></strong>
                                <?php if ($routine['specialization']): ?>
                                    • <?php echo sanitize($routine['specialization']); ?>
                                <?php endif; ?>
                            </p>
                        </div>
                        <div>
                            <?php if (isLoggedIn() && $userRole === 'user'): ?>
                                <?php if ($isFollowing): ?>
                                    <a href="?action=unfollow&id=<?php echo $routineId; ?>" 
                                       class="btn btn-secondary"
                                       onclick="return confirm('Are you sure you want to unfollow this routine?');">
                                        <i class="fas fa-check"></i> Following
                                    </a>
                                <?php else: ?>
                                    <a href="?action=follow&id=<?php echo $routineId; ?>" 
                                       class="btn btn-primary">
                                        <i class="fas fa-plus"></i> Follow Routine
                                    </a>
                                <?php endif; ?>
                            <?php elseif (!isLoggedIn()): ?>
                                <a href="<?php echo APP_URL; ?>/public/login.php" class="btn btn-primary">
                                    <i class="fas fa-sign-in-alt"></i> Login to Follow
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Badges -->
                    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 1rem;">
                        <span style="padding: 0.5rem 1rem; background-color: #e0e7ff; color: #4338ca; 
                                    border-radius: 6px; font-size: 0.875rem; font-weight: 600;">
                            <?php echo ucfirst($routine['difficulty_level']); ?>
                        </span>
                        <span style="padding: 0.5rem 1rem; background-color: #dcfce7; color: #15803d; 
                                    border-radius: 6px; font-size: 0.875rem; font-weight: 600;">
                            <?php echo ucfirst($routine['category']); ?>
                        </span>
                        <span style="padding: 0.5rem 1rem; background-color: #fef3c7; color: #92400e; 
                                    border-radius: 6px; font-size: 0.875rem; font-weight: 600;">
                            <i class="fas fa-clock"></i> <?php echo $routine['duration_minutes']; ?> minutes
                        </span>
                        <?php if ($routine['calories_burned_estimate']): ?>
                            <span style="padding: 0.5rem 1rem; background-color: #fee2e2; color: #991b1b; 
                                        border-radius: 6px; font-size: 0.875rem; font-weight: 600;">
                                <i class="fas fa-fire"></i> ~<?php echo $routine['calories_burned_estimate']; ?> cal
                            </span>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Description -->
                    <div style="margin-bottom: 1rem;">
                        <h3 style="font-size: 1.125rem; margin-bottom: 0.5rem;">Description</h3>
                        <p style="color: #4b5563; line-height: 1.6; white-space: pre-wrap;">
                            <?php echo sanitize($routine['description']); ?>
                        </p>
                    </div>
                    
                    <!-- Equipment & Target Muscles -->
                    <?php if ($routine['equipment_needed'] || $routine['target_muscle_groups']): ?>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-top: 1rem;">
                            <?php if ($routine['equipment_needed']): ?>
                                <div>
                                    <h4 style="font-size: 0.875rem; color: #6b7280; margin-bottom: 0.5rem; text-transform: uppercase;">
                                        Equipment Needed
                                    </h4>
                                    <p style="color: #4b5563; margin: 0;">
                                        <?php echo sanitize($routine['equipment_needed']); ?>
                                    </p>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($routine['target_muscle_groups']): ?>
                                <div>
                                    <h4 style="font-size: 0.875rem; color: #6b7280; margin-bottom: 0.5rem; text-transform: uppercase;">
                                        Target Muscles
                                    </h4>
                                    <p style="color: #4b5563; margin: 0;">
                                        <?php echo sanitize($routine['target_muscle_groups']); ?>
                                    </p>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Exercises -->
            <?php if (!empty($exercises)): ?>
                <div class="card" style="margin-bottom: 2rem;">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-list-ol"></i> Exercises
                        </h3>
                    </div>
                    <div class="card-body">
                        <div style="display: flex; flex-direction: column; gap: 1rem;">
                            <?php foreach ($exercises as $index => $exercise): ?>
                                <div style="padding: 1rem; background-color: #f9fafb; border-radius: 8px; border-left: 4px solid var(--primary-color);">
                                    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 0.5rem;">
                                        <h4 style="margin: 0; font-size: 1.125rem; color: var(--dark-color);">
                                            <?php echo $index + 1; ?>. <?php echo sanitize($exercise['exercise_name']); ?>
                                        </h4>
                                    </div>
                                    
                                    <?php if ($exercise['description']): ?>
                                        <p style="color: #6b7280; margin-bottom: 0.75rem; font-size: 0.875rem;">
                                            <?php echo sanitize($exercise['description']); ?>
                                        </p>
                                    <?php endif; ?>
                                    
                                    <div style="display: flex; gap: 1rem; flex-wrap: wrap; font-size: 0.875rem; color: #4b5563;">
                                        <?php if ($exercise['sets']): ?>
                                            <span><strong>Sets:</strong> <?php echo $exercise['sets']; ?></span>
                                        <?php endif; ?>
                                        <?php if ($exercise['reps']): ?>
                                            <span><strong>Reps:</strong> <?php echo $exercise['reps']; ?></span>
                                        <?php endif; ?>
                                        <?php if ($exercise['duration_seconds']): ?>
                                            <span><strong>Duration:</strong> <?php echo $exercise['duration_seconds']; ?>s</span>
                                        <?php endif; ?>
                                        <?php if ($exercise['rest_seconds']): ?>
                                            <span><strong>Rest:</strong> <?php echo $exercise['rest_seconds']; ?>s</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Submit Feedback (only for logged-in users with role='user') -->
            <?php if (isLoggedIn() && $userRole === 'user'): ?>
                <div class="card" style="margin-bottom: 2rem;">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-star"></i> 
                            <?php echo $userFeedback ? 'Update Your Feedback' : 'Submit Feedback'; ?>
                        </h3>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="submit_feedback">
                            
                            <div class="form-group">
                                <label>Rating <span class="required">*</span></label>
                                <div style="display: flex; gap: 0.5rem; font-size: 1.5rem; margin-top: 0.5rem;">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <label style="cursor: pointer;">
                                            <input type="radio" name="rating" value="<?php echo $i; ?>" 
                                                   <?php echo ($userFeedback && $userFeedback['rating'] == $i) ? 'checked' : ''; ?> 
                                                   required style="display: none;">
                                            <i class="fas fa-star" 
                                               style="color: <?php echo ($userFeedback && $userFeedback['rating'] >= $i) ? '#fbbf24' : '#d1d5db'; ?>;"
                                               onmouseover="this.style.color='#fbbf24'; highlightStars(<?php echo $i; ?>);"
                                               onmouseout="resetStars();"
                                               onclick="document.querySelector('input[value=\'<?php echo $i; ?>\']').checked = true; resetStars();"></i>
                                        </label>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="comment">Comment</label>
                                <textarea id="comment" name="comment" rows="4" 
                                          placeholder="Share your experience with this routine..." 
                                          class="form-control"><?php echo $userFeedback ? htmlspecialchars($userFeedback['comment']) : ''; ?></textarea>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-paper-plane"></i> 
                                <?php echo $userFeedback ? 'Update Feedback' : 'Submit Feedback'; ?>
                            </button>
                        </form>
                    </div>
                </div>
            <?php elseif (!isLoggedIn()): ?>
                <div class="card" style="margin-bottom: 2rem;">
                    <div class="card-body" style="text-align: center; padding: 2rem;">
                        <i class="fas fa-star" style="font-size: 2rem; color: #fbbf24; margin-bottom: 1rem;"></i>
                        <h3 style="margin-bottom: 0.5rem;">Want to leave feedback?</h3>
                        <p style="color: #6b7280; margin-bottom: 1rem;">Login or register to submit your review and rating for this routine.</p>
                        <div style="display: flex; gap: 1rem; justify-content: center;">
                            <a href="<?php echo APP_URL; ?>/public/login.php" class="btn btn-primary">
                                <i class="fas fa-sign-in-alt"></i> Login
                            </a>
                            <a href="<?php echo APP_URL; ?>/public/register.php" class="btn btn-outline">
                                <i class="fas fa-user-plus"></i> Register
                            </a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- All Feedback -->
            <?php if (!empty($allFeedback)): ?>
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-comments"></i> Community Feedback
                            <?php if ($feedbackStats['total_feedback'] > 0): ?>
                                <span style="font-size: 0.875rem; font-weight: normal; color: #6b7280;">
                                    (<?php echo $feedbackStats['total_feedback']; ?> reviews, 
                                    <?php echo number_format($feedbackStats['avg_rating'], 1); ?> avg)
                                </span>
                            <?php endif; ?>
                        </h3>
                    </div>
                    <div class="card-body">
                        <?php foreach ($allFeedback as $feedback): ?>
                            <div style="padding: 1rem; border-bottom: 1px solid #e5e7eb; margin-bottom: 1rem;">
                                <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 0.5rem;">
                                    <div>
                                        <strong><?php echo sanitize($feedback['user_name']); ?></strong>
                                        <div style="display: inline-block; margin-left: 0.5rem;">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <i class="fas fa-star" style="color: <?php echo $i <= $feedback['rating'] ? '#fbbf24' : '#d1d5db'; ?>; font-size: 0.875rem;"></i>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                    <span style="font-size: 0.875rem; color: #9ca3af;">
                                        <?php echo date('M d, Y', strtotime($feedback['created_at'])); ?>
                                    </span>
                                </div>
                                
                                <?php if ($feedback['comment']): ?>
                                    <p style="color: #4b5563; margin: 0.5rem 0;">
                                        <?php echo sanitize($feedback['comment']); ?>
                                    </p>
                                <?php endif; ?>
                                
                                <?php if ($feedback['response_text']): ?>
                                    <div style="margin-top: 1rem; padding: 0.75rem; background-color: #f0f9ff; border-left: 3px solid #0284c7; border-radius: 4px;">
                                        <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem;">
                                            <i class="fas fa-user-tie" style="color: #0284c7;"></i>
                                            <strong style="color: #0284c7;">Trainer Response</strong>
                                            <span style="font-size: 0.75rem; color: #6b7280; margin-left: auto;">
                                                <?php echo date('M d, Y', strtotime($feedback['response_date'])); ?>
                                            </span>
                                        </div>
                                        <p style="color: #1e40af; margin: 0 0 0.5rem;">
                                            <?php echo sanitize($feedback['response_text']); ?>
                                        </p>
                                        <?php if ($feedback['suggestions']): ?>
                                            <div style="margin-top: 0.5rem;">
                                                <strong style="color: #0284c7; font-size: 0.875rem;">Suggestions:</strong>
                                                <p style="color: #1e40af; margin: 0.25rem 0 0; font-size: 0.875rem;">
                                                    <?php echo sanitize($feedback['suggestions']); ?>
                                                </p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Sidebar -->
        <div>
            <!-- Trainer Info -->
            <?php if ($routine['trainer_id']): ?>
                <div class="card" style="margin-bottom: 2rem;">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-user-tie"></i> Trainer
                        </h3>
                    </div>
                    <div class="card-body">
                        <h4 style="margin: 0 0 0.5rem; font-size: 1.125rem;">
                            <?php echo $routine['creator_name'] ? sanitize($routine['creator_name']) : 'Trainer No Longer Available'; ?>
                        </h4>
                        
                        <?php if ($routine['specialization']): ?>
                            <p style="color: #6b7280; margin: 0 0 0.5rem; font-size: 0.875rem;">
                                <i class="fas fa-certificate"></i> <?php echo sanitize($routine['specialization']); ?>
                            </p>
                        <?php endif; ?>
                        
                        <?php if ($routine['trainer_rating'] > 0): ?>
                            <div style="margin-bottom: 0.5rem;">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star" style="color: <?php echo $i <= round($routine['trainer_rating']) ? '#fbbf24' : '#d1d5db'; ?>;"></i>
                                <?php endfor; ?>
                                <span style="color: #6b7280; font-size: 0.875rem; margin-left: 0.5rem;">
                                    <?php echo number_format($routine['trainer_rating'], 1); ?> 
                                    (<?php echo $routine['trainer_reviews']; ?> reviews)
                                </span>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($routine['certification']): ?>
                            <p style="color: #6b7280; margin: 0.5rem 0; font-size: 0.875rem;">
                                <strong>Certification:</strong> <?php echo sanitize($routine['certification']); ?>
                            </p>
                        <?php endif; ?>
                        
                        <?php if ($routine['experience_years']): ?>
                            <p style="color: #6b7280; margin: 0.5rem 0; font-size: 0.875rem;">
                                <strong>Experience:</strong> <?php echo $routine['experience_years']; ?> years
                            </p>
                        <?php endif; ?>
                        
                        <?php if ($routine['trainer_bio']): ?>
                            <p style="color: #4b5563; margin-top: 1rem; font-size: 0.875rem; line-height: 1.6;">
                                <?php echo sanitize($routine['trainer_bio']); ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Routine Stats -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-chart-bar"></i> Statistics
                    </h3>
                </div>
                <div class="card-body">
                    <div style="display: flex; flex-direction: column; gap: 1rem;">
                        <div>
                            <p style="color: #6b7280; margin: 0; font-size: 0.875rem;">Followers</p>
                            <p style="font-size: 1.5rem; font-weight: 600; margin: 0.25rem 0 0; color: var(--dark-color);">
                                <?php echo $routine['followers_count']; ?>
                            </p>
                        </div>
                        
                        <div>
                            <p style="color: #6b7280; margin: 0; font-size: 0.875rem;">Views</p>
                            <p style="font-size: 1.5rem; font-weight: 600; margin: 0.25rem 0 0; color: var(--dark-color);">
                                <?php echo $routine['views']; ?>
                            </p>
                        </div>
                        
                        <?php if ($feedbackStats['total_feedback'] > 0): ?>
                            <div>
                                <p style="color: #6b7280; margin: 0; font-size: 0.875rem;">Average Rating</p>
                                <div style="display: flex; align-items: center; gap: 0.5rem; margin-top: 0.25rem;">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="fas fa-star" style="color: <?php echo $i <= round($feedbackStats['avg_rating']) ? '#fbbf24' : '#d1d5db'; ?>;"></i>
                                    <?php endfor; ?>
                                    <span style="font-size: 1.25rem; font-weight: 600; color: var(--dark-color);">
                                        <?php echo number_format($feedbackStats['avg_rating'], 1); ?>
                                    </span>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function highlightStars(rating) {
    const stars = document.querySelectorAll('.fa-star');
    stars.forEach((star, index) => {
        if (index < rating) {
            star.style.color = '#fbbf24';
        } else {
            star.style.color = '#d1d5db';
        }
    });
}

function resetStars() {
    const checked = document.querySelector('input[name="rating"]:checked');
    if (checked) {
        highlightStars(parseInt(checked.value));
    } else {
        const stars = document.querySelectorAll('.fa-star');
        stars.forEach(star => {
            star.style.color = '#d1d5db';
        });
    }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

