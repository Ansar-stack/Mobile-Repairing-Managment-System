<?php
require_once '../../config/session.php';
require_once '../../config/db.php';

$action = trim($_REQUEST['action'] ?? '');

if ($action === 'add') {
    $custId = intval($_POST['customer_id'] ?? 0);
    $amount = floatval($_POST['amount'] ?? 0);
    $notes  = addslashes(trim($_POST['notes'] ?? ''));

    if ($custId <= 0 || $amount <= 0) { header('Location: index.php?msg=error'); exit; }

    $stmt = oci_parse($conn, "INSERT INTO PAYMENTS (CUSTOMER_ID, AMOUNT, NOTES, IS_DELETED, CREATED_AT, UPDATED_AT) VALUES ($custId, $amount, '$notes', 0, SYSDATE, SYSDATE)");
    if (oci_execute($stmt)) {
        oci_free_statement($stmt); oci_close($conn);
        header('Location: index.php?msg=added'); exit;
    }
    oci_free_statement($stmt); oci_close($conn);
    header('Location: index.php?msg=error'); exit;
}

if ($action === 'edit') {
    $id     = intval($_POST['id'] ?? 0);
    $custId = intval($_POST['customer_id'] ?? 0);
    $amount = floatval($_POST['amount'] ?? 0);
    $notes  = addslashes(trim($_POST['notes'] ?? ''));

    if ($id <= 0 || $custId <= 0 || $amount <= 0) { header('Location: index.php?msg=error'); exit; }

    $stmt = oci_parse($conn, "UPDATE PAYMENTS SET CUSTOMER_ID=$custId, AMOUNT=$amount, NOTES='$notes', UPDATED_AT=SYSDATE WHERE PAYMENT_ID=$id AND IS_DELETED=0");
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

    $stmt = oci_parse($conn, "UPDATE PAYMENTS SET IS_DELETED=1, UPDATED_AT=SYSDATE WHERE PAYMENT_ID=$id");
    if (oci_execute($stmt)) {
        oci_free_statement($stmt); oci_close($conn);
        header('Location: index.php?msg=deleted'); exit;
    }
    oci_free_statement($stmt); oci_close($conn);
    header('Location: index.php?msg=error'); exit;
}

header('Location: index.php'); exit;
