<?php

namespace Jacq\Services;

use RuntimeException;

/** Builds a taxon filter shared by the specimen and specimen import lists. */
class SpecimenTaxonSearch
{
    public static function condition(string $search): string
    {
        $search = trim($search);
        if ($search === '') {
            return '';
        }
        $parts = HybridFormula::parse($search);
        if ($parts !== null) {
            $ids = self::formulaIds($parts);
            return $ids ? ' AND ts.taxonID IN (' . implode(',', $ids) . ')' : ' AND 1=0';
        }
        $formulaPieces = preg_split('/\s+[xX]\s+|\s*×\s*/u', $search);
        if (count($formulaPieces) > 3 && preg_match('/^\p{Lu}[\p{L}-]*\s+\p{Ll}/u', trim($formulaPieces[0]))) {
            return ' AND 1=0';
        }

        $words = preg_split('/\s+/u', $search);
        $genus = \dbi_escape_string($words[0]);
        $epithet = isset($words[1]) ? \dbi_escape_string($words[1]) : null;
        $ordinary = "tg.genus LIKE '$genus%'";
        $parent = "pg.genus LIKE '$genus%'";
        if ($epithet !== null) {
            $ordinary .= " AND (te.epithet LIKE '$epithet%' OR te1.epithet LIKE '$epithet%' OR te2.epithet LIKE '$epithet%' OR te3.epithet LIKE '$epithet%')";
            $parent .= " AND (pe.epithet LIKE '$epithet%' OR pe1.epithet LIKE '$epithet%' OR pe2.epithet LIKE '$epithet%' OR pe3.epithet LIKE '$epithet%')";
        }
        return " AND (($ordinary) OR EXISTS (
            SELECT 1 FROM tbl_tax_hybrids h
            JOIN tbl_tax_species p ON p.taxonID IN (h.parent_1_ID, h.parent_2_ID, h.parent_3_ID)
            JOIN tbl_tax_genera pg ON pg.genID = p.genID
            LEFT JOIN tbl_tax_epithets pe ON pe.epithetID = p.speciesID
            LEFT JOIN tbl_tax_epithets pe1 ON pe1.epithetID = p.subspeciesID
            LEFT JOIN tbl_tax_epithets pe2 ON pe2.epithetID = p.varietyID
            LEFT JOIN tbl_tax_epithets pe3 ON pe3.epithetID = p.subvarietyID
            WHERE h.taxon_ID_fk = ts.taxonID AND $parent
        ))";
    }

    private static function formulaIds(array $parts): array
    {
        $first = explode(' ', $parts[0], 3);
        $result = \dbi_query('SELECT h.taxon_ID_fk, h.parent_1_ID, h.parent_2_ID, h.parent_3_ID
            FROM tbl_tax_hybrids h
            JOIN tbl_tax_species p ON p.taxonID = h.parent_1_ID
            JOIN tbl_tax_genera g ON g.genID = p.genID
            JOIN tbl_tax_epithets e ON e.epithetID = p.speciesID
            WHERE g.genus = ' . \quoteString($first[0]) . ' AND e.epithet = ' . \quoteString($first[1]));
        if ($result === false) {
            throw new RuntimeException('Unable to search hybrid formulas.');
        }
        $ids = [];
        $nameCache = [];
        while ($row = $result->fetch_assoc()) {
            if (empty($row['parent_1_ID']) || empty($row['parent_2_ID'])) {
                continue;
            }
            $parents = array_values(array_filter([$row['parent_1_ID'], $row['parent_2_ID'], $row['parent_3_ID']], static fn($id) => (int)$id > 0));
            if (count($parents) !== count($parts)) {
                continue;
            }
            $names = [];
            foreach ($parents as $id) {
                $id = (int)$id;
                if (!isset($nameCache[$id])) {
                    $nameCache[$id] = self::parentNames($id);
                }
                $names[] = $nameCache[$id];
            }
            if (HybridFormula::matches($parts, $names)) {
                $ids[] = (int)$row['taxon_ID_fk'];
            }
        }
        return array_values(array_unique($ids));
    }

    private static function parentNames(int $id): array
    {
        // Match the import's full and author-free legacy names as well as the display name.
        $result = \dbi_query("SELECT g.genus,
            e.epithet e0, e1.epithet e1, e2.epithet e2, e3.epithet e3, e4.epithet e4, e5.epithet e5,
            a.author a0, a1.author a1, a2.author a2, a3.author a3, a4.author a4, a5.author a5
            FROM tbl_tax_species p
            LEFT JOIN tbl_tax_genera g ON g.genID = p.genID
            LEFT JOIN tbl_tax_epithets e ON e.epithetID = p.speciesID
            LEFT JOIN tbl_tax_epithets e1 ON e1.epithetID = p.subspeciesID
            LEFT JOIN tbl_tax_epithets e2 ON e2.epithetID = p.varietyID
            LEFT JOIN tbl_tax_epithets e3 ON e3.epithetID = p.subvarietyID
            LEFT JOIN tbl_tax_epithets e4 ON e4.epithetID = p.formaID
            LEFT JOIN tbl_tax_epithets e5 ON e5.epithetID = p.subformaID
            LEFT JOIN tbl_tax_authors a ON a.authorID = p.authorID
            LEFT JOIN tbl_tax_authors a1 ON a1.authorID = p.subspecies_authorID
            LEFT JOIN tbl_tax_authors a2 ON a2.authorID = p.variety_authorID
            LEFT JOIN tbl_tax_authors a3 ON a3.authorID = p.subvariety_authorID
            LEFT JOIN tbl_tax_authors a4 ON a4.authorID = p.forma_authorID
            LEFT JOIN tbl_tax_authors a5 ON a5.authorID = p.subforma_authorID
            WHERE p.taxonID = $id");
        if ($result === false) {
            throw new RuntimeException('Unable to search hybrid parents.');
        }
        $row = $result->fetch_assoc();
        if (!$row) {
            return [];
        }
        $full = $plain = $row['genus'];
        foreach ([' ', ' subsp. ', ' var. ', ' subvar. ', ' forma ', ' subf. '] as $i => $rank) {
            if (!empty($row['e' . $i])) {
                $plain .= $rank . $row['e' . $i];
                $full .= $rank . $row['e' . $i] . ' ' . ($row['a' . $i] ?? '');
            }
        }
        return [Display::taxon($id), $full, $plain];
    }
}
