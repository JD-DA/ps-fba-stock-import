<?php
/**
 * 0.1.0 → 0.2.0 : tables d'expéditions et d'associations, motif de mouvement de stock.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_0_2_0($module)
{
    $idTab = (int) Tab::getIdFromClassName(FbaStockImport::ADMIN_CONTROLLER);
    if ($idTab) {
        $tab = new Tab($idTab);
        foreach (Language::getLanguages(false) as $lang) {
            $tab->name[(int) $lang['id_lang']] = 'Expéditions FBA';
        }
        $tab->update();
    }

    return $module->installDb() && $module->installMovementReason();
}
