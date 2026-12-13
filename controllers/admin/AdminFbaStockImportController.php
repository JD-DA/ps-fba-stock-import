<?php
/**
 * Page « Catalogue > Import expédition FBA ».
 *
 * Étape 1 : envoi du fichier et affichage des lignes lues.
 * La correspondance des SKU et le retrait du stock arrivent aux étapes suivantes.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once _PS_MODULE_DIR_ . 'fbastockimport/classes/FbaShipmentParser.php';

class AdminFbaStockImportController extends ModuleAdminController
{
    const MAX_FILE_SIZE = 5242880; // 5 Mo

    /** @var array|null Résultat du dernier fichier lu */
    private $parsed;

    /** @var string|null */
    private $uploadedName;

    public function __construct()
    {
        $this->bootstrap = true;
        parent::__construct();
        $this->meta_title = $this->module->l('Import expédition FBA', 'adminfbastockimportcontroller');
    }

    public function postProcess()
    {
        if (Tools::isSubmit('submitFbaFile')) {
            $this->handleUpload();
        }

        return parent::postProcess();
    }

    private function handleUpload()
    {
        $file = isset($_FILES['fba_file']) ? $_FILES['fba_file'] : null;

        if (!$file || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            $this->errors[] = $this->module->l('Choisis un fichier d\'expédition à importer.', 'adminfbastockimportcontroller');

            return;
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            $this->errors[] = $this->module->l('L\'envoi du fichier a échoué.', 'adminfbastockimportcontroller');

            return;
        }
        if ($file['size'] > self::MAX_FILE_SIZE) {
            $this->errors[] = $this->module->l('Le fichier dépasse 5 Mo.', 'adminfbastockimportcontroller');

            return;
        }
        $ext = Tools::strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, array('csv', 'tsv', 'txt'), true)) {
            $this->errors[] = $this->module->l('Format non pris en charge : envoie le fichier CSV ou TSV fourni par Amazon.', 'adminfbastockimportcontroller');

            return;
        }

        try {
            $parser = new FbaShipmentParser();
            $this->parsed = $parser->parseFile($file['tmp_name']);
            $this->uploadedName = $file['name'];
        } catch (FbaShipmentParserException $e) {
            $this->errors[] = $e->getMessage();
        }
    }

    /**
     * La page n'a pas de liste d'objets : on affiche notre propre contenu.
     */
    public function renderList()
    {
        $this->context->smarty->assign(array(
            'fba_action' => $this->context->link->getAdminLink('AdminFbaStockImport'),
            'fba_parsed' => $this->parsed,
            'fba_filename' => $this->uploadedName,
            'fba_max_size_mb' => (int) (self::MAX_FILE_SIZE / 1048576),
        ));

        return $this->context->smarty->fetch(
            _PS_MODULE_DIR_ . 'fbastockimport/views/templates/admin/import.tpl'
        );
    }
}
