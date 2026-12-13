<?php
/**
 * Tests du lecteur de fichiers FBA, sans dépendance externe.
 * Lancer : php tests/ParserTest.php
 */
require __DIR__ . '/../classes/FbaShipmentParser.php';

$failures = 0;
$assertions = 0;

function check($cond, $label)
{
    global $failures, $assertions;
    ++$assertions;
    if (!$cond) {
        ++$failures;
        echo "ÉCHEC : $label\n";
    }
}

function findLine(array $lines, $sku)
{
    foreach ($lines as $l) {
        if ($l['sku'] === $sku) {
            return $l;
        }
    }

    return null;
}

$parser = new FbaShipmentParser();

// --- TSV « Envoyer à Amazon » ---
$r = $parser->parseFile(__DIR__ . '/fixtures/FBA15MYKBSX9.tsv');
check($r['shipment_id'] === 'FBA15MYKBSX9', 'TSV : numéro d\'expédition');
check($r['shipment_name'] === 'FBA STA (22/11/2026 16:11)-CDG7', 'TSV : nom de l\'expédition');
check(count($r['lines']) === 31, 'TSV : 31 SKU (lu ' . count($r['lines']) . ')');
check($r['total_units'] === 377, 'TSV : 377 unités (lu ' . $r['total_units'] . ')');
check($r['warnings'] === array(), 'TSV : aucun avertissement');
$l = findLine($r['lines'], 'BO2-2-BOB101');
check($l && $l['quantity'] === 50, 'TSV : BO2-2-BOB101 = 50');
check($l && $l['ean'] === '3700651219673', 'TSV : EAN extrait');
check($l && $l['asin'] === 'B00TXEIYDO', 'TSV : ASIN');

// --- CSV « par carton » ---
$r = $parser->parseFile(__DIR__ . '/fixtures/FBA15N1F4S4Z.csv');
check($r['shipment_id'] === 'FBA15N1F4S4Z', 'CSV : numéro d\'expédition');
check($r['shipment_name'] === 'FBA STA (06/12/2026 16:56)-CDG7', 'CSV : nom de l\'expédition');
check(count($r['lines']) === 32, 'CSV : 32 SKU (lu ' . count($r['lines']) . ')');
check($r['total_units'] === 348, 'CSV : 348 unités (lu ' . $r['total_units'] . ')');
check($r['warnings'] === array(), 'CSV : aucun avertissement ' . json_encode($r['warnings'], JSON_UNESCAPED_UNICODE));
$l = findLine($r['lines'], 'BO2-2-BOB101-00-S');
check($l && $l['quantity'] === 30, 'CSV : BO2-2-BOB101-00-S = 30 (total, pas un carton)');
check(findLine($r['lines'], 'ID du carton') === null, 'CSV : le bloc cartons est ignoré');

// --- Variante : point-virgule, Windows-1252, anglais, doublons ---
$csv = "Shipment ID;FBA000TEST\r\nName;Test\r\n\r\nMerchant SKU;Title;Shipped\r\n"
    . "ABC-1;Écharpe, laine;3\r\nABC-2;Bob;1 200\r\nABC-1;Écharpe;2\r\n";
$r = $parser->parseString(mb_convert_encoding($csv, 'Windows-1252', 'UTF-8'));
check($r['shipment_id'] === 'FBA000TEST', 'Variante : numéro d\'expédition');
check(count($r['lines']) === 2, 'Variante : doublons fusionnés');
check(findLine($r['lines'], 'ABC-1')['quantity'] === 5, 'Variante : ABC-1 = 3 + 2');
check(findLine($r['lines'], 'ABC-2')['quantity'] === 1200, 'Variante : séparateur de milliers');
check(findLine($r['lines'], 'ABC-1')['title'] === 'Écharpe, laine', 'Variante : conversion Windows-1252');

// --- Fichier invalide ---
$thrown = false;
try {
    $parser->parseString("foo,bar\n1,2\n");
} catch (FbaShipmentParserException $e) {
    $thrown = true;
}
check($thrown, 'Fichier sans colonnes SKU/quantité refusé');

echo sprintf("%d assertions, %d échec(s)\n", $assertions, $failures);
exit($failures ? 1 : 0);
