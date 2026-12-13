<?php
/**
 * Registro, pedido a pedido, de lo que la tienda enseñaba de la garantía al cliente cuando compró.
 *
 * Ante una reclamación, la tienda tiene que poder probar que informó antes de que el cliente quedara
 * vinculado. Lo que se ve hoy en la ficha no sirve de prueba: el arte oficial, las reglas del
 * fabricante y los ajustes cambian. Por eso, al validarse el pedido (actionValidateOrder), se guarda
 * una foto de ese momento:
 *
 *   - `bk_guarantee_order`, una fila por pedido: el aviso armonizado servido —fichero oficial del
 *     idioma del pedido y su huella SHA-1, que identifica exactamente la versión del arte—, los
 *     puntos donde se mostraba (ficha, checkout, etiqueta antes del botón, correo…) y la versión del
 *     módulo.
 *   - `bk_guarantee_order_line`, una fila por línea del pedido: si el aviso se pintaba en la ficha de
 *     ese producto, la etiqueta GARAN de su combinación y, ya traducidas al idioma del pedido, las
 *     filas de actualizaciones de software y reparación que pasaron a ser contenido del contrato.
 *
 * Es lo que la configuración mostraba a ese cliente —con su grupo, su idioma y su carrito—, no un
 * rastro de navegación: el módulo no sigue a nadie.
 *
 * INVARIANTE: el registro no se reescribe. Se crea una vez por pedido (INSERT IGNORE) y desinstalar
 * el módulo no borra las tablas: una prueba que desaparece con el módulo no prueba nada.
 *
 * @author BK Modules
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class BkGuaranteeOrderRecord
{
    const TABLE = 'bk_guarantee_order';
    const LINE_TABLE = 'bk_guarantee_order_line';

    /**
     * Crea las dos tablas si faltan. Es la misma llamada en la instalación y en la actualización.
     *
     * @return bool
     */
    public static function installTables()
    {
        $db = Db::getInstance();

        return $db->execute(
            'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::TABLE . '` (
                `id_order` int(10) unsigned NOT NULL,
                `id_shop` int(10) unsigned NOT NULL DEFAULT 0,
                `id_lang` int(10) unsigned NOT NULL DEFAULT 0,
                `notice_file` varchar(16) NOT NULL DEFAULT \'\',
                `notice_sha1` char(40) NOT NULL DEFAULT \'\',
                `points` varchar(255) NOT NULL DEFAULT \'\',
                `module_version` varchar(16) NOT NULL DEFAULT \'\',
                `date_add` datetime NOT NULL,
                PRIMARY KEY (`id_order`)
            ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4;'
        ) && $db->execute(
            'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::LINE_TABLE . '` (
                `id_order_detail` int(10) unsigned NOT NULL,
                `id_order` int(10) unsigned NOT NULL,
                `id_product` int(10) unsigned NOT NULL DEFAULT 0,
                `id_product_attribute` int(10) unsigned NOT NULL DEFAULT 0,
                `product_name` varchar(255) NOT NULL DEFAULT \'\',
                `notice` tinyint(1) unsigned NOT NULL DEFAULT 0,
                `garan_years` tinyint(3) unsigned NOT NULL DEFAULT 0,
                `garan_brand` varchar(128) NOT NULL DEFAULT \'\',
                `garan_model` varchar(128) NOT NULL DEFAULT \'\',
                `durability` text,
                PRIMARY KEY (`id_order_detail`),
                KEY `id_order` (`id_order`)
            ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4;'
        );
    }

    /**
     * Guarda lo que la tienda enseñaba de la garantía para este pedido.
     *
     * @param Order  $order
     * @param bool   $visible Si el módulo pintaba algo a este cliente (encendido y sin ocultar a su grupo)
     * @param string $version Versión del módulo
     *
     * @return bool
     */
    public static function record(Order $order, $visible, $version)
    {
        $idOrder = (int) $order->id;
        $idLang = (int) $order->id_lang;
        $points = $visible ? self::points() : [];

        // El arte que se sirve es el del idioma del pedido; sin arte para ese idioma no se pintaba.
        $kinds = array_map(function ($point) {
            return strtok($point, ':');
        }, $points);
        $noticeShown = (bool) array_intersect(['product', 'checkout', 'email'], $kinds);
        $path = $noticeShown ? BkGuaranteeNotice::pathFor(Language::getIsoById($idLang)) : null;

        $db = Db::getInstance();
        $ok = $db->insert(self::TABLE, [
            'id_order' => $idOrder,
            'id_shop' => (int) $order->id_shop,
            'id_lang' => $idLang,
            'notice_file' => pSQL($path ? basename($path) : ''),
            'notice_sha1' => pSQL($path ? (string) sha1_file($path) : ''),
            'points' => pSQL(implode(',', $points)),
            'module_version' => pSQL((string) $version),
            'date_add' => pSQL(date('Y-m-d H:i:s')),
        ], false, false, Db::INSERT_IGNORE);

        $onProduct = $path !== null && in_array('product', $kinds, true);
        $garan = $visible && BkGuaranteeConfig::isOn(BkGuaranteeConfig::GARAN_ON);
        $durability = $visible && BkGuaranteeConfig::isOn(BkGuaranteeConfig::DURABILITY);

        $lines = (array) $db->executeS(
            'SELECT `id_order_detail`, `product_id`, `product_attribute_id`, `product_name`
             FROM `' . _DB_PREFIX_ . 'order_detail` WHERE `id_order` = ' . $idOrder . '
             ORDER BY `id_order_detail`'
        );
        foreach ($lines as $line) {
            $idProduct = (int) $line['product_id'];
            $label = $garan ? BkGuaranteeRule::labelFor($idProduct, (int) $line['product_attribute_id']) : null;
            $rows = [];
            if ($durability) {
                foreach (BkGuaranteeDurability::linesFor($idProduct, $idLang) as $row) {
                    $rows[] = ['label' => $row['label'], 'text' => $row['text']];
                }
            }

            $ok = $db->insert(self::LINE_TABLE, [
                'id_order_detail' => (int) $line['id_order_detail'],
                'id_order' => $idOrder,
                'id_product' => $idProduct,
                'id_product_attribute' => (int) $line['product_attribute_id'],
                'product_name' => pSQL(Tools::substr((string) $line['product_name'], 0, 255), true),
                'notice' => (int) ($onProduct && BkGuaranteeScope::appliesTo($idProduct)),
                'garan_years' => $label ? (int) $label['years'] : 0,
                'garan_brand' => pSQL($label ? Tools::substr($label['brand'], 0, 128) : '', true),
                'garan_model' => pSQL($label ? Tools::substr($label['model'], 0, 128) : '', true),
                'durability' => pSQL(empty($rows) ? '' : json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), true),
            ], false, false, Db::INSERT_IGNORE) && $ok;
        }

        if (!$ok) {
            BkGuaranteeLogger::error('No se pudo guardar el registro de garantía del pedido ' . $idOrder);
        }

        return $ok;
    }

    /**
     * Dónde mostraba la tienda cada pieza, con la posición elegida: `product:footer`,
     * `checkout:summary`, `garan:info`, `garan_checkout:confirmation`, `durability:info`, `email` y
     * `email_attachment`. Lo que está apagado no aparece.
     *
     * @return array
     */
    private static function points()
    {
        $points = [];
        if (BkGuaranteeConfig::isOn(BkGuaranteeConfig::ON_PRODUCT)) {
            $points[] = 'product:' . BkGuaranteeConfig::getPlacement();
        }
        if (BkGuaranteeConfig::isOn(BkGuaranteeConfig::ON_CHECKOUT)) {
            $points[] = 'checkout:' . BkGuaranteeConfig::getCheckoutPlacement();
        }
        if (BkGuaranteeConfig::isOn(BkGuaranteeConfig::GARAN_ON)) {
            $points[] = 'garan:' . BkGuaranteeConfig::getGaranPlacement();
            if (BkGuaranteeConfig::isOn(BkGuaranteeConfig::GARAN_CHECKOUT)) {
                $points[] = 'garan_checkout:' . BkGuaranteeConfig::getGaranCheckoutPlacement();
            }
        }
        if (BkGuaranteeConfig::isOn(BkGuaranteeConfig::DURABILITY)) {
            $points[] = 'durability:' . BkGuaranteeConfig::getDurabilityPlacement();
        }
        if (BkGuaranteeConfig::isOn(BkGuaranteeConfig::ON_EMAIL)) {
            $points[] = 'email';
            if (BkGuaranteeConfig::isOn(BkGuaranteeConfig::EMAIL_ATTACH) && BkGuaranteeConfig::canAttach()) {
                $points[] = 'email_attachment';
            }
        }

        return $points;
    }

    /**
     * El registro de un pedido, o null si no lo tiene (pedidos anteriores a 1.4.0).
     *
     * @param int $idOrder
     *
     * @return array|null order => fila del pedido, lines => filas con `durability` ya decodificado
     */
    public static function forOrder($idOrder)
    {
        $order = Db::getInstance()->getRow(
            'SELECT * FROM `' . _DB_PREFIX_ . self::TABLE . '` WHERE `id_order` = ' . (int) $idOrder
        );
        if (!$order) {
            return null;
        }

        return ['order' => $order, 'lines' => self::lines('WHERE `id_order` = ' . (int) $idOrder)];
    }

    /**
     * Los registros en CSV, una fila por línea de pedido: los de un pedido o, con 0, todos.
     *
     * @param int $idOrder
     *
     * @return string Con BOM, para que Excel lo abra en UTF-8
     */
    public static function csv($idOrder = 0)
    {
        $orders = (array) Db::getInstance()->executeS(
            'SELECT r.*, o.`reference`, l.`iso_code`
             FROM `' . _DB_PREFIX_ . self::TABLE . '` r
             LEFT JOIN `' . _DB_PREFIX_ . 'orders` o ON o.`id_order` = r.`id_order`
             LEFT JOIN `' . _DB_PREFIX_ . 'lang` l ON l.`id_lang` = r.`id_lang`
             ' . ($idOrder > 0 ? 'WHERE r.`id_order` = ' . (int) $idOrder : '') . '
             ORDER BY r.`id_order`'
        );
        $lines = [];
        foreach (self::lines($idOrder > 0 ? 'WHERE `id_order` = ' . (int) $idOrder : '') as $line) {
            $lines[(int) $line['id_order']][] = $line;
        }

        $out = fopen('php://temp', 'r+');
        fputcsv($out, [
            'id_order', 'reference', 'date', 'id_shop', 'language', 'notice_file', 'notice_sha1', 'shown_at',
            'module_version', 'id_order_detail', 'id_product', 'id_product_attribute', 'product',
            'notice_on_product_page', 'garan_years', 'garan_producer', 'garan_model', 'software_updates_and_repair',
        ], BkGuaranteeRuleCsv::DELIMITER);

        foreach ($orders as $order) {
            $head = [
                $order['id_order'], $order['reference'], $order['date_add'], $order['id_shop'], $order['iso_code'],
                $order['notice_file'], $order['notice_sha1'], $order['points'], $order['module_version'],
            ];
            $orderLines = isset($lines[(int) $order['id_order']]) ? $lines[(int) $order['id_order']] : [[]];
            foreach ($orderLines as $line) {
                $durability = [];
                foreach (isset($line['durability']) ? $line['durability'] : [] as $row) {
                    $durability[] = $row['label'] . ': ' . $row['text'];
                }
                fputcsv($out, array_merge($head, empty($line) ? array_fill(0, 9, '') : [
                    $line['id_order_detail'], $line['id_product'], $line['id_product_attribute'], $line['product_name'],
                    $line['notice'], $line['garan_years'] ?: '', $line['garan_brand'], $line['garan_model'],
                    implode(' | ', $durability),
                ]), BkGuaranteeRuleCsv::DELIMITER);
            }
        }

        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        return "\xEF\xBB\xBF" . $csv;
    }

    /**
     * @param string $where
     *
     * @return array
     */
    private static function lines($where)
    {
        $rows = (array) Db::getInstance()->executeS(
            'SELECT * FROM `' . _DB_PREFIX_ . self::LINE_TABLE . '` ' . $where . ' ORDER BY `id_order`, `id_order_detail`'
        );
        foreach ($rows as &$row) {
            $decoded = $row['durability'] ? json_decode($row['durability'], true) : [];
            $row['durability'] = is_array($decoded) ? $decoded : [];
        }
        unset($row);

        return $rows;
    }
}
