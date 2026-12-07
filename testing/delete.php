<?php
// Delete one course by its row id. Admin only, and only from the delete
// form on admin.php, which sends a CSRF token. The old version used
// invalid SQL ("DELETE * FROM ...") and a raw $_POST value, and it was
// never reached from the admin page, which deleted by course code
// through a GET link instead.
include_once 'conn/connection.php';

require_admin('adminlogin.php');
csrf_check();

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
if ($id <= 0) {
    header('Location: admin.php?delete=invalid');
    exit;
}

$stmt = mysqli_prepare($connection, 'DELETE FROM courses WHERE id = ?');
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

header('Location: admin.php?course_deleted=1');
exit;
