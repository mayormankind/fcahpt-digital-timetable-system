<?php
// Set the admin password from the command line only.
//
// Usage, from the repo root:
//   php testing/conn/set-admin-password.php Admin1 <new-password>
//
// The password is hashed with password_hash() and stored in the login
// table. It is never printed and never written to any file. Pick a new
// password: the one that used to ship in testing/time_table.sql was
// public in the repo history, so treat it as compromised and do not
// reuse it.
//
// This script refuses to run through a browser. Run it from the command
// line, then delete it or keep it for the next password change. There is
// no usable admin password until this has been run once after importing
// the SQL dump.
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('This script can only be run from the command line.');
}

require_once __DIR__ . '/config.php';

if ($argc !== 3) {
    fwrite(STDERR, "Usage: php set-admin-password.php <username> <new-password>
");
    exit(1);
}

$username = trim((string) $argv[1]);
$password = (string) $argv[2];
if ($username === '' || $password === '') {
    fwrite(STDERR, "Username and password must not be empty.
");
    exit(1);
}
if (strlen($password) < 8) {
    fwrite(STDERR, "Password must be at least 8 characters.
");
    exit(1);
}

$connection = db_connect();
$hash = password_hash($password, PASSWORD_DEFAULT);
unset($password);

$stmt = mysqli_prepare($connection, 'UPDATE login SET password = ? WHERE username = ?');
mysqli_stmt_bind_param($stmt, 'ss', $hash, $username);
mysqli_stmt_execute($stmt);
$affected = mysqli_stmt_affected_rows($stmt);
mysqli_stmt_close($stmt);

if ($affected === 0) {
    fwrite(STDERR, "No admin user called '" . $username . "' was found. Check the username and try again.
");
    exit(1);
}

echo "Admin password updated for " . $username . ".\n";
