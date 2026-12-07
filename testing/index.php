<?php
// Student home page: pick a department and level, see today's timetable.
// The form posts to individual.php. The last choice is remembered for
// 30 days (session and cookie), so a returning student sees it
// pre-selected and can jump straight to today's timetable.
require_once 'conn/config.php';

list($saved_dept, $saved_level) = remembered_choice();

$error = isset($_GET['get_timetable']) ? (string) $_GET['get_timetable'] : '';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>FCAH&PT Timetable</title>
    <link rel="stylesheet" href="css/loginf.css">
    <link rel="stylesheet" href="css/timetable.css">
    <link href="css/font-awesome.min.css" rel="stylesheet" />
</head>

<body>
    <div class="header">
        <h2 id="logo"><span>f</span>cah&pt <span>t</span>tms</h2>
        <h3 id="admin"><a href="adminlogin.php">Admin</a></h3>
    </div>
    <div align="center" class="content">
        <div class="date">
            <h1><span id="date">
                    <script src="javascript/time&day.js"></script>
                </span></h1>
        </div>
        <div class="time">
            <h2><span id="time">
                    <script src="javascript/time&day.js"></script>
                </span></h2>
        </div>

        <div class="select-section">
            <?php if ($error === 'emptyfield'): ?>
                <p class="err">Please choose a department and a level.</p>
            <?php elseif ($error === 'no_ttms'): ?>
                <p class="err">There is no timetable for that department and level. Please choose another combination.</p>
            <?php endif; ?>

            <?php if ($saved_dept !== null && $saved_level !== null): ?>
                <p class="last-choice">
                    Your last timetable: <?php echo e(dept_name($saved_dept)); ?> <?php echo e($saved_level); ?>
                    <a class="button-link" href="individual.php?dept=<?php echo e($saved_dept); ?>&amp;level=<?php echo e($saved_level); ?>">View today</a>
                </p>
            <?php endif; ?>

            <form action="individual.php" method="POST">
                <div class="form">
                    <label for="select">Department</label>
                    <select name="dept" id="select" required>
                        <?php echo dept_options($saved_dept); ?>
                    </select>
                </div>
                <div class="form">
                    <label for="select2">Level</label>
                    <select name="level" id="select2" required>
                        <?php echo level_options($saved_level); ?>
                    </select>
                </div>
                <div align="center" class="form">
                    <button name="get_timetable" type="submit"><b>SHOW TIMETABLE</b></button>
                </div>
            </form>
        </div>
    </div>
    <div class="footer">
        <p>powered by &copy; <span id="maker">FCAH&PT</span></p>
    </div>

</body>

</html>
