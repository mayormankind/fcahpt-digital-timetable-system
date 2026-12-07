<?php
// Notice for the student view. Included by individual.php after $dept and
// $level have been validated there. Sets $msg, the notice box HTML, with
// all output escaped. Shows the newest notice for this department and
// level. The old version read raw $_POST values, queried without a
// prepared statement and printed the heading and message unescaped.
if (!isset($dept) || !isset($level)) {
    $dept = isset($_POST['dept']) ? normalise_dept($_POST['dept']) : '';
    $level = isset($_POST['level']) ? normalise_level($_POST['level']) : '';
}

include 'connection.php';

$msg = '<h3>No notification from the admin</h3>';
if (is_valid_dept($dept) && is_valid_level($level)) {
    $notice = latest_notice($connection, $dept, $level);
    if ($notice !== null) {
        $msg = "<div class='msg'><h4>Notifications</h4><span class='close'>&times;</span>"
            . '<h2>' . e($notice['heading']) . '</h2>'
            . '<p>' . e($notice['msg_content']) . '</p>'
            . '</div>';
    }
}
