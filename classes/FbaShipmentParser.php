<?php
/**
 * Lecteur des fichiers d'expédition FBA (Amazon Seller Central).
 *
 * Formats pris en charge :
 *  - TSV « Envoyer à Amazon » : bloc de métadonnées clé/valeur, ligne vide,
 *    puis tableau avec « SKU vendeur » et « Unités expédiées ».
 *  - CSV « par carton » : métadonnées entre guillemets, puis tableau avec
 *    « SKU » et « Nombre total d'unités », suivi d'un bloc décrivant les cartons.
 *  - Variantes anglaises (Merchant SKU / Shipped / Quantity / Units).
 *
 * Séparateur (tabulation, virgule, point-virgule), BOM et encodage
 * (UTF-8 ou Windows-1252) sont détectés automatiquement.
 *
 * Compatible PHP 7.1+ (PrestaShop 1.7) jusqu'à PHP 8.x (PrestaShop 9).
 */
class FbaShipmentParser
{
    /** En-têtes reconnus pour la colonne SKU (forme normalisée). */
    const SKU_HEADERS = array(
        'sku vendeur',
        'sku',
        'merchant sku',
        'seller sku',
        'seller-sku',
        'msku',
    );

    /** En-têtes reconnus pour la colonne quantité, par ordre de priorité. */
    const QTY_HEADERS = array(
        'unites expediees',
        'nombre total d unites',
        'total des unites',
        'unites',
        'quantite',
        'quantite expediee',
        'shipped',
        'units shipped',
        'total units',
        'quantity',
        'units',
    );

    const SHIPMENT_ID_KEYS = array(
        'numero d expedition',
        'id de l expedition',
        'shipment id',
    );

    const SHIPMENT_NAME_KEYS = array(
        'nom de l expedition',
        'nom',
        'shipment name',
        'name',
    );

    /**
     * Lit un fichier et renvoie le résultat structuré.
     *
     * @param string $path
     * @return array
     * @throws FbaShipmentParserException
     */
    public function parseFile($path)
    {
        if (!is_readable($path)) {
            throw new FbaShipmentParserException('Fichier illisible.');
        }

        return $this->parseString((string) file_get_contents($path));
    }

    /**
     * @param string $content
     * @return array{
     *   shipment_id: string|null,
     *   shipment_name: string|null,
     *   metadata: array<string,string>,
     *   lines: array<int, array{sku: string, quantity: int, title: string, asin: string, fnsku: string, ean: string, row: int}>,
     *   total_units: int,
     *   warnings: string[]
     * }
     * @throws FbaShipmentParserException
     */
    public function parseString($content)
    {
        $content = $this->normalizeEncoding($content);
        if (trim($content) === '') {
            throw new FbaShipmentParserException('Le fichier est vide.');
        }

        // On essaie chaque séparateur, du plus probable au moins probable,
        // et on garde le premier qui fait apparaître les colonnes attendues.
        foreach ($this->rankDelimiters($content) as $delimiter) {
            $result = $this->parseRows($this->splitRows($content, $delimiter));
            if ($result !== null) {
                return $result;
            }
        }

        throw new FbaShipmentParserException(
            'Impossible de trouver les colonnes SKU et quantité dans le fichier.'
        );
    }

    /**
     * @return array|null null si l'en-tête du tableau est introuvable
     * @throws FbaShipmentParserException
     */
    private function parseRows(array $rows)
    {
        $metadata = array();
        $headerIndex = null;
        $skuCol = null;
        $qtyCol = null;

        foreach ($rows as $i => $cells) {
            $normalized = array_map(array($this, 'normalizeHeader'), $cells);
            $sku = $this->findColumn($normalized, self::SKU_HEADERS);
            $qty = $this->findColumn($normalized, self::QTY_HEADERS);
            if ($sku !== null && $qty !== null) {
                $headerIndex = $i;
                $skuCol = $sku;
                $qtyCol = $qty;
                break;
            }
            // Avant le tableau : lignes « clé / valeur ».
            $nonEmpty = array_values(array_filter($cells, function ($c) {
                return trim($c) !== '';
            }));
            if (count($nonEmpty) >= 1 && count($nonEmpty) <= 2 && trim($cells[0]) !== '') {
                $metadata[trim($cells[0])] = isset($cells[1]) ? trim($cells[1]) : '';
            }
        }

        if ($headerIndex === null) {
            return null;
        }

        $header = array_map(array($this, 'normalizeHeader'), $rows[$headerIndex]);
        $titleCol = $this->findColumn($header, array('titre', 'title', 'product name'));
        $asinCol = $this->findColumn($header, array('asin'));
        $fnskuCol = $this->findColumn($header, array('fnsku'));
        $eanCol = $this->findColumn($header, array('identifiant externe', 'external id', 'ean'));

        $lines = array();
        $warnings = array();
        $total = 0;
        $count = count($rows);

        for ($i = $headerIndex + 1; $i < $count; ++$i) {
            $cells = $rows[$i];
            $sku = isset($cells[$skuCol]) ? trim($cells[$skuCol]) : '';
            if ($sku === '') {
                // Fin du tableau (ligne vide ou bloc « cartons » du CSV).
                if ($this->isBlank($cells)) {
                    continue;
                }
                break;
            }
            $rawQty = isset($cells[$qtyCol]) ? trim($cells[$qtyCol]) : '';
            $qtyStr = preg_replace('/[\s\x{00A0}\x{202F}]/u', '', $rawQty);
            if ($qtyStr === '' || !preg_match('/^\d+$/', $qtyStr)) {
                $warnings[] = sprintf('Ligne %d : quantité invalide « %s » pour le SKU %s, ligne ignorée.', $i + 1, $rawQty, $sku);
                continue;
            }
            $qty = (int) $qtyStr;

            $lines[] = array(
                'sku' => $sku,
                'quantity' => $qty,
                'title' => $this->cell($cells, $titleCol),
                'asin' => $this->cell($cells, $asinCol),
                'fnsku' => $this->cell($cells, $fnskuCol),
                'ean' => $this->extractEan($this->cell($cells, $eanCol)),
                'row' => $i + 1,
            );
            $total += $qty;
        }

        if (!$lines) {
            throw new FbaShipmentParserException('Aucune ligne produit trouvée dans le fichier.');
        }

        $lines = $this->mergeDuplicates($lines, $warnings);

        $shipmentId = $this->metaValue($metadata, self::SHIPMENT_ID_KEYS);
        $shipmentName = $this->metaValue($metadata, self::SHIPMENT_NAME_KEYS);

        $declared = $this->metaValue($metadata, array('total des unites', 'unites', 'total units', 'units'));
        if ($declared !== null && ctype_digit($declared) && (int) $declared !== $total) {
            $warnings[] = sprintf(
                'Le fichier annonce %d unités mais %d ont été lues.',
                (int) $declared,
                $total
            );
        }

        return array(
            'shipment_id' => $shipmentId,
            'shipment_name' => $shipmentName,
            'metadata' => $metadata,
            'lines' => $lines,
            'total_units' => $total,
            'warnings' => $warnings,
        );
    }

    /**
     * Retire le BOM et convertit en UTF-8 si nécessaire.
     */
    private function normalizeEncoding($content)
    {
        if (strncmp($content, "\xEF\xBB\xBF", 3) === 0) {
            $content = substr($content, 3);
        } elseif (strncmp($content, "\xFF\xFE", 2) === 0 || strncmp($content, "\xFE\xFF", 2) === 0) {
            $content = mb_convert_encoding($content, 'UTF-8', 'UTF-16');
            $content = preg_replace('/^\x{FEFF}/u', '', $content);
        }
        if (!mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }

        return str_replace(array("\r\n", "\r"), "\n", $content);
    }

    private function rankDelimiters($content)
    {
        $sample = substr($content, 0, 8192);
        $counts = array(
            "\t" => substr_count($sample, "\t"),
            ';' => substr_count($sample, ';'),
            ',' => substr_count($sample, ','),
        );
        arsort($counts);

        return array_keys($counts);
    }

    private function splitRows($content, $delimiter)
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);
        $rows = array();
        // Échappement désactivé (PHP >= 7.4) pour ne pas interpréter les « \\ ».
        $escape = PHP_VERSION_ID >= 70400 ? '' : '\\';
        while (($cells = fgetcsv($handle, 0, $delimiter, '"', $escape)) !== false) {
            if ($cells === array(null)) {
                $cells = array('');
            }
            $rows[] = array_map(function ($c) {
                return $c === null ? '' : (string) $c;
            }, $cells);
        }
        fclose($handle);

        return $rows;
    }

    /**
     * « Nombre total d’unités » => « nombre total d unites ».
     */
    public function normalizeHeader($value)
    {
        $value = trim((string) $value);
        $value = str_replace(array("\xC2\xA0", "\xE2\x80\xAF"), ' ', $value);
        $value = mb_strtolower($value, 'UTF-8');
        $value = strtr($value, array(
            'à' => 'a', 'â' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c',
        ));
        $value = preg_replace('/[^a-z0-9]+/', ' ', $value);

        return trim($value);
    }

    private function findColumn(array $normalizedCells, array $candidates)
    {
        foreach ($candidates as $candidate) {
            $idx = array_search($candidate, $normalizedCells, true);
            if ($idx !== false) {
                return $idx;
            }
        }

        return null;
    }

    private function metaValue(array $metadata, array $keys)
    {
        $normalized = array();
        foreach ($metadata as $k => $v) {
            $normalized[$this->normalizeHeader($k)] = $v;
        }
        foreach ($keys as $key) {
            if (isset($normalized[$key]) && $normalized[$key] !== '') {
                return $normalized[$key];
            }
        }

        return null;
    }

    private function cell(array $cells, $col)
    {
        return ($col !== null && isset($cells[$col])) ? trim($cells[$col]) : '';
    }

    private function extractEan($value)
    {
        if (preg_match('/\b(\d{8}|\d{12,14})\b/', $value, $m)) {
            return $m[1];
        }

        return '';
    }

    private function isBlank(array $cells)
    {
        foreach ($cells as $c) {
            if (trim($c) !== '') {
                return false;
            }
        }

        return true;
    }

    private function mergeDuplicates(array $lines, array &$warnings)
    {
        $bySku = array();
        foreach ($lines as $line) {
            $key = $line['sku'];
            if (isset($bySku[$key])) {
                $bySku[$key]['quantity'] += $line['quantity'];
                $warnings[] = sprintf('Le SKU %s apparaît plusieurs fois, quantités additionnées.', $key);
            } else {
                $bySku[$key] = $line;
            }
        }

        return array_values($bySku);
    }
}

class FbaShipmentParserException extends Exception
{
}
