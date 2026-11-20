<?php
require_once '../../config/session.php';
require_once '../../config/db.php';

$pageTitle = 'Dashboard';

$stmt = oci_parse($conn, 'SELECT COUNT(*) AS CNT FROM CUSTOMERS WHERE IS_DELETED = 0');
oci_execute($stmt);
$totalCustomers = oci_fetch_assoc($stmt)['CNT'];
oci_free_statement($stmt);

$stmt = oci_parse($conn, 'SELECT COUNT(*) AS CNT FROM REPAIRS WHERE IS_DELETED = 0 AND TRUNC(CREATED_AT) = TRUNC(SYSDATE)');
oci_execute($stmt);
$todayRepairs = oci_fetch_assoc($stmt)['CNT'];
oci_free_statement($stmt);

$stmt = oci_parse($conn, 'SELECT COUNT(*) AS CNT FROM ITEMS WHERE IS_DELETED = 0');
oci_execute($stmt);
$totalItems = oci_fetch_assoc($stmt)['CNT'];
oci_free_statement($stmt);

$stmt = oci_parse($conn, 'SELECT NVL(SUM(AMOUNT), 0) AS TOTAL FROM EXPENSES WHERE IS_DELETED = 0 AND TRUNC(CREATED_AT) = TRUNC(SYSDATE)');
oci_execute($stmt);
$todayExpenses = oci_fetch_assoc($stmt)['TOTAL'];
oci_free_statement($stmt);
// Paid Amount
$stmt = oci_parse($conn, "SELECT NVL(SUM(TO_NUMBER(PAID_AMOUNT)), 0) AS TOTAL FROM REPAIRS WHERE IS_DELETED = 0 AND TRUNC(CREATED_AT) = TRUNC(SYSDATE) AND PAID_AMOUNT IS NOT NULL");
oci_execute($stmt);
$todayRevenue = oci_fetch_assoc($stmt)['TOTAL'];
oci_free_statement($stmt);

// Add total revenue
$stmt = oci_parse($conn, "SELECT NVL(SUM(TO_NUMBER(PAID_AMOUNT)), 0) AS TOTAL FROM REPAIRS WHERE IS_DELETED = 0 AND PAID_AMOUNT IS NOT NULL");
oci_execute($stmt);
$totalRevenue = oci_fetch_assoc($stmt)['TOTAL'];
oci_free_statement($stmt);

oci_close($conn);

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>
<div class="content">
    <div class="page-header">
        <h1>Dashboard</h1>
    </div>
    <div class="cards">
        <div class="card">
            <h4>Total Customers</h4>
            <div class="card-value"><?php echo $totalCustomers; ?></div>
        </div>
        <div class="card">
            <h4>Today Repairs</h4>
            <div class="card-value"><?php echo $todayRepairs; ?></div>
        </div>
        <div class="card">
            <h4>Total Items</h4>
            <div class="card-value"><?php echo $totalItems; ?></div>
        </div>
        <div class="card">
            <h4>Today Expenses</h4>
            <div class="card-value"><?php echo number_format($todayExpenses, 2); ?></div>
        </div>
        <div class="card">
            <h4>Today Revenue</h4>
            <div class="card-value"><?php echo number_format($todayRevenue, 2); ?></div>
        </div>
    </div>
    <div class="cards">
        <div class="card">
            <h4>Total Revenue</h4>
            <div class="card-value"><?php echo number_format($totalRevenue, 2); ?></div>
        </div>
    </div>
</div>
<?php require_once '../../includes/footer.php'; ?>
