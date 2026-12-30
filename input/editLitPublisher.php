<?php
session_start();
require("inc/connect.php");
require __DIR__ . '/vendor/autoload.php';

use Jacq\Cssf;
use Jacq\Services\Log;
use Jacq\Services\Permission;
use Jacq\Settings;

?><!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN"
       "http://www.w3.org/TR/html4/transitional.dtd">
<html>
<head>
  <title>herbardb - edit Publisher</title>
  <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
  <link rel="stylesheet" type="text/css" href="css/screen.css">
</head>

<body>

<?php
if (!empty($_POST['submitUpdate']) && Permission::has('litPub')) {
    $settings = Settings::Load();
    $publisher = $_POST['publisher'];
    if (intval($_POST['ID'])) {
        $sql = "UPDATE tbl_lit_publishers SET 
                 publisher = " . quoteString($publisher)
             . (($settings->get('trigger', 'tbl_lit_publishers')) ? ", updated_by = " . quoteString($_SESSION['uid']) : "") . "
                WHERE publisherID = " . intval($_POST['ID']);
        $updated = 1;
    } else {
        $sql = "INSERT INTO tbl_lit_publishers SET 
                 publisher = " . quoteString($publisher)
             . (($settings->get('trigger', 'tbl_lit_publishers')) ? ", updated_by = " . quoteString($_SESSION['uid']) : "");
        $updated = 0;
    }
    $result = dbi_query($sql);
    $id = ($_POST['ID']) ? intval($_POST['ID']) : dbi_insert_id();
    if (!$settings->get('trigger', 'tbl_lit_publishers')) {
        Log::litPublishers($id, $updated);
    }

    echo "<script language=\"JavaScript\">\n"
       . "  window.opener.document.f.reload.click()\n"
       . "  self.close()\n"
       . "</script>\n";
} else {
    echo "<form name=\"f\" Action=\"" . $_SERVER['PHP_SELF'] . "\" Method=\"POST\">\n";

    $row = array('publisherID' => 0, 'publisher' => '');
    if (!empty($_GET['sel'])) {
        $pieces = explode("<", $_GET['sel']);
        $pieces = explode(">", $pieces[1]);
        $publisherID = intval($pieces[0]);
        if ($publisherID) {
            $row = dbi_query("SELECT publisherID, publisher FROM tbl_lit_publishers WHERE publisherID = $publisherID")->fetch_array();
        }
    }

    $cf = new Cssf();

    echo "<input type=\"hidden\" name=\"ID\" value=\"" . $row['publisherID'] . "\">\n";
    $cf->label(8,0.5,"ID");
    $cf->text(8,0.5,"&nbsp;" . (($row['publisherID']) ? $row['publisherID'] : "new"));
    $cf->label(8,2,"Publisher");
    $cf->textarea(8,2,25,4,"publisher", $row['publisher']);

    if (Permission::has('litPub')) {
        $text = ($row['publisherID']) ? " Update " : " Insert ";
        $cf->buttonSubmit(9,9,"submitUpdate", $text);
        $cf->buttonJavaScript(21,9," New ","self.location.href='editLitPublisher.php?sel= '");
    }

    echo "</form>\n";
}
?>

</body>
</html>
