<?php
// Shared settings and helpers for the FCAHPT Digital Timetable System.
//
// Every page that includes testing/conn/connection.php gets this file, so
// departments, levels, time rules and security helpers live in one place
// instead of being copied into each page. No new framework, no new
// dependency, plain PHP and MySQLi only.

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
    ]);
}

// ---------------------------------------------------------------------------
// Database settings
// ---------------------------------------------------------------------------
// Defaults keep the existing local setup working (localhost, root, no
// password, database time_table). To use different settings, set the
// environment variables DB_HOST, DB_USER, DB_PASS and DB_NAME, or create
// testing/conn/config.local.php returning an array such as
// ['pass' => 'secret']. That file is gitignored, so credentials never
// end up in the repo. No password is stored in this file.
function db_settings()
{
    static $settings = null;
    if ($settings !== null) {
        return $settings;
    }
    $settings = [
        'host' => getenv('DB_HOST') ?: 'localhost',
        'user' => getenv('DB_USER') ?: 'root',
        'pass' => getenv('DB_PASS') ?: '',
        'name' => getenv('DB_NAME') ?: 'time_table',
    ];
    $local = __DIR__ . '/config.local.php';
    if (is_file($local)) {
        $override = require $local;
        if (is_array($override)) {
            $settings = array_merge($settings, $override);
        }
    }
    return $settings;
}

function db_connect()
{
    $settings = db_settings();
    $connection = mysqli_connect(
        $settings['host'],
        $settings['user'],
        $settings['pass'],
        $settings['name']
    );
    if (!$connection) {
        // Never print database details or credentials on failure.
        http_response_code(500);
        exit('Could not connect to the timetable database. Please try again later.');
    }
    return $connection;
}

// ---------------------------------------------------------------------------
// Output escaping and CSRF protection
// ---------------------------------------------------------------------------
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_check()
{
    $sent = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : '';
    if ($sent === '' || !hash_equals(csrf_token(), $sent)) {
        http_response_code(403);
        exit('Invalid request. Please go back and try again.');
    }
}

// ---------------------------------------------------------------------------
// Admin sessions
// ---------------------------------------------------------------------------
// Call at the top of every admin page and every admin action, before any
// HTML is sent. $login_url is relative to the calling file.
function require_admin($login_url = 'adminlogin.php')
{
    if (empty($_SESSION['admin_logged_in'])) {
        header('Location: ' . $login_url);
        exit;
    }
}

// ---------------------------------------------------------------------------
// Departments, levels and days (single source of truth)
// ---------------------------------------------------------------------------
// These are the nine departments and four levels used across the whole
// app. Forms, validation and display all read from here, so a change in
// one place updates every page.
function departments()
{
    return [
        'comp' => 'Computer Science',
        'stat' => 'Statistics',
        'ahpt' => 'Animal Health and Production Technology',
        'vlt'  => 'Veterinary Laboratory Technology',
        'slt'  => 'Science Laboratory Technology',
        'fish' => 'Fisheries Technology',
        'ah'   => 'Animal Health (HND)',
        'ap'   => 'Animal Production (HND)',
        'ae'   => 'Agricultural Extension and Management (HND)',
    ];
}

function levels()
{
    return ['ND1', 'ND2', 'HND1', 'HND2'];
}

function day_names()
{
    return [
        0 => 'Sunday',
        1 => 'Monday',
        2 => 'Tuesday',
        3 => 'Wednesday',
        4 => 'Thursday',
        5 => 'Friday',
        6 => 'Saturday',
    ];
}

function day_name($day)
{
    $names = day_names();
    return isset($names[(int) $day]) ? $names[(int) $day] : 'Unknown day';
}

// Department and level combinations that have no timetable. Taken from
// the original stud_loglg.php: those programmes do not run at those
// levels, so the app must say so instead of showing a blank page.
function no_timetable_combinations()
{
    return [
        'comp' => ['HND1', 'HND2'],
        'slt'  => ['HND1', 'HND2'],
        'stat' => ['HND1', 'HND2'],
        'vlt'  => ['HND1', 'HND2'],
        'ahpt' => ['HND1', 'HND2'],
        'ah'   => ['ND1', 'ND2'],
        'ap'   => ['ND1', 'ND2'],
        'ae'   => ['ND1', 'ND2'],
    ];
}

function normalise_dept($value)
{
    return strtolower(trim((string) $value));
}

function normalise_level($value)
{
    return strtoupper(trim((string) $value));
}

function is_valid_dept($dept)
{
    $departments = departments();
    return isset($departments[normalise_dept($dept)]);
}

function is_valid_level($level)
{
    return in_array(normalise_level($level), levels(), true);
}

function has_timetable($dept, $level)
{
    $dept = normalise_dept($dept);
    $level = normalise_level($level);
    if (!is_valid_dept($dept) || !is_valid_level($level)) {
        return false;
    }
    $blocked = no_timetable_combinations();
    return !(isset($blocked[$dept]) && in_array($level, $blocked[$dept], true));
}

function dept_name($dept)
{
    $departments = departments();
    $dept = normalise_dept($dept);
    return isset($departments[$dept]) ? $departments[$dept] : $dept;
}

function dept_options($selected = '')
{
    $selected = normalise_dept($selected);
    $placeholder = ($selected === '') ? ' selected' : '';
    $html = '<option value=""' . $placeholder . ' disabled>Select your department</option>';
    foreach (departments() as $code => $name) {
        $sel = ($code === $selected) ? ' selected' : '';
        $html .= '<option value="' . e($code) . '"' . $sel . '>' . e($name) . '</option>';
    }
    return $html;
}

function level_options($selected = '')
{
    $selected = normalise_level($selected);
    $placeholder = ($selected === '') ? ' selected' : '';
    $html = '<option value=""' . $placeholder . ' disabled>Select level</option>';
    foreach (levels() as $level) {
        $sel = ($level === $selected) ? ' selected' : '';
        $html .= '<option value="' . e($level) . '"' . $sel . '>' . e($level) . '</option>';
    }
    return $html;
}

function day_options($selected = 0)
{
    $selected = (int) $selected;
    $placeholder = ($selected <= 0) ? ' selected' : '';
    $html = '<option value=""' . $placeholder . ' disabled>Select day</option>';
    foreach (day_names() as $number => $name) {
        if ($number === 0) {
            continue;
        }
        $sel = ($number === $selected) ? ' selected' : '';
        $html .= '<option value="' . $number . '"' . $sel . '>' . e($name) . '</option>';
    }
    return $html;
}

// ---------------------------------------------------------------------------
// Time helpers
// ---------------------------------------------------------------------------
// The courses table stores start and end as whole hours (8 means 08:00).
// The old code compared hours only and never checked the end time, so a
// class that ended at 11:00 still showed as "going on now" at 16:00.
// These helpers work in minutes, so 10:45 is correctly inside 10:00-13:00
// and correctly after 08:00-10:00.
define('TT_DAY_START_MINUTES', 8 * 60);
define('TT_DAY_END_MINUTES', 18 * 60);
define('TT_BREAK_START_MINUTES', 13 * 60);
define('TT_BREAK_END_MINUTES', 14 * 60);

function course_start_minutes($course)
{
    return (int) $course['start'] * 60;
}

function course_end_minutes($course)
{
    return (int) $course['end'] * 60;
}

function now_minutes()
{
    return (int) date('H') * 60 + (int) date('i');
}

function format_hour($hour)
{
    return sprintf('%02d:00', (int) $hour);
}

function format_range($start, $end)
{
    return format_hour($start) . ' - ' . format_hour($end);
}

function minutes_label($minutes)
{
    $minutes = (int) $minutes;
    if ($minutes <= 0) {
        return '0 min';
    }
    if ($minutes < 60) {
        return $minutes . ' min';
    }
    $hours = (int) floor($minutes / 60);
    $rest = $minutes % 60;
    if ($rest === 0) {
        return $hours . ' hr';
    }
    return $hours . ' hr ' . $rest . ' min';
}

// Find the class in session now and the next class after it. $courses must
// be today's courses, each with start and end as whole hours. Returns
// ['now' => course or null, 'next' => course or null,
//  'now_minutes_left' => int, 'next_starts_in' => int].
function find_now_next($courses, $now)
{
    $sorted = $courses;
    usort($sorted, function ($a, $b) {
        $by_start = (int) $a['start'] - (int) $b['start'];
        if ($by_start !== 0) {
            return $by_start;
        }
        return (int) $a['end'] - (int) $b['end'];
    });
    $current = null;
    $next = null;
    foreach ($sorted as $course) {
        $start = course_start_minutes($course);
        $end = course_end_minutes($course);
        if ($start <= $now && $now < $end) {
            $current = $course;
        } elseif ($start > $now && $next === null) {
            $next = $course;
        }
    }
    return [
        'now' => $current,
        'next' => $next,
        'now_minutes_left' => $current !== null
            ? course_end_minutes($current) - $now
            : 0,
        'next_starts_in' => $next !== null
            ? course_start_minutes($next) - $now
            : 0,
    ];
}

// ---------------------------------------------------------------------------
// Remembering the student's last department and level
// ---------------------------------------------------------------------------
function remember_choice($dept, $level)
{
    $dept = normalise_dept($dept);
    $level = normalise_level($level);
    $_SESSION['tt_dept'] = $dept;
    $_SESSION['tt_level'] = $level;
    setcookie('tt_choice', $dept . '|' . $level, time() + 30 * 86400, '/');
}

function remembered_choice()
{
    if (!empty($_SESSION['tt_dept']) && !empty($_SESSION['tt_level'])) {
        $dept = normalise_dept($_SESSION['tt_dept']);
        $level = normalise_level($_SESSION['tt_level']);
        if (is_valid_dept($dept) && is_valid_level($level)) {
            return [$dept, $level];
        }
    }
    if (!empty($_COOKIE['tt_choice'])) {
        $parts = explode('|', (string) $_COOKIE['tt_choice'], 2);
        if (count($parts) === 2) {
            $dept = normalise_dept($parts[0]);
            $level = normalise_level($parts[1]);
            if (is_valid_dept($dept) && is_valid_level($level)) {
                return [$dept, $level];
            }
        }
    }
    return [null, null];
}

// ---------------------------------------------------------------------------
// Timetable queries (all prepared statements)
// ---------------------------------------------------------------------------
// Levels are stored lowercase in the database (nd1) while the forms send
// uppercase (ND1), so queries always bind the lowercase form.
function today_courses($connection, $dept, $level, $day)
{
    $stmt = mysqli_prepare(
        $connection,
        'SELECT id, course_code, course_title, dept, level, day, venue, start, end'
        . ' FROM courses WHERE day = ? AND dept = ? AND level = ?'
        . ' ORDER BY start ASC, end ASC'
    );
    $dept = normalise_dept($dept);
    $level = strtolower(normalise_level($level));
    $day = (int) $day;
    mysqli_stmt_bind_param($stmt, 'iss', $day, $dept, $level);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $courses = $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
    mysqli_stmt_close($stmt);
    return $courses;
}

function week_courses($connection, $dept, $level)
{
    $stmt = mysqli_prepare(
        $connection,
        'SELECT id, course_code, course_title, dept, level, day, venue, start, end'
        . ' FROM courses WHERE dept = ? AND level = ?'
        . ' ORDER BY day ASC, start ASC, end ASC'
    );
    $dept = normalise_dept($dept);
    $level = strtolower(normalise_level($level));
    mysqli_stmt_bind_param($stmt, 'ss', $dept, $level);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $courses = $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
    mysqli_stmt_close($stmt);
    return $courses;
}

function latest_notice($connection, $dept, $level)
{
    $stmt = mysqli_prepare(
        $connection,
        'SELECT heading, msg_content FROM notification'
        . ' WHERE dept = ? AND level = ? ORDER BY nid DESC LIMIT 1'
    );
    $dept = normalise_dept($dept);
    $level = normalise_level($level);
    mysqli_stmt_bind_param($stmt, 'ss', $dept, $level);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $notice = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);
    return $notice;
}
