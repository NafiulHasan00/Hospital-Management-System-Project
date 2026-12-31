<?php
// Connects to MySQL. Every page uses $db or the run() function below.

date_default_timezone_set('Asia/Dhaka');

try {
    $db = new PDO('mysql:host=127.0.0.1;port=3307;charset=utf8mb4', 'root', '');
} catch (PDOException $problem) {
    exit('MySQL is not running. Start it in XAMPP, then reload this page.');
}
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$db->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

// Dhaka time, and refuse wrong values instead of quietly changing them
$db->exec("SET time_zone = '+06:00', sql_mode = 'STRICT_ALL_TABLES'");

// First visit: there is no database yet, so run the two .sql files
if (!$db->query("SHOW DATABASES LIKE 'hospital_pms'")->fetch()) {
    foreach (['1_schema.sql', '2_sample_data.sql'] as $file) {
        $sql = file_get_contents(__DIR__ . '/database/' . $file);
        $sql = preg_replace('/--.*/', '', $sql);           // remove comments
        foreach (explode(';', $sql) as $statement) {
            if (trim($statement) !== '') {
                $db->exec($statement);
            }
        }
    }
}
$db->exec('USE hospital_pms');

// A database made before complaints had a reference: add the two columns once
if (!$db->query("SHOW COLUMNS FROM complaint LIKE 'reference_no'")->fetch()) {
    $db->exec("ALTER TABLE complaint
                 ADD about ENUM('appointment','visit','others') NOT NULL DEFAULT 'others' AFTER kind,
                 ADD reference_no VARCHAR(20) AFTER about");
}

// Runs one SQL statement. The ? marks are filled from $values, so
// text typed by a user can never become part of the SQL itself.
function run($sql, $values = [])
{
    global $db;
    $statement = $db->prepare($sql);
    $statement->execute($values);
    return $statement;
}

// The AUTO_INCREMENT id that our last INSERT got
function new_id()
{
    return run('SELECT LAST_INSERT_ID()')->fetchColumn();
}

// A CHECK, UNIQUE or FOREIGN KEY in the database said no. Show why.
// An unfinished transaction is undone by MySQL on its own.
set_exception_handler(function ($problem) {
    echo '<link rel="stylesheet" href="style.css"><main>'
       . '<div class="note bad">The database refused this: ' . htmlspecialchars($problem->getMessage()) . '</div>'
       . '<a class="button" href="javascript:history.back()">Go back</a></main>';
});
