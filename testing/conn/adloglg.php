<?php
// Admin login handler. Included at the top of adminlogin.php, before any
// HTML is sent, so it can redirect.
//
// The login table must store a password_hash() hash. Plain-text passwords
// are no longer accepted here: the old plain-text value that used to ship
// in testing/time_table.sql has been removed from the dump, and this file
// only checks password_verify(). If you are setting the app up for the
// first time, or you have just re-imported the dump, set the admin
// password first with:
//   php testing/conn/set-admin-password.php Admin1 <new-password>
// Run that from the command line only, and pick a new password. Do not
// reuse the password that used to be in the dump: it was public in the
// repo history, so treat it as compromised.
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
    if ($row !== null && password_verify($pass, (string) $row['password'])) {
        $ok = true;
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
