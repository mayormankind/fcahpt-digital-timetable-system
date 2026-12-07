<?php
// Start a new semester. Admin only.
//
// Flow: archive first, then clear. Every row in `courses` is copied into
// `courses_archive` with a semester label and a timestamp, and only then
// is `courses` cleared. Nothing is deleted without being archived first.
// The copy and the clear run in one transaction, so a failure leaves the
// timetable untouched. If there are no courses yet, nothing happens and
// the admin is told the timetable is already empty.
include_once 'connection.php';

require_admin('../adminlogin.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../admin.php');
    exit;
}
csrf_check();

$semester = isset($_POST['semester']) ? trim((string) $_POST['semester']) : '';
if ($semester !== '1' && $semester !== '2') {
    header('Location: ../admin.php?semester=invalid');
    exit;
}
$label = 'Semester ' . $semester;

// The archive table. CREATE TABLE is run before the transaction starts:
// in MySQL, DDL commits implicitly, so it must not sit inside it.
$create_archive = 'CREATE TABLE IF NOT EXISTS `courses_archive` ('
    . ' `id` int(11) NOT NULL AUTO_INCREMENT,'
    . ' `original_id` int(11) NOT NULL,'
    . ' `course_code` text NOT NULL,'
    . ' `course_title` text NOT NULL,'
    . ' `dept` text NOT NULL,'
    . ' `level` text NOT NULL,'
    . ' `day` int(11) NOT NULL,'
    . ' `venue` text NOT NULL,'
    . ' `start` int(11) NOT NULL,'
    . ' `end` int(11) NOT NULL,'
    . ' `semester` varchar(20) NOT NULL,'
    . ' `archived_at` datetime NOT NULL,'
    . ' PRIMARY KEY (`id`)'
    . ') ENGINE=InnoDB DEFAULT CHARSET=latin1';

function semester_failed()
{
    header('Location: ../admin.php?semester=failed');
    exit;
}

try {
    if (mysqli_query($connection, $create_archive) === false) {
        semester_failed();
    }

    mysqli_begin_transaction($connection);

    $count_result = mysqli_query($connection, 'SELECT COUNT(*) AS n FROM courses');
    if ($count_result === false) {
        mysqli_rollback($connection);
        semester_failed();
    }
    $count_row = mysqli_fetch_assoc($count_result);
    $count = $count_row !== null ? (int) $count_row['n'] : 0;
    if ($count === 0) {
        mysqli_rollback($connection);
        header('Location: ../admin.php?semester=empty');
        exit;
    }

    $stmt = mysqli_prepare(
        $connection,
        'INSERT INTO courses_archive'
        . ' (original_id, course_code, course_title, dept, level, day, venue, start, end, semester, archived_at)'
        . ' SELECT id, course_code, course_title, dept, level, day, venue, start, end, ?, NOW() FROM courses'
    );
    if ($stmt === false) {
        mysqli_rollback($connection);
        semester_failed();
    }
    mysqli_stmt_bind_param($stmt, 's', $label);
    $inserted = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    if ($inserted === false) {
        mysqli_rollback($connection);
        semester_failed();
    }

    if (mysqli_query($connection, 'DELETE FROM courses') === false) {
        mysqli_rollback($connection);
        semester_failed();
    }

    mysqli_commit($connection);
} catch (Exception $e) {
    mysqli_rollback($connection);
    semester_failed();
}

header('Location: ../admin.php?semester_archived=1&semester=' . $semester . '&count=' . $count);
exit;
