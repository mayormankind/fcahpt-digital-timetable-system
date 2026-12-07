<?php
// Send a notice to one department and level. Admin only.
require_once 'conn/config.php';
require_once 'conn/connection.php';

require_admin('adminlogin.php');

// Handle a sent notification first, before any HTML. notiflg.php
// redirects on success or on invalid input.
require_once 'conn/notiflg.php';

$sent = isset($_GET['notificationsent']) ? (string) $_GET['notificationsent'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Notification</title>
   <link rel="stylesheet" href="css/notif.css">
   <link rel="stylesheet" href="css/admin.css">
   <link rel="stylesheet" href="css/timetable.css">
</head>
<body>
    <div class="house">
    <div class="main">
        <div class="notif">
            <h3>Notification Box</h3>
        </div>
        <?php if ($sent === 'success'): ?>
            <p class="admin-notice">Notification sent.</p>
        <?php elseif ($sent === 'invalid'): ?>
            <p class="err">That notification could not be sent. Fill in every field.</p>
        <?php endif; ?>
        <div class="content">
            <form action="notification.php" method="POST">
                <?php echo csrf_field(); ?>
                <label for="head">Heading</label><br>
                <input type="text" name="head" id="head" required><br>
                <label for="dept">Department</label><br>
                <select name="dept" id="dept" required>
                    <?php echo dept_options(); ?>
                </select> <br>
                <label for="level">Level</label><br>
                <select name="level" id="level" required>
                    <?php echo level_options(); ?>
                </select> <br>
                <label for="txt">Notification body</label><br>
                <textarea name="txt" id="txt" cols="30" rows="10" placeholder="notification's content" required></textarea><br>
                <input type="reset" class="but" value="Reset">
                <input type="submit" class="but" value="Send" name="send">
            </form>
            <p><a href="admin.php">Back to admin</a></p>
        </div>
    </div>
</div>
</body>
</html>
