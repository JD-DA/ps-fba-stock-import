<?php
/**
 * Accès aux tables du module :
 *  - fbastock_shipment       : une ligne par expédition importée (brouillon ou validée)
 *  - fbastock_shipment_line  : les SKU de l'expédition, le produit associé, le mouvement créé
 *  - fbastock_sku_map        : associations SKU Amazon → produit/déclinaison mémorisées
 */
class FbaShipmentRepository
{
    const STATUS_DRAFT = 'draft';
    const STATUS_PROCESSING = 'processing';
    const STATUS_DONE = 'done';

    public static function installTables()
    {
        $p = _DB_PREFIX_;
        $engine = _MYSQL_ENGINE_;
        $queries = array(
            "CREATE TABLE IF NOT EXISTS `{$p}fbastock_shipment` (
                `id_fbastock_shipment` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `shipment_ref` VARCHAR(64) NOT NULL,
                `name` VARCHAR(255) NOT NULL DEFAULT '',
                `filename` VARCHAR(255) NOT NULL DEFAULT '',
                `status` VARCHAR(16) NOT NULL DEFAULT 'draft',
                `id_shop` INT UNSIGNED NOT NULL DEFAULT 0,
                `id_employee` INT UNSIGNED NOT NULL DEFAULT 0,
                `employee_name` VARCHAR(255) NOT NULL DEFAULT '',
                `total_units` INT UNSIGNED NOT NULL DEFAULT 0,
                `removed_units` INT NOT NULL DEFAULT 0,
                `date_add` DATETIME NOT NULL,
                `date_validated` DATETIME NULL,
                PRIMARY KEY (`id_fbastock_shipment`),
                KEY `shipment_ref` (`shipment_ref`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS `{$p}fbastock_shipment_line` (
                `id_fbastock_shipment_line` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_fbastock_shipment` INT UNSIGNED NOT NULL,
                `sku` VARCHAR(128) NOT NULL,
                `title` VARCHAR(512) NOT NULL DEFAULT '',
                `asin` VARCHAR(32) NOT NULL DEFAULT '',
                `fnsku` VARCHAR(32) NOT NULL DEFAULT '',
                `ean` VARCHAR(32) NOT NULL DEFAULT '',
                `quantity` INT UNSIGNED NOT NULL DEFAULT 0,
                `id_product` INT UNSIGNED NOT NULL DEFAULT 0,
                `id_product_attribute` INT UNSIGNED NOT NULL DEFAULT 0,
                `ignored` TINYINT(1) NOT NULL DEFAULT 0,
                `match_source` VARCHAR(32) NOT NULL DEFAULT '',
                `delta` INT NULL,
                `quantity_before` INT NULL,
                `quantity_after` INT NULL,
                `id_stock_mvt` BIGINT UNSIGNED NULL,
                PRIMARY KEY (`id_fbastock_shipment_line`),
                KEY `id_fbastock_shipment` (`id_fbastock_shipment`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS `{$p}fbastock_sku_map` (
                `sku` VARCHAR(128) NOT NULL,
                `id_product` INT UNSIGNED NOT NULL DEFAULT 0,
                `id_product_attribute` INT UNSIGNED NOT NULL DEFAULT 0,
                `ignored` TINYINT(1) NOT NULL DEFAULT 0,
                `date_upd` DATETIME NOT NULL,
                PRIMARY KEY (`sku`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4",
        );

        foreach ($queries as $sql) {
            if (!Db::getInstance()->execute($sql)) {
                return false;
            }
        }

        return true;
    }

    public static function uninstallTables()
    {
        $p = _DB_PREFIX_;

        return Db::getInstance()->execute(
            "DROP TABLE IF EXISTS `{$p}fbastock_shipment_line`, `{$p}fbastock_shipment`, `{$p}fbastock_sku_map`"
        );
    }

    /* ------------------------------------------------------------------ */
    /* Expéditions                                                         */
    /* ------------------------------------------------------------------ */

    /**
     * Expédition déjà validée portant ce numéro, ou null.
     */
    public function findValidatedByRef($ref)
    {
        $row = Db::getInstance()->getRow(
            'SELECT * FROM `' . _DB_PREFIX_ . 'fbastock_shipment`
             WHERE shipment_ref = \'' . pSQL($ref) . '\' AND status <> \'' . self::STATUS_DRAFT . '\''
        );

        return $row ?: null;
    }

    /**
     * Crée un brouillon d'expédition (remplace un brouillon existant de même numéro).
     *
     * @param array $parsed résultat de FbaShipmentParser
     * @param array $matches index => résultat de FbaSkuMatcher::match()
     */
    public function createDraft(array $parsed, $ref, $filename, $idShop, $employee, array $matches)
    {
        $db = Db::getInstance();
        foreach ($db->executeS(
            'SELECT id_fbastock_shipment FROM `' . _DB_PREFIX_ . 'fbastock_shipment`
             WHERE shipment_ref = \'' . pSQL($ref) . '\' AND status = \'' . self::STATUS_DRAFT . '\''
        ) ?: array() as $old) {
            $this->deleteShipment((int) $old['id_fbastock_shipment']);
        }

        $db->insert('fbastock_shipment', array(
            'shipment_ref' => pSQL(Tools::substr($ref, 0, 64)),
            'name' => pSQL(Tools::substr((string) $parsed['shipment_name'], 0, 255)),
            'filename' => pSQL(Tools::substr((string) $filename, 0, 255)),
            'status' => self::STATUS_DRAFT,
            'id_shop' => (int) $idShop,
            'id_employee' => $employee ? (int) $employee->id : 0,
            'employee_name' => $employee ? pSQL(trim($employee->firstname . ' ' . $employee->lastname)) : '',
            'total_units' => (int) $parsed['total_units'],
            'date_add' => date('Y-m-d H:i:s'),
        ));
        $id = (int) $db->Insert_ID();

        foreach ($parsed['lines'] as $i => $line) {
            $m = isset($matches[$i]) ? $matches[$i] : null;
            $db->insert('fbastock_shipment_line', array(
                'id_fbastock_shipment' => $id,
                'sku' => pSQL(Tools::substr($line['sku'], 0, 128)),
                'title' => pSQL(Tools::substr($line['title'], 0, 512)),
                'asin' => pSQL($line['asin']),
                'fnsku' => pSQL($line['fnsku']),
                'ean' => pSQL($line['ean']),
                'quantity' => (int) $line['quantity'],
                'id_product' => $m ? (int) $m['id_product'] : 0,
                'id_product_attribute' => $m ? (int) $m['id_product_attribute'] : 0,
                'ignored' => $m ? (int) $m['ignored'] : 0,
                'match_source' => $m ? pSQL($m['source']) : '',
            ));
        }

        return $id;
    }

    public function getShipment($id)
    {
        $row = Db::getInstance()->getRow(
            'SELECT * FROM `' . _DB_PREFIX_ . 'fbastock_shipment` WHERE id_fbastock_shipment = ' . (int) $id
        );

        return $row ?: null;
    }

    public function getLines($idShipment)
    {
        return Db::getInstance()->executeS(
            'SELECT * FROM `' . _DB_PREFIX_ . 'fbastock_shipment_line`
             WHERE id_fbastock_shipment = ' . (int) $idShipment . '
             ORDER BY id_fbastock_shipment_line'
        ) ?: array();
    }

    public function getLine($idLine)
    {
        $row = Db::getInstance()->getRow(
            'SELECT * FROM `' . _DB_PREFIX_ . 'fbastock_shipment_line` WHERE id_fbastock_shipment_line = ' . (int) $idLine
        );

        return $row ?: null;
    }

    public function updateLine($idLine, array $data)
    {
        return Db::getInstance()->update('fbastock_shipment_line', $data, 'id_fbastock_shipment_line = ' . (int) $idLine, 0, true);
    }

    /**
     * Passe l'expédition de « brouillon » à « en cours ». Renvoie false si
     * elle n'était plus en brouillon (double clic, autre onglet…).
     */
    public function lockForProcessing($id)
    {
        $db = Db::getInstance();
        $db->execute(
            'UPDATE `' . _DB_PREFIX_ . 'fbastock_shipment` SET status = \'' . self::STATUS_PROCESSING . '\'
             WHERE id_fbastock_shipment = ' . (int) $id . ' AND status = \'' . self::STATUS_DRAFT . '\''
        );

        return $db->Affected_Rows() === 1;
    }

    public function markValidated($id, $removedUnits, $employee)
    {
        return Db::getInstance()->update('fbastock_shipment', array(
            'status' => self::STATUS_DONE,
            'removed_units' => (int) $removedUnits,
            'date_validated' => date('Y-m-d H:i:s'),
            'id_employee' => $employee ? (int) $employee->id : 0,
            'employee_name' => $employee ? pSQL(trim($employee->firstname . ' ' . $employee->lastname)) : '',
        ), 'id_fbastock_shipment = ' . (int) $id);
    }

    public function deleteShipment($id)
    {
        $db = Db::getInstance();

        return $db->delete('fbastock_shipment_line', 'id_fbastock_shipment = ' . (int) $id)
            && $db->delete('fbastock_shipment', 'id_fbastock_shipment = ' . (int) $id);
    }

    public function listShipments($limit, $offset)
    {
        return Db::getInstance()->executeS(
            'SELECT s.*, COUNT(l.id_fbastock_shipment_line) AS nb_lines,
                    SUM(l.ignored) AS nb_ignored
             FROM `' . _DB_PREFIX_ . 'fbastock_shipment` s
             LEFT JOIN `' . _DB_PREFIX_ . 'fbastock_shipment_line` l ON l.id_fbastock_shipment = s.id_fbastock_shipment
             GROUP BY s.id_fbastock_shipment
             ORDER BY s.date_add DESC
             LIMIT ' . (int) $offset . ', ' . (int) $limit
        ) ?: array();
    }

    public function countShipments()
    {
        return (int) Db::getInstance()->getValue('SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'fbastock_shipment`');
    }

    /* ------------------------------------------------------------------ */
    /* Associations SKU                                                    */
    /* ------------------------------------------------------------------ */

    public function getSkuMap($sku)
    {
        $row = Db::getInstance()->getRow(
            'SELECT * FROM `' . _DB_PREFIX_ . 'fbastock_sku_map` WHERE sku = \'' . pSQL($sku) . '\''
        );

        return $row ?: null;
    }

    public function saveSkuMap($sku, $idProduct, $idProductAttribute, $ignored)
    {
        return Db::getInstance()->insert('fbastock_sku_map', array(
            'sku' => pSQL(Tools::substr($sku, 0, 128)),
            'id_product' => (int) $idProduct,
            'id_product_attribute' => (int) $idProductAttribute,
            'ignored' => $ignored ? 1 : 0,
            'date_upd' => date('Y-m-d H:i:s'),
        ), false, true, Db::REPLACE);
    }

    public function deleteSkuMap($sku)
    {
        return Db::getInstance()->delete('fbastock_sku_map', 'sku = \'' . pSQL($sku) . '\'');
    }

    public function listSkuMaps($search = '')
    {
        $where = '';
        if ($search !== '') {
            $where = ' WHERE sku LIKE \'%' . pSQL($search) . '%\'';
        }

        return Db::getInstance()->executeS(
            'SELECT * FROM `' . _DB_PREFIX_ . 'fbastock_sku_map`' . $where . ' ORDER BY sku'
        ) ?: array();
    }
}
