<?php
session_start();
require 'inc/connect.php';
require __DIR__ . '/vendor/autoload.php';

use Jacq\Services\Display;
use Jacq\Services\Permission;

$taxonId = isset($_GET['sel']) ? intval($_GET['sel']) : 0;
if ($taxonId <= 0) {
    http_response_code(400);
    exit('A valid taxon ID is required.');
}

function speciesLogEscape($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function speciesLogUser(array $row, $showNames)
{
    $id = $row['userID'] ?? '';
    if (!$showNames && (string)$id !== (string)($_SESSION['uid'] ?? '')) {
        return (string)$id;
    }
    $name = trim(($row['firstname'] ?? '') . ' ' . ($row['surname'] ?? ''));
    return $name !== '' ? $name : (string)$id;
}

function speciesLogValue($field, $value)
{
    if ($value === null) {
        return '<span title="NULL">&mdash;</span>';
    }
    $references = array(
        'tax_rankID' => array('tbl_tax_rank', 'tax_rankID', 'rank', null, false),
        'statusID' => array('tbl_tax_status', 'statusID', 'status', null, false),
        'genID' => array('tbl_tax_genera', 'genID', 'genus', 'editGenera.php', false),
        'speciesID' => array('tbl_tax_epithets', 'epithetID', 'epithet', 'editEpithet.php', false),
        'subspeciesID' => array('tbl_tax_epithets', 'epithetID', 'epithet', 'editEpithet.php', false),
        'varietyID' => array('tbl_tax_epithets', 'epithetID', 'epithet', 'editEpithet.php', false),
        'subvarietyID' => array('tbl_tax_epithets', 'epithetID', 'epithet', 'editEpithet.php', false),
        'formaID' => array('tbl_tax_epithets', 'epithetID', 'epithet', 'editEpithet.php', false),
        'subformaID' => array('tbl_tax_epithets', 'epithetID', 'epithet', 'editEpithet.php', false),
        'authorID' => array('tbl_tax_authors', 'authorID', 'author', 'editAuthor.php', false),
        'subspecies_authorID' => array('tbl_tax_authors', 'authorID', 'author', 'editAuthor.php', false),
        'variety_authorID' => array('tbl_tax_authors', 'authorID', 'author', 'editAuthor.php', false),
        'subvariety_authorID' => array('tbl_tax_authors', 'authorID', 'author', 'editAuthor.php', false),
        'forma_authorID' => array('tbl_tax_authors', 'authorID', 'author', 'editAuthor.php', false),
        'subforma_authorID' => array('tbl_tax_authors', 'authorID', 'author', 'editAuthor.php', false),
        'basID' => array(null, null, null, 'editSpecies.php', true),
        'synID' => array(null, null, null, 'editSpecies.php', true),
    );
    if (!isset($references[$field]) || !ctype_digit((string)$value) || intval($value) <= 0) {
        return speciesLogEscape($value);
    }

    static $labels = array();
    $reference = $references[$field];
    $id = intval($value);
    $key = ($reference[0] ?? 'taxon') . ':' . $id;
    if (!array_key_exists($key, $labels)) {
        if ($reference[0] === null) {
            $labels[$key] = trim(Display::taxon($id));
        } else {
            $result = dbi_query('SELECT `' . $reference[2] . '` AS label FROM `' . $reference[0]
                . '` WHERE `' . $reference[1] . '` = ' . $id);
            $row = $result ? mysqli_fetch_assoc($result) : null;
            $labels[$key] = $row ? (string)$row['label'] : '';
        }
    }

    $rendered = speciesLogEscape($value);
    if ($reference[3] !== null) {
        $selection = $reference[4] ? '<' . $id . '>' : (string)$id;
        $url = $reference[3] . '?sel=' . rawurlencode($selection);
        $rendered = '<a href="' . speciesLogEscape($url) . '" target="_blank" rel="noopener noreferrer">' . $rendered . '</a>';
    }
    return $rendered . ' <span>(' . speciesLogEscape($labels[$key] !== '' ? $labels[$key] : 'current name unavailable') . ')</span>';
}

$columns = dbi_query('SHOW COLUMNS FROM herbarinput_log.log_tax_species');
$fields = array();
if ($columns) {
    while ($column = mysqli_fetch_assoc($columns)) {
        if (!in_array($column['Field'], array('log_tax_speciesID', 'taxonID', 'userID', 'updated', 'timestamp'), true)) {
            $fields[] = $column['Field'];
        }
    }
}
$events = dbi_query("SELECT ls.*, hu.firstname, hu.surname
                     FROM herbarinput_log.log_tax_species ls
                     LEFT JOIN herbarinput_log.tbl_herbardb_users hu ON ls.userID = hu.userID
                     WHERE ls.taxonID = " . $taxonId . '
                     ORDER BY ls.timestamp, ls.log_tax_speciesID');
$currentResult = dbi_query('SELECT * FROM tbl_tax_species WHERE taxonID = ' . $taxonId);
$current = $currentResult ? mysqli_fetch_assoc($currentResult) : null;
$showNames = Permission::has('specimensHistory');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Taxon history</title>
  <link rel="stylesheet" href="css/screen.css">
  <style>
    td.changed-field { background-color: #fff3a6; font-weight: bold; }
    .history-table { overflow-x: auto; }
  </style>
</head>
<body>
<h2>Taxon history for ID <?php echo $taxonId; ?></h2>
<p>Each log entry shows the stored state after the recorded action. Highlighting compares the stored IDs and values with the previous displayed state. Names beside IDs are current and may have changed since the event.</p>
<p>The current state has no independently recorded user or timestamp. Fields absent from the log, including external, are not shown.</p>
<?php if (!$columns || !$events || !$currentResult): ?>
<p>Unable to load the taxon history. Please check the server log.</p>
<?php else: ?>
<?php if (mysqli_num_rows($events) === 0): ?><p>No history entries found.</p><?php endif; ?>
<?php if (!$current): ?><p>The taxon is no longer present in the current data.</p><?php endif; ?>
<div class="history-table">
<table class="out" cellspacing="0">
<tr class="out"><th class="out">User</th><th class="out">Timestamp</th><th class="out">State</th>
<?php foreach ($fields as $field): ?><th class="out"><?php echo speciesLogEscape($field); ?></th><?php endforeach; ?>
</tr>
<?php
$previous = null;
while ($row = mysqli_fetch_assoc($events)) {
    $updated = (string)$row['updated'];
    $state = $updated === '0' ? 'Created' : ($updated === '1' ? 'Updated' : 'Logged');
    echo '<tr class="out"><td class="out">' . speciesLogEscape(speciesLogUser($row, $showNames)) . '</td>'
       . '<td class="out">' . speciesLogEscape($row['timestamp']) . '</td><td class="out">' . $state . '</td>';
    foreach ($fields as $field) {
        $value = $row[$field] ?? null;
        $before = $previous[$field] ?? null;
        $changed = $previous !== null && $value !== $before;
        echo '<td class="out' . ($changed ? ' changed-field' : '') . '">' . speciesLogValue($field, $value) . '</td>';
    }
    echo '</tr>';
    $previous = $row;
}
if ($current) {
    echo '<tr class="out"><td class="out"></td><td class="out"></td><td class="out">Current state</td>';
    foreach ($fields as $field) {
        $value = $current[$field] ?? null;
        $before = $previous[$field] ?? null;
        $changed = $previous !== null && $value !== $before;
        echo '<td class="out' . ($changed ? ' changed-field' : '') . '">' . speciesLogValue($field, $value) . '</td>';
    }
    echo '</tr>';
}
?>
</table>
</div>
<?php endif; ?>
</body>
</html>
