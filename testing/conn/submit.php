<?php
// Add a course. Admin only, and only through the form on admin.php, which
// sends a CSRF token. All values are validated and inserted with a
// prepared statement. The old version inserted raw $_POST values.
include_once 'connection.php';

require_admin('../adminlogin.php');
csrf_check();

$cc = isset($_POST['cc']) ? trim((string) $_POST['cc']) : '';
$ct = isset($_POST['ct']) ? trim((string) $_POST['ct']) : '';
$dept = isset($_POST['dept']) ? normalise_dept($_POST['dept']) : '';
$level = isset($_POST['level']) ? normalise_level($_POST['level']) : '';
$day = isset($_POST['day']) ? (int) $_POST['day'] : 0;
$venue = isset($_POST['venue']) ? trim((string) $_POST['venue']) : '';
$st = isset($_POST['st']) ? (int) $_POST['st'] : -1;
$et = isset($_POST['et']) ? (int) $_POST['et'] : -1;

$valid = $cc !== '' && $ct !== '' && $venue !== ''
    && is_valid_dept($dept) && is_valid_level($level)
    && $day >= 1 && $day <= 6
    && $st >= 0 && $st <= 23 && $et >= 0 && $et <= 23 && $st < $et;

if (!$valid) {
    header('Location: ../admin.php?add=invalid');
    exit;
}

$level_db = strtolower($level);
$stmt = mysqli_prepare(
    $connection,
    'INSERT INTO courses (course_code, course_title, dept, level, day, venue, start, end)'
    . ' VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
);
mysqli_stmt_bind_param($stmt, 'ssssisii', $cc, $ct, $dept, $level_db, $day, $venue, $st, $et);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

header('Location: ../admin.php?course_added=1');
exit;
