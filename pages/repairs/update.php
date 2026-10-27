<?php
require_once '../../config/session.php';
require_once '../../config/db.php';

$action   = trim($_REQUEST['action'] ?? '');
$allowed  = ['pending', 'repaired', 'rejected', 'canceled'];

if ($action === 'add') {
    $type       = trim($_POST['customer_type'] ?? 'onetime');
    $cname      = addslashes(trim($_POST['cname'] ?? ''));
    $custId     = intval($_POST['customer_id'] ?? 0);
    $phone      = addslashes(trim($_POST['phone'] ?? ''));
    $status     = trim($_POST['status'] ?? '');
    $mobile     = addslashes(trim($_POST['mobile'] ?? ''));
    $model      = addslashes(trim($_POST['model'] ?? ''));
    $price      = addslashes(trim($_POST['price'] ?? 0));
    $paid       = floatval($_POST['paid_amount'] ?? 0);

    if ($phone === '' || !in_array($status, $allowed) || $mobile === '' || $model === '') {
        header('Location: index.php?msg=error'); exit;
    }

    if ($type === 'onetime') { $cidSql = 'NULL'; } else { $cidSql = $custId; $cname = 'NULL'; }
    $cnameSql = $cname === 'NULL' ? 'NULL' : "'$cname'";

    $stmt = oci_parse($conn, "INSERT INTO REPAIRS
     (CNAME, CUSTOMER_ID, PHONE, STATUS, MOBILE, MODEL, price,  PAID_AMOUNT, IS_DELETED, CREATED_AT, UPDATED_AT) VALUES
      ($cnameSql, $cidSql, '$phone', '$status', '$mobile', '$model', $price,  $paid, 0, SYSDATE, SYSDATE)");
    if (oci_execute($stmt)) {
        oci_free_statement($stmt); oci_close($conn);
        header('Location: index.php?msg=added'); exit;
    }
    oci_free_statement($stmt); oci_close($conn);
    header('Location: index.php?msg=error'); exit;
}

if ($action === 'edit') {
    $id       = intval($_POST['id'] ?? 0);
    $cname    = addslashes(trim($_POST['cname'] ?? ''));
    $phone    = addslashes(trim($_POST['phone'] ?? ''));
    $status   = trim($_POST['status'] ?? '');
    $mobile   = addslashes(trim($_POST['mobile'] ?? ''));
    $model    = addslashes(trim($_POST['model'] ?? ''));
    $price    = addslashes(trim($_POST['price'] ?? 0));
    $paid     = floatval($_POST['paid_amount'] ?? 0);

    if ($id <= 0 || $phone === '' || !in_array($status, $allowed) || $mobile === '' || $model === '') {
        header('Location: index.php?msg=error'); exit;
    }

    $stmt = oci_parse($conn, "UPDATE REPAIRS SET 
    CNAME='$cname', PHONE='$phone', STATUS='$status', MOBILE='$mobile', MODEL='$model', pirce=$price, PAID_AMOUNT=$paid, UPDATED_AT=SYSDATE WHERE REPAIR_ID=$id AND IS_DELETED=0");
    if (oci_execute($stmt)) {
        oci_free_statement($stmt); oci_close($conn);
        header('Location: index.php?msg=updated'); exit;
    }
    oci_free_statement($stmt); oci_close($conn);
    header('Location: index.php?msg=error'); exit;
}

if ($action === 'delete') {
    $id = intval($_GET['id'] ?? 0);
    if ($id <= 0) { header('Location: index.php?msg=error'); exit; }

    $stmt = oci_parse($conn, "UPDATE REPAIRS SET IS_DELETED=1, UPDATED_AT=SYSDATE WHERE REPAIR_ID=$id");
    if (oci_execute($stmt)) {
        oci_free_statement($stmt); oci_close($conn);
        header('Location: index.php?msg=deleted'); exit;
    }
    oci_free_statement($stmt); oci_close($conn);
    header('Location: index.php?msg=error'); exit;
}

header('Location: index.php'); exit;
