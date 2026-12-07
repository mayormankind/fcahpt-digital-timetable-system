<?php
// Full weekly timetable for one department and level.
//
// Accepts the choice by POST (from individual.php or the admin page) or
// by GET (a bookmark or a link). If no choice is given, it shows the
// picker instead of a blank page, which also fixes the plain
// "GENERATE TIMETABLE" link on the admin page.
//
// The week is fetched with one prepared query and grouped by day in PHP.
// The old version ran one query per day, built the table from string
// concatenation and printed values unescaped. Monday to Friday are
// always shown; Saturday is shown only when it has courses.
require_once 'conn/config.php';
require_once 'conn/connection.php';

$dept = null;
$level = null;
$error = null;

if (isset($_POST['dept']) || isset($_POST['level'])) {
    $dept = normalise_dept(isset($_POST['dept']) ? $_POST['dept'] : '');
    $level = normalise_level(isset($_POST['level']) ? $_POST['level'] : '');
} elseif (isset($_GET['dept']) || isset($_GET['level'])) {
    $dept = normalise_dept(isset($_GET['dept']) ? $_GET['dept'] : '');
    $level = normalise_level(isset($_GET['level']) ? $_GET['level'] : '');
}

if ($dept === null || $level === null) {
    $error = 'pick';
} elseif ($dept === '' || $level === '' || !is_valid_dept($dept) || !is_valid_level($level)) {
    $error = 'pick';
} elseif (!has_timetable($dept, $level)) {
    $error = 'no_timetable';
}

$week = [];
if ($error === null) {
    foreach (week_courses($connection, $dept, $level) as $course) {
        $week[(int) $course['day']][] = $course;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Timetable preview</title>
    <link href="css/font-awesome.min.css" rel="stylesheet"/>
    <link rel="stylesheet" href="css/preview.css">
    <link rel="stylesheet" href="css/timetable.css">
</head>
<body>
    <div class="header no-print">
        <h2 id="logo"><span>f</span>cah&pt <span>t</span>tms</h2>
        <span id="span">
            <button type="button" onclick="window.print();">PRINT</button>
            <a href="index.php">Home</a>
        </span>
    </div>
    <main class="tt-wrap">
    <?php if ($error === 'pick'): ?>
        <section class="empty-state">
            <h1>Choose a timetable to preview</h1>
            <p>Pick a department and a level to see the full weekly timetable.</p>
            <form action="preview.php" method="POST" class="picker-form">
                <div class="form">
                    <label for="dept">Department</label>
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
                    <button name="get_timetable" type="submit">Show timetable</button>
                </div>
            </form>
        </section>
    <?php elseif ($error === 'no_timetable'): ?>
        <section class="empty-state">
            <h1>No timetable for this combination</h1>
            <p>There is no timetable for <?php echo e(dept_name($dept)); ?> <?php echo e($level); ?>. That programme does not run at that level.</p>
            <p><a href="index.php">Choose another department and level</a></p>
        </section>
    <?php else: ?>
        <div class="for">
            <div class="main">
                <h1>Timetable for <?php echo e(dept_name($dept)); ?> <?php echo e($level); ?></h1>
            </div>
        </div>
        <div class="print" id="print">
            <?php
                $days_to_show = [1, 2, 3, 4, 5];
                if (!empty($week[6])) {
                    $days_to_show[] = 6;
                }
            ?>
            <div class="tt">
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th scope="col">Day</th>
                                <th scope="col">Time</th>
                                <th scope="col">Course</th>
                                <th scope="col">Venue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($days_to_show as $day_number): ?>
                                <?php $day_courses = isset($week[$day_number]) ? $week[$day_number] : []; ?>
                                <?php if (count($day_courses) === 0): ?>
                                    <tr>
                                        <th scope="row"><?php echo e(day_name($day_number)); ?></th>
                                        <td colspan="3" class="no-class">No classes</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($day_courses as $index => $course): ?>
                                        <tr>
                                            <?php if ($index === 0): ?>
                                                <th scope="row" rowspan="<?php echo count($day_courses); ?>"><?php echo e(day_name($day_number)); ?></th>
                                            <?php endif; ?>
                                            <td><?php echo e(format_range($course['start'], $course['end'])); ?></td>
                                            <td><strong><?php echo e($course['course_code']); ?></strong><br><?php echo e($course['course_title']); ?></td>
                                            <td><?php echo e($course['venue']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="week-cards" aria-label="Weekly timetable by day">
                    <?php foreach ($days_to_show as $day_number): ?>
                        <?php $day_courses = isset($week[$day_number]) ? $week[$day_number] : []; ?>
                        <section class="day-card">
                            <h2><?php echo e(day_name($day_number)); ?></h2>
                            <?php if (count($day_courses) === 0): ?>
                                <p class="no-class">No classes</p>
                            <?php else: ?>
                                <?php foreach ($day_courses as $course): ?>
                                    <div class="day-course">
                                        <span class="day-time"><?php echo e(format_range($course['start'], $course['end'])); ?></span>
                                        <span class="course-title"><?php echo e($course['course_title']); ?></span>
                                        <span><?php echo e($course['course_code']); ?> &middot; <?php echo e($course['venue']); ?></span>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </section>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
    </main>
</body>
</html>
