<?php

/**
 * Admin - Users Management
 * CRUD operations for managing users
 */
require_once __DIR__ . '/../../includes/init.php';

// Require admin authentication
requireRole('admin');

$pageTitle = 'Manage Users - ' . APP_NAME;
$db = Database::getInstance();

// Handle delete action
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'delete'
    && isset($_POST['id'])
) {

    $userId = (int)$_POST['id'];

    // Don't allow deleting admin accounts
    $user = $db->selectOne("SELECT role FROM users WHERE user_id = ?", [$userId]);
    if ($user && $user['role'] !== 'admin') {
        if ($db->execute("DELETE FROM users WHERE user_id = ?", [$userId])) {
            setFlashMessage('success', 'User deleted successfully.');
        } else {
            setFlashMessage('error', 'Failed to delete user.');
        }
    } else {
        setFlashMessage('error', 'Cannot delete admin accounts.');
    }
    redirect(APP_URL . '/modules/admin/users.php');
}

// Handle add/edit form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = (int)($_POST['user_id'] ?? 0);
    $firstName = sanitize($_POST['first_name']);
    $lastName = sanitize($_POST['last_name']);
    $email = sanitize($_POST['email']);
    $role = sanitize($_POST['role']);
    $status = sanitize($_POST['status']);
    $password = $_POST['password'] ?? '';

    $errors = [];

    // Validation
    if (empty($firstName)) $errors[] = 'First name is required.';
    if (empty($lastName)) $errors[] = 'Last name is required.';
    if (empty($email)) $errors[] = 'Email is required.';
    if (!isValidEmail($email)) $errors[] = 'Invalid email format.';

    if ($userId === 0 && empty($password)) {
        $errors[] = 'Password is required for new users.';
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
        if ($userId === 0) {
            // Add new user
            $passwordHash = hashPassword($password);
            $query = "INSERT INTO users (first_name, last_name, email, password_hash, role, status, created_at) 
                      VALUES (?, ?, ?, ?, ?, ?, NOW())";
            $params = [$firstName, $lastName, $email, $passwordHash, $role, $status];

            if ($db->execute($query, $params)) {
                $newUserId = (int)$db->lastInsertId();
                if ($role === 'trainer') {
                    ensureTrainerProfile($db, $newUserId);
                }
                logActivity(getCurrentUserId(), 'create_user', "Created user: $email");
                setFlashMessage('success', 'User added successfully.');
                redirect(APP_URL . '/modules/admin/users.php');
            } else {
                $errors[] = 'Failed to add user.';
            }
        } else {
            // Update existing user
            if (!empty($password)) {
                $passwordHash = hashPassword($password);
                $query = "UPDATE users SET first_name = ?, last_name = ?, email = ?, password_hash = ?, 
                          role = ?, status = ? WHERE user_id = ?";
                $params = [$firstName, $lastName, $email, $passwordHash, $role, $status, $userId];
            } else {
                $query = "UPDATE users SET first_name = ?, last_name = ?, email = ?, role = ?, status = ? 
                          WHERE user_id = ?";
                $params = [$firstName, $lastName, $email, $role, $status, $userId];
            }

            if ($db->execute($query, $params)) {
                if ($role === 'trainer') {
                    ensureTrainerProfile($db, $userId);
                }
                logActivity(getCurrentUserId(), 'update_user', "Updated user: $email");
                setFlashMessage('success', 'User updated successfully.');
                redirect(APP_URL . '/modules/admin/users.php');
            } else {
                $errors[] = 'Failed to update user.';
            }
        }
    }

    if (!empty($errors)) {
        setFlashMessage('error', implode('<br>', $errors));
    }
}

// Get user for editing
$editUser = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $editUser = $db->selectOne("SELECT * FROM users WHERE user_id = ?", [(int)$_GET['id']]);
}

// Get all users (only regular users, not trainers or admins)
$users = $db->select("
    SELECT user_id, email, first_name, last_name, role, status, created_at, last_login
    FROM users 
    WHERE role = 'user'
    ORDER BY created_at DESC
");

include __DIR__ . '/../../includes/header.php';
?>

        <!-- Keep .container horizontal gutter by setting only top/bottom padding -->
        <div class="container" style="padding-top: 2rem; padding-bottom: 2rem;">
            <!-- flex-wrap-mobile: allows title and back button to wrap cleanly on phones -->
            <div class="flex-wrap-mobile" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h1 style="font-size: 2rem; color: var(--dark-color); margin: 0;">
                    <i class="fas fa-users"></i> Manage Users
                </h1>
                <a href="<?php echo APP_URL; ?>/modules/admin/dashboard.php" class="btn btn-outline">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>

            <!-- Add/Edit Form -->
            <div class="card" style="margin-bottom: 2rem;">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-<?php echo $editUser ? 'edit' : 'plus'; ?>"></i>
                        <?php echo $editUser ? 'Edit User' : 'Add New User'; ?>
                    </h3>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <input type="hidden" name="user_id" value="<?php echo $editUser['user_id'] ?? 0; ?>">

                            <!-- grid-2: 2 columns on desktop, stacks to 1 column on phones -->
                            <div class="form-row grid-2" style="gap: 1.5rem; margin-bottom: 1.5rem;">
                                <div class="form-group">
                                    <label class="form-label" for="first_name">First Name *</label>
                                    <input type="text" class="form-control" id="first_name" name="first_name"
                                        value="<?php echo sanitize($editUser['first_name'] ?? ''); ?>" required>
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="last_name">Last Name *</label>
                                    <input type="text" class="form-control" id="last_name" name="last_name"
                                        value="<?php echo sanitize($editUser['last_name'] ?? ''); ?>" required>
                                </div>
                            </div>

                                <!-- grid-2: 2 columns on desktop, stacks to 1 column on phones -->
                                <div class="form-row grid-2" style="gap: 1.5rem; margin-bottom: 1.5rem;">
                                    <div class="form-group">
                                        <label class="form-label" for="email">Email *</label>
                                        <input type="email" class="form-control" id="email" name="email"
                                            value="<?php echo sanitize($editUser['email'] ?? ''); ?>" required>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label" for="password">Password <?php echo $editUser ? '(leave blank to keep current)' : '*'; ?></label>
                                        <input type="password" class="form-control" id="password" name="password"
                                            placeholder="<?php echo $editUser ? 'Leave blank to keep current' : 'Enter password'; ?>"
                                            <?php echo $editUser ? '' : 'required'; ?>>
                                    </div>
                                </div>

                                    <!-- grid-2: 2 columns on desktop, stacks to 1 column on phones -->
                                    <div class="form-row grid-2" style="gap: 1.5rem; margin-bottom: 1.5rem;">
                                        <div class="form-group">
                                            <label class="form-label" for="role">Role *</label>
                                            <select class="form-control" id="role" name="role" required>
                                                <option value="user" <?php echo ($editUser['role'] ?? '') === 'user' ? 'selected' : ''; ?>>User</option>
                                                <option value="trainer" <?php echo ($editUser['role'] ?? '') === 'trainer' ? 'selected' : ''; ?>>Trainer</option>
                                            </select>
                                        </div>

                                        <div class="form-group">
                                            <label class="form-label" for="status">Status *</label>
                                            <select class="form-control" id="status" name="status" required>
                                                <option value="active" <?php echo ($editUser['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>Active</option>
                                                <option value="inactive" <?php echo ($editUser['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                                <option value="suspended" <?php echo ($editUser['status'] ?? '') === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                                            </select>
                                        </div>
                                    </div>

                                        <!-- flex-wrap-mobile: allows Save and Cancel buttons to wrap cleanly on phones -->
                                        <div class="flex-wrap-mobile" style="display: flex; gap: 1rem;">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-save"></i> <?php echo $editUser ? 'Update User' : 'Add User'; ?>
                                            </button>
                                            <?php if ($editUser): ?>
                                                <a href="<?php echo APP_URL; ?>/modules/admin/users.php" class="btn btn-outline">
                                                    <i class="fas fa-times"></i> Cancel
                                                </a>
                                            <?php endif; ?>
                                        </div>
                    </form>
                </div>
            </div>

            <!-- Users List -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-list"></i> All Users</h3>
                </div>
                <div class="card-body">
                    <?php if (empty($users)): ?>
                        <p style="text-align: center; color: #6b7280; padding: 2rem;">No users found.</p>
                    <?php else: ?>
                            <!-- table-cards: turns each row into a stacked card on phones (see responsive.css) -->
                            <table class="table table-cards">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Role</th>
                                        <th>Status</th>
                                        <th>Joined</th>
                                        <th>Last Login</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $user): ?>
                                        <tr>
                                            <td data-label="Name"><strong><?php echo sanitize($user['first_name'] . ' ' . $user['last_name']); ?></strong></td>
                                            <td data-label="Email"><?php echo sanitize($user['email']); ?></td>
                                            <td data-label="Role">
                                                <span style="padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.875rem; 
                                                 background-color: <?php echo $user['role'] === 'trainer' ? '#10b981' : '#667eea'; ?>; 
                                                 color: white;">
                                                    <?php echo ucfirst($user['role']); ?>
                                                </span>
                                            </td>
                                            <td data-label="Status">
                                                <span style="padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.875rem;
                                                 background-color: <?php
                                                                    echo $user['status'] === 'active' ? '#dcfce7' : ($user['status'] === 'inactive' ? '#fee2e2' : '#fef3c7');
                                                                    ?>; 
                                                 color: <?php
                                                        echo $user['status'] === 'active' ? '#15803d' : ($user['status'] === 'inactive' ? '#991b1b' : '#92400e');
                                                        ?>;">
                                                    <?php echo ucfirst($user['status']); ?>
                                                </span>
                                            </td>
                                            <td data-label="Joined"><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                            <td data-label="Last Login"><?php echo $user['last_login'] ? date('M d, Y', strtotime($user['last_login'])) : 'Never'; ?></td>
                                            <td data-label="Actions">
                                                <?php /* Name the edit action independently of its pencil icon. */ ?><a aria-label="Edit user" href="?action=edit&id=<?php echo $user['user_id']; ?>" class="btn btn-sm"
                                                    style="background-color: #f59e0b; color: white; padding: 0.375rem 0.75rem;">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <form method="POST" style="display: inline;"
                                                    onsubmit="return confirm('Delete this user?')">

                                                    <input type="hidden" name="id"
                                                        value="<?= (int)$user['user_id'] ?>">

                                                    <button type="submit" name="action" value="delete"
                                                        class="btn btn-sm btn-danger"
                                                        aria-label="Delete user">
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
