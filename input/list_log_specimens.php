<?php
session_start();
require("inc/connect.php");
require __DIR__ . '/vendor/autoload.php';

use Jacq\Services\Display;
use Jacq\Services\Permission;

if (empty($_GET['sel'])) die();

$specimenId = intval($_GET['sel']);

function renderLogCell($value)
{
    return htmlspecialchars((string)$value);
}

/** Display the stored ID together with the current name of the referenced record. */
function renderLogReference($field, $value)
{
    $references = array(
        'taxonID' => array('link' => 'editSpecies.php', 'brackets' => true),
        'SammlerID' => array('table' => 'tbl_collector', 'id' => 'SammlerID', 'name' => 'Sammler', 'link' => 'editCollector.php', 'brackets' => true),
        'Sammler_2ID' => array('table' => 'tbl_collector_2', 'id' => 'Sammler_2ID', 'name' => 'Sammler_2', 'link' => 'editCollector2.php', 'brackets' => true),
        'seriesID' => array('table' => 'tbl_specimens_series', 'id' => 'seriesID', 'name' => 'series', 'link' => 'editSeries.php', 'brackets' => false),
        'NationID' => array('table' => 'tbl_geo_nation', 'id' => 'nationID', 'name' => 'nation_engl'),
        'provinceID' => array('table' => 'tbl_geo_province', 'id' => 'provinceID', 'name' => 'provinz'),
    );
    if (!isset($references[$field]) || !ctype_digit((string)$value) || intval($value) <= 0) {
        return renderLogCell($value);
    }

    static $labels = array();
    $id = intval($value);
    $reference = $references[$field];
    if (!isset($labels[$field][$id])) {
        if ($field === 'taxonID') {
            $label = trim(Display::taxon($id));
        } else {
            $result = dbi_query('SELECT `' . $reference['name'] . '` AS label FROM `' . $reference['table']
                . '` WHERE `' . $reference['id'] . '` = ' . $id);
            $row = $result ? mysqli_fetch_assoc($result) : null;
            $label = $row ? (string)$row['label'] : '';
        }
        $labels[$field][$id] = $label;
    }

    $rendered = renderLogCell($value);
    if (isset($reference['link'])) {
        $selection = $reference['brackets'] ? '<' . $id . '>' : (string)$id;
        $url = $reference['link'] . '?sel=' . rawurlencode($selection);
        $rendered = '<a href="' . renderLogCell($url) . '" target="_blank" rel="noopener noreferrer">' . $rendered . '</a>';
    }
    $label = $labels[$field][$id];
    return $rendered . ' <span class="reference-label">(' . renderLogCell($label !== '' ? $label : 'current name unavailable') . ')</span>';
}

function renderLogUser($row, $hasRight)
{
    if (!$row) {
        return '';
    }

    $userId = isset($row['userID']) ? $row['userID'] : '';
    $fullName = trim((isset($row['firstname']) ? $row['firstname'] : '') . " " . (isset($row['surname']) ? $row['surname'] : ''));
    if ($fullName === '') {
        $fullName = $userId;
    }

    return ($hasRight || (isset($_SESSION['uid']) && $userId == $_SESSION['uid'])) ? $fullName : $userId;
}

?><!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN"
       "http://www.w3.org/TR/html4/transitional.dtd">
<html>
<head>
  <title>herbardb - list Specimens</title>
  <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
  <link rel="stylesheet" type="text/css" href="css/screen.css">
  <style type="text/css">
    td.changed-field {
      background-color: #fff3a6;
      font-weight: bold;
    }
  </style>
</head>

<body>
<h2>List log_specimens for ID <?php echo $specimenId; ?></h2>
<p>Names shown alongside IDs are current and may differ from the names at the time of the change.</p>

<?php
$result = dbi_query("SELECT specimenID FROM herbarinput_log.log_specimens WHERE specimenID = '" . $specimenId . "'");
if (mysqli_num_rows($result) == 0):  // nothing found
?>
nothing in log
<?php
else:  // show results
?>
<table class="out" cellspacing="0">
<tr class="out">
  <th class="out">User</th>
  <th class="out">Timestamp</th>
  <th class="out">state</th>
<?php
$result = dbi_query("SHOW COLUMNS FROM herbarinput_log.log_specimens");
$fields = array();
while ($row = mysqli_fetch_array($result)) {
    if ($row['Field'] != 'log_specimensID' && $row['Field'] != 'specimenID' && $row['Field'] != 'userID' && $row['Field'] != 'updated' && $row['Field'] != 'timestamp') {
        $fields[] = $row['Field'];
        echo "  <th class=\"out\">" . renderLogCell($row['Field']) . "</th>\n";
    }
}
echo "</tr>\n";

$sql = "SELECT ls.*, hu.firstname, hu.surname
        FROM herbarinput_log.log_specimens ls
             LEFT JOIN herbarinput_log.tbl_herbardb_users hu ON ls.userID = hu.userID
        WHERE ls.specimenID = '" . $specimenId . "'
        ORDER BY ls.timestamp, ls.log_specimensID";
$result = dbi_query($sql);
$hasRight = Permission::has('specimensHistory');

$previousEvent = null;
$stateRows = array();
while ($row = mysqli_fetch_array($result)) {
    if ($row['updated']) {
        $stateRows[] = array(
            'meta' => ($previousEvent) ? $previousEvent : $row,
            'values' => $row,
            'state' => 'stored state',
        );
    }
    $previousEvent = $row;
}

$result = dbi_query("SELECT * FROM tbl_specimens WHERE specimen_ID = '" . $specimenId . "'");
$activeRow = mysqli_fetch_array($result);
if ($activeRow) {
    $stateRows[] = array(
        'meta' => $previousEvent,
        'values' => $activeRow,
        'state' => 'active set',
    );
}

$previousValues = null;
foreach ($stateRows as $stateRow) {
    $meta = $stateRow['meta'];
    $values = $stateRow['values'];

    echo "<tr class=\"out\">\n"
       . "  <td class=\"out\">" . renderLogCell(renderLogUser($meta, $hasRight)) . "</td>\n"
       . "  <td class=\"out\">" . renderLogCell(($meta && isset($meta['timestamp'])) ? $meta['timestamp'] : '') . "</td>\n"
       . "  <td class=\"out\">" . renderLogCell($stateRow['state']) . "</td>\n";
    for ($i = 0; $i < count($fields); $i++) {
        $field = $fields[$i];
        $value = isset($values[$field]) ? $values[$field] : '';
        $previousValue = ($previousValues && isset($previousValues[$field])) ? $previousValues[$field] : '';
        $changedClass = ($previousValues && (string)$value !== (string)$previousValue) ? ' changed-field' : '';
        echo "  <td class=\"out" . $changedClass . "\">" . renderLogReference($field, $value) . "</td>\n";
    }
    echo "</tr>\n";
    $previousValues = $values;
}
?>
</table>

<?php
endif;  // end show results
?>

</body>
</html>
