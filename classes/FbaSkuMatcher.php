<?php
/**
 * Retrouve le produit PrestaShop correspondant à un SKU Amazon.
 *
 * Ordre de recherche :
 *  1. association mémorisée (y compris « ignoré ») ;
 *  2. référence d'une déclinaison ;
 *  3. référence d'un produit sans déclinaison ;
 *  4. EAN13 (déclinaison puis produit), en secours.
 *
 * Un résultat ambigu (plusieurs produits possibles) n'est pas retenu :
 * la ligne est laissée à associer à la main.
 */
class FbaSkuMatcher
{
    const SOURCE_MEMORY = 'memory';
    const SOURCE_REFERENCE = 'reference';
    const SOURCE_EAN = 'ean';
    const SOURCE_MANUAL = 'manual';

    /** @var FbaShipmentRepository */
    private $repository;

    public function __construct(FbaShipmentRepository $repository)
    {
        $this->repository = $repository;
    }

    /**
     * @return array{id_product:int,id_product_attribute:int,ignored:int,source:string}|null
     */
    public function match($sku, $ean = '')
    {
        $map = $this->repository->getSkuMap($sku);
        if ($map && ($map['ignored'] || $this->productExists((int) $map['id_product'], (int) $map['id_product_attribute']))) {
            return array(
                'id_product' => (int) $map['id_product'],
                'id_product_attribute' => (int) $map['id_product_attribute'],
                'ignored' => (int) $map['ignored'],
                'source' => self::SOURCE_MEMORY,
            );
        }

        $found = $this->findByReference($sku);
        if ($found) {
            return $found + array('ignored' => 0, 'source' => self::SOURCE_REFERENCE);
        }

        if ($ean !== '') {
            $found = $this->findByEan($ean);
            if ($found) {
                return $found + array('ignored' => 0, 'source' => self::SOURCE_EAN);
            }
        }

        return null;
    }

    private function findByReference($ref)
    {
        $p = _DB_PREFIX_;
        $rows = Db::getInstance()->executeS(
            "SELECT id_product, id_product_attribute FROM `{$p}product_attribute`
             WHERE reference = '" . pSQL($ref) . "' LIMIT 2"
        );
        if (count($rows) === 1) {
            return $this->normalize($rows[0]);
        }
        if (count($rows) > 1) {
            return null;
        }

        // Produit simple : on écarte les produits à déclinaisons, dont le stock est porté par chaque déclinaison.
        $rows = Db::getInstance()->executeS(
            "SELECT p.id_product, 0 AS id_product_attribute FROM `{$p}product` p
             WHERE p.reference = '" . pSQL($ref) . "'
               AND NOT EXISTS (SELECT 1 FROM `{$p}product_attribute` pa WHERE pa.id_product = p.id_product)
             LIMIT 2"
        );

        return count($rows) === 1 ? $this->normalize($rows[0]) : null;
    }

    private function findByEan($ean)
    {
        $p = _DB_PREFIX_;
        $rows = Db::getInstance()->executeS(
            "SELECT id_product, id_product_attribute FROM `{$p}product_attribute`
             WHERE ean13 = '" . pSQL($ean) . "' LIMIT 2"
        );
        if (count($rows) === 1) {
            return $this->normalize($rows[0]);
        }
        if (count($rows) > 1) {
            return null;
        }
        $rows = Db::getInstance()->executeS(
            "SELECT p.id_product, 0 AS id_product_attribute FROM `{$p}product` p
             WHERE p.ean13 = '" . pSQL($ean) . "'
               AND NOT EXISTS (SELECT 1 FROM `{$p}product_attribute` pa WHERE pa.id_product = p.id_product)
             LIMIT 2"
        );

        return count($rows) === 1 ? $this->normalize($rows[0]) : null;
    }

    public function productExists($idProduct, $idProductAttribute)
    {
        $p = _DB_PREFIX_;
        if (!$idProduct) {
            return false;
        }
        if ($idProductAttribute) {
            return (bool) Db::getInstance()->getValue(
                "SELECT 1 FROM `{$p}product_attribute` WHERE id_product = " . (int) $idProduct
                . ' AND id_product_attribute = ' . (int) $idProductAttribute
            );
        }

        return (bool) Db::getInstance()->getValue(
            "SELECT 1 FROM `{$p}product` p WHERE p.id_product = " . (int) $idProduct
            . " AND NOT EXISTS (SELECT 1 FROM `{$p}product_attribute` pa WHERE pa.id_product = p.id_product)"
        );
    }

    /**
     * Informations d'affichage d'un produit/déclinaison, avec son stock actuel.
     */
    public function describe($idProduct, $idProductAttribute, $idLang, $idShop)
    {
        if (!$this->productExists($idProduct, $idProductAttribute)) {
            return null;
        }
        $p = _DB_PREFIX_;
        $reference = $idProductAttribute
            ? Db::getInstance()->getValue("SELECT reference FROM `{$p}product_attribute` WHERE id_product_attribute = " . (int) $idProductAttribute)
            : Db::getInstance()->getValue("SELECT reference FROM `{$p}product` WHERE id_product = " . (int) $idProduct);

        // « Nom : Couleur - Blanc, Taille - S » => nom + déclinaison sur deux lignes.
        $fullName = (string) Product::getProductName((int) $idProduct, (int) $idProductAttribute ?: null, (int) $idLang);
        $name = $fullName;
        $variant = '';
        if ($idProductAttribute && strpos($fullName, ' : ') !== false) {
            list($name, $variant) = explode(' : ', $fullName, 2);
        }

        return array(
            'id_product' => (int) $idProduct,
            'id_product_attribute' => (int) $idProductAttribute,
            'name' => $name,
            'variant' => $variant,
            'full_name' => $fullName,
            'reference' => (string) $reference,
            'image' => $this->imageUrl((int) $idProduct, (int) $idProductAttribute, (int) $idLang),
            'quantity' => (int) StockAvailable::getQuantityAvailableByProduct((int) $idProduct, (int) $idProductAttribute, (int) $idShop),
        );
    }

    /**
     * Vignette : image de la déclinaison si elle en a une, sinon image de couverture du produit.
     */
    public function imageUrl($idProduct, $idProductAttribute, $idLang)
    {
        $p = _DB_PREFIX_;
        $idImage = 0;
        if ($idProductAttribute) {
            $idImage = (int) Db::getInstance()->getValue(
                "SELECT pai.id_image FROM `{$p}product_attribute_image` pai
                 INNER JOIN `{$p}image` i ON i.id_image = pai.id_image
                 WHERE pai.id_product_attribute = " . (int) $idProductAttribute . '
                 ORDER BY i.position'
            );
        }
        if (!$idImage) {
            $cover = Image::getCover((int) $idProduct);
            $idImage = $cover ? (int) $cover['id_image'] : 0;
        }
        if (!$idImage) {
            return '';
        }
        $rewrite = (string) Db::getInstance()->getValue(
            "SELECT link_rewrite FROM `{$p}product_lang` WHERE id_product = " . (int) $idProduct
            . ' AND id_lang = ' . (int) $idLang
        );
        $type = method_exists('ImageType', 'getFormattedName') ? ImageType::getFormattedName('small') : 'small_default';

        return Context::getContext()->link->getImageLink($rewrite ?: 'product', (int) $idProduct . '-' . $idImage, $type);
    }

    /**
     * Recherche libre (nom, référence, EAN) pour l'association manuelle.
     */
    public function search($term, $idLang, $idShop, $limit = 20)
    {
        $term = trim($term);
        if (Tools::strlen($term) < 2) {
            return array();
        }
        $p = _DB_PREFIX_;
        $like = '\'%' . pSQL(str_replace(array('%', '_'), array('\%', '\_'), $term)) . '%\'';
        $exact = '\'' . pSQL($term) . '\'';

        $rows = Db::getInstance()->executeS(
            "SELECT p.id_product, IFNULL(pa.id_product_attribute, 0) AS id_product_attribute
             FROM `{$p}product` p
             INNER JOIN `{$p}product_lang` pl ON (pl.id_product = p.id_product AND pl.id_lang = " . (int) $idLang . ' AND pl.id_shop = ' . (int) $idShop . ")
             LEFT JOIN `{$p}product_attribute` pa ON pa.id_product = p.id_product
             WHERE pl.name LIKE {$like} OR p.reference LIKE {$like} OR pa.reference LIKE {$like}
                OR p.ean13 = {$exact} OR pa.ean13 = {$exact}
             ORDER BY (pa.reference = {$exact} OR p.reference = {$exact}) DESC, pl.name, pa.id_product_attribute
             LIMIT " . (int) $limit
        ) ?: array();

        $results = array();
        foreach ($rows as $row) {
            $d = $this->describe((int) $row['id_product'], (int) $row['id_product_attribute'], $idLang, $idShop);
            if ($d) {
                $results[] = $d;
            }
        }

        return $results;
    }

    private function normalize(array $row)
    {
        return array(
            'id_product' => (int) $row['id_product'],
            'id_product_attribute' => (int) $row['id_product_attribute'],
        );
    }
}
