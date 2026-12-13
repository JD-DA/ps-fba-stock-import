<?php
/**
 * Test d'intégration lancé dans un conteneur PrestaShop où le module est installé.
 *   php modules/fbastockimport/tests/ci/smoke.php
 *
 * Vérifie : tables, motif de mouvement unique, lecture des fichiers,
 * correspondance par référence, mémoire des associations, retrait du stock
 * avec mouvement « Envoi Amazon FBA ».
 */
$root = dirname(__DIR__, 4);
if (!defined('_PS_ADMIN_DIR_')) {
    define('_PS_ADMIN_DIR_', $root . '/admin');
}
require $root . '/config/config.inc.php';

// Les mouvements de stock passent par le conteneur Symfony, absent en ligne de commande :
// on démarre le noyau comme le fait le back-office.
global $kernel;
if (!$kernel) {
    $kernelClass = file_exists($root . '/app/AdminKernel.php') ? 'AdminKernel' : 'AppKernel';
    require_once $root . '/app/' . $kernelClass . '.php';
    $kernel = new $kernelClass('prod', false);
    $kernel->boot();
}

$failures = 0;
function check($cond, $label)
{
    global $failures;
    echo ($cond ? '  ok   ' : '  ÉCHEC ') . $label . "\n";
    if (!$cond) {
        ++$failures;
    }
}

echo 'PrestaShop ' . _PS_VERSION_ . ', PHP ' . PHP_VERSION . "\n";

$module = Module::getInstanceByName('fbastockimport');
check($module && Module::isInstalled('fbastockimport'), 'module installé');

$db = Db::getInstance();
$p = _DB_PREFIX_;
foreach (array('fbastock_shipment', 'fbastock_shipment_line', 'fbastock_sku_map') as $table) {
    check((bool) $db->executeS("SHOW TABLES LIKE '{$p}{$table}'"), "table {$table}");
}
check((bool) Tab::getIdFromClassName('AdminFbaStockImport'), 'onglet Catalogue > Expéditions FBA');

$idReason = FbaStockImport::getMovementReasonId();
check($idReason > 0, 'motif de mouvement configuré');
$nbReasons = (int) $db->getValue(
    "SELECT COUNT(DISTINCT r.id_stock_mvt_reason) FROM `{$p}stock_mvt_reason` r
     INNER JOIN `{$p}stock_mvt_reason_lang` rl ON rl.id_stock_mvt_reason = r.id_stock_mvt_reason
     WHERE r.deleted = 0 AND rl.name IN ('Envoi Amazon FBA', 'Amazon FBA shipment')"
);
check($nbReasons === 1, "un seul motif « Envoi Amazon FBA » (trouvé : {$nbReasons})");

// Lecture des fichiers d'exemple
$parser = new FbaShipmentParser();
$tsv = $parser->parseFile(dirname(__DIR__) . '/fixtures/FBA15MYKBSX9.tsv');
check(count($tsv['lines']) === 31 && $tsv['total_units'] === 377, 'lecture du TSV');
$csv = $parser->parseFile(dirname(__DIR__) . '/fixtures/FBA15N1F4S4Z.csv');
check(count($csv['lines']) === 32 && $csv['total_units'] === 348, 'lecture du CSV');

// Produit simple de démonstration, renommé avec un SKU du fichier
$idProduct = (int) $db->getValue(
    "SELECT p.id_product FROM `{$p}product` p
     WHERE NOT EXISTS (SELECT 1 FROM `{$p}product_attribute` pa WHERE pa.id_product = p.id_product)
       AND p.cache_is_pack = 0
     ORDER BY p.id_product"
);
check($idProduct > 0, 'produit simple de démonstration disponible');
$db->update('product', array('reference' => 'BO2-2-BOB101'), 'id_product = ' . $idProduct);

$repository = new FbaShipmentRepository();
$matcher = new FbaSkuMatcher($repository);
$m = $matcher->match('BO2-2-BOB101');
check($m && $m['id_product'] === $idProduct && $m['source'] === 'reference', 'correspondance par référence');
check($matcher->match('SKU-INCONNU-XYZ') === null, 'SKU inconnu non associé');

$repository->saveSkuMap('SKU-INCONNU-XYZ', $idProduct, 0, 0);
$m = $matcher->match('SKU-INCONNU-XYZ');
check($m && $m['source'] === 'memory' && $m['id_product'] === $idProduct, 'association mémorisée');
$repository->deleteSkuMap('SKU-INCONNU-XYZ');

$d = $matcher->describe($idProduct, 0, (int) Configuration::get('PS_LANG_DEFAULT'), (int) Configuration::get('PS_SHOP_DEFAULT'));
check($d && $d['name'] !== '' && $d['image'] !== '', 'description du produit avec vignette');

// Retrait du stock avec mouvement
Context::getContext()->employee = new Employee(1);
$lastMvt = (int) $db->getValue("SELECT IFNULL(MAX(id_stock_mvt), 0) FROM `{$p}stock_mvt`");
$idShop = (int) Configuration::get('PS_SHOP_DEFAULT');
Shop::setContext(Shop::CONTEXT_SHOP, $idShop);
Context::getContext()->shop = new Shop($idShop);
StockAvailable::setQuantity($idProduct, 0, 100, $idShop, false);
StockAvailable::updateQuantity($idProduct, 0, -30, $idShop, true, array(
    'id_stock_mvt_reason' => $idReason,
    'id_shop' => $idShop,
));
check((int) StockAvailable::getQuantityAvailableByProduct($idProduct, 0, $idShop) === 70, 'stock passé de 100 à 70');
$idStock = (int) StockAvailable::getStockAvailableIdByProductId($idProduct, 0, $idShop);
$mvt = $db->getRow(
    "SELECT * FROM `{$p}stock_mvt` WHERE id_stock = {$idStock} AND id_stock_mvt_reason = {$idReason} AND id_stock_mvt > {$lastMvt} ORDER BY id_stock_mvt DESC"
);
check($mvt && (int) $mvt['physical_quantity'] === 30 && (int) $mvt['sign'] === -1, 'mouvement « Envoi Amazon FBA » de -30 enregistré');

echo $failures ? "\n{$failures} échec(s)\n" : "\nTout est OK\n";
exit($failures ? 1 : 0);
