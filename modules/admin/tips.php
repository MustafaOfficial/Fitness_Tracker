<?php
/**
 * Admin - Fitness Tips Management
 * CRUD operations for managing fitness tips
 */
require_once __DIR__ . '/../../includes/init.php';

// Require admin authentication
requireRole('admin');

$pageTitle = 'Manage Fitness Tips - ' . APP_NAME;
$db = Database::getInstance();

// Handle delete action
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'delete'
    && isset($_POST['id'])
) {
    $tipId = (int)$_POST['id'];
    
    if ($db->execute("DELETE FROM fitness_tips WHERE tip_id = ?", [$tipId])) {
        setFlashMessage('success', 'Fitness tip deleted successfully.');
    } else {
        setFlashMessage('error', 'Failed to delete fitness tip.');
    }
    redirect(APP_URL . '/modules/admin/tips.php');
}

// Handle add/edit form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tipId = (int)($_POST['tip_id'] ?? 0);
    $title = sanitize($_POST['title']);
    $content = sanitize($_POST['content']);
    $category = sanitize($_POST['category']);
    $status = sanitize($_POST['status']);
    $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
    $authorId = getCurrentUserId();
    
    $errors = [];
    
    // Validation
    if (empty($title)) $errors[] = 'Title is required.';
    if (empty($content)) $errors[] = 'Content is required.';
    if (empty($category)) $errors[] = 'Category is required.';
    
    if (empty($errors)) {
        if ($tipId === 0) {
            // Add new tip
            $query = "INSERT INTO fitness_tips (title, content, category, author_id, is_featured, status, created_at) 
                      VALUES (?, ?, ?, ?, ?, ?, NOW())";
            $params = [$title, $content, $category, $authorId, $isFeatured, $status];
            
            if ($db->execute($query, $params)) {
                logActivity(getCurrentUserId(), 'create_tip', "Created fitness tip: $title");
                setFlashMessage('success', 'Fitness tip added successfully.');
                redirect(APP_URL . '/modules/admin/tips.php');
            } else {
                $errors[] = 'Failed to add fitness tip.';
            }
        } else {
            // Update existing tip
            $query = "UPDATE fitness_tips SET title = ?, content = ?, category = ?, is_featured = ?, status = ? 
                      WHERE tip_id = ?";
            $params = [$title, $content, $category, $isFeatured, $status, $tipId];
            
            if ($db->execute($query, $params)) {
                logActivity(getCurrentUserId(), 'update_tip', "Updated fitness tip: $title");
                setFlashMessage('success', 'Fitness tip updated successfully.');
                redirect(APP_URL . '/modules/admin/tips.php');
            } else {
                $errors[] = 'Failed to update fitness tip.';
            }
        }
    }
    
    if (!empty($errors)) {
        setFlashMessage('error', implode('<br>', $errors));
    }
}

// Get tip for editing
$editTip = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $editTip = $db->selectOne("SELECT * FROM fitness_tips WHERE tip_id = ?", [(int)$_GET['id']]);
}

// Get all tips
$tips = $db->select("
    SELECT ft.*, CONCAT(u.first_name, ' ', u.last_name) as author_name
    FROM fitness_tips ft
    LEFT JOIN users u ON ft.author_id = u.user_id
    ORDER BY ft.created_at DESC
");

include __DIR__ . '/../../includes/header.php';
?>

<!-- Keep .container horizontal gutter by setting only top/bottom padding -->
<div class="container" style="padding-top: 2rem; padding-bottom: 2rem;">
    <!-- flex-wrap-mobile: allows title and back button to wrap cleanly on phones -->
    <div class="flex-wrap-mobile" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
        <h1 style="font-size: 2rem; color: var(--dark-color); margin: 0;">
            <i class="fas fa-lightbulb"></i> Manage Fitness Tips
        </h1>
        <a href="<?php echo APP_URL; ?>/modules/admin/dashboard.php" class="btn btn-outline">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>
    
    <!-- Add/Edit Form -->
    <div class="card" style="margin-bottom: 2rem;">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-<?php echo $editTip ? 'edit' : 'plus'; ?>"></i>
                <?php echo $editTip ? 'Edit Fitness Tip' : 'Add New Fitness Tip'; ?>
            </h3>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <input type="hidden" name="tip_id" value="<?php echo $editTip['tip_id'] ?? 0; ?>">
                
                <div class="form-group" style="margin-bottom: 1.5rem;">
                    <label class="form-label" for="title">Title *</label>
                    <input type="text" class="form-control" id="title" name="title" 
                           value="<?php echo sanitize($editTip['title'] ?? ''); ?>" 
                           placeholder="Enter tip title" required>
                </div>
                
                <div class="form-group" style="margin-bottom: 1.5rem;">
                    <label class="form-label" for="content">Content *</label>
                    <textarea class="form-control" id="content" name="content" rows="6" 
                              placeholder="Enter tip content..." required><?php echo sanitize($editTip['content'] ?? ''); ?></textarea>
                </div>
                
                <!-- grid-3: 3 columns on desktop, stacks to 1 column on phones -->
                <div class="form-row grid-3" style="gap: 1.5rem; margin-bottom: 1.5rem;">
                    <div class="form-group">
                        <label class="form-label" for="category">Category *</label>
                        <select class="form-control" id="category" name="category" required>
                            <option value="">Select category</option>
                            <option value="nutrition" <?php echo ($editTip['category'] ?? '') === 'nutrition' ? 'selected' : ''; ?>>Nutrition</option>
                            <option value="workout" <?php echo ($editTip['category'] ?? '') === 'workout' ? 'selected' : ''; ?>>Workout</option>
                            <option value="mental_health" <?php echo ($editTip['category'] ?? '') === 'mental_health' ? 'selected' : ''; ?>>Mental Health</option>
                            <option value="general" <?php echo ($editTip['category'] ?? '') === 'general' ? 'selected' : ''; ?>>General</option>
                            <option value="recovery" <?php echo ($editTip['category'] ?? '') === 'recovery' ? 'selected' : ''; ?>>Recovery</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="status">Status *</label>
                        <select class="form-control" id="status" name="status" required>
                            <option value="published" <?php echo ($editTip['status'] ?? 'published') === 'published' ? 'selected' : ''; ?>>Published</option>
                            <option value="draft" <?php echo ($editTip['status'] ?? '') === 'draft' ? 'selected' : ''; ?>>Draft</option>
                            <option value="archived" <?php echo ($editTip['status'] ?? '') === 'archived' ? 'selected' : ''; ?>>Archived</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">&nbsp;</label>
                        <div style="display: flex; align-items: center; gap: 0.5rem; padding-top: 0.5rem;">
                            <input type="checkbox" id="is_featured" name="is_featured" 
                                   <?php echo ($editTip['is_featured'] ?? 0) ? 'checked' : ''; ?>>
                            <label for="is_featured" style="margin: 0; cursor: pointer;">Featured Tip</label>
                        </div>
                    </div>
                </div>
                
                <!-- flex-wrap-mobile: allows Save and Cancel buttons to wrap cleanly on phones -->
                <div class="flex-wrap-mobile" style="display: flex; gap: 1rem;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> <?php echo $editTip ? 'Update Tip' : 'Add Tip'; ?>
                    </button>
                    <?php if ($editTip): ?>
                        <a href="<?php echo APP_URL; ?>/modules/admin/tips.php" class="btn btn-outline">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Tips List -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-list"></i> All Fitness Tips</h3>
        </div>
        <div class="card-body">
            <?php if (empty($tips)): ?>
                <p style="text-align: center; color: #6b7280; padding: 2rem;">No fitness tips found.</p>
            <?php else: ?>
                <!-- table-cards: turns each row into a stacked card on phones (see responsive.css) -->
                <table class="table table-cards">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Category</th>
                            <th>Author</th>
                            <th>Views</th>
                            <th>Status</th>
                            <th>Featured</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tips as $tip): ?>
                            <tr>
                                <td data-label="Title" class="card-value-stack"><!-- Group the main value and its supporting text in card mode. -->
                                    <strong><?php echo sanitize($tip['title']); ?></strong>
                                    <br>
                                    <small style="color: #6b7280;">
                                        <?php echo substr(sanitize($tip['content']), 0, 60); ?>...
                                    </small>
                                </td>
                                <td data-label="Category">
                                    <span style="padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.875rem;
                                                 background-color: #e0e7ff; color: #4338ca;">
                                        <?php echo ucfirst(str_replace('_', ' ', $tip['category'])); ?>
                                    </span>
                                </td>
                                <td data-label="Author"><?php echo sanitize($tip['author_name'] ?? 'Unknown'); ?></td>
                                <td data-label="Views"><?php echo $tip['views']; ?></td>
                                <td data-label="Status">
                                    <span style="padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.875rem;
                                                 background-color: <?php 
                                                    echo $tip['status'] === 'published' ? '#dcfce7' : 
                                                        ($tip['status'] === 'draft' ? '#fef3c7' : '#fee2e2'); 
                                                 ?>; 
                                                 color: <?php 
                                                    echo $tip['status'] === 'published' ? '#15803d' : 
                                                        ($tip['status'] === 'draft' ? '#92400e' : '#991b1b'); 
                                                 ?>;">
                                        <?php echo ucfirst($tip['status']); ?>
                                    </span>
                                </td>
                                <td data-label="Featured">
                                    <?php if ($tip['is_featured']): ?>
                                        <i class="fas fa-star" style="color: #f59e0b;"></i>
                                    <?php else: ?>
                                        <span style="color: #9ca3af;">-</span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Created"><?php echo date('M d, Y', strtotime($tip['created_at'])); ?></td>
                                <td data-label="Actions">
                                    <!-- Name this icon-only action for assistive technology. -->
                                    <a aria-label="Edit tip" href="?action=edit&id=<?php echo $tip['tip_id']; ?>" class="btn btn-sm" 
                                       style="background-color: #f59e0b; color: white; padding: 0.375rem 0.75rem;">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form method="POST" style="display: inline;"
                                        onsubmit="return confirm('Are you sure you want to delete this tip?');">
                                        <input type="hidden" name="id" value="<?= (int)$tip['tip_id'] ?>">
                                        <button type="submit" name="action" value="delete"
                                            class="btn btn-sm btn-danger" style="padding: 0.375rem 0.75rem;"
                                            aria-label="Delete tip">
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
