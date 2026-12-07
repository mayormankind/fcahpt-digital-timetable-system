<?php
// Send a notification. Admin only, and only through the form on
// notification.php, which sends a CSRF token. All values are validated
// and inserted with a prepared statement.
include 'connection.php';

if (isset($_POST['send'])) {
    // Redirects are relative to notification.php, which includes this
    // file, so the login page is adminlogin.php in the same folder.
    require_admin('adminlogin.php');
    csrf_check();

    $head = isset($_POST['head']) ? trim((string) $_POST['head']) : '';
    $dept = isset($_POST['dept']) ? normalise_dept($_POST['dept']) : '';
    $level = isset($_POST['level']) ? normalise_level($_POST['level']) : '';
    $txt = isset($_POST['txt']) ? trim((string) $_POST['txt']) : '';

    if ($head === '' || $txt === '' || !is_valid_dept($dept) || !is_valid_level($level)) {
        header('Location: notification.php?notificationsent=invalid');
        exit;
    }

    $stmt = mysqli_prepare(
        $connection,
        'INSERT INTO notification (heading, dept, level, msg_content) VALUES (?, ?, ?, ?)'
    );
    mysqli_stmt_bind_param($stmt, 'ssss', $head, $dept, $level, $txt);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    header('Location: notification.php?notificationsent=success');
    exit;
}
