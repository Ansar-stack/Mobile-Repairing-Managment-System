<?php
require_once '../../config/session.php';
require_once '../../config/db.php';

$pageTitle = 'Customers';
$msg = ''; $msgType = '';
$perPage = 10;
$page    = max(1, intval($_GET['page'] ?? 1));
$offset  = ($page - 1) * $perPage;
$search  = trim($_GET['search'] ?? '');

// Simple search logic
if ($search !== '') {
    $searchUpper = strtoupper($search);
    $where = "WHERE IS_DELETED = 0 AND (UPPER(NAME) LIKE '%$searchUpper%' OR UPPER(PHONE) LIKE '%$searchUpper%' OR CUSTOMER_ID LIKE '%$search%')";
} else {
    $where = 'WHERE IS_DELETED = 0';
}

$stmt = oci_parse($conn, "SELECT COUNT(*) AS CNT FROM CUSTOMERS $where");
oci_execute($stmt);
$totalRows  = oci_fetch_assoc($stmt)['CNT'];
$totalPages = max(1, ceil($totalRows / $perPage));
oci_free_statement($stmt);

// Simple query with PHP-based pagination
$stmt = oci_parse($conn, "SELECT CUSTOMER_ID, NAME, PHONE, AMOUNT, ADDRESS, CREATED_AT, UPDATED_AT FROM CUSTOMERS $where ORDER BY CUSTOMER_ID DESC");
oci_execute($stmt);
$customers = [];
$counter = 0;
while ($row = oci_fetch_assoc($stmt)) {
    $counter++;
    // Simple pagination in PHP
    if ($counter > $offset && $counter <= ($offset + $perPage)) {
        $customers[] = $row;
    }
}
oci_free_statement($stmt);
oci_close($conn);

if (isset($_GET['msg']) && $_GET['msg'] === 'error') {
    $msg = 'An error occurred.'; $msgType = 'error';
}

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>
<div class="content">
    <div class="page-header">
        <h1>Customers</h1>
        <button class="" onclick="openModal('addModal')">Add Customer</button>
    </div>
    <?php if ($msg !== ''): ?>
        <div class="msg <?php echo $msgType; ?>"><?php echo htmlspecialchars($msg); ?></div>
    <?php endif; ?>
    <form method="GET">
        <div class="filters">
            <div class="form-group">
                <label>Search</label>
                <input type="text" name="search" placeholder="Name, phone, ID..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="form-group">
                <label>&nbsp;</label>
                <button type="submit" class="">Search</button>
            </div>
            <?php if ($search !== ''): ?>
            <div class="form-group">
                <label>&nbsp;</label>
                <a href="index.php" class="">Clear</a>
            </div>
            <?php endif; ?>
        </div>
    </form>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th><th>Name</th><th>Phone</th><th>Amount</th><th>Address</th><th>Created</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($customers)): ?>
                    <tr><td colspan="7">No records found.</td></tr>
                <?php else: foreach ($customers as $c): ?>
                <tr>
                    <td><?php echo $c['CUSTOMER_ID']; ?></td>
                    <td><?php echo htmlspecialchars($c['NAME']); ?></td>
                    <td><?php echo htmlspecialchars($c['PHONE']); ?></td>
                    <td><?php echo number_format($c['AMOUNT'], 2); ?></td>
                    <td><?php echo htmlspecialchars($c['ADDRESS']); ?></td>
                    <td><?php echo $c['CREATED_AT'] ? date('Y-m-d', strtotime($c['CREATED_AT'])) : ''; ?></td>
                    <td>
                        <button class="" onclick="openEditModal('<?php echo $c['CUSTOMER_ID']; ?>','<?php echo addslashes($c['NAME']); ?>','<?php echo addslashes($c['PHONE']); ?>','<?php echo $c['AMOUNT']; ?>','<?php echo addslashes($c['ADDRESS']); ?>')">Edit</button>
                        <button class="" onclick="confirmDelete('update.php?action=delete&id=<?php echo $c['CUSTOMER_ID']; ?>')">Delete</button>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?php $paginationBase = '?search=' . urlencode($search) . '&page='; require '../../includes/pagination.php'; ?>
</div>

<div class="modal-overlay" id="addModal">
    <div class="modal-box">
        <h3>Add Customer</h3>
        <form method="POST" action="update.php">
            <input type="hidden" name="action" value="add">
            <div class="form-group"><label>Name *</label><input type="text" name="name" required></div>
            <div class="form-group"><label>Phone *</label><input type="text" name="phone" required></div>
            <div class="form-group"><label>Amount</label><input type="number" step="0.01" name="amount" value="0"></div>
            <div class="form-group"><label>Address</label><input type="text" name="address"></div>
            <div class="modal-actions">
                <button type="submit" class="">Save</button>
                <button type="button" class="" onclick="closeModal('addModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="editModal">
    <div class="modal-box">
        <h3>Edit Customer</h3>
        <form method="POST" action="update.php">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="edit_id">
            <div class="form-group"><label>Name *</label><input type="text" name="name" id="edit_name" required></div>
            <div class="form-group"><label>Phone *</label><input type="text" name="phone" id="edit_phone" required></div>
            <div class="form-group"><label>Amount</label><input type="number" step="0.01" name="amount" id="edit_amount"></div>
            <div class="form-group"><label>Address</label><input type="text" name="address" id="edit_address"></div>
            <div class="modal-actions">
                <button type="submit" class="">Update</button>
                <button type="button" class="" onclick="closeModal('editModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script src="/mobile-repair/assets/js/main.js"></script>
<script>
function openEditModal(id, name, phone, amount, address) {
    document.getElementById('edit_id').value      = id;
    document.getElementById('edit_name').value    = name;
    document.getElementById('edit_phone').value   = phone;
    document.getElementById('edit_amount').value  = amount;
    document.getElementById('edit_address').value = address;
    openModal('editModal');
}
</script>
<?php require_once '../../includes/footer.php'; ?>
