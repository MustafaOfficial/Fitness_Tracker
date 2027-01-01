<?php

/**
 * Admin - Trainers Management
 * CRUD operations for managing trainers
 */
require_once __DIR__ . '/../../includes/init.php';

// Require admin authentication
requireRole('admin');

$pageTitle = 'Manage Trainers - ' . APP_NAME;
$db = Database::getInstance();

// Handle delete action
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'delete'
    && isset($_POST['id'])
) {

    $userId = (int)$_POST['id'];

    if ($db->execute("DELETE FROM users WHERE user_id = ? AND role = 'trainer'", [$userId])) {
        setFlashMessage('success', 'Trainer deleted successfully.');
    } else {
        setFlashMessage('error', 'Failed to delete trainer.');
    }
    redirect(APP_URL . '/modules/admin/trainers.php');
}

// Handle add/edit form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = (int)($_POST['user_id'] ?? 0);
    $firstName = sanitize($_POST['first_name']);
    $lastName = sanitize($_POST['last_name']);
    $email = sanitize($_POST['email']);
    $password = $_POST['password'] ?? '';
    $status = sanitize($_POST['status']);
    $specialization = sanitize($_POST['specialization'] ?? '');
    $certification = sanitize($_POST['certification'] ?? '');
    $experienceYears = (int)($_POST['experience_years'] ?? 0);
    $bio = sanitize($_POST['bio'] ?? '');

    $errors = [];

    // Validation
    if (empty($firstName)) $errors[] = 'First name is required.';
    if (empty($lastName)) $errors[] = 'Last name is required.';
    if (empty($email)) $errors[] = 'Email is required.';
    if (!isValidEmail($email)) $errors[] = 'Invalid email format.';

    if ($userId === 0 && empty($password)) {
        $errors[] = 'Password is required for new trainers.';
    }

    if (!empty($password) && strlen($password) < PASSWORD_MIN_LENGTH) {
        $errors[] = 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters.';
    }

    // Check email uniqueness
    if (empty($errors)) {
        $existingUser = $db->selectOne(
            "SELECT user_id FROM users WHERE email = ? AND user_id != ?",
            [$email, $userId]
        );
        if ($existingUser) {
            $errors[] = 'Email already exists.';
        }
    }

    if (empty($errors)) {
        $db->beginTransaction();

        try {
            if ($userId === 0) {
                // Add new trainer
                $passwordHash = hashPassword($password);
                $query = "INSERT INTO users (first_name, last_name, email, password_hash, role, status, created_at) 
                          VALUES (?, ?, ?, ?, 'trainer', ?, NOW())";
                $params = [$firstName, $lastName, $email, $passwordHash, $status];

                if ($db->execute($query, $params)) {
                    $newUserId = $db->lastInsertId();

                    // Create or update trainer profile without relying on DB triggers
                    $trainerQuery = "INSERT INTO trainers (user_id, specialization, certification, experience_years, bio)
                                     VALUES (?, ?, ?, ?, ?)
                                     ON DUPLICATE KEY UPDATE
                                         specialization = VALUES(specialization),
                                         certification = VALUES(certification),
                                         experience_years = VALUES(experience_years),
                                         bio = VALUES(bio)";
                    if (!$db->execute($trainerQuery, [$newUserId, $specialization, $certification, $experienceYears, $bio])) {
                        throw new Exception('Failed to create trainer profile');
                    }

                    $db->commit();
                    logActivity(getCurrentUserId(), 'create_trainer', "Created trainer: $email");
                    setFlashMessage('success', 'Trainer added successfully.');
                    redirect(APP_URL . '/modules/admin/trainers.php');
                } else {
                    throw new Exception('Failed to create user');
                }
            } else {
                // Update existing trainer
                if (!empty($password)) {
                    $passwordHash = hashPassword($password);
                    $query = "UPDATE users SET first_name = ?, last_name = ?, email = ?, password_hash = ?, status = ? 
                              WHERE user_id = ?";
                    $params = [$firstName, $lastName, $email, $passwordHash, $status, $userId];
                } else {
                    $query = "UPDATE users SET first_name = ?, last_name = ?, email = ?, status = ? WHERE user_id = ?";
                    $params = [$firstName, $lastName, $email, $status, $userId];
                }

                if ($db->execute($query, $params)) {
                    // Update or insert trainer profile
                    $existingTrainer = $db->selectOne("SELECT trainer_id FROM trainers WHERE user_id = ?", [$userId]);
                    if ($existingTrainer) {
                        $trainerQuery = "UPDATE trainers SET specialization = ?, certification = ?, 
                                         experience_years = ?, bio = ? WHERE user_id = ?";
                        $db->execute($trainerQuery, [$specialization, $certification, $experienceYears, $bio, $userId]);
                    } else {
                        $trainerQuery = "INSERT INTO trainers (user_id, specialization, certification, 
                                         experience_years, bio) VALUES (?, ?, ?, ?, ?)";
                        $db->execute($trainerQuery, [$userId, $specialization, $certification, $experienceYears, $bio]);
                    }

                    $db->commit();
                    logActivity(getCurrentUserId(), 'update_trainer', "Updated trainer: $email");
                    setFlashMessage('success', 'Trainer updated successfully.');
                    redirect(APP_URL . '/modules/admin/trainers.php');
                } else {
                    throw new Exception('Failed to update user');
                }
            }
        } catch (Exception $e) {
            $db->rollback();
            $errors[] = 'Operation failed: ' . $e->getMessage();
        }
    }

    if (!empty($errors)) {
        setFlashMessage('error', implode('<br>', $errors));
    }
}

// Get trainer for editing
$editTrainer = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $editTrainer = $db->selectOne("
        SELECT u.*, t.specialization, t.certification, t.experience_years, t.bio, t.rating, t.total_reviews
        FROM users u
        LEFT JOIN trainers t ON u.user_id = t.user_id
        WHERE u.user_id = ? AND u.role = 'trainer'
    ", [(int)$_GET['id']]);
}

// Get total trainer count (using same query structure as dashboard)
$totalTrainers = $db->selectOne("
    SELECT COUNT(*) as count 
    FROM users u
    LEFT JOIN trainers t ON u.user_id = t.user_id
    WHERE u.role = 'trainer'
")['count'];

// Get all trainers
$trainers = $db->select("
    SELECT u.user_id, u.email, u.first_name, u.last_name, u.status, u.created_at, u.last_login,
           t.specialization, t.certification, t.experience_years, t.rating, t.total_reviews
    FROM users u
    LEFT JOIN trainers t ON u.user_id = t.user_id
    WHERE u.role = 'trainer'
    ORDER BY u.created_at DESC
");

include __DIR__ . '/../../includes/header.php';
?>

        <!-- Keep .container horizontal gutter by setting only top/bottom padding -->
        <div class="container" style="padding-top: 2rem; padding-bottom: 2rem;">
            <!-- flex-wrap-mobile: allows title and back button to wrap cleanly on phones -->
            <div class="flex-wrap-mobile" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <div>
                    <h1 style="font-size: 2rem; color: var(--dark-color); margin: 0 0 0.5rem 0;">
                        <i class="fas fa-user-tie"></i> Manage Trainers
                    </h1>
                    <p style="color: #6b7280; margin: 0; font-size: 0.875rem;">
                        Total Trainers: <strong><?php echo $totalTrainers; ?></strong>
                    </p>
                </div>
                <a href="<?php echo APP_URL; ?>/modules/admin/dashboard.php" class="btn btn-outline">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>

            <!-- Add/Edit Form -->
            <div class="card" style="margin-bottom: 2rem;">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-<?php echo $editTrainer ? 'edit' : 'plus'; ?>"></i>
                        <?php echo $editTrainer ? 'Edit Trainer' : 'Add New Trainer'; ?>
                    </h3>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <input type="hidden" name="user_id" value="<?php echo $editTrainer['user_id'] ?? 0; ?>">

                        <h4 style="margin-bottom: 1rem; color: var(--dark-color);">Basic Information</h4>

                            <!-- grid-2: 2 columns on desktop, stacks to 1 column on phones -->
                            <div class="form-row grid-2" style="gap: 1.5rem; margin-bottom: 1.5rem;">
                                <div class="form-group">
                                    <label class="form-label" for="first_name">First Name *</label>
                                    <input type="text" class="form-control" id="first_name" name="first_name"
                                        value="<?php echo sanitize($editTrainer['first_name'] ?? ''); ?>" required>
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="last_name">Last Name *</label>
                                    <input type="text" class="form-control" id="last_name" name="last_name"
                                        value="<?php echo sanitize($editTrainer['last_name'] ?? ''); ?>" required>
                                </div>
                            </div>

                                <!-- grid-2: 2 columns on desktop, stacks to 1 column on phones -->
                                <div class="form-row grid-2" style="gap: 1.5rem; margin-bottom: 1.5rem;">
                                    <div class="form-group">
                                        <label class="form-label" for="email">Email *</label>
                                        <input type="email" class="form-control" id="email" name="email"
                                            value="<?php echo sanitize($editTrainer['email'] ?? ''); ?>" required>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label" for="password">Password <?php echo $editTrainer ? '(leave blank to keep current)' : '*'; ?></label>
                                        <input type="password" class="form-control" id="password" name="password"
                                            <?php echo $editTrainer ? '' : 'required'; ?>>
                                    </div>
                                </div>

                                <div class="form-group" style="margin-bottom: 1.5rem;">
                                    <label class="form-label" for="status">Status *</label>
                                    <select class="form-control" id="status" name="status" required>
                                        <option value="active" <?php echo ($editTrainer['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>Active</option>
                                        <option value="inactive" <?php echo ($editTrainer['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                        <option value="suspended" <?php echo ($editTrainer['status'] ?? '') === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                                    </select>
                                </div>

                                <h4 style="margin: 2rem 0 1rem; color: var(--dark-color);">Trainer Profile</h4>

                                    <!-- grid-2: 2 columns on desktop, stacks to 1 column on phones -->
                                    <div class="form-row grid-2" style="gap: 1.5rem; margin-bottom: 1.5rem;">
                                        <div class="form-group">
                                            <label class="form-label" for="specialization">Specialization</label>
                                            <input type="text" class="form-control" id="specialization" name="specialization"
                                                value="<?php echo sanitize($editTrainer['specialization'] ?? ''); ?>"
                                                placeholder="e.g., Yoga, Strength Training, HIIT">
                                        </div>

                                        <div class="form-group">
                                            <label class="form-label" for="certification">Certification</label>
                                            <input type="text" class="form-control" id="certification" name="certification"
                                                value="<?php echo sanitize($editTrainer['certification'] ?? ''); ?>"
                                                placeholder="e.g., ACE Certified, NASM">
                                        </div>
                                    </div>

                                    <div class="form-group" style="margin-bottom: 1.5rem;">
                                        <label class="form-label" for="experience_years">Years of Experience</label>
                                        <input type="number" class="form-control" id="experience_years" name="experience_years"
                                            value="<?php echo $editTrainer['experience_years'] ?? 0; ?>" min="0" max="50">
                                    </div>

                                    <div class="form-group" style="margin-bottom: 1.5rem;">
                                        <label class="form-label" for="bio">Bio</label>
                                        <textarea class="form-control" id="bio" name="bio" rows="4"
                                            placeholder="Brief description about the trainer..."><?php echo sanitize($editTrainer['bio'] ?? ''); ?></textarea>
                                    </div>

                                    <?php if ($editTrainer && $editTrainer['rating'] !== null && $editTrainer['total_reviews'] !== null): ?>
                                        <div style="background-color: #f3f4f6; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem;">
                                            <p style="margin: 0; color: #6b7280;">
                                                <strong>Rating:</strong> <?php echo number_format($editTrainer['rating'], 2); ?> / 5.0
                                                (<?php echo $editTrainer['total_reviews']; ?> reviews)
                                            </p>
                                        </div>
                                    <?php endif; ?>

                                        <!-- flex-wrap-mobile: allows Save and Cancel buttons to wrap cleanly on phones -->
                                        <div class="flex-wrap-mobile" style="display: flex; gap: 1rem;">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-save"></i> <?php echo $editTrainer ? 'Update Trainer' : 'Add Trainer'; ?>
                                            </button>
                                            <?php if ($editTrainer): ?>
                                                <a href="<?php echo APP_URL; ?>/modules/admin/trainers.php" class="btn btn-outline">
                                                    <i class="fas fa-times"></i> Cancel
                                                </a>
                                            <?php endif; ?>
                                        </div>
                    </form>
                </div>
            </div>

            <!-- Trainers List -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-list"></i> All Trainers</h3>
                </div>
                <div class="card-body">
                    <?php if (empty($trainers)): ?>
                        <p style="text-align: center; color: #6b7280; padding: 2rem;">No trainers found.</p>
                    <?php else: ?>
                            <!-- table-cards: turns each row into a stacked card on phones (see responsive.css) -->
                            <table class="table table-cards">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Specialization</th>
                                        <th>Experience</th>
                                        <th>Rating</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($trainers as $trainer): ?>
                                        <tr>
                                            <td data-label="Name"><strong><?php echo sanitize($trainer['first_name'] . ' ' . $trainer['last_name']); ?></strong></td>
                                            <td data-label="Email"><?php echo sanitize($trainer['email']); ?></td>
                                            <td data-label="Specialization"><?php echo sanitize($trainer['specialization'] ?? 'Not specified'); ?></td>
                                            <td data-label="Experience"><?php echo $trainer['experience_years'] ?? 0; ?> years</td>
                                            <td data-label="Rating">
                                                <?php if ($trainer['rating'] !== null && $trainer['total_reviews'] !== null): ?>
                                                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                                                        <i class="fas fa-star" style="color: #f59e0b;"></i>
                                                        <?php echo number_format($trainer['rating'], 1); ?>
                                                        <span style="color: #6b7280; font-size: 0.875rem;">(<?php echo $trainer['total_reviews']; ?>)</span>
                                                    </div>
                                                <?php else: ?>
                                                    <span style="color: #6b7280; font-size: 0.875rem;">No ratings yet</span>
                                                <?php endif; ?>
                                            </td>
                                            <td data-label="Status">
                                                <span style="padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.875rem;
                                                 background-color: <?php
                                                                    echo $trainer['status'] === 'active' ? '#dcfce7' : ($trainer['status'] === 'inactive' ? '#fee2e2' : '#fef3c7');
                                                                    ?>; 
                                                 color: <?php
                                                        echo $trainer['status'] === 'active' ? '#15803d' : ($trainer['status'] === 'inactive' ? '#991b1b' : '#92400e');
                                                        ?>;">
                                                    <?php echo ucfirst($trainer['status']); ?>
                                                </span>
                                            </td>
                                            <td data-label="Actions">
                                                <?php /* Name the edit action independently of its pencil icon. */ ?><a aria-label="Edit trainer" href="?action=edit&id=<?php echo $trainer['user_id']; ?>" class="btn btn-sm"
                                                    style="background-color: #f59e0b; color: white; padding: 0.375rem 0.75rem;">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <form method="POST" style="display: inline;"
                                                    onsubmit="return confirm('Delete this trainer?')">

                                                    <input type="hidden" name="id" value="<?= (int)$trainer['user_id'] ?>">

                                                    <button type="submit" name="action" value="delete"
                                                        class="btn btn-sm btn-danger"
                                                        style="padding: 0.375rem 0.75rem;"
                                                        aria-label="Delete trainer">
                                                        <i class="fas fa-trash"></i>
                                                    </button>

                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                </div>
            </div>
        </div>

        <?php include __DIR__ . '/../../includes/footer.php'; ?>
