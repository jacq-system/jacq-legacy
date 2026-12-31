<?php
session_start();
require("inc/connect.php");
require __DIR__ . '/vendor/autoload.php';

use Jacq\Services\Display;
use Jacq\Services\Permission;
use Jacq\Services\Api;
use Jaxon\Jaxon;

$jaxon = jaxon();
$jaxon->setOption('core.request.uri', 'ajax/listWUServer.php');

$jaxon->register(Jaxon::CALLABLE_FUNCTION, "makeDropdownInstitution");
$jaxon->register(Jaxon::CALLABLE_FUNCTION, "makeDropdownCollection");
$jaxon->register(Jaxon::CALLABLE_FUNCTION, "getUserDate");
$jaxon->register(Jaxon::CALLABLE_FUNCTION, "toggleTypeLabelMap");
$jaxon->register(Jaxon::CALLABLE_FUNCTION, "toggleTypeLabelSpec");
$jaxon->register(Jaxon::CALLABLE_FUNCTION, "toggleBarcodeLabel");
$jaxon->register(Jaxon::CALLABLE_FUNCTION, "checkTypeLabelMapPdfButton");
$jaxon->register(Jaxon::CALLABLE_FUNCTION, "checkTypeLabelSpecPdfButton");
$jaxon->register(Jaxon::CALLABLE_FUNCTION, "checkBarcodeLabelPdfButton");
$jaxon->register(Jaxon::CALLABLE_FUNCTION, "updtStandardLabel");
$jaxon->register(Jaxon::CALLABLE_FUNCTION, "checkStandardLabelPdfButton");
$jaxon->register(Jaxon::CALLABLE_FUNCTION, "setAll");
$jaxon->register(Jaxon::CALLABLE_FUNCTION, "clearAll");
$jaxon->register(Jaxon::CALLABLE_FUNCTION, "listSpecimens");

if (!isset($_SESSION['wuCollection']))  { $_SESSION['wuCollection'] = 0; }
if (!isset($_SESSION['sTyp']))          { $_SESSION['sTyp'] = ''; }
if (!isset($_SESSION['sSynonyms']))     { $_SESSION['sSynonyms'] = ''; }
if (!isset($_SESSION['sType']))         { $_SESSION['sType'] = 0; }
if (!isset($_SESSION['sImages']))       { $_SESSION['sImages'] = ''; }
if (!isset($_SESSION['sAccessible']))   { $_SESSION['sAccessible'] = ''; }
if (!isset($_SESSION['sCoordinates']))  { $_SESSION['sCoordinates'] = ''; }
if (!isset($_SESSION['sLinkList']))     { $_SESSION['sLinkList'] = array(); }
if (!isset($_SESSION['sUserID']))       { $_SESSION['sUserID'] = -1; }
if (!isset($_SESSION['sUserDate']))     { $_SESSION['sUserDate'] = ''; }
if (!isset($_SESSION['sLabelDate']))    { $_SESSION['sLabelDate'] = ''; }
if (!isset($_SESSION['sGeoGeneral']))   { $_SESSION['sGeoGeneral'] = ''; }
if (!isset($_SESSION['sGeoRegion']))    { $_SESSION['sGeoRegion'] = ''; }
if (!isset($_SESSION['sItemsPerPage'])) { $_SESSION['sItemsPerPage'] = 10; }
if (!isset($_SESSION['sNotesInternal'])) { $_SESSION['sNotesInternal'] = ''; }

$nrSel = (isset($_GET['nr'])) ? intval($_GET['nr']) : 0;
$_SESSION['sNr'] = $nrSel;
$swBatch = Permission::has('batch');

if (isset($_GET['page'])) {
    $_SESSION['sCurrentSpecimenPage'] = max(0, intval($_GET['page']));
} elseif (!isset($_SESSION['sCurrentSpecimenPage'])) {
    $_SESSION['sCurrentSpecimenPage'] = 0;
}

if (!isset($_SESSION['sNumberList'])) { $_SESSION['sNumberList'] = ''; }

if (isset($_POST['resetFilters'])) {
    unset($_SESSION['taxonID']);
    $_SESSION['wuCollection']      = 0;
    $_SESSION['sNumber']           = '';
    $_SESSION['sNumberList']       = '';
    $_SESSION['sSeries']           = '';
    $_SESSION['sFamily']           = '';
    $_SESSION['sTaxon']            = '';
    $_SESSION['sTaxonAlt']         = '';
    $_SESSION['sCollector']        = '';
    $_SESSION['sNumberCollector']  = '';
    $_SESSION['sNumberCollection'] = '';
    $_SESSION['sDate']             = '';
    $_SESSION['sGeoGeneral']       = '';
    $_SESSION['sGeoRegion']        = '';
    $_SESSION['sCountry']          = '';
    $_SESSION['sProvince']         = '';
    $_SESSION['sLoc']              = '';
    $_SESSION['sHabitat']          = '';
    $_SESSION['sHabitus']          = '';
    $_SESSION['sBemerkungen']      = '';
    $_SESSION['sBemerkungenFull']  = 0;
    $_SESSION['sNotesInternal']    = '';
    $_SESSION['sTyp']              = '';
    $_SESSION['sSynonyms']         = '';
    $_SESSION['sImages']           = '';
    $_SESSION['sAccessible']       = '';
    $_SESSION['sCoordinates']      = '';
    $_SESSION['sOrder']            = "genus, epithet, author, Sammler, Sammler_2, series, Nummer, alt_number, Datum, typus_lat";
    $_SESSION['sOrTyp']            = 1;
    $_SESSION['labelOrder']        = $_SESSION['sOrder'];
    $_SESSION['sType']             = 1;
    $_SESSION['sCurrentSpecimenPage'] = 0;
}

if (isset($_POST['search']) || isset($_GET['taxonID'])  ) {
    $_SESSION['sType'] = 1;  // list specimens
    $_SESSION['sCurrentSpecimenPage'] = 0;
	if (isset($_GET['taxonID'])) {
		$_SESSION['taxonID']           = intval($_GET['taxonID']);
		$_SESSION['wuCollection']      = 0;   // = $_POST['collection'];
		$_SESSION['sNumber']           = '';  // = $_POST['number'];
        $_SESSION['sNumberList']       = '';  // = $_POST['number_list'];
		$_SESSION['sSeries']           = '';  // = $_POST['series'];
		$_SESSION['sFamily']           = '';  // = $_POST['family'];
		$_SESSION['sTaxon']            = '';  // = $_POST['taxon'];
		$_SESSION['sTaxonAlt']         = '';  // = $_POST['taxon_alt'];
		$_SESSION['sCollector']        = '';  // = $_POST['collector'];
		$_SESSION['sNumberCollector']  = '';  // = $_POST['numberCollector'];
        $_SESSION['sNumberCollection'] = '';  // = $_POST['numberCollection'];
		$_SESSION['sDate']             = '';  // = $_POST['date'];
		$_SESSION['sGeoGeneral']       = '';  // = $_POST['geo_general'];
		$_SESSION['sGeoRegion']        = '';  // = $_POST['geo_region'];
		$_SESSION['sCountry']          = '';  // = $_POST['country'];
		$_SESSION['sProvince']         = '';  // = $_POST['province'];
		$_SESSION['sLoc']              = '';  // = $_POST['loc'];
        $_SESSION['sHabitat']          = '';  // = $_POST['habitat'];
        $_SESSION['sHabitus']          = '';  // = $_POST['habitus'];
		$_SESSION['sBemerkungen']      = '';  // = $_POST['annotations'];
        $_SESSION['sBemerkungenFull']  = 0;
        $_SESSION['sNotesInternal']    = '';
		$_SESSION['sTyp']              = '';  // = (($_POST['typ']=="only"='' ? true : false='';
        $_SESSION['sSynonyms']         = '';
		$_SESSION['sImages']           = '';  // = $_POST['images'];
        $_SESSION['sAccessible']       = '';  // = $_POST['accessible'];
        $_SESSION['sCoordinates']      = '';  // = $_POST['coordinates'];
	} else {
		unset($_SESSION['taxonID']);
		$_SESSION['wuCollection']      = $_POST['collection'];
		$_SESSION['sNumber']           = $_POST['number'];
	    $_SESSION['sNumberList']       = isset($_POST['number_list']) ? trim($_POST['number_list']) : '';
		$_SESSION['sSeries']           = $_POST['series'];
		$_SESSION['sFamily']           = $_POST['family'];
		$_SESSION['sTaxon']            = $_POST['taxon'];
		$_SESSION['sTaxonAlt']         = $_POST['taxon_alt'];
		$_SESSION['sCollector']        = $_POST['collector'];
        $_SESSION['sNumberCollector']  = $_POST['numberCollector'];
        $_SESSION['sNumberCollection'] = $_POST['numberCollection'];
		$_SESSION['sDate']             = $_POST['date'];
		$_SESSION['sGeoGeneral']       = $_POST['geo_general'];
		$_SESSION['sGeoRegion']        = $_POST['geo_region'];
		$_SESSION['sCountry']          = $_POST['country'];
		$_SESSION['sProvince']         = $_POST['province'];
		$_SESSION['sLoc']              = $_POST['loc'];
        $_SESSION['sHabitat']          = $_POST['habitat'];
        $_SESSION['sHabitus']          = $_POST['habitus'];
		$_SESSION['sBemerkungen']      = $_POST['annotations'];
        $_SESSION['sBemerkungenFull']  = (isset($_POST['annotationsFull']) ? 1 : 0);
        $_SESSION['sNotesInternal']    = $_POST['notes_internal'];

		$_SESSION['sTyp']         = (($_POST['typ']=="only") ? true : false);
        $_SESSION['sSynonyms']    = (($_POST['synonyms']=="yes") ? true : false);
		$_SESSION['sImages']      = $_POST['images'];
        $_SESSION['sAccessible']  = $_POST['accessible'];
        $_SESSION['sCoordinates'] = $_POST['coordinates'];
	}

    $_SESSION['sOrder'] = "genus, epithet, author, "
                        . "Sammler, Sammler_2, series, Nummer, alt_number, Datum, "
                        . "typus_lat";
    $_SESSION['sOrTyp'] = 1;
    $_SESSION['labelOrder'] = $_SESSION['sOrder'];
} else if (isset($_POST['selectUser'])) {
    $_SESSION['sType'] = 2;  // list user activities
    $_SESSION['wuCollection'] = 0;
    $_SESSION['sNumber'] = $_SESSION['sNumberList'] = $_SESSION['sSeries'] = $_SESSION['sFamily'] = "";
    $_SESSION['sTaxon'] = $_SESSION['sTaxonAlt'] = $_SESSION['sCollector'] = $_SESSION['sNumberCollector'] = $_SESSION['sNumberCollection'] = "";
    $_SESSION['sDate'] = $_SESSION['sCountry'] = $_SESSION['sProvince'] = $_SESSION['sLoc'] = "";
    $_SESSION['sTyp'] = $_SESSION['sSynonyms'] = $_SESSION['sImages'] = $_SESSION['sAccessible'] = $_SESSION['sCoordinates'] = $_SESSION['sGeoGeneral'] = $_SESSION['sGeoRegion'] = "";
    $_SESSION['sHabitat'] = $_SESSION['sHabitus'] = "";
    $_SESSION['sBemerkungen'] = "";
    $_SESSION['sBemerkungenFull'] = 0;
    $_SESSION['sNotesInternal'] = "";

    $_SESSION['sUserID'] = (Permission::has('specimensHistory')) ? $_POST['userID'] : (($_POST['userID'] != $_SESSION['uid']) ? -1 : $_SESSION['uid']);
    $_SESSION['sUserDate'] = $_POST['user_date'] ?? '';
} else if (isset($_POST['prepareLabels'])) {
    $_SESSION['sType'] = 3;  // change label settings
    $_SESSION['wuCollection'] = 0;
    $_SESSION['sNumber'] = $_SESSION['sSeries'] = $_SESSION['sFamily'] = "";
    $_SESSION['sTaxon'] = $_SESSION['sTaxonAlt'] = $_SESSION['sCollector'] = $_SESSION['sNumberCollector'] = $_SESSION['sNumberCollection'] = "";
    $_SESSION['sDate'] = $_SESSION['sCountry'] = $_SESSION['sProvince'] = $_SESSION['sLoc'] = "";
    $_SESSION['sTyp'] = $_SESSION['sSynonyms'] = $_SESSION['sImages'] = $_SESSION['sAccessible'] = $_SESSION['sCoordinates'] = $_SESSION['sGeoGeneral'] = $_SESSION['sGeoRegion'] = "";
    $_SESSION['sHabitat'] = $_SESSION['sHabitus'] = "";
    $_SESSION['sBemerkungen'] = "";
    $_SESSION['sBemerkungenFull'] = 0;
    $_SESSION['sNotesInternal'] = "";

    $_SESSION['sLabelDate'] = $_POST['label_date'];

    $_SESSION['sOrder'] = "genus, epithet, author, "
                        . "Sammler, Sammler_2, series, Nummer, alt_number, Datum, "
                        . "typus_lat";
    $_SESSION['sOrTyp'] = 1;
    $_SESSION['labelOrder'] = $_SESSION['sOrder'];
} else if (isset($_GET['order'])) {
    if ($_GET['order'] == "b") {
        $_SESSION['sOrder'] = "Sammler, Sammler_2, series, Nummer, alt_number, Datum, "
                             . "genus, epithet, author, "
                             . "typus_lat";
        if ($_SESSION['sOrTyp'] == 2) {
            $_SESSION['sOrTyp'] = -2;
        } else {
            $_SESSION['sOrTyp'] = 2;
        }
    }
    else if ($_GET['order'] == "c") {
        $_SESSION['sOrder'] = "Datum, genus, epithet, author, "
                            . "Sammler, Sammler_2, series, Nummer, alt_number, "
                            . "typus_lat";
        if ($_SESSION['sOrTyp'] == 3) {
            $_SESSION['sOrTyp'] = -3;
        } else {
            $_SESSION['sOrTyp'] = 3;
        }
    }
    else if ($_GET['order'] == "d") {
        $_SESSION['sOrder'] = "typus_lat, genus, epithet, author, "
                            . "Sammler, Sammler_2, series, Nummer, alt_number, Datum";
        if ($_SESSION['sOrTyp'] == 4) {
            $_SESSION['sOrTyp'] = -4;
        } else {
            $_SESSION['sOrTyp'] = 4;
        }
    }
    else if ($_GET['order'] == "e") {
        $_SESSION['sOrder'] = "collection, HerbNummer";
        if ($_SESSION['sOrTyp'] == 5) {
            $_SESSION['sOrTyp'] = -5;
        } else {
            $_SESSION['sOrTyp'] = 5;
        }
    }
    else {
        $_SESSION['sOrder'] = "genus, epithet, author, "
                            . "Sammler, Sammler_2, series, Nummer, alt_number, Datum, "
                            . "typus_lat";
        if ($_SESSION['sOrTyp'] == 1) {
            $_SESSION['sOrTyp'] = -1;
        } else {
            $_SESSION['sOrTyp'] = 1;
        }
    }
    if ($_SESSION['sOrTyp'] < 0) {
        $_SESSION['sOrder'] = implode(" DESC, ", explode(", ", $_SESSION['sOrder'])) . " DESC";
    }
    $_SESSION['labelOrder'] = $_SESSION['sOrder'];
    $_SESSION['sCurrentSpecimenPage'] = 0;
}

function makeDropdownInstitution()
{
    echo "<select size=\"1\" name=\"collection\">\n";
    echo "  <option value=\"0\"></option>\n";

    $result = dbi_query("SELECT source_id, source_code FROM herbarinput.meta ORDER BY source_code");
    while ($row = mysqli_fetch_array($result)) {
        echo "  <option value=\"-" . htmlspecialchars($row['source_id']) . "\"";
        if (-intval($_SESSION['wuCollection']) == $row['source_id']) {
            echo " selected";
        }
        echo ">" . htmlspecialchars($row['source_code']) . "</option>\n";
    }

    echo "  </select>\n";
}

function makeDropdownCollection()
{
    echo "<select size=\"1\" name=\"collection\">\n";
    echo "  <option value=\"0\"></option>\n";

    $result = dbi_query("SELECT collectionID, collection FROM tbl_management_collections ORDER BY collection");
    while ($row = mysqli_fetch_array($result)) {
        echo "  <option value=\"" . htmlspecialchars($row['collectionID']) . "\"";
        if ($_SESSION['wuCollection'] == $row['collectionID']) echo " selected";
        echo ">" . htmlspecialchars($row['collection']) . "</option>\n";
    }

    echo "  </select>\n";
}

function makeDropdownUsername()
{
    echo "<select size='1' name='userID' onchange='jaxon_getUserDate(document.fm2.userID.options[document.fm2.userID.selectedIndex].value)'>\n"
       . "  <option value='-1'></option>\n";

    if (Permission::has('specimensHistory')) {
        $result = dbi_query("SELECT userID, firstname, surname, username
                             FROM herbarinput_log.tbl_herbardb_users
                             WHERE userID IN
                              (SELECT userID FROM herbarinput_log.log_specimens GROUP BY userID)
                             ORDER BY surname, firstname, username");
        echo "  <option value='0'" . (($_SESSION['sUserID'] == 0) ? " selected" : '') . ">--- all users ---</option>\n";
    } else {
        $result = dbi_query("SELECT userID, firstname, surname, username FROM herbarinput_log.tbl_herbardb_users WHERE userID = {$_SESSION['uid']}");
    }
    while ($row = mysqli_fetch_array($result)) {
        echo "  <option value='" . htmlspecialchars($row['userID']) . "'";
        if ($_SESSION['sUserID'] == $row['userID']) {
            echo " selected";
        }
        echo ">";
        if (trim($row['firstname']) || trim($row['surname'])) {
            echo htmlspecialchars($row['surname']) . ", " . htmlspecialchars($row['firstname']);
        } else {
            echo htmlspecialchars("<" . $row['username'] . ">");
        }
        echo "</option>\n";
    }
    echo "  </select>\n";
}

function makeDropdownDate($label = false)
{
    if ($label || intval($_SESSION['sUserID']) >= 0) {
        $sql = "SELECT DATE(timestamp) as date
                FROM herbarinput_log.log_specimens
                WHERE TIMESTAMPDIFF(MONTH, timestamp, NOW()) < 7120 ";
        if ($label) {
            $sql .= "AND userID='" . intval($_SESSION['uid']) . "' ";
        } elseif (intval($_SESSION['sUserID']) > 0) {
            $sql .= "AND userID='" . intval($_SESSION['sUserID']) . "' ";
        }
        $sql .= "GROUP BY date
                 ORDER BY date DESC";
        $rows = dbi_query($sql)->fetch_all(MYSQLI_ASSOC);
    } else {
        $rows = array();
    }
    echo "<select size='1' ";
    if ($label) {
        echo "name='label_date' id='label_date'>\n";
    } else {
        echo "name='user_date' id='user_date'>\n";
    }
    foreach ($rows as $row) {
        echo "  <option ";
        if ((!$label && $_SESSION['sUserDate'] == $row['date']) || ($label && $_SESSION['sLabelDate'] == $row['date'])) {
            echo " selected";
        }
        echo ">" . htmlspecialchars($row['date']) . "</option>\n";
    }
    echo "  </select>\n";
}

function collectorItem($row)
{
    $text = $row['Sammler'];
    if (strstr($row['Sammler_2'], "&") || strstr($row['Sammler_2'], "et al.")) {
        $text .= " et al.";
    } elseif ($row['Sammler_2']) {
        $text .= " & " . $row['Sammler_2'];
    }
    if ($row['series_number']) {
        if ($row['Nummer']) $text .= " " . $row['Nummer'];
        if ($row['alt_number'] && trim($row['alt_number']) != "s.n.") $text .= " " . $row['alt_number'];
        if ($row['series']) $text .= " " . $row['series'];
        $text .= " " . $row['series_number'];
    } else {
        if ($row['series']) $text .= " " . $row['series'];
        if ($row['Nummer']) $text .= " " . $row['Nummer'];
        if ($row['alt_number']) $text .= " " . $row['alt_number'];
        if (strstr($row['alt_number'], "s.n.")) $text .= " [" . $row['Datum'] . "]";
    }

    return $text;
}

function locationItem($row)
{
    $text = "";
    if (trim($row['nation_engl'])) {
        $text = "<span style=\"background-color:white;\">" . htmlspecialchars(trim($row['nation_engl'])) . "</span>";
    }
    if (trim($row['provinz'])) {
        if (strlen($text) > 0) $text .= ". ";
        $text .= "<span style=\"background-color:white;\">" . htmlspecialchars(trim($row['provinz'])) . "</span>";
    }
    if (trim($row['Fundort']) && $row['collectionID'] != 12) {
        if (strlen($text) > 0) $text .= ". ";
        $text .= htmlspecialchars(trim($row['Fundort']));
    }

    return $text;
}

function collectionItem($coll)
{
    if (strpos($coll, "-") !== false) {
        return substr($coll, 0, strpos($coll, "-"));
    } elseif (strpos($coll, " ") !== false) {
        return substr($coll, 0, strpos($coll, " "));
    } else {
        return($coll);
    }
}

function getImportEntries($checked)
{
    $result = dbi_query("SELECT specimen_ID
                         FROM tbl_specimens_import
                         WHERE userID = '" . intval($_SESSION['uid']) . "'
                          AND " . (($checked) ? "checked > 0" : "checked = 0"));

    return mysqli_num_rows($result);
}


if (isset($_POST['select']) && $_POST['select'] && isset($_POST['specimen']) && $_POST['specimen']) {
    $location = "Location: editSpecimens.php?sel=<" . $_POST['specimen'] . ">";
//    if (SID) $location .= "&" . SID;
    header($location);
    die();
}

?><!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN"
       "http://www.w3.org/TR/html4/transitional.dtd">
<html>
<head>
  <title>herbardb - list Specimens</title>
  <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
  <link rel="stylesheet" type="text/css" href="css/screen.css">
  <?php echo $jaxon->getScript(true, true); ?>
  <script src="js/freudLib.js" type="text/javascript"></script>
  <script src="js/parameters.php" type="text/javascript"></script>
  <script src="js/lib/jQuery/jquery-1.4.2.min.js" type="text/javascript"></script>
  <link rel="stylesheet" type="text/css" href="https://code.jquery.com/ui/1.8.24/themes/ui-lightness/jquery-ui.css">
  <script src="https://code.jquery.com/ui/1.8.24/jquery-ui.min.js"></script>
  <script src="js/lib/jQuery/jquery.pagination.js" type="text/javascript"></script>
  <link rel="stylesheet" type="text/css" href="js/lib/jQuery/css/pagination.css">
  <style>
      .pagination a {
        color: #FFFF00;
        border: 1px solid #000000;
      }

      .pagination .current {
          background: none repeat scroll 0 0 #AA0000;
          color: #FFFF00;
      }
  </style>
  <script type="text/javascript" language="JavaScript">
    var swInstitutionCollection = <?php echo ($_SESSION['wuCollection'] > 0) ? 1 : 0; ?>;

    function toggleInstitutionCollection() {
        if (swInstitutionCollection) {
            swInstitutionCollection = 0;
            jaxon_makeDropdownInstitution();
        } else {
            swInstitutionCollection = 1;
            jaxon_makeDropdownCollection();
        }
    }

    function toggleLabelWrapper(sel, id) {
      switch (sel) {
        case 1: jaxon_toggleTypeLabelMap(id);
                break;
        case 2: jaxon_toggleTypeLabelSpec(id);
                break;
        case 3: jaxon_toggleBarcodeLabel(id);
                break;
      }
    }
    function updtLabelWrapper(id, data) {
      jaxon_updtStandardLabel(id, data);
    }
    function check_all() {
      for (var i=0, n=document.f.elements.length; i<n; i++) {
        if (document.f.elements[i].name.substring(0,11)=='batch_spec_') {
          document.f.elements[i].checked = true;
        }
      }
    }
    function showPDF(sel) {
      switch (sel) {
        case 'typeMap':  target = "pdfLabelTypesMap.php"; label = "labelTypesMap"; break;
        case 'typeSpec': target = "pdfLabelTypesSpec.php"; label = "labelTypesSpec"; break;
        case 'std':      target = "pdfLabelStandard.php"; label = "labelStandard"; break;
        case 'barcode':  target = "pdfLabelBarcode.php"; label = "labelBarcode"; break;
      }
      MeinFenster = window.open(target, label);
      MeinFenster.focus();
    }

    function osMap(sid) {
      OSMwindow = window.open('osm_leaflet.php?sid=' + sid, '_blank', 'width=820,height=620,top=50,left=50,resizable,scrollbars');
      OSMwindow.focus();
    }

    $(function()
    {
        // added trim for HerbNummer to prevent spaces and tabs
        $('[name="number"]').blur(function() {
            this.value = this.value.trim();
            var number = this.value;
            if (number.length > 0) {
                $('#number_list').val('');
                updateMultiHerbUI();
            }
            // convert StableURI to collection HerbNummer
            // var r = /(ftp|http|https):\/\/(\w+:{0,1}\w*@)?(\S+)(:[0-9]+)?(\/|\/([\w#!:.?+=&%@!\-\/]))?/ // Regex Pattern
            var r = /^\D/  // RegEx; searchstring must start with any non-digit char
            if (r.test(number)) {
                $.ajax({
                    url: "ajax/convStabURItoHerbnummer.php",
                    data: {querytext: number},
                    type: 'post',
                    dataType: "json",
                    success: function (data) {
                        $('[name="number"]').val(data['HerbNummer']).change();
                        //console.log("Success, you submit your form" + data);
                    }
                });
                var number = this.value;
            } else {
                $('[name="number"]').change();
            }
        })
        // catch enter keypress to trigger blur event before search submit
        .keydown(function(event){
            if (event.keyCode == 13){
                event.preventDefault()
                event.stopPropagation()
                $('[name="number"]').change(function(){
                    //console.log("Funktion Change")
                    $('[name="search"]').click()
                }).blur()
                return false;
            }
        });
        updateMultiHerbUI();

        var multiHerbDialog = $('#multiHerbDialog').dialog({
            autoOpen: false,
            modal: true,
            width: 420,
            buttons: {
                'Apply': function() {
                    var values = $('#multiHerbTextarea').val().split(/\r?\n/).map(function(v){ return v.trim(); }).filter(function(v){ return v.length > 0; });
                    $('#number_list').val(values.join("\n"));
                    if (values.length > 0) {
                        $('[name="number"]').val('');
                    }
                    updateMultiHerbUI();
                    $(this).dialog('close');
                },
                'Clear': function() {
                    $('#multiHerbTextarea').val('');
                    $('#number_list').val('');
                    updateMultiHerbUI();
                },
                'Cancel': function() {
                    $(this).dialog('close');
                }
            },
            open: function() {
                $('#multiHerbTextarea').val($('#number_list').val());
                setTimeout(function(){ $('#multiHerbTextarea').focus(); }, 50);
            }
        });

        $('#multiHerbLink').click(function(e) {
            e.preventDefault();
            multiHerbDialog.dialog('open');
        });
    });

function updateMultiHerbUI() {
        var value = $('#number_list').val().trim();
        if (value.length > 0) {
            var count = value.split(/\r?\n/).map(function(v){ return v.trim(); }).filter(function(v){ return v.length > 0; }).length;
            $('#multiHerbCount').text('(' + count + ' selected)');
        } else {
            $('#multiHerbCount').text('');
        }
    }

jaxon_checkTypeLabelMapPdfButton();
    jaxon_checkTypeLabelSpecPdfButton();
    jaxon_checkStandardLabelPdfButton();
    jaxon_checkBarcodeLabelPdfButton();
  </script>
</head>

<body>

<form action="<?php echo $_SERVER['PHP_SELF']; ?>" method="POST" name="fm1" id="fm1">
<table cellspacing="5" cellpadding="0">
<tr>
  <td align="right">&nbsp;<b><a href="#" id="lblInstitutionCollection" onclick="toggleInstitutionCollection();"><?php echo ($_SESSION['wuCollection'] > 0) ? 'Collection&nbsp;' : 'Institution&nbsp;'; ?></a></b>
    </td>
    <td id="drpInstitutionCollection"><?php ($_SESSION['wuCollection'] > 0) ? makeDropdownCollection() : makeDropdownInstitution(); ?></td>
  <td align="right">&nbsp;<b>Herbar Nr.&nbsp;</b>
    <a href="#" id="multiHerbLink" style="font-size: 90%;">(multiple)</a>
    <span id="multiHerbCount" style="font-size: 90%; color: #555;"></span>
  </td>
    <td>
      <input type="text" name="number" value="<?php echo htmlspecialchars($_SESSION['sNumber'] ?? ''); ?>" placeholder="number or range (.... - ....)">
      <input type="hidden" name="number_list" id="number_list" value="<?php echo htmlspecialchars($_SESSION['sNumberList'] ?? ''); ?>">
    </td>
  <td align="right">&nbsp;<b>Series&nbsp;</b></td>
    <td><input type="text" name="series" value="<?php echo htmlspecialchars($_SESSION['sSeries'] ?? ''); ?>"></td>
  <td></td><td></td>
</tr><tr>
  <td align="right">&nbsp;<b>Family&nbsp;</b></td>
    <td><input type="text" name="family" value="<?php echo htmlspecialchars($_SESSION['sFamily'] ?? ''); ?>"></td>
  <td align="right">&nbsp;<b>Taxon&nbsp;</b></td>
    <td><input type="text" name="taxon" value="<?php echo htmlspecialchars($_SESSION['sTaxon'] ?? ''); ?>"></td>
  <td align="right">&nbsp;<b>ident. history</b></td>
    <td><input type="text" name="taxon_alt" value="<?php echo htmlspecialchars($_SESSION['sTaxonAlt'] ?? ''); ?>"></td>
  <td align="right">&nbsp;<b>internal notes</b></td>
    <td><input type="text" name="notes_internal" value="<?php echo htmlspecialchars($_SESSION['sNotesInternal'] ?? ''); ?>"></td>
</tr><tr>
  <td align="right">&nbsp;<b>Collector&nbsp;</b></td>
    <td><input type="text" name="collector" value="<?php echo htmlspecialchars($_SESSION['sCollector'] ?? ''); ?>"></td>
  <td align="right">&nbsp;<b>Collector #&nbsp;</b></td>
    <td><input type="text" name="numberCollector" value="<?php echo htmlspecialchars($_SESSION['sNumberCollector'] ?? ''); ?>" placeholder="number or range (.... - ....)"></td>
  <td align="right">&nbsp;<b>Date&nbsp;</b></td>
    <td><input type="text" name="date" value="<?php echo htmlspecialchars($_SESSION['sDate'] ?? ''); ?>" placeholder="single date or range (.... - ....)"></td>
  <td align="right">&nbsp;<b>Collection #&nbsp;</b></td>
    <td><input type="text" name="numberCollection" value="<?php echo htmlspecialchars($_SESSION['sNumberCollection'] ?? ''); ?>" placeholder="number or range (.... - ....)"></td>
</tr><tr>
  <td align="right">&nbsp;<b>Continent&nbsp;</b></td>
    <td>
      <select size="1" name="geo_general">
      <option></option>
      <?php
        $result = dbi_query("SELECT geo_general
                             FROM tbl_geo_region
                             GROUP BY geo_general ORDER BY geo_general");
        while ($row=mysqli_fetch_array($result)) {
            echo "<option";
            if ($_SESSION['sGeoGeneral'] == $row['geo_general']) echo " selected";
            echo ">" . $row['geo_general'] . "</option>\n";
        }
      ?>
      </select>
    </td>
  <td align="right">&nbsp;<b>Region&nbsp;</b></td>
    <td>
      <select size="1" name="geo_region">
      <option></option>
      <?php
        $result = dbi_query("SELECT geo_region
                             FROM tbl_geo_region
                             ORDER BY geo_region");
        while ($row=mysqli_fetch_array($result)) {
            echo "<option";
            if ($_SESSION['sGeoRegion'] == $row['geo_region']) echo " selected";
            echo ">" . $row['geo_region'] . "</option>\n";
        }
      ?>
      </select>
    </td>
  <td align="right">&nbsp;<b>Loc.&nbsp;</b></td>
    <td><input type="text" name="loc" value="<?php echo htmlspecialchars($_SESSION['sLoc'] ?? ''); ?>"></td>
  <td align="right">&nbsp;<b>Habitat&nbsp;</b></td>
    <td><input type="text" name="habitat" value="<?php echo htmlspecialchars($_SESSION['sHabitat'] ?? ''); ?>"></td>
</tr><tr>
  <td align="right">&nbsp;<b>Country&nbsp;</b></td>
    <td><input type="text" name="country" value="<?php echo htmlspecialchars($_SESSION['sCountry'] ?? ''); ?>"></td>
  <td align="right">&nbsp;<b>State/Province&nbsp;</b></td>
    <td><input type="text" name="province" value="<?php echo htmlspecialchars($_SESSION['sProvince'] ?? ''); ?>"></td>
  <td align="right">&nbsp;<b>Annotation&nbsp;</b></td>
    <td style="white-space: nowrap;">
      <input type="text" name="annotations" value="<?php echo htmlspecialchars($_SESSION['sBemerkungen'] ?? ''); ?>">
      <input type="checkbox" name="annotationsFull" title="Fulltext search"<?php if (!empty($_SESSION['sBemerkungenFull'])) { echo " checked"; } ?>>
    </td>
  <td align="right">&nbsp;<b>Habitus&nbsp;</b></td>
    <td><input type="text" name="habitus" value="<?php echo htmlspecialchars($_SESSION['sHabitus'] ?? ''); ?>"></td>
</tr><tr>
  <td colspan="2">
    <input type="radio" name="typ" value="all"<?php if(!$_SESSION['sTyp']) echo " checked"; ?>>
    <b>All records</b>
    <input type="radio" name="typ" value="only"<?php if($_SESSION['sTyp']) echo " checked"; ?>>
    <b>Type records only</b>
  </td><td colspan="2" style="text-align: center">
    <b>with Synonyms&nbsp;</b>
    <input type="radio" name="synonyms" value="no"<?php if(!$_SESSION['sSynonyms']) echo " checked"; ?>>
    <b>No</b>
    <input type="radio" name="synonyms" value="yes"<?php if($_SESSION['sSynonyms']) echo " checked"; ?>>
    <b>Yes</b>
  </td><td colspan="2" align="right">
    <b>Images&nbsp;</b>
    <input type="radio" name="images" value="only"<?php if($_SESSION['sImages'] == 'only') echo " checked"; ?>>
    <b>Yes</b>
    <input type="radio" name="images" value="no"<?php if($_SESSION['sImages'] == 'no') echo " checked"; ?>>
    <b>No</b>
    <input type="radio" name="images" value="all"<?php if($_SESSION['sImages'] != 'only' && $_SESSION['sImages'] != 'no') echo " checked"; ?>>
    <b>All</b>
  </td><td align="right">&nbsp;<b>Accessible&nbsp;</b></td>
    <td>
      <input type="radio" name="accessible" value="only"<?php if($_SESSION['sAccessible'] == 'only') echo " checked"; ?>>
      <b>Yes</b>
      <input type="radio" name="accessible" value="no"<?php if($_SESSION['sAccessible'] == 'no') echo " checked"; ?>>
      <b>No</b>
      <input type="radio" name="accessible" value="all"<?php if($_SESSION['sAccessible'] != 'only' && $_SESSION['sAccessible'] != 'no') echo " checked"; ?>>
      <b>All</b>
    </td>
</tr><tr>
  <td colspan="3">
      <input class="button" type="submit" name="search" value=" search ">
      <input class="button" type="submit" name="resetFilters" value=" reset ">
      <input class="button" type="button" onclick="document.location.href='listSpecimensExport.php?select=list&type=csv';return false;" name="downloadCSV" value=" download CSV ">
      <input class="button" type="button" onclick="document.location.href='listSpecimensExport.php?select=list&type=updatecsv';return false;" name="downloadUpdateCSV" value=" download update CSV ">
      <input class="button" type="button" onclick="document.location.href='listSpecimensExport.php?select=list&type=xslx';return false;" name="downloadXLSX" value=" download XLSX ">
      <input class="button" type="button" onclick="document.location.href='listSpecimensExport.php?select=list&type=ods';return false;" name="downloadODS" value=" download ODS ">
  </td>
  <td colspan="1" align="right">
  </td>
  <td colspan="2" align="right">
    <?php if (Permission::has('specim')): ?>
    <input class="button" type="button" value="new entry" onClick="self.location.href='editSpecimens.php?sel=<0>&new=1'">
    <?php endif; ?>
  </td><td align="right">&nbsp;<b>Coordinates&nbsp;</b></td>
    <td>
      <input type="radio" name="coordinates" value="only"<?php if($_SESSION['sCoordinates'] == 'only') echo " checked"; ?>>
      <b>Yes</b>
      <input type="radio" name="coordinates" value="no"<?php if($_SESSION['sCoordinates'] == 'no') echo " checked"; ?>>
      <b>No</b>
      <input type="radio" name="coordinates" value="all"<?php if($_SESSION['sCoordinates'] != 'only' && $_SESSION['sCoordinates'] != 'no') echo " checked"; ?>>
      <b>All</b>
  </td>
</tr>
</table>
<div id="multiHerbDialog" title="Multiple Herbarium Numbers" style="display:none;">
  <p>Enter one Herbarium number per line.</p>
  <textarea id="multiHerbTextarea" style="width:100%; height:200px;"></textarea>
</div>
</form>

<p>
<form action="<?php echo $_SERVER['PHP_SELF']; ?>" method="POST" name="fm2">
<table cellspacing="0" cellpadding="0"><tr>
<td>
  <b>SpecimenID&nbsp;</b> <input type="text" name="specimen" value="<?php echo htmlspecialchars($_POST['specimen'] ?? ""); ?>">
  <input class="button" type="submit" name="select" value=" Edit ">
</td><td style="width: 2em">&nbsp;</td><td>
  <?php makeDropdownDate(true); ?>
  <input class="button" type="submit" name="prepareLabels" value=" Labels ">
  <input class="button" type="image" onclick="document.location.href='listSpecimensExport.php?select=labels&type=xlsx';return false;" name="labelsXLSX" src="webimages/disk.png" title="download Labels XLS">
</td><td style="width: 2em">&nbsp;</td><td>
  <b>User&nbsp;</b> <?php makeDropdownUsername(); ?> <?php makeDropdownDate(); ?>
  <input class="button" type="submit" name="selectUser" value=" search ">
  <?php if (Permission::has('specimensHistory')):    // only users with this right may also download the history ?>
    <input class="button" type="image" onclick="document.location.href='listSpecimensExport.php?select=user&type=xlsx';return false;" name="userXLSX" src="webimages/disk.png" title="download user Labels XLS">
  <?php endif; ?>
</td>
</tr></table>
</form>

<hr>
<form action="<?php echo $_SERVER['PHP_SELF']; ?>" method="POST" name="f">
<?php
$error = false;
if ($_SESSION['sType'] == 1) {  // list specimens
    if ($swBatch) {
        $batchValue = array();
        $batchText = array();
        $sql = "SELECT remarks, date_supplied, batchID, batchnumber, source_code
                FROM api.tbl_api_batches
                 LEFT JOIN herbarinput.meta ON api.tbl_api_batches.sourceID_fk = herbarinput.meta.source_id
                WHERE sent = '0'";
        if (!Permission::has('batchAdmin')) $sql .= " AND api.tbl_api_batches.sourceID_fk = " . $_SESSION['sid'];  // check right and sourceID
        $sql .= " ORDER BY source_code, batchnumber, date_supplied DESC";
        $result = dbi_query($sql);
        while ($row = mysqli_fetch_array($result)) {
            $batchValue[] = $row['batchID'];
            $batchNr = " <" . (($row['source_code']) ? $row['source_code'] . "-" : "") . $row['batchnumber'] . "> ";
            $batchText[] = $newbatchText[] = $row['date_supplied'] . "$batchNr (" . htmlspecialchars(trim($row['remarks'])) . ")";
        }
        if (isset($_POST['selectBatch'])) {
            $batch_id = intval($_POST['batch']);
            $idList = array();
            foreach ($_POST as $key => $value) {
                if (substr($key, 0, 11) == "batch_spec_" && $value) {
                    $id = intval(substr($key, 11));

                    $blocked = false;
                    if (!Permission::has('batchAdmin')) {
                        $row = dbi_query("SELECT source_id
                                          FROM tbl_specimens, tbl_management_collections
                                          WHERE tbl_specimens.collectionID = tbl_management_collections.collectionID
                                           AND specimen_ID = '$id'")->fetch_array();
                        if ($row['source_id'] != $_SESSION['sid']) {
                            $blocked = true;
                        }
                    }

                    if (!$blocked) {
                        dbi_query("INSERT INTO api.tbl_api_specimens SET
                                    specimen_ID = '$id',
                                    batchID_fk = '$batch_id'");
                    }

                    // update or insert into update_tbl_api_units
                    $res = Api::update_tbl_api_units($id);
                    Api::update_tbl_api_units_identifications($id);
                    Api::garbageCollection($id);
                    if (!$res) {
                        $error = true;
                        array_push($idList, $id);
                    }
      	        }
            }
        }
        echo "<table><tr><td>\n<select name=\"batch\">\n";
        for ($i = 0; $i < count($batchValue); $i++) {
            echo "  <option value=\"" . $batchValue[$i] . "\">" . htmlspecialchars($batchText[$i]) . "</option>\n";
        }
        echo "</select>\n</td><td>\n"
           . "<input class=\"button\" type=\"submit\" name=\"selectBatch\" value=\" insert selected specimen \">\n"
           . "</td><td style=\"width: 3em\">&nbsp;</td><td>\n"
           . "<input class=\"button\" type=\"button\" value=\" check all \" onclick=\"check_all()\">\n"
           . "</td></tr></table>\n<p>\n";
    }
    ?>
    <div style="width: 100%;">
        <div class="specimen_pagination_row" style="display: flex; flex-wrap: wrap; align-items: center; gap: 1em; justify-content: space-between; margin-bottom: 0.5em;">
            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 1em;">
                <div class='specimen_pagination'></div>
                <div id='specimen_total_count' style="font-weight: bold;"></div>
            </div>
            <div>
                <label for="items_per_page" style="margin-right: 0.5em;">Items per page:</label>
                <select id="items_per_page" onchange="changeItemsPerPage();">
                    <option value="10" <?php echo ($_SESSION['sItemsPerPage'] == 10) ? 'selected' : ''; ?>>10</option>
                    <option value="30" <?php echo ($_SESSION['sItemsPerPage'] == 30) ? 'selected' : ''; ?>>30</option>
                    <option value="50" <?php echo ($_SESSION['sItemsPerPage'] == 50) ? 'selected' : ''; ?>>50</option>
                    <option value="100" <?php echo ($_SESSION['sItemsPerPage'] == 100) ? 'selected' : ''; ?>>100</option>
                </select>
            </div>
        </div>
        <div id='specimen_entries' style='padding-top: 15px; padding-bottom: 15px;'><div style="text-align: center;"><img src="webimages/loader.gif"></div></div>
        <div class="specimen_pagination_row" style="display: flex; flex-wrap: wrap; align-items: center; gap: 1em; justify-content: space-between; margin-top: 0.5em;">
            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 1em;">
                <div class='specimen_pagination'></div>
                <div id='specimen_total_count_bottom' style="font-weight: bold;"></div>
            </div>
            <div></div>
        </div>
    </div>
    <script type="text/javascript">
        var initialListPage = <?php echo intval($_SESSION['sCurrentSpecimenPage'] ?? 0); ?>;
        var currentListPage = initialListPage;

        var currentItemsPerPage = parseInt($('#items_per_page').val(), 10) || 10;

        function listSpecimens(page) {
            if (typeof page === 'undefined' || page === null) {
                page = initialListPage;
            }
            initialListPage = page;
            currentListPage = page;
            currentItemsPerPage = parseInt($('#items_per_page').val(), 10) || currentItemsPerPage;
            jaxon_listSpecimens(page, true, $('#items_per_page').val());
        }

        function changeItemsPerPage() {
            var newItemsPerPage = parseInt($('#items_per_page').val(), 10) || 10;
            var firstIndex = currentListPage * currentItemsPerPage;
            var newPage = Math.floor(firstIndex / newItemsPerPage);
            currentItemsPerPage = newItemsPerPage;
            listSpecimens(newPage);
        }

        // init pagination
        $(function() {
            listSpecimens(initialListPage);
        });
    </script>
    <?php
} else if ($_SESSION['sType'] == 2) {  // list user activities
    if (intval($_SESSION['sUserID']) >= 0 && strlen(trim($_SESSION['sUserDate'])) > 0) {
        $sql = "SELECT ls.specimenID, ls.updated, ls.timestamp, hu.firstname, hu.surname
                FROM herbarinput_log.log_specimens ls, herbarinput_log.tbl_herbardb_users hu
                WHERE ls.userID = hu.userID ";
        if (intval($_SESSION['sUserID']) > 0) {
            $sql .= "AND ls.userID = '" . intval($_SESSION['sUserID']) . "' ";
        }
        if (strlen(trim($_SESSION['sUserDate']))) {
            $searchDate = dbi_escape_string(trim($_SESSION['sUserDate']));
            $sql .= "AND ls.timestamp BETWEEN '$searchDate' AND ADDDATE('$searchDate','1') ";
        }
        $sql .= "ORDER BY ls.timestamp, hu.surname, hu.firstname";
        $result = dbi_query($sql);
        if (mysqli_num_rows($result) > 0) {
            echo "<table class=\"out\" cellspacing=\"0\">\n";
            echo "<tr class=\"out\">";
            echo "<th class=\"out\">User</th>";
            echo "<th class=\"out\">Timestamp</th>";
            echo "<th class=\"out\">specimenID</th>";
            echo "<th class=\"out\">updated</th>";
            echo "</tr>\n";
            $nr = 1;
            while ($row = mysqli_fetch_array($result)) {
                $linkList[$nr] = $row['specimenID'];
                echo "<tr class=\"" . (($nrSel == $nr) ? "outMark" : "out") . "\">"
                   . "<td class=\"out\">" . htmlspecialchars($row['firstname'] . " " . $row['surname']) . "</td>"
                   . "<td class=\"out\">" . htmlspecialchars($row['timestamp']) . "</td>"
                   . "<td class=\"out\">"
                   .  "<a href=\"editSpecimens.php?sel=" . htmlentities("<" . $row['specimenID'] . ">") . "&nr=$nr\">"
                   .  htmlspecialchars($row['specimenID']) . "</a></td>"
                   . "<td class=\"out\">" . (($row['updated']) ? "updated" : "") . "</td>"
                   . "</tr>\n";
                $nr++;
            }
            $linkList[0] = $nr - 1;
            $_SESSION['sLinkList'] = $linkList;
            echo "</table>\n";
        } else {
            echo "<b>nothing found!</b>\n";
        }
    } else {
        echo "<b>result is empty!</b>\n";
    }
} else if ($_SESSION['sType'] == 3) {  // change label settings
    if (strlen(trim($_SESSION['sLabelDate'])) > 0) {
        echo "<input type=\"button\" class=\"button\" value=\" set all \" onclick=\"jaxon_setAll()\"> ".
             "<input type=\"button\" class=\"button\" value=\" clear all \" onclick=\"jaxon_clearAll()\"> ".
             "<input type=\"button\" class=\"button\" value=\"make PDF (Type map Labels)\" id=\"btMakeTypeLabelMapPdf\" onClick=\"showPDF('typeMap')\"> ".
             "<input type=\"button\" class=\"button\" value=\"make PDF (Type spec Labels)\" id=\"btMakeTypeLabelSpecPdf\" onClick=\"showPDF('typeSpec')\"> ".
             "<input type=\"button\" class=\"button\" value=\"make PDF (barcode Labels)\" id=\"btMakeBarcodeLabelPdf\" onClick=\"showPDF('barcode')\" >".
             "<input type=\"button\" class=\"button\" value=\"make PDF (standard Labels)\" id=\"btMakeStandardLabelPdf\" onClick=\"showPDF('std')\"\n>";
        echo "<p>\n";

        $searchDate = dbi_escape_string(trim($_SESSION['sLabelDate']));
        $sql = "SELECT ls.specimenID, s.typusID, s.taxonID, l.label,
                 tg.genus,
                 ta.author, ta1.author author1, ta2.author author2, ta3.author author3,
                 ta4.author author4, ta5.author author5,
                 te.epithet, te1.epithet epithet1, te2.epithet epithet2, te3.epithet epithet3,
                 te4.epithet epithet4, te5.epithet epithet5,
                 c.Sammler, c2.Sammler_2, ss.series, s.series_number, s.Nummer, s.alt_number,
                 IF(s.Datum2 IS NULL OR s.Datum2 = '' OR s.Datum2 = s.Datum, s.Datum,
                    CONCAT(s.Datum, ' - ', s.Datum2)) AS Datum,
                 s.Datum AS DatumStart,
                 s.Datum2 AS DatumEnd,
                 s.HerbNummer, mc.collection, mc.coll_short
                FROM (herbarinput_log.log_specimens ls, tbl_tax_species ts, tbl_tax_genera tg, tbl_management_collections mc, tbl_specimens s)
                 LEFT JOIN tbl_labels l ON (ls.specimenID = l.specimen_ID AND ls.userID = l.userID)
                 LEFT JOIN tbl_typi t ON t.typusID = s.typusID
                 LEFT JOIN tbl_specimens_series ss ON ss.seriesID = s.seriesID
                 LEFT JOIN tbl_collector c ON c.SammlerID = s.SammlerID
                 LEFT JOIN tbl_collector_2 c2 ON c2.Sammler_2ID = s.Sammler_2ID
                 LEFT JOIN tbl_tax_authors ta ON ta.authorID = ts.authorID
                 LEFT JOIN tbl_tax_authors ta1 ON ta1.authorID = ts.subspecies_authorID
                 LEFT JOIN tbl_tax_authors ta2 ON ta2.authorID = ts.variety_authorID
                 LEFT JOIN tbl_tax_authors ta3 ON ta3.authorID = ts.subvariety_authorID
                 LEFT JOIN tbl_tax_authors ta4 ON ta4.authorID = ts.forma_authorID
                 LEFT JOIN tbl_tax_authors ta5 ON ta5.authorID = ts.subforma_authorID
                 LEFT JOIN tbl_tax_epithets te ON te.epithetID = ts.speciesID
                 LEFT JOIN tbl_tax_epithets te1 ON te1.epithetID = ts.subspeciesID
                 LEFT JOIN tbl_tax_epithets te2 ON te2.epithetID = ts.varietyID
                 LEFT JOIN tbl_tax_epithets te3 ON te3.epithetID = ts.subvarietyID
                 LEFT JOIN tbl_tax_epithets te4 ON te4.epithetID = ts.formaID
                 LEFT JOIN tbl_tax_epithets te5 ON te5.epithetID = ts.subformaID
                WHERE ls.specimenID = s.specimen_ID
                 AND ts.taxonID = s.taxonID
                 AND tg.genID = ts.genID
                 AND mc.collectionID = s.collectionID
                 AND ls.userID = '" . intval($_SESSION['uid']) . "'
                 AND ls.timestamp BETWEEN '$searchDate' AND ADDDATE('$searchDate','1')
                GROUP BY ls.specimenID
                ORDER BY ".$_SESSION['sOrder'];
        $result = dbi_query($sql);
        if (mysqli_num_rows($result) > 0) {
            echo "<table class=\"out\" cellspacing=\"0\">\n";
            echo "<tr class=\"out\">";
            echo "<th class=\"out\">"
               . "<a href=\"" . $_SERVER['PHP_SELF'] . "?order=a\">Taxon</a>" . Display::sortItem($_SESSION['sOrTyp'], 1) . "</th>";
            echo "<th class=\"out\">"
               . "<a href=\"" . $_SERVER['PHP_SELF'] . "?order=b\">Collector</a>" . Display::sortItem($_SESSION['sOrTyp'], 2) . "</th>";
            echo "<th class=\"out\">"
               . "<a href=\"" . $_SERVER['PHP_SELF'] . "?order=e\">Coll.</a>" . Display::sortItem($_SESSION['sOrTyp'], 5) . "</th>";
            echo "<th class=\"out\">Type map Label</th>";
            echo "<th class=\"out\">Type spec Label</th>";
            echo "<th class=\"out\">Barcode Label</th>";
            echo "<th class=\"out\">Standard Label</th>";
            echo "</tr>\n";
            $nr = 1;
            while ($row = mysqli_fetch_array($result)) {
                $linkList[$nr] = $id = $row['specimenID'];
                echo "<tr class=\"" . (($nrSel == $nr) ? "outMark" : "out") . "\">\n";
                echo "<td class=\"out\"><a href=\"editSpecimens.php?sel=" . htmlentities("<$id>") . "&nr=$nr\">" . htmlspecialchars(Display::taxonWithHybrids($row['taxonID'])) . "</a></td>\n";
                echo "<td class=\"out\">" . htmlspecialchars(collectorItem($row)) . "</td>\n";
                echo "<td class=\"outCenter\" title=\"" . htmlspecialchars($row['collection']) . "\">"
                   . htmlspecialchars($row['coll_short']) . " " . htmlspecialchars($row['HerbNummer']) . "</td>\n";
                if ($row['typusID']) {
                    echo "<td class=\"outCenter\">"
                       .   "<input type=\"checkbox\" id=\"cbTypeLabelMap_$id\"" . (($row['label'] & 0x1) ? " checked" : "")
                       .     " onChange=\"toggleLabelWrapper(1,'$id')\">"
                       . "</td>\n";
                    echo "<td class=\"outCenter\">"
                       .   "<input type=\"checkbox\" id=\"cbTypeLabelSpec_$id\"" . (($row['label'] & 0x2) ? " checked" : "")
                       .     " onChange=\"toggleLabelWrapper(2,'$id')\">"
                       . "</td>\n";
                } else {
                    echo "<td class=\"out\"></td>\n";
                    echo "<td class=\"out\"></td> \n";
                }
                echo "<td class=\"outCenter\">"
                   .   "<input type=\"checkbox\" id=\"cbBarcodeLabel_$id\"" . (($row['label'] & 0x4) ? " checked" : "")
                   .     " onChange=\"toggleLabelWrapper(3,'$id')\">"
                   . "</td>\n";
                echo "<td class=\"outCenter\">"
                   .   "<input style=\"width: 1em;\" type=\"text\" name=\"inpSL_$id\" id=\"inpSL_$id\" maxlength=\"1\" "
                   .     "value=\"" . (($row['label'] & 0xf0) / 16) . "\" onkeyup=\"updtLabelWrapper('$id',document.f.inpSL_$id.value)\">"
                   . "</td>"
                   . "</tr>\n";
                $nr++;
            }
            $linkList[0] = $nr - 1;
            $_SESSION['sLinkList'] = $linkList;
            echo "</table>\n";
        } else {
            echo "<b>nothing found!</b>\n";
        }
    } else {
        echo "<b>select date!!</b>\n";
    }
}


if ($error) {
    echo "<script type=\"text/javascript\" language=\"JavaScript\">\n"
       . "  alert('Update/Insert of the following specimenIDs blocked:\\n" . implode(", ", $idList) . "');\n"
       . "</script>\n";
}
?>
</form>
</body>
</html>
