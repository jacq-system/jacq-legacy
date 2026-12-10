<?php

require __DIR__ . '/../vendor/autoload.php';

use Jacq\Services\HybridFormula;
use Jacq\Services\Display;

function checkHybrid($condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$parents = [['Salix alba', 'Salix alba L.'], ['Salix fragilis', 'Salix fragilis L.'], ['Salix pentandra']];
$three = HybridFormula::parse('Salix alba × fragilis x Salix pentandra');
checkHybrid($three === ['Salix alba', 'Salix fragilis', 'Salix pentandra'], 'Abbreviated three-parent formula');
checkHybrid(HybridFormula::matches($three, $parents), 'Three parents match in order');
checkHybrid(!HybridFormula::matches(array_slice($three, 0, 2), $parents), 'Two and three parents differ');
checkHybrid(!HybridFormula::matches(array_reverse($three), $parents), 'Parent order matters');
checkHybrid(HybridFormula::matches(HybridFormula::parse('Salix alba L. x fragilis L.'), array_slice($parents, 0, 2)), 'Author names');
checkHybrid(!HybridFormula::matches(HybridFormula::parse('Salix alba x pentandra'), array_slice($parents, 0, 2)), 'Different second parent');
checkHybrid(HybridFormula::parse('Salix x fragilis') === null, 'Named hybrids are not parent formulas');
checkHybrid(HybridFormula::parse('Salix alba x fragilis x pentandra x caprea') === null, 'Unsupported fourth parent');

echo "Hybrid formula checks passed.\n";

// Optional read-only integration test against the configured JACQ database.
if (in_array('--integration', $argv, true)) {
    $_SESSION['username'] = 'hybrid-test';
    $_SESSION['uid'] = 1;
    $_SERVER['PHP_SELF'] = __FILE__;
    require __DIR__ . '/../inc/connect.php';
    $source = file_get_contents(__DIR__ . '/../import/importSpecimens.php');
    $start = strpos($source, 'function getTaxon(');
    $end = strpos($source, '/** Describe differences between a TaxaMatch suggestion', $start);
    if ($start === false || $end === false) {
        throw new RuntimeException('Import matching functions not found');
    }
    eval('use Jacq\\Services\\HybridFormula; use Jacq\\Services\\Display;' . substr($source, $start, $end - $start));
    $expected = [
        'Salix alba x Salix fragilis' => 378535,
        'Salix alba × fragilis × pentandra' => 379929,
    ];
    foreach ($expected as $name => $id) {
        $genusFound = false;
        $matches = findImportTaxonMatches($name, $genusFound);
        checkHybrid($genusFound && count($matches) === 1 && $matches[0]['taxonID'] === $id, "Unexpected database match for $name: " . json_encode($matches));
    }
    $genusFound = false;
    checkHybrid(findImportTaxonMatches('Salix alba x Salix fragilis x Salix caprea', $genusFound) === [], 'Different third parent must not match');
    checkHybrid(str_contains(\Jacq\Services\Display::taxonWithHybrids(379929), 'Salix pentandra'), 'Third parent missing from display');
    $baseQuery = "SELECT si.taxonID FROM (SELECT 5213 taxonID UNION ALL SELECT 378535 UNION ALL SELECT 379929) si
        JOIN tbl_tax_species ts ON ts.taxonID = si.taxonID
        JOIN tbl_tax_genera tg ON tg.genID = ts.genID
        LEFT JOIN tbl_tax_epithets te ON te.epithetID = ts.speciesID
        LEFT JOIN tbl_tax_epithets te1 ON te1.epithetID = ts.subspeciesID
        LEFT JOIN tbl_tax_epithets te2 ON te2.epithetID = ts.varietyID
        LEFT JOIN tbl_tax_epithets te3 ON te3.epithetID = ts.subvarietyID WHERE 1=1";
    $cases = [
        'Salix' => [5213, 378535, 379929],
        'Salix alba' => [5213, 378535, 379929],
        'Salix fragilis' => [378535, 379929],
        'Salix pentandra' => [379929],
        'Salix alba x fragilis' => [378535],
        'Salix alba × fragilis × pentandra' => [379929],
        'Salix alba x fragilis x caprea' => [],
        'Salix alba x fragilis x pentandra x caprea' => [],
    ];
    foreach ($cases as $search => $expectedIds) {
        $query = $baseQuery . \Jacq\Services\SpecimenTaxonSearch::condition($search);
        $result = dbi_query($query);
        checkHybrid($result !== false, "List search query failed for $search");
        $ids = array_map('intval', array_column($result->fetch_all(MYSQLI_ASSOC), 'taxonID'));
        sort($ids);
        sort($expectedIds);
        checkHybrid($ids === $expectedIds, "Unexpected list search for $search: " . json_encode($ids));
    }
    // The regular list applies the same condition to the taxon-only subquery,
    // then uses its IDs for main taxa, type taxa and additional determinations.
    $taxaQuery = "SELECT ts.taxonID FROM tbl_tax_species ts
        JOIN tbl_tax_genera tg ON tg.genID = ts.genID
        JOIN tbl_tax_families tf ON tf.familyID = tg.familyID
        LEFT JOIN tbl_tax_epithets te ON te.epithetID = ts.speciesID
        LEFT JOIN tbl_tax_epithets te1 ON te1.epithetID = ts.subspeciesID
        LEFT JOIN tbl_tax_epithets te2 ON te2.epithetID = ts.varietyID
        LEFT JOIN tbl_tax_epithets te3 ON te3.epithetID = ts.subvarietyID WHERE 1=1";
    foreach (['Salix alba x fragilis' => 378535, 'Salix alba x fragilis x pentandra' => 379929] as $search => $expectedId) {
        $result = dbi_query($taxaQuery . \Jacq\Services\SpecimenTaxonSearch::condition($search));
        checkHybrid($result !== false, 'Regular list taxon subquery failed');
        $ids = array_map('intval', array_column($result->fetch_all(MYSQLI_ASSOC), 'taxonID'));
        checkHybrid($ids === [$expectedId], "Unexpected regular list taxon IDs for $search");
    }
    $specimenQuery = "SELECT si.specimen_ID FROM tbl_specimens_import si
        JOIN tbl_tax_species ts ON ts.taxonID = si.taxonID
        JOIN tbl_tax_genera tg ON tg.genID = ts.genID
        LEFT JOIN tbl_tax_epithets te ON te.epithetID = ts.speciesID
        LEFT JOIN tbl_tax_epithets te1 ON te1.epithetID = ts.subspeciesID
        LEFT JOIN tbl_tax_epithets te2 ON te2.epithetID = ts.varietyID
        LEFT JOIN tbl_tax_epithets te3 ON te3.epithetID = ts.subvarietyID
        WHERE si.specimen_ID = 1269979";
    foreach (['Salix alba', 'Salix fragilis', 'Salix alba x fragilis'] as $search) {
        $result = dbi_query($specimenQuery . \Jacq\Services\SpecimenTaxonSearch::condition($search));
        checkHybrid($result !== false && $result->num_rows === 1, "Specimen 1269979 not found for $search");
    }
    echo "Database integration checks passed.\n";
}
