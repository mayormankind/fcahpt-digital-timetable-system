<?php
// Admin page: list all courses, add a course, delete a course.
// Admin only: require_admin() sends anyone who is not logged in to
// adminlogin.php. Deleting is a POST with a CSRF token and deletes one
// row by its id. The old version deleted by course code through a GET
// link, so visiting a link could delete every row with that code, and
// the delete had no login check at all.
require_once 'conn/config.php';
require_once 'conn/connection.php';

require_admin('adminlogin.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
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
}

$stmt = mysqli_prepare(
    $connection,
    'SELECT id, course_code, course_title, dept, level, day, venue, start, end'
    . ' FROM courses ORDER BY day ASC, start ASC, end ASC'
);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$courses = $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
mysqli_stmt_close($stmt);

$notice = '';
if (isset($_GET['course_added'])) {
    $notice = 'Course added.';
} elseif (isset($_GET['course_deleted'])) {
    $notice = 'Course deleted.';
} elseif (isset($_GET['add']) && $_GET['add'] === 'invalid') {
    $notice = 'That course could not be added. Check the department, level, day and times, and make sure the end time is after the start time.';
} elseif (isset($_GET['delete']) && $_GET['delete'] === 'invalid') {
    $notice = 'That course could not be deleted.';
} elseif (isset($_GET['semester_archived'])) {
    $archived_count = isset($_GET['count']) ? (int) $_GET['count'] : 0;
    $archived_semester = isset($_GET['semester']) ? (int) $_GET['semester'] : 0;
    $notice = 'New semester started. ' . $archived_count . ' course'
        . ($archived_count === 1 ? '' : 's')
        . ' archived under Semester ' . $archived_semester
        . '. The timetable is now empty and ready for the new semester.';
} elseif (isset($_GET['semester']) && $_GET['semester'] === 'invalid') {
    $notice = 'Please pick Semester 1 or Semester 2 before starting a new semester.';
} elseif (isset($_GET['semester']) && $_GET['semester'] === 'empty') {
    $notice = 'There are no courses to archive yet. The timetable is already empty.';
} elseif (isset($_GET['semester']) && $_GET['semester'] === 'failed') {
    $notice = 'The new semester could not be started. No courses were deleted. Please try again.';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Admin Page</title>
    <link rel="stylesheet" href="css/ad.css">
    <link href="css/font-awesome.min.css" rel="stylesheet"/>
</head>
<body>
    <div class="body">
    <div class="header">
                <h2 id="logo"><span>f</span>cah&pt <span>t</span>tms</h2>
            <span id="span">
                <a class= "addtimetable" href="#">ADD TIMETABLE</a>
                <a href="preview.php">GENERATE TIMETABLE</a>
                <a class= "newtimetable" href="#">NEW SEMESTER</a>
                <a class= "notif" href="notification.php">NOTIFICATION</a>
                <a href="conn/logout.php">LOGOUT</a>
            </span>
        </div>
        <?php if ($notice !== ''): ?>
            <p class="admin-notice"><?php echo e($notice); ?></p>
        <?php endif; ?>
        <div align="center" class="searchform">
            <form action="search.php" method="post">
                <label for="search">Search courses</label>
                <input type="text" name="search" id="search" placeholder="Search">
                <button name="submit" type="submit">Search</button>
            </form>
        </div>
        <div class="info">
            <div class="table-wrap">
            <table id="subjects">
                <caption><strong> Courses on the Timetable</strong></caption>
                <tr>
                    <th>Course Code</th>
                    <th>Course Title</th>
                    <th id="dept">Department</th>
                    <th>Level</th>
                    <th id="day">Day</th>
                    <th>Venue</th>
                    <th>Starting Time</th>
                    <th>Ending Time</th>
                    <th>Action</th>
                </tr>
                <?php foreach ($courses as $row): ?>
                    <tr>
                        <td><?php echo e($row['course_code']); ?></td>
                        <td><?php echo e($row['course_title']); ?></td>
                        <td><?php echo e(dept_name($row['dept'])); ?></td>
                        <td><?php echo e(strtoupper((string) $row['level'])); ?></td>
                        <td><?php echo e(day_name($row['day'])); ?></td>
                        <td><?php echo e($row['venue']); ?></td>
                        <td><?php echo e(format_hour($row['start'])); ?></td>
                        <td><?php echo e(format_hour($row['end'])); ?></td>
                        <td>
                            <form action="admin.php" method="POST" onsubmit="return confirm('Delete <?php echo e($row['course_code']); ?>?');">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>">
                                <button type="submit" name="delete">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
            </div>
        </div>
        <div class="addcontainer">
            <div class="add_pg">
                <div class="add_header">
                    <span class="close">&times</span>
                    <h2 id="addHead">Add Courses</h2>
                </div>
                <div class="form_conn">
                    <form action="conn/submit.php" method="POST">
                    <?php echo csrf_field(); ?>
                    <div class="form">
                        <label class="label" for="course_code">Course Code</label>
                        <input type="text" name="cc" id="course_code" placeholder="Course code" required>
                    </div>
                    <div class="form">
                        <label for="course_title" class="label">Course Title</label>
                        <input type="text" name="ct" id="course_title" placeholder="Course Title" required>
                    </div>
                    <div class="form">
                        <label class="label" for="dept">Department</label>
                        <select name="dept" id="dept" required>
                            <?php echo dept_options(); ?>
                        </select>
                    </div>
                    <div class="form">
                        <label for="level">Level</label>
                        <select name="level" id="level" required>
                            <?php echo level_options(); ?>
                        </select>
                    </div>
                    <div class="form">
                        <label for="day">Day</label>
                        <select name="day" id="day" required>
                            <?php echo day_options(); ?>
                        </select>
                    </div>
                    <div class="form">
                        <label for="venue">Venue</label>
                        <input type="text" name="venue" id="venue" placeholder="Venue" required>
                    </div>
                    <div class="form">
                        <label for="start">Start Time</label>
                        <input type="number" name="st" id="start" placeholder="Starting hour, for example 8" min="0" max="23" required>
                    </div>
                    <div class="form">
                        <label for="end">End Time</label>
                        <input type="number" name="et" id="end" placeholder="Ending hour, for example 11" min="0" max="23" required>
                    </div>
                    <div align="right" class="form">
                        <button type="submit">ADD Course</button>
                    </div>
                    </form>
                </div>
                <div class="footer"></div>
            </div>
        </div>

    <div class="newcontainer">
        <div class="new_pg">
            <div class="new_header">
                <span class="cancel">&times</span>
                <h2 id="NewHead">Create New semester</h2>
            </div>
            <div class="form_conn">
                <form action="conn/semester.php" method="POST" onsubmit="return confirm('Start a new semester? All current courses will be archived and the timetable cleared.');">
                    <?php echo csrf_field(); ?>
                    <div class="form">
                        <label class="label" for="semester">Semester Name</label>
                        <select name="semester" id="semester" required>
                            <option value="" selected disabled>Select Semester</option>
                            <option value="1">Semester 1</option>
                            <option value="2">Semester 2</option>
                        </select>
                    </div>
                        <button type="submit">Create</button>
                </form>
            </div>
                <div class="footer"></div>
        </div>
    </div>
    <script src="javascript/formadd.js"></script>

    </body>
</html>
