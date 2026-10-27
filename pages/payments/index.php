<?php
require_once '../../config/session.php';
require_once '../../config/db.php';

$pageTitle = 'Paid Amounts';
$msg = ''; $msgType = '';
$perPage = 10;
$page    = max(1, intval($_GET['page'] ?? 1));
$offset  = ($page - 1) * $perPage;
$search  = trim($_GET['search'] ?? '');

$stmt = oci_parse($conn, 'select customer_id, name FROM CUSTOMERS WHERE IS_DELETED = 0 ORDER BY NAME');
oci_execute($stmt);
$customers = [];
while ($row = oci_fetch_assoc($stmt)) { $customers[] = $row; }
oci_free_statement($stmt);

$where = 'WHERE P.IS_DELETED = 0';
if ($search !== '') {
    $s = addslashes(strtoupper($search));
    $where .= " AND (CAST(P.PAYMENT_ID AS VARCHAR2(20)) LIKE '%$s%' OR UPPER(C.NAME) LIKE '%$s%')";
}

$stmt = oci_parse($conn, "SELECT COUNT(*) AS CNT FROM PAYMENTS P LEFT JOIN CUSTOMERS C ON P.CUSTOMER_ID = C.CUSTOMER_ID $where");
oci_execute($stmt);
$totalRows  = oci_fetch_assoc($stmt)['CNT'];
$totalPages = max(1, ceil($totalRows / $perPage));
oci_free_statement($stmt);

$maxRow = $offset + $perPage;
$stmt = oci_parse($conn, "SELECT * FROM (SELECT a.*, ROWNUM rnum FROM (SELECT P.PAYMENT_ID, P.CUSTOMER_ID, P.AMOUNT, P.NOTES, P.CREATED_AT, P.UPDATED_AT, C.NAME AS CUSTOMER_NAME FROM PAYMENTS P LEFT JOIN CUSTOMERS C ON P.CUSTOMER_ID = C.CUSTOMER_ID $where ORDER BY P.PAYMENT_ID DESC) a WHERE ROWNUM <= $maxRow) WHERE rnum > $offset");
oci_execute($stmt);
$payments = [];
while ($row = oci_fetch_assoc($stmt)) { $payments[] = $row; }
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
        <h1>Paid Amounts</h1>
        <button  onclick="openModal('addModal')">Add Payment</button>
    </div>
    <?php if ($msg !== ''): ?>
        <div class="msg <?php echo $msgType; ?>"><?php echo htmlspecialchars($msg); ?></div>
    <?php endif; ?>
    <form method="GET">
        <div class="filters">
            <div class="form-group">
                <label>Search</label>
                <input type="text" name="search" placeholder="Payment ID or customer name..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="form-group"><label>&nbsp;</label><button type="submit" class="">Search</button></div>
            <?php if ($search !== ''): ?>
            <div class="form-group"><label>&nbsp;</label><a href="index.php" class="">Clear</a></div>
            <?php endif; ?>
        </div>
    </form>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>ID</th><th>Customer</th><th>Amount</th><th>Notes</th><th>Created</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if (empty($payments)): ?>
                    <tr><td colspan="6">No records found.</td></tr>
                <?php else: foreach ($payments as $p): ?>
                <tr>
                    <td><?php echo $p['PAYMENT_ID']; ?></td>
                    <td><?php echo htmlspecialchars($p['CUSTOMER_NAME'] ?? '-'); ?></td>
                    <td><?php echo number_format($p['AMOUNT'], 2); ?></td>
                    <td><?php echo htmlspecialchars($p['NOTES'] ?? ''); ?></td>
                    <td><?php echo $p['CREATED_AT'] ? date('Y-m-d', strtotime($p['CREATED_AT'])) : ''; ?></td>
                    <td>
                        <button class="" onclick="openEditModal('<?php echo $p['PAYMENT_ID']; ?>','<?php echo $p['CUSTOMER_ID']; ?>','<?php echo $p['AMOUNT']; ?>','<?php echo addslashes($p['NOTES'] ?? ''); ?>')">Edit</button>
                        <button class="" onclick="confirmDelete('update.php?action=delete&id=<?php echo $p['PAYMENT_ID']; ?>')">Delete</button>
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
        <h3>Add Payment</h3>
        <form method="POST" action="update.php">
            <input type="hidden" name="action" value="add">
            <div class="form-group">
                <label>Customer *</label>
                <select name="customer_id" required>
                    <option value="">-- Select --</option>
                    <?php foreach ($customers as $c): ?>
                        <option value="<?php echo $c['CUSTOMER_ID']; ?>"><?php echo htmlspecialchars($c['NAME']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group"><label>Amount *</label><input type="number" step="0.01" name="amount" required></div>
            <div class="form-group"><label>Notes</label><input type="text" name="notes"></div>
            <div class="modal-actions">
                <button type="submit" class="">Save</button>
                <button type="button" class="" onclick="closeModal('addModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="editModal">
    <div class="modal-box">
        <h3>Edit Payment</h3>
        <form method="POST" action="update.php">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="edit_id">
            <div class="form-group">
                <label>Customer *</label>
                <select name="customer_id" id="edit_customer_id" required>
                    <option value="">-- Select --</option>
                    <?php foreach ($customers as $c): ?>
                        <option value="<?php echo $c['CUSTOMER_ID']; ?>"><?php echo htmlspecialchars($c['NAME']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group"><label>Amount *</label><input type="number" step="0.01" name="amount" id="edit_amount" required></div>
            <div class="form-group"><label>Notes</label><input type="text" name="notes" id="edit_notes"></div>
            <div class="modal-actions">
                <button type="submit" class="">Update</button>
                <button type="button" class="" onclick="closeModal('editModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script src="/mobile-repair/assets/js/main.js"></script>
<script>
function openEditModal(id, custId, amount, notes) {
    document.getElementById('edit_id').value          = id;
    document.getElementById('edit_customer_id').value = custId;
    document.getElementById('edit_amount').value      = amount;
    document.getElementById('edit_notes').value       = notes;
    openModal('editModal');
}
</script>
<?php require_once '../../includes/footer.php'; ?>
