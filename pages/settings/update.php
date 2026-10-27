<?php
require_once '../../config/session.php';
require_once '../../config/db.php';

$action = trim($_REQUEST['action'] ?? '');

if ($action === 'add_user') {
    $username = addslashes(trim($_POST['username'] ?? ''));
    $password = trim($_POST['password'] ?? '');
    $role     = addslashes(trim($_POST['role'] ?? 'admin'));

    if ($username === '' || strlen($password) < 4) { header('Location: index.php?tab=users&msg=error'); exit; }

    $hashed = password_hash($password, PASSWORD_BCRYPT);
    $hashed = addslashes($hashed);

    $stmt = oci_parse($conn, "INSERT INTO USERS (USERNAME, PASSWORD, ROLE, IS_DELETED, CREATED_AT, UPDATED_AT) VALUES ('$username', '$hashed', '$role', 0, SYSDATE, SYSDATE)");
    if (oci_execute($stmt)) {
        oci_free_statement($stmt); oci_close($conn);
        header('Location: index.php?tab=users&msg=user_added'); exit;
    }
    oci_free_statement($stmt); oci_close($conn);
    header('Location: index.php?tab=users&msg=error'); exit;
}

if ($action === 'delete_user') {
    $id = intval($_GET['id'] ?? 0);
    if ($id <= 0 || $id == $_SESSION['user']['id']) { header('Location: index.php?tab=users&msg=error'); exit; }

    $stmt = oci_parse($conn, "UPDATE USERS SET IS_DELETED=1, UPDATED_AT=SYSDATE WHERE USER_ID=$id");
    if (oci_execute($stmt)) {
        oci_free_statement($stmt); oci_close($conn);
        header('Location: index.php?tab=users&msg=user_deleted'); exit;
    }
    oci_free_statement($stmt); oci_close($conn);
    header('Location: index.php?tab=users&msg=error'); exit;
}

if ($action === 'add_category') {
    $name = addslashes(trim($_POST['name'] ?? ''));
    if ($name === '') { header('Location: index.php?tab=categories&msg=error'); exit; }

    $stmt = oci_parse($conn, "INSERT INTO EXPENSE_CATEGORIES (NAME, IS_DELETED, CREATED_AT, UPDATED_AT) VALUES ('$name', 0, SYSDATE, SYSDATE)");
    if (oci_execute($stmt)) {
        oci_free_statement($stmt); oci_close($conn);
        header('Location: index.php?tab=categories&msg=cat_added'); exit;
    }
    oci_free_statement($stmt); oci_close($conn);
    header('Location: index.php?tab=categories&msg=error'); exit;
}

if ($action === 'delete_category') {
    $id = intval($_GET['id'] ?? 0);
    if ($id <= 0) { header('Location: index.php?tab=categories&msg=error'); exit; }

    $stmt = oci_parse($conn, "UPDATE EXPENSE_CATEGORIES SET IS_DELETED=1, UPDATED_AT=SYSDATE WHERE CATEGORY_ID=$id");
    if (oci_execute($stmt)) {
        oci_free_statement($stmt); oci_close($conn);
        header('Location: index.php?tab=categories&msg=cat_deleted'); exit;
    }
    oci_free_statement($stmt); oci_close($conn);
    header('Location: index.php?tab=categories&msg=error'); exit;
}

if ($action === 'change_password') {
    $currentPwd = trim($_POST['current_password'] ?? '');
    $newPwd     = trim($_POST['new_password'] ?? '');
    $confirmPwd = trim($_POST['confirm_password'] ?? '');

    if ($newPwd !== $confirmPwd) { header('Location: index.php?tab=password&msg=pwd_mismatch'); exit; }
    if (strlen($newPwd) < 4)     { header('Location: index.php?tab=password&msg=error'); exit; }

    $userId = intval($_SESSION['user']['id']);
    $stmt   = oci_parse($conn, "SELECT PASSWORD FROM USERS WHERE USER_ID=$userId AND IS_DELETED=0");
    oci_execute($stmt);
    $row = oci_fetch_assoc($stmt);
    oci_free_statement($stmt);

    if (!$row || !password_verify($currentPwd, $row['PASSWORD'])) {
        oci_close($conn);
        header('Location: index.php?tab=password&msg=pwd_wrong'); exit;
    }

    $hashed = addslashes(password_hash($newPwd, PASSWORD_BCRYPT));
    $stmt   = oci_parse($conn, "UPDATE USERS SET PASSWORD='$hashed', UPDATED_AT=SYSDATE WHERE USER_ID=$userId");
    if (oci_execute($stmt)) {
        oci_free_statement($stmt); oci_close($conn);
        header('Location: index.php?tab=password&msg=pwd_changed'); exit;
    }
    oci_free_statement($stmt); oci_close($conn);
    header('Location: index.php?tab=password&msg=error'); exit;
}

header('Location: index.php'); exit;
