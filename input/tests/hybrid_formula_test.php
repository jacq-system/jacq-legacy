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
    echo "Database integration checks passed.\n";
}
