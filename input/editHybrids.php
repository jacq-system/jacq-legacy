<?php
session_start();
require("inc/gatekeeper.php");
require __DIR__ . '/vendor/autoload.php';

use Jacq\Cssf;
use Jacq\DbAccess;
use Jacq\Services\Permission;
use Jacq\Services\Tools;
use Jaxon\Jaxon;

$jaxon = jaxon();
$jaxon->app()->setup(__DIR__ . '/inc/jacqJaxonConfig.php');

$db = DbAccess::ConnectTo('INPUT');
$error = '';

if (isset($_GET['ID'])) {
    $id = intval($_GET['ID']);

    $row = $db->queryCatch("SELECT taxon_ID_fk, parent_1_ID, parent_2_ID, parent_3_ID
                            FROM tbl_tax_hybrids
                            WHERE taxon_ID_fk = '$id'")
              ->fetch_array();
    if (!empty($row)) {
        $newHybrid = empty($row['taxon_ID_fk']);

        if ($row['parent_1_ID']) {
            $p_parent_1Index = $row['parent_1_ID'];
            $p_parent_1 = Tools::getScientificName($p_parent_1Index);
        } else {
            $p_parent_1Index = 0;
            $p_parent_1 = "";
        }

        if ($row['parent_2_ID']) {
            $p_parent_2Index = $row['parent_2_ID'];
            $p_parent_2 = Tools::getScientificName($p_parent_2Index);
        } else {
            $p_parent_2Index = 0;
            $p_parent_2 = "";
        }
        $p_parent_3Index = intval($row['parent_3_ID'] ?? 0);
        $p_parent_3 = $p_parent_3Index ? Tools::getScientificName($p_parent_3Index) : '';
    } else {
        $newHybrid = true;
        $p_parent_1Index = $p_parent_2Index = $p_parent_3Index = 0;
        $p_parent_1 = $p_parent_2 = $p_parent_3 = "";
    }
} else {
    // reload oder update
    $id = intval($_POST['ID'] ?? 0);
    $p_parent_1 = $_POST['parent_1'] ?? '';
    $p_parent_1Index = (strlen(trim($_POST['parent_1'] ?? "")) > 0) ? intval($_POST['parent_1Index'] ?? 0) : 0;
    $p_parent_2 = $_POST['parent_2'] ?? '';
    $p_parent_2Index = (strlen(trim($_POST['parent_2'] ?? "")) > 0) ? intval($_POST['parent_2Index'] ?? 0) : 0;

    $row = $db->queryCatch("SELECT taxon_ID_fk, parent_3_ID
                            FROM tbl_tax_hybrids 
                            WHERE taxon_ID_fk = '$id'")
              ->fetch_array();
    $newHybrid = empty($row['taxon_ID_fk']);
    // Preserve the third parent if an older open form submits without this field.
    $p_parent_3Index = array_key_exists('parent_3', $_POST) ? intval($_POST['parent_3Index'] ?? 0) : intval($row['parent_3_ID'] ?? 0);
    $p_parent_3 = $_POST['parent_3'] ?? ($p_parent_3Index ? Tools::getScientificName($p_parent_3Index) : '');

    if (!empty($_POST['submitUpdate']) && Permission::has('editor')) {
        $parent3 = trim($p_parent_3) === '' ? '0' : Tools::extractID($p_parent_3);
        if (Tools::extractID($p_parent_1) != "NULL" && Tools::extractID($p_parent_2) != "NULL" && $parent3 != 'NULL') {
            if ($newHybrid) {
                $sql = "INSERT INTO tbl_tax_hybrids SET
                         taxon_ID_fk = '$id',
                         parent_1_ID = " . Tools::extractID($p_parent_1) . ",
                         parent_2_ID = " . Tools::extractID($p_parent_2) . ",
                         parent_3_ID = " . $parent3;
            } else {
                $sql = "UPDATE tbl_tax_hybrids SET
                         parent_1_ID = " . Tools::extractID($p_parent_1) . ",
                         parent_2_ID = " . Tools::extractID($p_parent_2) . ",
                         parent_3_ID = " . $parent3 . "
                        WHERE taxon_ID_fk = '$id'";
            }
            $result = $db->queryCatch($sql);
            echo "<html lang='en'><head></head>\n<body>\n"
           . "<script language=\"JavaScript\">\n"
           . "  self.close()\n"
           . "</script>\n"
           . "</body>\n</html>\n";
            die();
        }
        $error = 'Select valid taxa for the first two parents and, if provided, the third parent.';
    }
}

?><!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN"
       "http://www.w3.org/TR/html4/transitional.dtd">
<html lang="en">
<head>
    <title>herbardb - edit Hybrids</title>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <link rel="icon" type="image/png" href="webimages/JACQ_LOGO.png">
    <link rel="stylesheet" type="text/css" href="css/screen.css">
    <link rel="stylesheet" type="text/css" href="js/lib/jQuery/css/ui-lightness/jquery-ui.custom.css">
    <style type="text/css">
        .ui-autocomplete {
            font-size: 0.9em;  /* smaller size */
            max-height: 200px;
            overflow-y: auto;
            /* prevent horizontal scrollbar */
            overflow-x: hidden;
            /* add padding to account for vertical scrollbar */
            padding-right: 20px;
        }
        /* IE 6 doesn't support max-height
         * we use height instead, but this forces the menu to always be this tall
         */
        * html .ui-autocomplete {
            height: 200px;
        }
    </style>
    <?php echo $jaxon->getScript(true, true); ?>
    <script src="js/lib/jQuery/jquery.min.js" type="text/javascript"></script>
    <script src="js/lib/jQuery/jquery-ui.custom.min.js" type="text/javascript"></script>
    <script type="text/javascript">
        $(function()
        {
            const parent1index = $('#parent_1Index');
            const parent2index = $('#parent_2Index');
            const parent3index = $('#parent_3Index');

            function checkParents() {
                Jacq.Jaxon.EditHybridsServer.checkParents($('#ID').val(), parent1index.val(), parent2index.val(), parent3index.val());
            }
            checkParents();
            parent1index.add(parent2index).add(parent3index).change(checkParents);
        });
    </script>
</head>

<body>

<form Action="<?php echo $_SERVER['PHP_SELF']; ?>" Method="POST" name="f">

<?php
$cf = new Cssf();

echo "<input type='hidden' id='ID' name='ID' value='$id'>\n";
$cf->label(8, 0.5, "taxonID");
$cf->text(8, 0.5, "&nbsp;$id");

$cf->label(8, 2.5, "1st Parent");
$cf->inputJqAutocomplete(8, 2.5, 51, "parent_1", $p_parent_1, $p_parent_1Index, "index_jq_autocomplete.php?field=taxon", 500, 2);

$cf->label(8, 6.5, "2nd Parent");
$cf->inputJqAutocomplete(8, 6.5, 51, "parent_2", $p_parent_2, $p_parent_2Index, "index_jq_autocomplete.php?field=taxon", 500, 2);

$cf->label(8, 10.5, "3rd Parent (optional)");
$cf->inputJqAutocomplete(8, 10.5, 51, "parent_3", $p_parent_3, $p_parent_3Index, "index_jq_autocomplete.php?field=taxon", 500, 2);

echo "<div style='position:absolute; left: 8em; top: 14.5em; color: red'>" . htmlspecialchars($error, ENT_QUOTES, 'UTF-8') . "</div>";
echo "<div style='position:absolute; left: 8em; top: 16.5em' id='alertbox'></div>";

$cf->buttonSubmit(10, 20, "reload", " Reload ");
$cf->buttonJavaScript(16, 20, " Reset ", "self.location.href='editHybrids.php?ID=$id'");

if (Permission::has('editor')) {
    if ($newHybrid) {
        $cf->buttonSubmit(31, 20, "submitUpdate", " Insert ");
    } else {
        $cf->buttonSubmit(31, 20, "submitUpdate", " Update ");
    }
}
?>
</form>

</body>
</html>
