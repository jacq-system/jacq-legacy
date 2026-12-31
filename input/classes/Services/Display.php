<?php

namespace Jacq\Services;

use Exception;
use Jacq\PdoAccess;

class Display
{

    /**
     * returns a formatted taxon-string when given a valid taxon-ID
     *
     * @param int|string $taxonID taxon-ID
     * @param bool $withSeperator [optional] adds a seperator after genus and epithet (default no)
     * @param bool $withDT [optional] adds the DallaTorre information (default no)
     * @param bool $withID [optional] adds the taxonID between brackets at the end (default no)
     * @return string formatted taxon-string
     */
    public static function taxon(int|string $taxonID, bool $withSeperator = false, bool $withDT = false, bool $withID = false): string
    {
        try {
            $db = PdoAccess::ConnectTo('INPUT');

            // herbar_view.GetScientificName with optional seperator, Dalla Torre and ID
            $dbst = $db->prepare("SELECT vt.`taxonID`, vt.`genus`, vt.`author_g`, vt.`DallaTorreIDs`, vt.`DallaTorreZusatzIDs`, 
                                   vt.`epithet`, vt.`author`, vt.`epithet1`, vt.`author1`,vt.`epithet2`, vt.`author2`, 
                                   vt.`epithet3`, vt.`author3`, vt.`epithet4`, vt.`author4`, vt.`epithet5`, vt.`author5`, vt.`rank_abbr`
                                  FROM `herbar_view`.`view_taxon` vt
                                  WHERE vt.`taxonID` = :taxonID");
            $dbst->execute(array(":taxonID" => intval($taxonID)));
            $row = $dbst->fetch();

            if (empty($row)) {  // unknown taxon-ID
                return "";
            }

            if (empty($row['epithet']) && empty($row['epithet1']) && empty($row['epithet2']) && empty($row['epithet3']) && empty($row['epithet4']) && empty($row['epithet5'])) {
                $ret = $row['genus'] . (($withSeperator) ? chr(194) . chr(183) : "") . " " . $row['author_g'];
            } else {
                $ret = $row['genus'] . " " . $row['epithet'] . (($withSeperator) ? chr(194) . chr(183) : "") . " ";
                $namePart2 = $author = "";
                if ($row['epithet']) {
                    $author = $row['author'];
                }
                if ($row['epithet1']) {
                    $namePart2 = $row['rank_abbr'] . " " . $row['epithet1'];
                    $author    = (empty($row['author1']) && $row['epithet1'] == $row['epithet']) ? $row['author'] : $row['author1'];
                }
                if ($row['epithet2']) {
                    $namePart2 = $row['rank_abbr'] . " " . $row['epithet2'];
                    $author    = (empty($row['author2']) && $row['epithet2'] == $row['epithet']) ? $row['author'] : $row['author2'];
                }
                if ($row['epithet3']) {
                    $namePart2 = $row['rank_abbr'] . " " . $row['epithet3'];
                    $author    = (empty($row['author3']) && $row['epithet3'] == $row['epithet']) ? $row['author'] : $row['author3'];
                }
                if ($row['epithet4']) {
                    $namePart2 = $row['rank_abbr'] . " " . $row['epithet4'];
                    $author    = (empty($row['author4']) && $row['epithet4'] == $row['epithet']) ? $row['author'] : $row['author4'];
                }
                if ($row['epithet5']) {
                    $namePart2 = $row['rank_abbr'] . " " . $row['epithet5'];
                    $author    = (empty($row['author5']) && $row['epithet5'] == $row['epithet']) ? $row['author'] : $row['author5'];
                }
                $ret .= $namePart2 . " " . $author;
            }
    //        $dbst = $db->prepare("SELECT taxonID, tg.genus, tg.DallaTorreIDs, tg.DallaTorreZusatzIDs,
    //                               ta.author  author0,  ta1.author  author1,  ta2.author  author2,  ta3.author  author3,  ta4.author  author4,  ta5.author  author5,
    //                               te.epithet epithet0, te1.epithet epithet1, te2.epithet epithet2, te3.epithet epithet3, te4.epithet epithet4, te5.epithet epithet5
    //                              FROM tbl_tax_species ts
    //                               LEFT JOIN tbl_tax_authors ta ON ta.authorID = ts.authorID
    //                               LEFT JOIN tbl_tax_authors ta1 ON ta1.authorID = ts.subspecies_authorID
    //                               LEFT JOIN tbl_tax_authors ta2 ON ta2.authorID = ts.variety_authorID
    //                               LEFT JOIN tbl_tax_authors ta3 ON ta3.authorID = ts.subvariety_authorID
    //                               LEFT JOIN tbl_tax_authors ta4 ON ta4.authorID = ts.forma_authorID
    //                               LEFT JOIN tbl_tax_authors ta5 ON ta5.authorID = ts.subforma_authorID
    //                               LEFT JOIN tbl_tax_epithets te ON te.epithetID = ts.speciesID
    //                               LEFT JOIN tbl_tax_epithets te1 ON te1.epithetID = ts.subspeciesID
    //                               LEFT JOIN tbl_tax_epithets te2 ON te2.epithetID = ts.varietyID
    //                               LEFT JOIN tbl_tax_epithets te3 ON te3.epithetID = ts.subvarietyID
    //                               LEFT JOIN tbl_tax_epithets te4 ON te4.epithetID = ts.formaID
    //                               LEFT JOIN tbl_tax_epithets te5 ON te5.epithetID = ts.subformaID
    //                               LEFT JOIN tbl_tax_genera tg ON tg.genID = ts.genID
    //                              WHERE taxonID = :taxonID");
    //        $dbst->execute(array(":taxonID" => $taxonID));
    //        $row = $dbst->fetch();
    //
    //        $ret = $row['genus'];
    //        if ($row['epithet0']) { $ret .= " "          .$row['epithet0'] . (($withSeperator) ? chr(194) . chr(183) : "") . " " . $row['author0']; }
    //        if ($row['epithet1']) { $ret .= " subsp. "   .$row['epithet1'] . " " . $row['author1']; }
    //        if ($row['epithet2']) { $ret .= " var. "     .$row['epithet2'] . " " . $row['author2']; }
    //        if ($row['epithet3']) { $ret .= " subvar. "  .$row['epithet3'] . " " . $row['author3']; }
    //        if ($row['epithet4']) { $ret .= " forma "    .$row['epithet4'] . " " . $row['author4']; }
    //        if ($row['epithet5']) { $ret .= " subforma " .$row['epithet5'] . " " . $row['author5']; }

            if ($withDT) {
                $ret .= " " . $row['DallaTorreIDs'] . $row['DallaTorreZusatzIDs'];
            }
            if ($withID) {
                $ret .= " <" . $row['taxonID'] . ">";
            }

            return $ret;
        }
        catch (Exception $e) {
            error_log("SEVERE SQL-ERROR IN CLASS. USER-ID = {$_SESSION['uid']}\n" . $e->__toString());
        }
        return "";
    }

    /**
     * returns either a formatted hybrid-taxon-string (if taxon is a hybrid)
     * or a normal taxon-string (if taxon isn't a hybrid) when given a taxon-ID
     *
     * @param int|string $taxonID taxon-ID
     * @param bool $withSeperator [optional] adds a seperator after genus and epithet (default no)
     * @param bool $withID [optional] adds the taxonID between brackets at the end (default no)
     * @return string formatted taxon-string
     */
    public static function taxonWithHybrids(int|string $taxonID, bool $withSeperator = false, bool $withID = false): string
    {
        try {
            $db = PdoAccess::ConnectTo('INPUT');

            $dbst = $db->prepare("SELECT taxon_ID_fk, parent_1_ID, parent_2_ID, parent_3_ID
                                  FROM tbl_tax_hybrids
                                  WHERE taxon_ID_fk = :taxonID");
            $dbst->execute(array(":taxonID" => intval($taxonID)));
            $rows = $dbst->fetchAll();
            if (count($rows) > 0) {
                $name = self::taxon($rows[0]['parent_1_ID'], $withSeperator) . " x " . self::taxon($rows[0]['parent_2_ID']);
                if (!empty($rows[0]['parent_3_ID'])) {
                    $name .= " x " . self::taxon($rows[0]['parent_3_ID']);
                }
                return $name . (($withID) ? " <" . $rows[0]['taxon_ID_fk'] . ">" : "");
            } else {
                return self::taxon($taxonID, $withSeperator, false, $withID);
            }
        }
        catch (Exception $e) {
            error_log("SEVERE SQL-ERROR IN CLASS. USER-ID = {$_SESSION['uid']}\n" . $e->__toString());
        }
        return "";
    }

    /**
     * returns a formatted protolog-string when given a valid citation-ID
     *
     * @param int|string|null $citationID citation-ID
     * @param bool $withID adds the citationID between brackets at the end (default no)
     * @return string formatted protolog-string
     */
    public static function protolog(int|string|null $citationID, bool $withID = false): string
    {
        try {
            $db = PdoAccess::ConnectTo('INPUT');

            $dbst = $db->prepare("SELECT citationID, suptitel, le.autor as editor, la.autor, l.periodicalID, lp.periodical, vol, part, jahr, pp
                                  FROM tbl_lit l
                                   LEFT JOIN tbl_lit_periodicals lp ON lp.periodicalID = l.periodicalID
                                   LEFT JOIN tbl_lit_authors le ON le.autorID = l.editorsID
                                   LEFT JOIN tbl_lit_authors la ON la.autorID = l.autorID
                                  WHERE citationID = :citationID");
            $dbst->execute(array(":citationID" => $citationID));
            $row = $dbst->fetch();

            if (!empty($row)) {
                $ret = $row['autor'] . " (" . substr($row['jahr'], 0, 4) . ")";
                if ($row['suptitel']) {
                    $ret .= " in " . $row['editor'] . ": " . $row['suptitel'];
                }
                if ($row['periodicalID']) {
                    $ret .= " " . $row['periodical'];
                }
                $ret .= " " . $row['vol'];
                if ($row['part']) {
                    $ret .= " (" . $row['part'] . ")";
                }
                $ret .= ": " . $row['pp'] . ".";
                if ($withID) {
                    $ret .= " <" . $row['citationID'] . ">";
                }

                return $ret;
            }
        }
        catch (Exception $e) {
            error_log("SEVERE SQL-ERROR IN CLASS. USER-ID = {$_SESSION['uid']}\n" . $e->__toString());
        }

        return "";
    }

    /**
     * returns a formatted synonymy-reference-string when given a valid synonym-ID
     *
     * @param int|string $synonymID synonym-ID
     * @return string formatted synonymy-reference-string
     */
    public static function SynonymyReference(int|string $synonymID): string
    {
        try {
            $db = PdoAccess::ConnectTo('INPUT');

            $dbst = $db->prepare("SELECT source, source_citationID, source_person_ID, source_serviceID 
                                  FROM tbl_tax_synonymy 
                                  WHERE tax_syn_ID =:synonymID");
            $dbst->execute(array(":synonymID" => $synonymID));
            $row = $dbst->fetch();

            if (!empty($row)) {
                if ($row['source'] == 'literature') {
                    return self::protolog($row['source_citationID'], true);
                } elseif ($row['source'] == 'service') {
                    $dbst2 = $db->prepare("SELECT serviceID, name FROM tbl_nom_service WHERE serviceID = :serviceID");
                    $dbst2->execute(array(":serviceID" => $row['source_serviceID']));
                    $row2 = $dbst2->fetch();

                    return (!empty($row2)) ? "{$row2['name']} <{$row2['serviceID']}>" : "";
                } elseif ($row['source'] == 'person'){
                    $dbst2 = $db->prepare("SELECT person_ID, p_familyname, p_firstname, p_birthdate, p_death FROM tbl_person WHERE person_ID = :person_ID");
                    $dbst2->execute(array(":person_ID" => $row['source_person_ID']));
                    $row2 = $dbst2->fetch();
                    return (!empty($row2)) ? "{$row2['p_familyname']}, {$row2['p_firstname']} ({$row2['p_birthdate']} - {$row2['p_death']} <{$row2['person_ID']}>" : "";
                }
            }
        } catch (Exception $e) {
            error_log("SEVERE SQL-ERROR IN CLASS. USER-ID = {$_SESSION['uid']}\n" . $e->__toString());
        }
        return "";
    }

    /**
     * returns a formatted sort-string
     *
     * @param int|string $typ type of sort-item, "==$id" for ascending, "==-$id" for descending
     * @param int|string $id id of sort-item
     * @return string formatted sort-string
     */
    public static function sortItem(int|string $typ, int|string $id): string
    {
        if ($typ == $id) {
            return "&nbsp;&nbsp;v";
        } else if ($typ == -$id) {
            return "&nbsp;&nbsp;^";
        } else {
            return "&nbsp;&nbsp;";
        }
    }

}
