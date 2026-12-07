<?php
// Student timetable check. Validates the department and level a student
// picked and sends them on. Kept for backwards compatibility: index.php
// used to include this file, and individual.php now does the same checks
// itself, so this file just reuses the shared rules in config.php instead
// of keeping its own long list of combinations.
include 'connection.php';

if (isset($_POST['get_timetable'])) {
    $dept = isset($_POST['dept']) ? normalise_dept($_POST['dept']) : '';
    $level = isset($_POST['level']) ? normalise_level($_POST['level']) : '';

    if ($dept === '' || $level === '' || !is_valid_dept($dept) || !is_valid_level($level)) {
        header('Location: index.php?get_timetable=emptyfield');
        exit;
    }
    if (!has_timetable($dept, $level)) {
        header('Location: index.php?get_timetable=no_ttms');
        exit;
    }

    // Save the choice first, so individual.php can read it back even
    // though this redirect is a GET with no form data.
    remember_choice($dept, $level);
    header('Location: individual.php?get_timetable=success');
    exit;
}
