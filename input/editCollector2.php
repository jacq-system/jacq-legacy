<?php
session_start();
require("inc/connect.php");
require __DIR__ . '/vendor/autoload.php';

use Jacq\Cssf;
use Jacq\Services\Permission;

?><!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN"
       "http://www.w3.org/TR/html4/transitional.dtd">
<html>
<head>
  <title>herbardb - edit Collector 2</title>
  <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
  <link rel="stylesheet" type="text/css" href="css/screen.css">
</head>

<body>

<?php
$right_collIns = Permission::has('collIns');
$right_collUpd = Permission::has('collUpd');

if (!empty($_POST['submitUpdate']) && ($right_collUpd || $right_collIns)) {
    $sw = true;
    $sql = "SELECT Sammler_2ID, Sammler_2
            FROM tbl_collector_2
            WHERE Sammler_2 = " . quoteString($_POST['Sammler_2']) . "
             AND Sammler_2ID != '" . intval($_POST['ID']) . "'";
    $result = dbi_query($sql);
    while (($row = mysqli_fetch_array($result)) && $sw) {
        if ($row['Sammler_2'] == $_POST['Sammler_2']) {
            echo "<script language=\"JavaScript\">\n";
            echo "alert('Collector \"" . $row['Sammler_2'] . "\" already present with ID " . $row['Sammler_2ID'] . "');\n";
            echo "</script>\n";
            $id = $_POST['ID'];
            $sw = false;
        }
    }
    if ($sw) {
        $sql = "";
        if (intval($_POST['ID'])) {
            if ($right_collUpd) {
                $sql = "UPDATE tbl_collector_2 SET
                         Sammler_2  = '" . dbi_escape_string($_POST['Sammler_2']) . "',
                         updated_by = " . quoteString($_SESSION['uid']) . "
                        WHERE Sammler_2ID = '" . intval($_POST['ID']) . "'";
            }
        } else {
            if ($right_collIns) {
                $sql = "INSERT INTO tbl_collector_2 SET
                         Sammler_2  = '" . dbi_escape_string($_POST['Sammler_2']) . "',
                         updated_by = " . quoteString($_SESSION['uid']);
            }
        }
        if ($sql) {
            $result = dbi_query($sql);
            $id = ($_POST['ID']) ? intval($_POST['ID']) : dbi_insert_id();
        } else {
            $id = intval($_POST['ID']);
        }

        echo "<script language=\"JavaScript\">\n";
        echo "  window.opener.document.f.sammler2.value = \"" . addslashes($_POST['Sammler_2']) . " <$id>\";\n";
        echo "  self.close()\n";
        echo "</script>\n";
        echo "</body>\n</html>\n";
        die();
    }
} elseif (!empty($_GET['sel'])) {
    $pieces = explode("<", $_GET['sel']);
    $pieces = explode(">", $pieces[1] ?? '');
    $id = $pieces[0];
} else {
    $id = 0;
}

echo "<form name=\"f\" Action=\"" . $_SERVER['PHP_SELF'] . "\" Method=\"POST\">\n";

$sql = "SELECT Sammler_2, Sammler_2ID FROM tbl_collector_2 WHERE Sammler_2ID='" . dbi_escape_string($id) . "'";
$result = dbi_query($sql);
$row = mysqli_fetch_array($result);

$cf = new Cssf();

echo "<input type=\"hidden\" name=\"ID\" value=\"" . ((!empty($row['Sammler_2ID'])) ? $row['Sammler_2ID'] : 0) . "\">\n";
$cf->label(10, 0.5, "ID");
$cf->text(10, 0.5, "&nbsp;" . ((!empty($row['Sammler_2ID'])) ? $row['Sammler_2ID'] : "new"));
$cf->label(10, 2, "add. Collector(s)");
$cf->inputText(10, 2, 25, "Sammler_2", ((!empty($row['Sammler_2'])) ? $row['Sammler_2'] : ""), 250);

if (!empty($row['Sammler_2ID'])) {
    if ($right_collUpd) {
        $cf->buttonSubmit(2, 7, "submitUpdate", " Update ");
    }
} else {
    if ($right_collIns) {
        $cf->buttonSubmit(2, 7, "submitUpdate", " Insert ");
    }
}
if ($right_collIns) {
    $cf->buttonJavaScript(12, 7, " New ", "self.location.href='editCollector2.php?sel=<0>'");
}

echo "</form>\n";
?>

</body>
</html>
