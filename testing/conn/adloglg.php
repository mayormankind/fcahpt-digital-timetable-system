<?php
// Admin login handler. Included at the top of adminlogin.php, before any
// HTML is sent, so it can redirect.
//
// The login table still stores passwords as plain text (as it did in the
// original project). This file accepts the existing plain-text password,
// and also accepts a password_hash() hash, so the password can be moved
// to a hash later without changing the login flow. See the branch notes:
// the stored password should be replaced with a hash as a follow-up.
include 'connection.php';

if (isset($_POST['submit'])) {
    $user = isset($_POST['user']) ? trim((string) $_POST['user']) : '';
    $pass = isset($_POST['pass']) ? (string) $_POST['pass'] : '';

    $stmt = mysqli_prepare(
        $connection,
        'SELECT username, password FROM login WHERE username = ? LIMIT 1'
    );
    mysqli_stmt_bind_param($stmt, 's', $user);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);

    $ok = false;
    if ($row !== null) {
        if (password_verify($pass, (string) $row['password'])) {
            $ok = true;
        } elseif (hash_equals((string) $row['password'], $pass)) {
            $ok = true;
        }
    }

    if (!$ok) {
        header('Location: adminlogin.php?submit=invalidusername/password');
        exit;
    }

    session_regenerate_id(true);
    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_user'] = $row['username'];
    header('Location: admin.php');
    exit;
}
