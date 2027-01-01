<?php
/**
 * Profile - View and Edit Profile Information
 * Handles users, trainers, and admins
 */
require_once __DIR__ . '/../../includes/init.php';

// Require login for any profile access
requireLogin();

$userId = getCurrentUserId();
$userRole = getCurrentUserRole();
$db = Database::getInstance();

// Get current user data with additional trainer info if applicable
if ($userRole === 'trainer') {
    $user = $db->selectOne("
        SELECT u.*, t.specialization, t.certification, t.experience_years, t.bio 
        FROM users u 
        LEFT JOIN trainers t ON u.user_id = t.user_id 
        WHERE u.user_id = ?
    ", [$userId]);
} else {
    $user = $db->selectOne("
        SELECT * FROM users WHERE user_id = ?
    ", [$userId]);
}

if (!$user) {
    setFlashMessage('error', 'User not found.');
    redirect(APP_URL . '/index.php');
}

$pageTitle = 'My Profile - ' . APP_NAME;
$errors = [];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $firstName = sanitize($_POST['first_name'] ?? '');
        $lastName = sanitize($_POST['last_name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        
        // Validation
        if (empty($firstName)) $errors[] = 'First name is required.';
        if (empty($lastName)) $errors[] = 'Last name is required.';
        if (empty($email)) {
            $errors[] = 'Email is required.';
        } elseif (!isValidEmail($email)) {
            $errors[] = 'Please enter a valid email address.';
        }
        
        // Check email uniqueness
        if (empty($errors)) {
            $existingUser = $db->selectOne(
                "SELECT user_id FROM users WHERE email = ? AND user_id != ?",
                [$email, $userId]
            );
            if ($existingUser) {
                $errors[] = 'Email already exists. Please use a different email.';
            }
        }
        
        if (empty($errors)) {
            $db->beginTransaction();
            try {
                // Common fields
                $query = "UPDATE users SET first_name = ?, last_name = ?, email = ?, updated_at = NOW()";
                $params = [$firstName, $lastName, $email];

                // Role specific fields (info needed at the time of creation)
                if ($userRole === 'user') {
                    $phone = sanitize($_POST['phone'] ?? '');
                    $dateOfBirth = !empty($_POST['date_of_birth']) ? sanitize($_POST['date_of_birth']) : null;
                    $gender = !empty($_POST['gender']) ? sanitize($_POST['gender']) : null;
                    $height = !empty($_POST['height']) ? (float)$_POST['height'] : null;
                    $weight = !empty($_POST['weight']) ? (float)$_POST['weight'] : null;
                    $fitnessGoal = !empty($_POST['fitness_goal']) ? sanitize($_POST['fitness_goal']) : null;
                    $targetWeight = !empty($_POST['target_weight']) ? (float)$_POST['target_weight'] : null;

                    $query .= ", phone = ?, date_of_birth = ?, gender = ?, height = ?, weight = ?, fitness_goal = ?, target_weight = ?";
                    array_push($params, $phone, $dateOfBirth, $gender, $height, $weight, $fitnessGoal, $targetWeight);
                }

                $query .= " WHERE user_id = ?";
                $params[] = $userId;
                
                if ($db->execute($query, $params)) {
                    // Trainer specific fields
                    if ($userRole === 'trainer') {
                        $specialization = sanitize($_POST['specialization'] ?? '');
                        $certification = sanitize($_POST['certification'] ?? '');
                        $experienceYears = !empty($_POST['experience_years']) ? (int)$_POST['experience_years'] : 0;
                        $bio = sanitize($_POST['bio'] ?? '');

                        $trainerQuery = "UPDATE trainers SET specialization = ?, certification = ?, 
                                         experience_years = ?, bio = ? WHERE user_id = ?";
                        $db->execute($trainerQuery, [$specialization, $certification, $experienceYears, $bio, $userId]);
                    }

                    $db->commit();
                    
                    // Update session
                    $_SESSION['user_email'] = $email;
                    $_SESSION['user_name'] = $firstName . ' ' . $lastName;
                    
                    logActivity($userId, 'update_profile', 'Updated profile information');
                    setFlashMessage('success', 'Profile updated successfully!');
                    redirect(APP_URL . '/modules/user/profile.php');
                } else {
                    throw new Exception('Failed to update basic user information.');
                }
            } catch (Exception $e) {
                $db->rollback();
                $errors[] = 'Failed to update profile: ' . $e->getMessage();
            }
        }
        
    } elseif ($action === 'change_password') {
        // Change password for all roles
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        // Validation
        if (empty($currentPassword)) {
            $errors[] = 'Current password is required.';
        } elseif (!verifyPassword($currentPassword, $user['password_hash'])) {
            $errors[] = 'Current password is incorrect.';
        }
        
        if (empty($newPassword)) {
            $errors[] = 'New password is required.';
        } elseif (strlen($newPassword) < PASSWORD_MIN_LENGTH) {
            $errors[] = 'New password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long.';
        }
        
        if ($newPassword !== $confirmPassword) {
            $errors[] = 'New password and confirmation do not match.';
        }
        
        if (empty($errors)) {
            $passwordHash = hashPassword($newPassword);
            $query = "UPDATE users SET password_hash = ?, updated_at = NOW() WHERE user_id = ?";
            
            if ($db->execute($query, [$passwordHash, $userId])) {
                logActivity($userId, 'change_password', 'Password changed');
                setFlashMessage('success', 'Password changed successfully!');
                redirect(APP_URL . '/modules/user/profile.php');
            } else {
                $errors[] = 'Failed to change password. Please try again.';
            }
        }
    }
    
    if (!empty($errors)) {
        setFlashMessage('error', implode('<br>', $errors));
    }
}

// Refresh user data after potential update
if ($userRole === 'trainer') {
    $user = $db->selectOne("
        SELECT u.*, t.specialization, t.certification, t.experience_years, t.bio 
        FROM users u 
        LEFT JOIN trainers t ON u.user_id = t.user_id 
        WHERE u.user_id = ?
    ", [$userId]);
} else {
    $user = $db->selectOne("SELECT * FROM users WHERE user_id = ?", [$userId]);
}

include __DIR__ . '/../../includes/header.php';
?>

<!-- Keep .container horizontal gutter by setting only top/bottom padding -->
<div class="container" style="padding-top: 2rem; padding-bottom: 2rem;">
    <!-- Page Header -->
    <div style="margin-bottom: 2rem;">
        <h1 style="font-size: 2rem; color: var(--dark-color); margin-bottom: 0.5rem;">
            <i class="fas fa-user"></i> My Profile
        </h1>
        <p style="color: #6b7280;">Manage your profile information</p>
    </div>
    
    <!-- layout-sidebar: main form + 400px sidebar on desktop, stacks at <=1024px -->
    <div class="layout-sidebar">
        <!-- Main Content -->
        <div>
            <!-- Profile Information -->
            <div class="card" style="margin-bottom: 2rem;">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-user-edit"></i> Profile Information
                    </h3>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <!-- grid-2: side-by-side on desktop, stacks to 1 column on phones -->
                        <div class="grid-2">
                            <div class="form-group">
                                <label for="first_name">First Name <span class="required">*</span></label>
                                <input type="text" id="first_name" name="first_name" 
                                       value="<?php echo htmlspecialchars($user['first_name']); ?>" 
                                       required class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="last_name">Last Name <span class="required">*</span></label>
                                <input type="text" id="last_name" name="last_name" 
                                       value="<?php echo htmlspecialchars($user['last_name']); ?>" 
                                       required class="form-control">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email <span class="required">*</span></label>
                            <input type="email" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($user['email']); ?>" 
                                   required class="form-control">
                        </div>

                        <?php if ($userRole === 'user'): ?>
                            <!-- User Specific Basic Info -->
                            <div class="form-group">
                                <label for="phone">Phone</label>
                                <input type="tel" id="phone" name="phone" 
                                       value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" 
                                       class="form-control" placeholder="e.g., +1234567890">
                            </div>
                            
                            <!-- grid-2: side-by-side on desktop, stacks to 1 column on phones -->
                            <div class="grid-2">
                                <div class="form-group">
                                    <label for="date_of_birth">Date of Birth</label>
                                    <input type="date" id="date_of_birth" name="date_of_birth" 
                                           value="<?php echo $user['date_of_birth'] ? htmlspecialchars($user['date_of_birth']) : ''; ?>" 
                                           class="form-control">
                                </div>
                                
                                <div class="form-group">
                                    <label for="gender">Gender</label>
                                    <select id="gender" name="gender" class="form-control">
                                        <option value="">-- Select Gender --</option>
                                        <option value="male" <?php echo $user['gender'] === 'male' ? 'selected' : ''; ?>>Male</option>
                                        <option value="female" <?php echo $user['gender'] === 'female' ? 'selected' : ''; ?>>Female</option>
                                        <option value="other" <?php echo $user['gender'] === 'other' ? 'selected' : ''; ?>>Other</option>
                                    </select>
                                </div>
                            </div>
                            
                            <!-- grid-2: side-by-side on desktop, stacks to 1 column on phones -->
                            <div class="grid-2">
                                <div class="form-group">
                                    <label for="height">Height (cm)</label>
                                    <input type="number" id="height" name="height" 
                                           value="<?php echo $user['height'] ? htmlspecialchars($user['height']) : ''; ?>" 
                                           min="0" step="0.1" class="form-control" placeholder="e.g., 175.5">
                                </div>
                                
                                <div class="form-group">
                                    <label for="weight">Weight (kg)</label>
                                    <input type="number" id="weight" name="weight" 
                                           value="<?php echo $user['weight'] ? htmlspecialchars($user['weight']) : ''; ?>" 
                                           min="0" step="0.1" class="form-control" placeholder="e.g., 70.5">
                                </div>
                            </div>
                            
                            <!-- grid-2: side-by-side on desktop, stacks to 1 column on phones -->
                            <div class="grid-2">
                                <div class="form-group">
                                    <label for="fitness_goal">Fitness Goal</label>
                                    <select id="fitness_goal" name="fitness_goal" class="form-control">
                                        <option value="">-- Select Goal --</option>
                                        <option value="weight_loss" <?php echo $user['fitness_goal'] === 'weight_loss' ? 'selected' : ''; ?>>Weight Loss</option>
                                        <option value="muscle_gain" <?php echo $user['fitness_goal'] === 'muscle_gain' ? 'selected' : ''; ?>>Muscle Gain</option>
                                        <option value="maintain" <?php echo $user['fitness_goal'] === 'maintain' ? 'selected' : ''; ?>>Maintain</option>
                                        <option value="endurance" <?php echo $user['fitness_goal'] === 'endurance' ? 'selected' : ''; ?>>Endurance</option>
                                        <option value="flexibility" <?php echo $user['fitness_goal'] === 'flexibility' ? 'selected' : ''; ?>>Flexibility</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label for="target_weight">Target Weight (kg)</label>
                                    <input type="number" id="target_weight" name="target_weight" 
                                           value="<?php echo $user['target_weight'] ? htmlspecialchars($user['target_weight']) : ''; ?>" 
                                           min="0" step="0.1" class="form-control" placeholder="e.g., 65.0">
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($userRole === 'trainer'): ?>
                            <!-- Trainer Specific Basic Info -->
                            <!-- grid-2: side-by-side on desktop, stacks to 1 column on phones -->
                            <div class="grid-2">
                                <div class="form-group">
                                    <label for="specialization">Specialization</label>
                                    <input type="text" id="specialization" name="specialization" 
                                           value="<?php echo htmlspecialchars($user['specialization'] ?? ''); ?>" 
                                           class="form-control" placeholder="e.g., Yoga, Strength Training">
                                </div>
                                
                                <div class="form-group">
                                    <label for="certification">Certification</label>
                                    <input type="text" id="certification" name="certification" 
                                           value="<?php echo htmlspecialchars($user['certification'] ?? ''); ?>" 
                                           class="form-control" placeholder="e.g., NASM, ACE">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="experience_years">Experience (Years)</label>
                                <input type="number" id="experience_years" name="experience_years" 
                                       value="<?php echo htmlspecialchars($user['experience_years'] ?? 0); ?>" 
                                       min="0" class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="bio">Bio</label>
                                <textarea id="bio" name="bio" rows="4" class="form-control" 
                                          placeholder="Tell users about yourself..."><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                            </div>
                        <?php endif; ?>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Profile
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Change Password - Available to all roles -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-lock"></i> Change Password
                    </h3>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="change_password">
                        
                        <div class="form-group">
                            <label for="current_password">Current Password <span class="required">*</span></label>
                            <input type="password" id="current_password" name="current_password" 
                                   required class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="new_password">New Password <span class="required">*</span></label>
                            <input type="password" id="new_password" name="new_password" 
                                   minlength="<?php echo PASSWORD_MIN_LENGTH; ?>" required class="form-control">
                            <small style="color: #6b7280;">Must be at least <?php echo PASSWORD_MIN_LENGTH; ?> characters long</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password <span class="required">*</span></label>
                            <input type="password" id="confirm_password" name="confirm_password" 
                                   minlength="<?php echo PASSWORD_MIN_LENGTH; ?>" required class="form-control">
                        </div>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-key"></i> Change Password
                        </button>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Sidebar -->
        <div>
            <!-- Account Info -->
            <div class="card" style="margin-bottom: 2rem;">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-info-circle"></i> Account Information
                    </h3>
                </div>
                <div class="card-body">
                    <div style="display: flex; flex-direction: column; gap: 1rem;">
                        <div>
                            <p style="color: #6b7280; margin: 0; font-size: 0.875rem;">Member Since</p>
                            <p style="font-size: 1rem; font-weight: 600; margin: 0.25rem 0 0; color: var(--dark-color);">
                                <?php echo date('F Y', strtotime($user['created_at'])); ?>
                            </p>
                        </div>
                        
                        <div>
                            <p style="color: #6b7280; margin: 0; font-size: 0.875rem;">Account Status</p>
                            <p style="font-size: 1rem; font-weight: 600; margin: 0.25rem 0 0; color: var(--dark-color);">
                                <span style="padding: 0.25rem 0.5rem; background-color: #dcfce7; color: #15803d; 
                                            border-radius: 4px; font-size: 0.875rem; text-transform: capitalize;">
                                    <?php echo $user['status']; ?>
                                </span>
                            </p>
                        </div>

                        <div>
                            <p style="color: #6b7280; margin: 0; font-size: 0.875rem;">Role</p>
                            <p style="font-size: 1rem; font-weight: 600; margin: 0.25rem 0 0; color: var(--dark-color);">
                                <span style="text-transform: capitalize;"><?php echo $userRole; ?></span>
                            </p>
                        </div>
                        
                        <?php if ($user['last_login']): ?>
                            <div>
                                <p style="color: #6b7280; margin: 0; font-size: 0.875rem;">Last Login</p>
                                <p style="font-size: 1rem; font-weight: 600; margin: 0.25rem 0 0; color: var(--dark-color);">
                                    <?php echo date('M d, Y H:i', strtotime($user['last_login'])); ?>
                                </p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <?php if ($userRole === 'user'): ?>
                <!-- Quick Stats for User -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-chart-line"></i> Quick Stats
                        </h3>
                    </div>
                    <div class="card-body">
                        <?php
                        // Get user statistics
                        $totalWorkouts = $db->selectOne("SELECT COUNT(*) as count FROM workout_logs WHERE user_id = ?", [$userId])['count'];
                        $totalMeals = $db->selectOne("SELECT COUNT(*) as count FROM meal_logs WHERE user_id = ?", [$userId])['count'];
                        $activeRoutines = $db->selectOne("SELECT COUNT(*) as count FROM user_routines WHERE user_id = ? AND is_active = TRUE", [$userId])['count'];
                        ?>
                        
                        <div style="display: flex; flex-direction: column; gap: 1rem;">
                            <div>
                                <p style="color: #6b7280; margin: 0; font-size: 0.875rem;">Total Workouts</p>
                                <p style="font-size: 1.5rem; font-weight: 600; margin: 0.25rem 0 0; color: var(--dark-color);">
                                    <?php echo $totalWorkouts; ?>
                                </p>
                            </div>
                            
                            <div>
                                <p style="color: #6b7280; margin: 0; font-size: 0.875rem;">Meals Logged</p>
                                <p style="font-size: 1.5rem; font-weight: 600; margin: 0.25rem 0 0; color: var(--dark-color);">
                                    <?php echo $totalMeals; ?>
                                </p>
                            </div>
                            
                            <div>
                                <p style="color: #6b7280; margin: 0; font-size: 0.875rem;">Active Routines</p>
                                <p style="font-size: 1.5rem; font-weight: 600; margin: 0.25rem 0 0; color: var(--dark-color);">
                                    <?php echo $activeRoutines; ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            <?php elseif ($userRole === 'trainer'): ?>
                <!-- Quick Stats for Trainer -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-chart-line"></i> Trainer Stats
                        </h3>
                    </div>
                    <div class="card-body">
                        <?php
                        $trainerStats = $db->selectOne("
                            SELECT 
                                COUNT(DISTINCT wr.routine_id) as routines_count,
                                COALESCE(t.rating, 0) as rating,
                                COALESCE(t.total_reviews, 0) as reviews
                            FROM users u
                            JOIN trainers t ON u.user_id = t.user_id
                            LEFT JOIN workout_routines wr ON u.user_id = wr.creator_id
                            WHERE u.user_id = ?
                        ", [$userId]);
                        ?>
                        
                        <div style="display: flex; flex-direction: column; gap: 1rem;">
                            <div>
                                <p style="color: #6b7280; margin: 0; font-size: 0.875rem;">My Routines</p>
                                <p style="font-size: 1.5rem; font-weight: 600; margin: 0.25rem 0 0; color: var(--dark-color);">
                                    <?php echo $trainerStats['routines_count']; ?>
                                </p>
                            </div>
                            
                            <div>
                                <p style="color: #6b7280; margin: 0; font-size: 0.875rem;">Average Rating</p>
                                <p style="font-size: 1.5rem; font-weight: 600; margin: 0.25rem 0 0; color: var(--dark-color);">
                                    <i class="fas fa-star" style="color: #fbbf24;"></i> 
                                    <?php echo number_format($trainerStats['rating'], 1); ?>
                                </p>
                            </div>
                            
                            <div>
                                <p style="color: #6b7280; margin: 0; font-size: 0.875rem;">Total Reviews</p>
                                <p style="font-size: 1.5rem; font-weight: 600; margin: 0.25rem 0 0; color: var(--dark-color);">
                                    <?php echo $trainerStats['reviews']; ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

