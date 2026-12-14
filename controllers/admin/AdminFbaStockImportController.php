<?php
/**
 * Page « Catalogue > Expéditions FBA ».
 *
 * Vues (paramètre « view ») :
 *  - import    : envoi d'un fichier d'expédition (par défaut)
 *  - shipment  : détail d'une expédition (brouillon à valider, ou historique)
 *  - history   : liste des expéditions
 *  - mappings  : associations SKU mémorisées
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once _PS_MODULE_DIR_ . 'fbastockimport/classes/FbaShipmentParser.php';
require_once _PS_MODULE_DIR_ . 'fbastockimport/classes/FbaShipmentRepository.php';
require_once _PS_MODULE_DIR_ . 'fbastockimport/classes/FbaSkuMatcher.php';

class AdminFbaStockImportController extends ModuleAdminController
{
    const MAX_FILE_SIZE = 5242880; // 5 Mo
    const HISTORY_PAGE_SIZE = 30;

    /** @var FbaShipmentRepository */
    private $repository;

    /** @var FbaSkuMatcher */
    private $matcher;

    public function __construct()
    {
        $this->bootstrap = true;
        parent::__construct();
        $this->repository = new FbaShipmentRepository();
        $this->matcher = new FbaSkuMatcher($this->repository);
        $this->meta_title = $this->t('Expéditions FBA');
    }

    private function t($string)
    {
        return $this->module->l($string, 'adminfbastockimportcontroller');
    }

    public function setMedia($isNewTheme = false)
    {
        parent::setMedia($isNewTheme);
        $this->addCSS($this->module->getPathUri() . 'views/css/admin.css');
        $this->addJS($this->module->getPathUri() . 'views/js/admin.js');
    }

    private function url(array $params = array())
    {
        $url = $this->context->link->getAdminLink('AdminFbaStockImport');
        foreach ($params as $k => $v) {
            $url .= '&' . urlencode($k) . '=' . urlencode((string) $v);
        }

        return $url;
    }

    private function idShop()
    {
        return (int) $this->context->shop->id;
    }

    private function idLang()
    {
        return (int) $this->context->language->id;
    }

    private function flash($type, $message)
    {
        $this->context->cookie->fbastock_flash = json_encode(array('type' => $type, 'message' => $message));
        $this->context->cookie->write();
    }

    private function consumeFlash()
    {
        if (empty($this->context->cookie->fbastock_flash)) {
            return;
        }
        $flash = json_decode($this->context->cookie->fbastock_flash, true);
        unset($this->context->cookie->fbastock_flash);
        $this->context->cookie->write();
        if (!is_array($flash)) {
            return;
        }
        if ($flash['type'] === 'success') {
            $this->confirmations[] = $flash['message'];
        } elseif ($flash['type'] === 'warning') {
            $this->warnings[] = $flash['message'];
        } else {
            $this->errors[] = $flash['message'];
        }
    }

    /* ================================================================== */
    /* Traitements                                                         */
    /* ================================================================== */

    public function postProcess()
    {
        $this->consumeFlash();

        if (Tools::isSubmit('submitFbaFile')) {
            $this->processUpload();
        } elseif (Tools::isSubmit('submitFbaValidate')) {
            $this->processValidate((int) Tools::getValue('id_shipment'));
        } elseif (Tools::isSubmit('submitFbaDeleteDraft')) {
            $this->processDeleteDraft((int) Tools::getValue('id_shipment'));
        } elseif (Tools::isSubmit('submitFbaDeleteMapping')) {
            $this->repository->deleteSkuMap((string) Tools::getValue('sku'));
            $this->flash('success', $this->t('Association supprimée.'));
            Tools::redirectAdmin($this->url(array('view' => 'mappings')));
        }

        return parent::postProcess();
    }

    private function processUpload()
    {
        $file = isset($_FILES['fba_file']) ? $_FILES['fba_file'] : null;

        if (!$file || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            $this->errors[] = $this->t('Choisissez un fichier d\'expédition à importer.');

            return;
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            $this->errors[] = $this->t('L\'envoi du fichier a échoué.');

            return;
        }
        if ($file['size'] > self::MAX_FILE_SIZE) {
            $this->errors[] = $this->t('Le fichier dépasse 5 Mo.');

            return;
        }
        $ext = Tools::strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, array('csv', 'tsv', 'txt'), true)) {
            $this->errors[] = $this->t('Format non pris en charge : envoyez le fichier CSV ou TSV fourni par Amazon.');

            return;
        }

        try {
            $parser = new FbaShipmentParser();
            $parsed = $parser->parseFile($file['tmp_name']);
        } catch (FbaShipmentParserException $e) {
            $this->errors[] = $e->getMessage();

            return;
        }

        $ref = $parsed['shipment_id'] ?: pathinfo($file['name'], PATHINFO_FILENAME);
        $existing = $this->repository->findValidatedByRef($ref);
        if ($existing) {
            $this->flash('error', sprintf(
                $this->t('L\'expédition %s a déjà été importée le %s : le stock n\'a pas été modifié une seconde fois.'),
                $ref,
                $this->formatDateTime($existing['date_validated'] ?: $existing['date_add'])
            ));
            Tools::redirectAdmin($this->url(array('view' => 'shipment', 'id_shipment' => $existing['id_fbastock_shipment'])));
        }

        $matches = array();
        foreach ($parsed['lines'] as $i => $line) {
            $matches[$i] = $this->matcher->match($line['sku'], $line['ean']);
        }

        $id = $this->repository->createDraft($parsed, $ref, $file['name'], $this->idShop(), $this->context->employee, $matches);
        if ($parsed['warnings']) {
            $this->flash('warning', implode(' ', $parsed['warnings']));
        }
        Tools::redirectAdmin($this->url(array('view' => 'shipment', 'id_shipment' => $id)));
    }

    private function processValidate($idShipment)
    {
        $shipment = $this->repository->getShipment($idShipment);
        if (!$shipment || $shipment['status'] !== FbaShipmentRepository::STATUS_DRAFT) {
            $this->flash('error', $this->t('Cette expédition a déjà été validée.'));
            Tools::redirectAdmin($this->url(array('view' => 'shipment', 'id_shipment' => $idShipment)));
        }

        $lines = $this->repository->getLines($idShipment);
        $deltas = Tools::getValue('delta');
        $deltas = is_array($deltas) ? $deltas : array();

        // Contrôles avant toute modification du stock.
        foreach ($lines as $line) {
            if ($line['ignored']) {
                continue;
            }
            if (!$this->matcher->productExists((int) $line['id_product'], (int) $line['id_product_attribute'])) {
                $this->errors[] = sprintf($this->t('Le SKU %s n\'est associé à aucun produit : associez-le ou ignorez-le.'), $line['sku']);
            }
            $raw = isset($deltas[$line['id_fbastock_shipment_line']]) ? trim((string) $deltas[$line['id_fbastock_shipment_line']]) : '';
            if (!preg_match('/^-?\d+$/', $raw)) {
                $this->errors[] = sprintf($this->t('Quantité invalide pour le SKU %s.'), $line['sku']);
            }
        }
        if ($this->errors) {
            return;
        }

        if (!$this->repository->lockForProcessing($idShipment)) {
            $this->flash('error', $this->t('Cette expédition est déjà en cours de validation.'));
            Tools::redirectAdmin($this->url(array('view' => 'shipment', 'id_shipment' => $idShipment)));
        }

        $idShop = (int) $shipment['id_shop'] ?: $this->idShop();
        $idReason = FbaStockImport::getMovementReasonId();
        $removed = 0;

        foreach ($lines as $line) {
            if ($line['ignored']) {
                continue;
            }
            $idProduct = (int) $line['id_product'];
            $idAttr = (int) $line['id_product_attribute'];
            $delta = (int) $deltas[$line['id_fbastock_shipment_line']];
            $before = (int) StockAvailable::getQuantityAvailableByProduct($idProduct, $idAttr, $idShop);
            $idMvt = null;

            if ($delta !== 0) {
                StockAvailable::updateQuantity($idProduct, $idAttr, $delta, $idShop, true, array(
                    'id_stock_mvt_reason' => $idReason,
                    'id_shop' => $idShop,
                ));
                $idMvt = $this->findLastMovement($idProduct, $idAttr, $idShop, $idReason);
            }
            $after = (int) StockAvailable::getQuantityAvailableByProduct($idProduct, $idAttr, $idShop);
            $removed -= $delta;

            $this->repository->updateLine((int) $line['id_fbastock_shipment_line'], array(
                'delta' => $delta,
                'quantity_before' => $before,
                'quantity_after' => $after,
                'id_stock_mvt' => $idMvt ?: null,
            ));
        }

        $this->repository->markValidated($idShipment, $removed, $this->context->employee);
        $this->flash('success', sprintf(
            $this->t('Expédition %s validée : %d unités retirées du stock.'),
            $shipment['shipment_ref'],
            $removed
        ));
        Tools::redirectAdmin($this->url(array('view' => 'shipment', 'id_shipment' => $idShipment)));
    }

    /**
     * Tools::displayDate() a changé de signature en PrestaShop 8.
     */
    private function formatDateTime($date)
    {
        if (version_compare(_PS_VERSION_, '8.0.0', '>=')) {
            return Tools::displayDate($date, true);
        }

        return Tools::displayDate($date, null, true);
    }

    private function findLastMovement($idProduct, $idAttr, $idShop, $idReason)
    {
        $idStock = (int) StockAvailable::getStockAvailableIdByProductId($idProduct, $idAttr, $idShop);
        if (!$idStock) {
            return null;
        }

        return (int) Db::getInstance()->getValue(
            'SELECT MAX(id_stock_mvt) FROM `' . _DB_PREFIX_ . 'stock_mvt`
             WHERE id_stock = ' . $idStock . ' AND id_stock_mvt_reason = ' . (int) $idReason
        ) ?: null;
    }

    private function processDeleteDraft($idShipment)
    {
        $shipment = $this->repository->getShipment($idShipment);
        if ($shipment && $shipment['status'] === FbaShipmentRepository::STATUS_DRAFT) {
            $this->repository->deleteShipment($idShipment);
            $this->flash('success', $this->t('Brouillon supprimé.'));
        }
        Tools::redirectAdmin($this->url(array('view' => 'history')));
    }

    /* ================================================================== */
    /* AJAX                                                                */
    /* ================================================================== */

    private function jsonResponse(array $data)
    {
        header('Content-Type: application/json; charset=utf-8');
        die(json_encode($data));
    }

    public function ajaxProcessSearchProducts()
    {
        $this->jsonResponse(array(
            'results' => $this->matcher->search((string) Tools::getValue('q'), $this->idLang(), $this->idShop()),
        ));
    }

    /**
     * Change l'association d'une ligne d'expédition (et la mémorise pour ce SKU).
     */
    public function ajaxProcessSetLineMapping()
    {
        $line = $this->repository->getLine((int) Tools::getValue('id_line'));
        $shipment = $line ? $this->repository->getShipment((int) $line['id_fbastock_shipment']) : null;
        if (!$shipment || $shipment['status'] !== FbaShipmentRepository::STATUS_DRAFT) {
            $this->jsonResponse(array('error' => $this->t('Cette expédition ne peut plus être modifiée.')));
        }

        $mapping = $this->readMappingFromRequest();
        if (isset($mapping['error'])) {
            $this->jsonResponse($mapping);
        }

        $this->repository->updateLine((int) $line['id_fbastock_shipment_line'], array(
            'id_product' => $mapping['id_product'],
            'id_product_attribute' => $mapping['id_product_attribute'],
            'ignored' => $mapping['ignored'],
            'match_source' => FbaSkuMatcher::SOURCE_MANUAL,
        ));
        $this->repository->saveSkuMap($line['sku'], $mapping['id_product'], $mapping['id_product_attribute'], $mapping['ignored']);

        $this->jsonResponse(array(
            'ok' => true,
            'product' => $mapping['product'],
            'ignored' => $mapping['ignored'],
            'html' => $this->renderProductHtml($mapping, FbaSkuMatcher::SOURCE_MANUAL),
        ));
    }

    private function renderProductHtml(array $mapping, $source)
    {
        $this->context->smarty->assign(array(
            'p' => $mapping['product'],
            'ignored' => $mapping['ignored'],
            'source' => $source,
            'url' => $mapping['product'] ? $this->productUrl((int) $mapping['id_product']) : '',
        ));

        return $this->fetchTpl('_product.tpl');
    }

    /**
     * Crée ou modifie une association depuis la page « Associations SKU ».
     */
    public function ajaxProcessSetSkuMapping()
    {
        $sku = trim((string) Tools::getValue('sku'));
        if ($sku === '') {
            $this->jsonResponse(array('error' => $this->t('SKU manquant.')));
        }
        $mapping = $this->readMappingFromRequest();
        if (isset($mapping['error'])) {
            $this->jsonResponse($mapping);
        }
        $this->repository->saveSkuMap($sku, $mapping['id_product'], $mapping['id_product_attribute'], $mapping['ignored']);

        $this->jsonResponse(array(
            'ok' => true,
            'product' => $mapping['product'],
            'ignored' => $mapping['ignored'],
            'html' => $this->renderProductHtml($mapping, ''),
        ));
    }

    private function readMappingFromRequest()
    {
        $ignored = (int) (bool) Tools::getValue('ignored');
        $idProduct = $ignored ? 0 : (int) Tools::getValue('id_product');
        $idAttr = $ignored ? 0 : (int) Tools::getValue('id_product_attribute');
        $product = null;
        if (!$ignored) {
            $product = $this->matcher->describe($idProduct, $idAttr, $this->idLang(), $this->idShop());
            if (!$product) {
                return array('error' => $this->t('Produit introuvable.'));
            }
        }

        return array(
            'id_product' => $idProduct,
            'id_product_attribute' => $idAttr,
            'ignored' => $ignored,
            'product' => $product,
        );
    }

    /* ================================================================== */
    /* Affichage                                                           */
    /* ================================================================== */

    /**
     * La page n'a pas de liste d'objets standard : on affiche nos propres vues.
     */
    public function renderList()
    {
        $view = (string) Tools::getValue('view', 'import');
        $this->context->smarty->assign(array(
            'fba_view' => $view,
            'fba_urls' => array(
                'import' => $this->url(),
                'history' => $this->url(array('view' => 'history')),
                'mappings' => $this->url(array('view' => 'mappings')),
                'help' => $this->url(array('view' => 'help')),
                'ajax' => $this->url(array('ajax' => 1)),
                'base' => $this->url(),
            ),
        ));

        switch ($view) {
            case 'shipment':
                $content = $this->renderShipment((int) Tools::getValue('id_shipment'));
                break;
            case 'history':
                $content = $this->renderHistory();
                break;
            case 'mappings':
                $content = $this->renderMappings();
                break;
            case 'help':
                $this->context->smarty->assign('fba_help_img', $this->module->getPathUri() . 'views/img/help/');
                $content = $this->fetchTpl('help.tpl');
                break;
            default:
                $content = $this->renderImport();
        }

        return $this->fetchTpl('nav.tpl') . $content;
    }

    private function fetchTpl($name)
    {
        return $this->context->smarty->fetch(_PS_MODULE_DIR_ . 'fbastockimport/views/templates/admin/' . $name);
    }

    private function renderImport()
    {
        $this->context->smarty->assign(array(
            'fba_max_size_mb' => (int) (self::MAX_FILE_SIZE / 1048576),
            'fba_recent' => $this->repository->listShipments(5, 0),
        ));

        return $this->fetchTpl('import.tpl');
    }

    private function renderShipment($id)
    {
        $shipment = $this->repository->getShipment($id);
        if (!$shipment) {
            $this->errors[] = $this->t('Expédition introuvable.');

            return '';
        }
        $isDraft = $shipment['status'] === FbaShipmentRepository::STATUS_DRAFT;
        $lines = array();
        $unresolved = 0;
        $stats = array('matched' => 0, 'ignored' => 0, 'to_remove' => 0);
        $postedDeltas = Tools::getValue('delta');

        foreach ($this->repository->getLines($id) as $line) {
            $product = (!$line['ignored'] && $line['id_product'])
                ? $this->matcher->describe((int) $line['id_product'], (int) $line['id_product_attribute'], $this->idLang(), (int) $shipment['id_shop'])
                : null;
            if ($isDraft && !$line['ignored'] && !$product) {
                ++$unresolved;
            }
            $lineId = (int) $line['id_fbastock_shipment_line'];
            $line['product'] = $product;
            $line['product_url'] = $product ? $this->productUrl((int) $line['id_product']) : '';
            $line['delta_input'] = (is_array($postedDeltas) && isset($postedDeltas[$lineId]))
                ? (int) $postedDeltas[$lineId]
                : -(int) $line['quantity'];
            if ($line['ignored']) {
                ++$stats['ignored'];
            } elseif ($product) {
                ++$stats['matched'];
                $stats['to_remove'] -= $line['delta_input'];
            }
            $lines[] = $line;
        }

        $this->context->smarty->assign(array(
            'fba_shipment' => $shipment,
            'fba_lines' => $lines,
            'fba_is_draft' => $isDraft,
            'fba_unresolved' => $unresolved,
            'fba_stats' => $stats,
        ));

        return $this->fetchTpl('shipment.tpl');
    }

    private function productUrl($idProduct)
    {
        if (version_compare(_PS_VERSION_, '1.7.0.0', '>=')) {
            return $this->context->link->getAdminLink('AdminProducts', true, array('id_product' => $idProduct, 'productId' => $idProduct), array('id_product' => $idProduct, 'updateproduct' => 1));
        }

        return '';
    }

    private function renderHistory()
    {
        $page = max(1, (int) Tools::getValue('page', 1));
        $total = $this->repository->countShipments();
        $this->context->smarty->assign(array(
            'fba_shipments' => $this->repository->listShipments(self::HISTORY_PAGE_SIZE, ($page - 1) * self::HISTORY_PAGE_SIZE),
            'fba_page' => $page,
            'fba_pages' => max(1, (int) ceil($total / self::HISTORY_PAGE_SIZE)),
            'fba_total' => $total,
        ));

        return $this->fetchTpl('history.tpl');
    }

    private function renderMappings()
    {
        $search = trim((string) Tools::getValue('q'));
        $maps = array();
        foreach ($this->repository->listSkuMaps($search) as $map) {
            $map['product'] = $map['ignored'] ? null : $this->matcher->describe((int) $map['id_product'], (int) $map['id_product_attribute'], $this->idLang(), $this->idShop());
            $map['product_url'] = $map['product'] ? $this->productUrl((int) $map['id_product']) : '';
            $maps[] = $map;
        }
        $this->context->smarty->assign(array(
            'fba_maps' => $maps,
            'fba_search' => $search,
        ));

        return $this->fetchTpl('mappings.tpl');
    }
}
