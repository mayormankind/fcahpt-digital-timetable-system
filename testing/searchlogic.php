<?php
// Admin course search. Included by search.php inside the results table.
// The search term is bound as a parameter, with % and _ escaped so they
// cannot act as wildcards, and every value printed is escaped. The old
// version built the query from the raw search term.
include 'conn/connection.php';

if (isset($_POST['submit'])) {
    $search = isset($_POST['search']) ? (string) $_POST['search'] : '';
    $like = '%' . addcslashes($search, '%_\\') . '%';
    $stmt = mysqli_prepare(
        $connection,
        'SELECT course_code, course_title, dept, level, day, venue, start, end FROM courses'
        . ' WHERE course_code LIKE ? OR course_title LIKE ? OR dept LIKE ?'
        . ' OR level LIKE ? OR day LIKE ? OR venue LIKE ? OR start LIKE ? OR end LIKE ?'
    );
    mysqli_stmt_bind_param(
        $stmt,
        'ssssssss',
        $like, $like, $like, $like, $like, $like, $like, $like
    );
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $rows = $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
    mysqli_stmt_close($stmt);

    if (count($rows) > 0) {
        echo '<h2>There are ' . count($rows) . ' results for your search</h2>';
        foreach ($rows as $row) {
            echo '<tr>'
                . '<td>' . e($row['course_code']) . '</td>'
                . '<td>' . e($row['course_title']) . '</td>'
                . '<td>' . e(dept_name($row['dept'])) . '</td>'
                . '<td>' . e(strtoupper((string) $row['level'])) . '</td>'
                . '<td>' . e(day_name($row['day'])) . '</td>'
                . '<td>' . e($row['venue']) . '</td>'
                . '<td>' . e(format_hour($row['start'])) . '</td>'
                . '<td>' . e(format_hour($row['end'])) . '</td>'
                . "</tr>\n";
        }
    } else {
        echo '<h2>There are no results for your search</h2>';
    }
}
