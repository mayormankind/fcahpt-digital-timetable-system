<?php
// Admin course search results. Admin only. The search itself runs in
// searchlogic.php, which uses a prepared statement.
require_once 'conn/config.php';
require_once 'conn/connection.php';

require_admin('adminlogin.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Search results</title>
    <link rel="stylesheet" href="css/ad.css">
    <link rel="stylesheet" href="css/search.css">
    <link href="css/font-awesome.min.css" rel="stylesheet"/>
</head>
<body>
    <div class="body">
        <div class="header">
                <h2 id="logo"><span>f</span>cah&pt <span>t</span>tms</h2>
            <span id="span">
                <a class= "addtimetable" href="admin.php">HOME PAGE</a>
                <a href="admin.php">BACK</a>
                <a href="conn/logout.php">LOGOUT</a>
            </span>
        </div>
        <div class="caption">
                <h2> Courses on the Timetable </h2>
            <div class="info">
                <div class="table-wrap">
                <table id="subjects">
                <tr>
                    <th>Course Code</th>
                    <th>Course Title</th>
                    <th id="dept">Department</th>
                    <th>Level</th>
                    <th id="day">Day</th>
                    <th>Venue</th>
                    <th>Starting Time</th>
                    <th>Ending Time</th>
                </tr>
                <?php
                    include_once 'searchlogic.php';
                ?>
                </table>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
