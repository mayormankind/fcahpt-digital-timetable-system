<?php
// Today's timetable for one department and level: what is on now, what
// is next, and the rest of today.
//
// How the choice reaches this page:
// - a POST from index.php (a new choice, saved for next time),
// - a GET link such as individual.php?dept=comp&level=ND1 (a bookmark or
//   the "last timetable" shortcut on index.php),
// - or the saved choice from the last visit, kept in the session and in
//   a 30 day cookie, so the student does not pick it every time.
//
// Time rules: the courses table stores start and end as whole hours
// (8 means 08:00). "Now" is worked out in minutes, so 10:45 is inside
// 10:00-13:00 and after 08:00-10:00. The old code compared hours only
// and never checked the end time, so a class that ended at 11:00 still
// showed as "going on now" at 16:00.
require_once 'conn/config.php';
require_once 'conn/connection.php';

$dept = null;
$level = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['get_timetable'])) {
    $dept = normalise_dept(isset($_POST['dept']) ? $_POST['dept'] : '');
    $level = normalise_level(isset($_POST['level']) ? $_POST['level'] : '');
    if ($dept === '' || $level === '' || !is_valid_dept($dept) || !is_valid_level($level)) {
        header('Location: index.php?get_timetable=emptyfield');
        exit;
    }
    if (!has_timetable($dept, $level)) {
        $error = 'no_timetable';
    } else {
        remember_choice($dept, $level);
    }
} elseif (isset($_GET['dept']) || isset($_GET['level'])) {
    $dept = normalise_dept(isset($_GET['dept']) ? $_GET['dept'] : '');
    $level = normalise_level(isset($_GET['level']) ? $_GET['level'] : '');
    if ($dept === '' || $level === '' || !is_valid_dept($dept) || !is_valid_level($level)) {
        header('Location: index.php?get_timetable=emptyfield');
        exit;
    }
    if (!has_timetable($dept, $level)) {
        $error = 'no_timetable';
    } else {
        remember_choice($dept, $level);
    }
} else {
    list($dept, $level) = remembered_choice();
    if ($dept === null || $level === null) {
        header('Location: index.php');
        exit;
    }
    if (!has_timetable($dept, $level)) {
        $error = 'no_timetable';
    }
}

$day = (int) date('w');
$now = now_minutes();
$courses = [];
$found = ['now' => null, 'next' => null, 'now_minutes_left' => 0, 'next_starts_in' => 0];
if ($error === null) {
    $courses = today_courses($connection, $dept, $level, $day);
    $found = find_now_next($courses, $now);
}

// Work out which empty state applies, if any.
$status = null;
$status_detail = '';
if ($error === 'no_timetable') {
    $status = 'no_timetable';
    $status_detail = 'There is no timetable for ' . dept_name($dept) . ' ' . e($level)
        . '. That programme does not run at that level.';
} elseif ($day === 0) {
    $status = 'sunday';
    $status_detail = 'The college is closed on Sundays. There are no classes today.';
} elseif ($now >= TT_BREAK_START_MINUTES && $now < TT_BREAK_END_MINUTES) {
    $status = 'break';
    $status_detail = 'College break. Staff and students are on break until 14:00.';
} elseif ($now < TT_DAY_START_MINUTES) {
    $status = 'not_started';
    $status_detail = 'The college day has not started yet. The first class starts at '
        . format_hour(TT_DAY_START_MINUTES / 60) . '.';
} elseif ($now >= TT_DAY_END_MINUTES) {
    $status = 'finished';
    $status_detail = 'Classes have finished for today.';
} elseif (count($courses) === 0) {
    $status = 'no_classes';
    $status_detail = 'No classes are scheduled for ' . dept_name($dept) . ' ' . e($level)
        . ' today (' . day_name($day) . ').';
} elseif ($found['now'] === null && $found['next'] === null) {
    $status = 'no_more';
    $status_detail = 'No more classes today.';
}
?>
<?php
    // Latest admin notice for this department and level, if any.
    $msg = '';
    if ($error === null) {
        include './conn/studnotif.php';
    }
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/individual.css">
    <link rel="stylesheet" href="css/timetable.css">
    <title>FCAH&PT | TT</title>
</head>

<body>
    <header>
        <div class="container">
            <h2 id="logo"><span>f</span>cah&pt <span>t</span>tms</h2>
            <div class="header-choice">
                <?php if ($dept !== null && $level !== null): ?>
                    <span class="choice-label"><?php echo e(dept_name($dept)); ?> <?php echo e($level); ?></span>
                    <form action="preview.php" method="POST" class="inline-form">
                        <input type="hidden" name="dept" value="<?php echo e($dept); ?>">
                        <input type="hidden" name="level" value="<?php echo e($level); ?>">
                        <button name="get_timetable" type="submit">Get Timetable</button>
                    </form>
                    <a class="change-link" href="index.php">Change</a>
                <?php endif; ?>
            </div>
        </div>
    </header>
    <main class="tt-wrap">
        <?php if ($msg !== ''): ?>
            <div class="notif"><?php echo $msg; ?></div>
        <?php endif; ?>

        <p class="tt-today"><?php echo e(day_name($day)); ?> &middot; <?php echo e(date('j F Y')); ?></p>

        <?php if ($status === 'no_timetable' || $status === 'sunday'): ?>
            <section class="empty-state" aria-live="polite">
                <h1><?php echo $status === 'no_timetable' ? 'No timetable for this combination' : 'No classes today'; ?></h1>
                <p><?php echo $status_detail; ?></p>
                <p><a href="index.php">Choose another department and level</a></p>
            </section>
        <?php else: ?>
            <section class="hero-bg">
                <h1>Going on now</h1>
                <?php if ($status === 'break'): ?>
                    <div class="course-info empty-state">
                        <h2>College break</h2>
                        <p><?php echo $status_detail; ?></p>
                    </div>
                <?php elseif ($status !== null): ?>
                    <div class="course-info empty-state">
                        <h2><?php
                            if ($status === 'not_started') { echo 'Not started yet'; }
                            elseif ($status === 'finished') { echo 'Finished for today'; }
                            elseif ($status === 'no_classes') { echo 'No classes today'; }
                            else { echo 'No more classes'; }
                        ?></h2>
                        <p><?php echo $status_detail; ?></p>
                    </div>
                <?php elseif ($found['now'] !== null): ?>
                    <div class="course-info is-now">
                        <span class="course-title"><?php echo e($found['now']['course_title']); ?></span>
                        <span>Course Code: <?php echo e($found['now']['course_code']); ?></span>
                        <span>Venue: <?php echo e($found['now']['venue']); ?></span>
                        <span><?php echo e(format_range($found['now']['start'], $found['now']['end'])); ?></span>
                        <span class="time-left">Ends in <?php echo e(minutes_label($found['now_minutes_left'])); ?></span>
                        <span class="live-time">Time: </span>
                    </div>
                <?php endif; ?>
            </section>

            <?php if ($found['next'] !== null): ?>
                <section class="next-card">
                    <h2>Next</h2>
                    <span class="course-title"><?php echo e($found['next']['course_title']); ?></span>
                    <span>Course Code: <?php echo e($found['next']['course_code']); ?></span>
                    <span>Venue: <?php echo e($found['next']['venue']); ?></span>
                    <span>Starts at <?php echo e(format_hour($found['next']['start'])); ?>, in <?php echo e(minutes_label($found['next_starts_in'])); ?></span>
                </section>
            <?php elseif ($status === null && $found['now'] !== null): ?>
                <section class="next-card">
                    <h2>Next</h2>
                    <p>This is the last class today.</p>
                </section>
            <?php endif; ?>

            <?php if (count($courses) > 0): ?>
                <section class="upcoming-courses">
                    <div class="contain">
                        <h2>Today&rsquo;s courses</h2>
                        <div class="upcoming-course">
                            <?php foreach ($courses as $course): ?>
                                <div class="course<?php echo ($found['now'] !== null && (int) $course['id'] === (int) $found['now']['id']) ? ' is-now' : ''; ?>">
                                    <span class="course-title"><?php echo e($course['course_title']); ?></span>
                                    <span><?php echo e($course['course_code']); ?></span>
                                    <span><?php echo e($course['venue']); ?></span>
                                    <span><?php echo e(format_range($course['start'], $course['end'])); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </section>
            <?php endif; ?>
        <?php endif; ?>
    </main>
    <footer>
        <p>&copy; <span>FCAHPT 2020</span></p>
    </footer>
</body>
<script>
    let live_time = document.querySelector('.live-time');

    function liveTime() {
        if (!live_time) {
            return;
        }
        let date = new Date(),
            hour = date.getHours(),
            minute = date.getMinutes(),
            secs = date.getSeconds(),
            amPm = (hour >= 12) ? 'PM' : 'AM';

        function addZeros(n) {
            return n < 10 ? `0${n}` : n;
        }

        live_time.textContent = `Time: ${addZeros(hour)} : ${addZeros(minute)} : ${addZeros(secs)} ${amPm}`;
    }

    setInterval(liveTime, 1000);
    liveTime();
</script>
<script>
    var close = document.querySelector(".close");
    var msgbox = document.querySelector(".msg");
    if (close && msgbox) {
        close.onclick = function() {
            msgbox.style.display = "none";
        }
    }
</script>
</html>
