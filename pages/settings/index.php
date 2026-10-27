<?php
require_once '../../config/session.php';
require_once '../../config/db.php';

$pageTitle = 'Settings';
$tab = trim($_GET['tab'] ?? 'users');
$msg = ''; $msgType = '';

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'pwd_mismatch') { $msg = 'Passwords do not match.'; $msgType = 'error'; }
    if ($_GET['msg'] === 'pwd_wrong')    { $msg = 'Current password wrong.'; $msgType = 'error'; }
    if ($_GET['msg'] === 'error')        { $msg = 'An error occurred.';      $msgType = 'error'; }
}

$stmt = oci_parse($conn, 'SELECT USER_ID, USERNAME, ROLE, CREATED_AT FROM USERS WHERE IS_DELETED = 0 ORDER BY USER_ID DESC');
oci_execute($stmt);
$users = [];
while ($row = oci_fetch_assoc($stmt)) { $users[] = $row; }
oci_free_statement($stmt);

$stmt = oci_parse($conn, 'SELECT CATEGORY_ID, NAME, CREATED_AT FROM EXPENSE_CATEGORIES WHERE IS_DELETED = 0 ORDER BY CATEGORY_ID DESC');
oci_execute($stmt);
$categories = [];
while ($row = oci_fetch_assoc($stmt)) { $categories[] = $row; }
oci_free_statement($stmt);
oci_close($conn);

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>
<div class="content">
    <div class="page-header">
        <h1>Settings</h1>
    </div>
    <?php if ($msg !== ''): ?>
        <div class="msg <?php echo $msgType; ?>"><?php echo htmlspecialchars($msg); ?></div>
    <?php endif; ?>
    <div class="tabs">
        <a href="?tab=users"      class="<?php echo $tab === 'users'      ? 'active' : ''; ?>">Users</a>
        <a href="?tab=categories" class="<?php echo $tab === 'categories' ? 'active' : ''; ?>">Expense Categories</a>
        <a href="?tab=password"   class="<?php echo $tab === 'password'   ? 'active' : ''; ?>">Change Password</a>
    </div>
    <div class="tab-content">

        <?php if ($tab === 'users'): ?>
            <div style="margin-bottom:14px;">
                <button class="" onclick="openModal('addUserModal')">Add User</button>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>ID</th><th>Username</th><th>Role</th><th>Created</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($users)): ?>
                            <tr><td colspan="5">No users found.</td></tr>
                        <?php else: foreach ($users as $u): ?>
                        <tr>
                            <td><?php echo $u['USER_ID']; ?></td>
                            <td><?php echo htmlspecialchars($u['USERNAME']); ?></td>
                            <td><?php echo htmlspecialchars($u['ROLE']); ?></td>
                            <td><?php echo $u['CREATED_AT'] ? date('Y-m-d', strtotime($u['CREATED_AT'])) : ''; ?></td>
                            <td>
                                <?php if ($u['USER_ID'] != $_SESSION['user']['id']): ?>
                                    <button class="" onclick="confirmDelete('update.php?action=delete_user&id=<?php echo $u['USER_ID']; ?>&tab=users')">Delete</button>
                                <?php else: ?>
                                    <span>Current</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif ($tab === 'categories'): ?>
            <div style="margin-bottom:14px;">
                <button class="" onclick="openModal('addCatModal')">Add Category</button>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>ID</th><th>Name</th><th>Created</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($categories)): ?>
                            <tr><td colspan="4">No categories found.</td></tr>
                        <?php else: foreach ($categories as $cat): ?>
                        <tr>
                            <td><?php echo $cat['CATEGORY_ID']; ?></td>
                            <td><?php echo htmlspecialchars($cat['NAME']); ?></td>
                            <td><?php echo $cat['CREATED_AT'] ? date('Y-m-d', strtotime($cat['CREATED_AT'])) : ''; ?></td>
                            <td>
                                <button class="" onclick="confirmDelete('update.php?action=delete_category&id=<?php echo $cat['CATEGORY_ID']; ?>&tab=categories')">Delete</button>
                            </td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif ($tab === 'password'): ?>
            <form method="POST" action="update.php" style="max-width:320px;">
                <input type="hidden" name="action" value="change_password">
                <div class="form-group"><label>Current Password *</label><input type="password" name="current_password" required></div>
                <div class="form-group"><label>New Password *</label><input type="password" name="new_password" required></div>
                <div class="form-group"><label>Confirm Password *</label><input type="password" name="confirm_password" required></div>
                <button type="submit" class="">Change Password</button>
            </form>
        <?php endif; ?>

    </div>
</div>

<div class="modal-overlay" id="addUserModal">
    <div class="modal-box">
        <h3>Add User</h3>
        <form method="POST" action="update.php">
            <input type="hidden" name="action" value="add_user">
            <div class="form-group"><label>Username *</label><input type="text" name="username" required></div>
            <div class="form-group"><label>Password *</label><input type="password" name="password" required></div>
            <div class="form-group">
                <label>Role</label>
                <select name="role"><option value="admin">Admin</option></select>
            </div>
            <div class="modal-actions">
                <button type="submit" class="">Save</button>
                <button type="button" class="" onclick="closeModal('addUserModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="addCatModal">
    <div class="modal-box">
        <h3>Add Expense Category</h3>
        <form method="POST" action="update.php">
            <input type="hidden" name="action" value="add_category">
            <div class="form-group"><label>Name *</label><input type="text" name="name" required></div>
            <div class="modal-actions">
                <button type="submit" class="">Save</button>
                <button type="button" class="" onclick="closeModal('addCatModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script src="/mobile-repair/assets/js/main.js"></script>
<?php require_once '../../includes/footer.php'; ?>
