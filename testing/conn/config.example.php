<?php
// Example database settings for the FCAHPT Digital Timetable System.
//
// Copy this file to config.local.php in the same folder and fill in your
// own values. config.local.php is gitignored, so it never ends up in the
// repo. If you do not create it, the app uses the local defaults in
// config.php (localhost, root, no password, database time_table).
//
// You can also set these as environment variables instead:
// DB_HOST, DB_USER, DB_PASS, DB_NAME.

return [
    'host' => 'localhost',
    'user' => 'root',
    'pass' => '',
    'name' => 'time_table',
];
