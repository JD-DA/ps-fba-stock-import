<?php
/**
 * FBA Stock Import
 *
 * Retire du stock PrestaShop les quantités envoyées chez Amazon FBA,
 * à partir des fichiers d'expédition téléchargés depuis Seller Central.
 *
 * Compatible PrestaShop 1.7, 8 et 9.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/classes/FbaShipmentParser.php';

class FbaStockImport extends Module
{
    const ADMIN_CONTROLLER = 'AdminFbaStockImport';

    public function __construct()
    {
        $this->name = 'fbastockimport';
        $this->tab = 'quick_bulk_update';
        $this->version = '0.1.0';
        $this->author = 'Jean-Daniel';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = array('min' => '1.7.0.0', 'max' => '9.99.99');

        parent::__construct();

        $this->displayName = $this->l('Import des expéditions FBA');
        $this->description = $this->l('Retire du stock les quantités envoyées chez Amazon à partir des fichiers d\'expédition FBA (CSV ou TSV).');
        $this->confirmUninstall = $this->l('Désinstaller le module ? Les associations de SKU enregistrées seront perdues.');
    }

    public function install()
    {
        return parent::install() && $this->installTab();
    }

    public function uninstall()
    {
        return $this->uninstallTab() && parent::uninstall();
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
            $tab->name[(int) $lang['id_lang']] = 'Import expédition FBA';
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
