<?php
// Database connection. Settings live in config.php, which reads the
// environment and an optional gitignored config.local.php. The local
// defaults (localhost, root, no password, time_table) are unchanged,
// so an existing local setup keeps working with no extra step.
require_once __DIR__ . '/config.php';

$connection = db_connect();
