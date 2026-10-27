<?php
require_once '../../config/session.php';
require_once '../../config/db.php';

$pageTitle    = 'Mobile Repairs';
$msg = ''; $msgType = '';
$perPage      = 10;
$page         = max(1, intval($_GET['page'] ?? 1));
$offset       = ($page - 1) * $perPage;
$filterStatus = trim($_GET['filter_status'] ?? '');
$search       = trim($_GET['search'] ?? '');
$statuses     = ['pending', 'repaired', 'rejected', 'canceled'];

$stmt = oci_parse($conn, 'SELECT CUSTOMER_ID, NAME, PHONE FROM CUSTOMERS WHERE IS_DELETED = 0 ORDER BY NAME');
oci_execute($stmt);
$customers = [];
while ($row = oci_fetch_assoc($stmt)) { $customers[] = $row; }
oci_free_statement($stmt);

// Simple where conditions
$where = 'WHERE R.IS_DELETED = 0';
if ($filterStatus !== '') { 
    $where .= " AND R.STATUS = '$filterStatus'";
}
if ($search !== '') {
    $searchUpper = strtoupper($search);
    $where .= " AND (UPPER(R.CNAME) LIKE '%$searchUpper%' OR R.REPAIR_ID LIKE '%$search%' OR UPPER(R.PHONE)
     LIKE '%$searchUpper%' OR UPPER(R.MOBILE) LIKE '%$searchUpper%')";
}

$stmt = oci_parse($conn, "SELECT COUNT(*) AS CNT FROM REPAIRS R $where");
oci_execute($stmt);
$totalRows  = oci_fetch_assoc($stmt)['CNT'];
$totalPages = max(1, ceil($totalRows / $perPage));
oci_free_statement($stmt);

// Pagination
$query = "SELECT R.REPAIR_ID, R.CNAME, R.CUSTOMER_ID, R.PHONE, R.STATUS, R.MOBILE, R.MODEL, R.PRICE, R.PAID_AMOUNT, R.CREATED_AT, C.NAME
AS CUSTOMER_NAME 
          FROM REPAIRS R 
          LEFT JOIN CUSTOMERS C ON R.CUSTOMER_ID = C.CUSTOMER_ID 
          $where 
          ORDER BY R.REPAIR_ID DESC";

$stmt = oci_parse($conn, $query);
oci_execute($stmt);
$repairs = [];
$counter = 0;
while ($row = oci_fetch_assoc($stmt)) {
    $counter++;
    // Simple pagination in PHP
    if ($counter > $offset && $counter <= ($offset + $perPage)) {
        $repairs[] = $row;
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
        <h1>Mobile Repairs</h1>
        <button class="" onclick="openModal('addModal')">Add Repair</button>
    </div>
    <?php if ($msg !== ''): ?>
        <div class="msg <?php echo $msgType; ?>"><?php echo htmlspecialchars($msg); ?></div>
    <?php endif; ?>
    <form method="GET">
        <div class="filters">
            <div class="form-group">
                <label>Status</label>
                <select name="filter_status">
                    <option value="">All</option>
                    <?php foreach ($statuses as $s): ?>
                        <option value="<?php echo $s; ?>" <?php echo $filterStatus === $s ? 'selected' : ''; ?>><?php echo ucfirst($s); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Search</label>
                <input type="text" name="search" placeholder="Name, phone, mobile..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="form-group"><label>&nbsp;</label><button type="submit" class="">Apply</button></div>
            <div class="form-group"><label>&nbsp;</label><a href="index.php" class="">Clear</a></div>
        </div>
    </form>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>ID</th><th>Customer</th><th>Phone</th><th>Status</th><th>Mobile</th><th>Model</th><th>Paid</th><th>Price</th><th>Created</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if (empty($repairs)): ?>
                    <tr><td colspan="9">No records found.</td></tr>
                <?php else: foreach ($repairs as $r): ?>
                <tr>
                    <td><?php echo $r['REPAIR_ID']; ?></td>
                    <td><?php echo htmlspecialchars($r['CUSTOMER_NAME'] ?? $r['CNAME'] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars($r['PHONE']); ?></td>
                    <td><span class="badge"><?php echo ucfirst(htmlspecialchars($r['STATUS'])); ?></span></td>
                    <td><?php echo htmlspecialchars($r['MOBILE']); ?></td>
                    <td><?php echo htmlspecialchars($r['MODEL']); ?></td>
                    <td><?php echo number_format($r['PAID_AMOUNT'] ?? 0, 2); ?></td>
                    <td><?php echo htmlspecialchars($r['PRICE']); ?></td>
                    <td><?php echo $r['CREATED_AT'] ? date('Y-m-d', strtotime($r['CREATED_AT'])) : ''; ?></td>
                    <td>
                        <button class="" onclick="openEditModal('<?php echo $r['REPAIR_ID']; ?>','<?php echo addslashes($r['CNAME'] ?? ''); ?>','<?php echo addslashes($r['PHONE']); ?>','<?php echo addslashes($r['STATUS']); ?>','<?php echo addslashes($r['MOBILE']); ?>','<?php echo addslashes($r['MODEL']); ?>','<?php echo $r['PAID_AMOUNT'] ?? 0; ?>')">Edit</button>
                        <button class="" onclick="confirmDelete('update.php?action=delete&id=<?php echo $r['REPAIR_ID']; ?>')">Delete</button>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?php $paginationBase = '?filter_status=' . urlencode($filterStatus) . '&search=' . urlencode($search) . '&page='; require '../../includes/pagination.php'; ?>
</div>

<div class="modal-overlay" id="addModal">
    <div class="modal-box">
        <h3>Add Repair</h3>
        <form method="POST" action="update.php">
            <input type="hidden" name="action" value="add">
            <div class="form-group">
                <label>Customer Type</label>
                <select name="customer_type" id="add_ctype" onchange="toggleType()">
                    <option value="onetime">One-time</option>
                    <option value="existing">Existing Customer</option>
                </select>
            </div>
            <div id="add_onetime">
                <div class="form-group"><label>Customer Name</label><input type="text" name="cname"></div>
            </div>
            <div id="add_existing" style="display:none;">
                <div class="form-group">
                    <label>Select Customer *</label>
                    <select name="customer_id" id="add_cust_sel" onchange="fillPhone()">
                        <option value="">-- Select --</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?php echo $c['CUSTOMER_ID']; ?>" data-phone="<?php echo htmlspecialchars($c['PHONE']); ?>"><?php echo htmlspecialchars($c['NAME']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-group"><label>Phone *</label><input type="text" name="phone" id="add_phone" required></div>
            <div class="form-group">
                <label>Status *</label>
                <select name="status" required>
                    <?php foreach ($statuses as $s): ?><option value="<?php echo $s; ?>"><?php echo ucfirst($s); ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-group"><label>Mobile Brand *</label><input type="text" name="mobile" required></div>
            <div class="form-group"><label>Model *</label><input type="text" name="model" required></div>
            <div class="form-group"><label>Price *</label><input type="text" name="price" required></div>
            <div class="form-group"><label>Paid Amount</label><input type="number" step="0.01" name="paid_amount" value="0"></div>
            <div class="modal-actions">
                <button type="submit" class="">Save</button>
                <button type="button" class="" onclick="closeModal('addModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="editModal">
    <div class="modal-box">
        <h3>Edit Repair</h3>
        <form method="POST" action="update.php">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="edit_id">
            <div class="form-group"><label>Customer Name</label><input type="text" name="cname" id="edit_cname"></div>
            <div class="form-group"><label>Phone *</label><input type="text" name="phone" id="edit_phone" required></div>
            <div class="form-group">
                <label>Status *</label>
                <select name="status" id="edit_status" required>
                    <?php foreach ($statuses as $s): ?><option value="<?php echo $s; ?>"><?php echo ucfirst($s); ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-group"><label>Mobile Brand *</label><input type="text" name="mobile" id="edit_mobile" required></div>
            <div class="form-group"><label>Model *</label><input type="text" name="model" id="edit_model" required></div>
            <div class="form-group"><label>Paid Amount</label><input type="number" step="0.01" name="paid_amount" id="edit_paid_amount" value="0"></div>
            <div class="modal-actions">
                <button type="submit" class="">Update</button>
                <button type="button" class="btn" onclick="closeModal('editModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script src="/mobile-repair/assets/js/main.js"></script>
<script>
function toggleType() {
    var v = document.getElementById('add_ctype').value;
    document.getElementById('add_onetime').style.display  = v === 'onetime'  ? '' : 'none';
    document.getElementById('add_existing').style.display = v === 'existing' ? '' : 'none';
}
function fillPhone() {
    var sel = document.getElementById('add_cust_sel');
    document.getElementById('add_phone').value = sel.options[sel.selectedIndex].getAttribute('data-phone') || '';
}
function openEditModal(id, cname, phone, status, mobile, model, paid) {
    document.getElementById('edit_id').value          = id;
    document.getElementById('edit_cname').value       = cname;
    document.getElementById('edit_phone').value       = phone;
    document.getElementById('edit_status').value      = status;
    document.getElementById('edit_mobile').value      = mobile;
    document.getElementById('edit_model').value       = model;
    document.getElementById('edit_paid_amount').value = paid;
    openModal('editModal');
}
</script>
<?php require_once '../../includes/footer.php'; ?>
