<?php
/**
 * FBA Stock Import
 *
 * Retire du stock PrestaShop les quantités envoyées chez Amazon FBA,
 * à partir des fichiers d'expédition téléchargés depuis Seller Central.
 * Chaque retrait est enregistré comme mouvement de stock et rattaché
 * à son expédition.
 *
 * Compatible PrestaShop 1.7, 8 et 9.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/classes/FbaShipmentParser.php';
require_once __DIR__ . '/classes/FbaShipmentRepository.php';
require_once __DIR__ . '/classes/FbaSkuMatcher.php';

class FbaStockImport extends Module
{
    const ADMIN_CONTROLLER = 'AdminFbaStockImport';
    const CONF_MVT_REASON = 'FBASTOCK_MVT_REASON';

    public function __construct()
    {
        $this->name = 'fbastockimport';
        $this->tab = 'quick_bulk_update';
        $this->version = '1.0.0';
        $this->author = 'Jean-Daniel';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = array('min' => '1.7.0.0', 'max' => '9.99.99');

        parent::__construct();

        $this->displayName = $this->l('Import des expéditions FBA');
        $this->description = $this->l('Retire du stock les quantités envoyées chez Amazon à partir des fichiers d\'expédition FBA (CSV ou TSV), avec mouvements de stock et historique.');
        $this->confirmUninstall = $this->l('Désinstaller le module ? L\'historique des expéditions et les associations de SKU seront perdus (les mouvements de stock restent).');
    }

    public function install()
    {
        return parent::install()
            && $this->installDb()
            && $this->installMovementReason()
            && $this->installTab();
    }

    public function uninstall()
    {
        // Le motif de mouvement est conservé : des mouvements de stock y font référence.
        return $this->uninstallTab()
            && FbaShipmentRepository::uninstallTables()
            && Configuration::deleteByName(self::CONF_MVT_REASON)
            && parent::uninstall();
    }

    public function installDb()
    {
        return FbaShipmentRepository::installTables();
    }

    /**
     * Crée (une seule fois) le motif de mouvement « Envoi Amazon FBA », de signe négatif.
     */
    public function installMovementReason()
    {
        $id = (int) Configuration::get(self::CONF_MVT_REASON);
        if ($id && Db::getInstance()->getValue(
            'SELECT id_stock_mvt_reason FROM `' . _DB_PREFIX_ . 'stock_mvt_reason` WHERE id_stock_mvt_reason = ' . $id
        )) {
            return true;
        }

        $db = Db::getInstance();

        // Réinstallation : on réutilise le motif créé précédemment plutôt que d'en créer un second.
        $existing = (int) $db->getValue(
            'SELECT r.id_stock_mvt_reason FROM `' . _DB_PREFIX_ . 'stock_mvt_reason` r
             INNER JOIN `' . _DB_PREFIX_ . 'stock_mvt_reason_lang` rl ON rl.id_stock_mvt_reason = r.id_stock_mvt_reason
             WHERE r.deleted = 0 AND r.sign = -1 AND rl.name IN (\'Envoi Amazon FBA\', \'Amazon FBA shipment\')
             ORDER BY r.id_stock_mvt_reason'
        );
        if ($existing) {
            return Configuration::updateGlobalValue(self::CONF_MVT_REASON, $existing);
        }

        $now = date('Y-m-d H:i:s');
        if (!$db->insert('stock_mvt_reason', array(
            'sign' => -1,
            'date_add' => $now,
            'date_upd' => $now,
            'deleted' => 0,
        ))) {
            return false;
        }
        $id = (int) $db->Insert_ID();

        foreach (Language::getLanguages(false) as $lang) {
            $name = in_array($lang['iso_code'], array('fr', 'qc'), true) ? 'Envoi Amazon FBA' : 'Amazon FBA shipment';
            $db->insert('stock_mvt_reason_lang', array(
                'id_stock_mvt_reason' => $id,
                'id_lang' => (int) $lang['id_lang'],
                'name' => pSQL($name),
            ));
        }

        return Configuration::updateGlobalValue(self::CONF_MVT_REASON, $id);
    }

    public static function getMovementReasonId()
    {
        return (int) Configuration::getGlobalValue(self::CONF_MVT_REASON);
    }

    /**
     * Ouvre directement la page d'import depuis « Configurer ».
     */
    public function getContent()
    {
        Tools::redirectAdmin($this->context->link->getAdminLink(self::ADMIN_CONTROLLER));
    }

    private function installTab()
    {
        if (Tab::getIdFromClassName(self::ADMIN_CONTROLLER)) {
            return true;
        }

        $tab = new Tab();
        $tab->class_name = self::ADMIN_CONTROLLER;
        $tab->module = $this->name;
        $tab->active = 1;
        $tab->id_parent = (int) Tab::getIdFromClassName('AdminCatalog');
        $tab->name = array();
        foreach (Language::getLanguages(false) as $lang) {
            $tab->name[(int) $lang['id_lang']] = 'Expéditions FBA';
        }

        return (bool) $tab->add();
    }

    private function uninstallTab()
    {
        $idTab = (int) Tab::getIdFromClassName(self::ADMIN_CONTROLLER);
        if (!$idTab) {
            return true;
        }
        $tab = new Tab($idTab);

        return (bool) $tab->delete();
    }
}
