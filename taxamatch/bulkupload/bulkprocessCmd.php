#!/usr/bin/php -q
<?php
require_once __DIR__ . '/inc/jsonRPCClient.php';
require_once __DIR__ . '/inc/variables.php';

/**
 * included via inc/variables.php
 *
 * @var array $options db host, user, password and name and serviceTaxamatch
 */

ini_set("max_execution_time", "7200");

$useNearMatch = false;  // switched off for now

//ob_start();
$dbLink = new mysqli($options['dbhost'], $options['dbuser'], $options['dbpass'], $options['dbname']) or die ("Access denied!");
$dbLink->set_charset('utf8');
$error = '';

$result = $dbLink->query("SELECT jobID 
                          FROM tbljobs 
                          WHERE start IS NOT NULL 
                            AND finish IS NULL");
if ($result->num_rows > 0) {    // one bulkprocess ist still running
    die("h1");
}

$result = $dbLink->query("SELECT scheduleID, jobID 
                          FROM tblschedule 
                          ORDER BY timestamp 
                          LIMIT 1");
if ($result->num_rows == 0) {   // nothing is scheduled, so nothing to do
    die("h2");
}

$row = $result->fetch_array();
$scheduleID = $row['scheduleID'];
$jobID      = $row['jobID'];

$service = new jsonRPCClient($options['serviceTaxamatch']);

$dbLink->query("UPDATE tbljobs SET 
                 start  = NOW(), 
                 finish = NULL 
                WHERE jobID = $jobID");

$row = $dbLink->query("SELECT db 
                       FROM tbljobs 
                       WHERE jobID = $jobID")
              ->fetch_assoc();

if (str_starts_with($row['db'], 's_')) {
    $database     = substr($row['db'],2);
    $withSynonyms = true;
} else {
    $database     = $row['db'];
    $withSynonyms = false;
}

$rows = $dbLink->query("SELECT queryID, query 
                        FROM tblqueries 
                        WHERE jobID = $jobID 
                          AND result IS NULL 
                        ORDER BY lineNr")
               ->fetch_all(MYSQLI_ASSOC);
foreach ($rows as $row) {
    try {
        $matches = $matchesNearMatch =array();

        $databases = $service->getDatabases();

        if (isset($databases[$database])) {
            $matches = $service->getMatchesService(
                    $database,
                    $row['query'],
                    [
                            'showSyn' => $withSynonyms,
                            'NearMatch' => false
                    ]
            );

            if ($useNearMatch) {
                $matchesNearMatch = $service->getMatchesService(
                        $database,
                        $row['query'],
                        [
                                'showSyn' => false,
                                'NearMatch' => true
                        ]
                );
            }
        }

        if (!empty($matches)) {
            $dbLink->query("UPDATE tblqueries SET 
                     result = '" . $dbLink->real_escape_string(serialize($matches)) . "' 
                    WHERE queryID = {$row['queryID']}");
        }
    } catch (Exception $e) {
        $error =  "Error " . nl2br($e);
        break;
    }
}

$error .= "\n" . ob_get_clean();

$dbLink->query("UPDATE tbljobs SET 
                 finish = NOW(), 
                 errors = '" . $dbLink->real_escape_string(trim($error)) . "' 
                WHERE jobID = $jobID");
$dbLink->query("DELETE FROM tblschedule WHERE scheduleID = $scheduleID");

exec("./bulkprocessCmd.php > /dev/null 2>&1 &");   // to start the next query (if any)
