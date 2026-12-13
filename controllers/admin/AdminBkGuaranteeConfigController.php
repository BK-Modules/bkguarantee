<?php
/**
 * Pantalla de configuración del módulo.
 *
 * La plantilla es propia y no un HelperForm: los ajustes son demasiados para una lista plana, y
 * hacían falta cosas que el helper no da — el selector de presentación por imagen, los campos que
 * se pliegan hasta que hacen falta y el buscador de productos por AJAX.
 *
 * @author BK Modules
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class AdminBkGuaranteeConfigController extends ModuleAdminController
{
    /** @var array|null Catálogo y artículos de bkmodules.com, una sola petición por pantalla */
    private $remote = null;

    /** Resultados que devuelve el buscador de productos */
    const SEARCH_LIMIT = 12;

    public function __construct()
    {
        $this->bootstrap = true;
        parent::__construct();
    }

    /**
     * Las plantillas traducen con el t() del módulo: `{l}` no conoce su dominio en 1.6.
     */
    public function init()
    {
        parent::init();
        $this->context->smarty->assign('bkguar_module', $this->module);
    }

    public function setMedia($isNewTheme = false)
    {
        parent::setMedia($isNewTheme);
        $this->addCSS($this->module->assetUrl('views/css/admin.css'), 'all', null, false);
        // El CSS del front se carga también aquí: el selector de presentación enseña el aviso tal
        // como se verá en la tienda, y todo cuelga de .bkguar, así que no toca el back office.
        $this->addCSS($this->module->assetUrl('views/css/front.css'), 'all', null, false);
        if (BkGuaranteeConfig::isPs16()) {
            $this->addCSS($this->module->assetUrl('views/css/front-ps16.css'), 'all', null, false);
        }
        $this->addJqueryPlugin('chosen');
        $this->addJS($this->module->assetUrl('views/js/config.js'), false);
    }

    public function initContent()
    {
        // Descarga del registro de garantía: el de un pedido (desde su página) o el de todos. Solo lee.
        if (Tools::getValue('bkguarExportRecords')) {
            $idOrder = (int) Tools::getValue('id_order');
            $csv = BkGuaranteeOrderRecord::csv($idOrder);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="bkguarantee-' . ($idOrder > 0 ? 'order-' . $idOrder : 'orders') . '.csv"');
            header('Content-Length: ' . strlen($csv));
            echo $csv;
            exit;
        }

        if (Tools::isSubmit('submitBkGuaranteeConfig')) {
            $this->processForm();
        }

        // El aviso de actualización va lo primero: tiene que verse al abrir la pantalla.
        $this->content .= $this->renderUpdateNotice();
        $this->content .= $this->renderConfig();
        $this->content .= $this->renderInfoPanel();

        parent::initContent();
    }

    /**
     * Buscador del campo de productos excluidos. Devuelve JSON y termina aquí: la pantalla entera
     * no hace falta para resolver una búsqueda.
     */
    public function ajaxProcessBkSearchProduct()
    {
        $query = trim((string) Tools::getValue('bkguar_q'));
        $out = [];

        if (Tools::strlen($query) >= 2) {
            $escaped = pSQL($query);
            $rows = Db::getInstance()->executeS(
                'SELECT p.`id_product`, pl.`name`, p.`reference`
                 FROM `' . _DB_PREFIX_ . 'product` p
                 INNER JOIN `' . _DB_PREFIX_ . 'product_lang` pl
                    ON pl.`id_product` = p.`id_product` AND pl.`id_lang` = ' . (int) $this->context->language->id . '
                 WHERE pl.`name` LIKE "%' . $escaped . '%"
                    OR p.`reference` LIKE "%' . $escaped . '%"
                    OR p.`id_product` = ' . (int) $query . '
                 GROUP BY p.`id_product`
                 ORDER BY pl.`name` ASC
                 LIMIT ' . (int) self::SEARCH_LIMIT
            );

            foreach ((array) $rows as $row) {
                $out[] = [
                    'id' => (int) $row['id_product'],
                    'name' => $row['name'],
                    'reference' => $row['reference'],
                ];
            }
        }

        header('Content-Type: application/json');
        exit(json_encode($out));
    }

    /**
     * Buscador de combinaciones de las reglas de datos del fabricante: cada palabra escrita tiene que
     * estar en el nombre del producto, en la combinación o en la referencia.
     */
    public function ajaxProcessBkSearchCombination()
    {
        $query = trim((string) Tools::getValue('bkguar_q'));
        $out = Tools::strlen($query) >= 2
            ? BkGuaranteeRule::combinations((int) $this->context->language->id, [], $query, self::SEARCH_LIMIT)
            : [];

        header('Content-Type: application/json');
        exit(json_encode($out));
    }

    private function processForm()
    {
        $width = (int) Tools::getValue(BkGuaranteeConfig::WIDTH);
        $garanWidth = (int) Tools::getValue(BkGuaranteeConfig::GARAN_WIDTH);

        $bools = [
            BkGuaranteeConfig::ENABLED, BkGuaranteeConfig::ON_PRODUCT, BkGuaranteeConfig::ON_CHECKOUT,
            BkGuaranteeConfig::ON_EMAIL, BkGuaranteeConfig::EMAIL_ATTACH, BkGuaranteeConfig::HIDE_FOR_B2B,
            BkGuaranteeConfig::SKIP_VIRTUAL, BkGuaranteeConfig::GARAN_ON, BkGuaranteeConfig::GARAN_NESTED,
            BkGuaranteeConfig::GARAN_CHECKOUT, BkGuaranteeConfig::DURABILITY, BkGuaranteeConfig::DEBUG,
        ];
        foreach ($bools as $key) {
            Configuration::updateValue($key, (int) Tools::getValue($key));
        }

        Configuration::updateValue(
            BkGuaranteeConfig::WIDTH,
            max(BkGuaranteeConfig::WIDTH_MIN, min(BkGuaranteeConfig::WIDTH_MAX, $width ?: 620))
        );
        Configuration::updateValue(BkGuaranteeConfig::GARAN_WIDTH, max(180, min(520, $garanWidth ?: 420)));

        $this->saveFromList(BkGuaranteeConfig::STYLE, BkGuaranteeConfig::STYLES, 'band');
        $this->saveFromList(BkGuaranteeConfig::ALIGN, BkGuaranteeConfig::ALIGNS, 'left');
        $this->saveFromList(BkGuaranteeConfig::SCOPE_MODE, BkGuaranteeConfig::SCOPE_MODES, 'all');
        $this->saveFromKeys(BkGuaranteeConfig::PLACEMENT, BkGuaranteeConfig::placements(), 'footer');
        $this->saveFromKeys(BkGuaranteeConfig::GARAN_PLACEMENT, BkGuaranteeConfig::placements(), 'thumbs');
        $this->saveFromKeys(BkGuaranteeConfig::DURABILITY_PLACEMENT, BkGuaranteeConfig::placements(), 'info');
        $this->saveFromKeys(BkGuaranteeConfig::CHECKOUT_PLACEMENT, BkGuaranteeConfig::checkoutPlacements(), 'summary');
        $this->saveFromKeys(
            BkGuaranteeConfig::GARAN_CHECKOUT_PLACEMENT,
            BkGuaranteeConfig::garanCheckoutPlacements(),
            BkGuaranteeConfig::defaultGaranCheckoutPlacement()
        );

        foreach ([BkGuaranteeConfig::INCLUDED_CATEGORIES, BkGuaranteeConfig::EXCLUDED_CATEGORIES,
                  BkGuaranteeConfig::EXCLUDED_PRODUCTS, BkGuaranteeConfig::B2B_GROUPS] as $key) {
            Configuration::updateValue($key, $this->idListFrom($key));
        }

        BkGuaranteeLogger::confirmation('Configuración guardada');
        $this->confirmations[] = $this->module->t('Settings updated.', [], 'Modules.Bkguarantee.Admin');
    }

    /**
     * @param string $key
     * @param array  $allowed
     * @param string $fallback
     */
    private function saveFromList($key, array $allowed, $fallback)
    {
        $value = Tools::getValue($key);
        Configuration::updateValue($key, in_array($value, $allowed, true) ? $value : $fallback);
    }

    /**
     * @param string $key
     * @param array  $allowed Mapa clave => hook
     * @param string $fallback
     */
    private function saveFromKeys($key, array $allowed, $fallback)
    {
        $value = Tools::getValue($key);
        Configuration::updateValue($key, isset($allowed[$value]) ? $value : $fallback);
    }

    /**
     * Normaliza a lista de enteros separados por comas, venga de un multiselect o del campo oculto
     * del buscador de productos.
     *
     * @param string $field
     *
     * @return string
     */
    private function idListFrom($field)
    {
        $raw = Tools::getValue($field);
        $ids = is_array($raw) ? $raw : preg_split('/[^0-9]+/', (string) $raw);
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        return implode(',', $ids);
    }

    private function renderConfig()
    {
        $categories = [];
        foreach (Category::getSimpleCategories((int) $this->context->language->id) as $category) {
            $categories[] = ['id' => (int) $category['id_category'], 'name' => $category['name']];
        }

        $groups = [];
        foreach (Group::getGroups((int) $this->context->language->id) as $group) {
            $groups[] = ['id' => (int) $group['id_group'], 'name' => $group['name']];
        }

        $rows = BkGuaranteeNotice::coverage();
        $preview = null;
        $iso = $this->context->language->iso_code;
        if (BkGuaranteeNotice::pathFor($iso) !== null) {
            $preview = BkGuaranteeNotice::urlFor($iso);
        } else {
            foreach ($rows as $row) {
                if ($row['ready']) {
                    $preview = BkGuaranteeNotice::urlFor($row['iso']);
                    break;
                }
            }
        }

        $values = [];
        foreach (array_keys(BkGuaranteeConfig::getDefaults()) as $key) {
            $values[$key] = Configuration::get($key);
        }
        $values[BkGuaranteeConfig::WIDTH] = BkGuaranteeConfig::getWidth();
        $values[BkGuaranteeConfig::GARAN_WIDTH] = BkGuaranteeConfig::getGaranWidth();
        $values[BkGuaranteeConfig::STYLE] = BkGuaranteeConfig::getStyle();
        $values[BkGuaranteeConfig::ALIGN] = BkGuaranteeConfig::getAlign();
        $values[BkGuaranteeConfig::PLACEMENT] = BkGuaranteeConfig::getPlacement();
        $values[BkGuaranteeConfig::GARAN_PLACEMENT] = BkGuaranteeConfig::getGaranPlacement();
        $values[BkGuaranteeConfig::DURABILITY_PLACEMENT] = BkGuaranteeConfig::getDurabilityPlacement();
        $values[BkGuaranteeConfig::CHECKOUT_PLACEMENT] = BkGuaranteeConfig::getCheckoutPlacement();
        $values[BkGuaranteeConfig::GARAN_CHECKOUT_PLACEMENT] = BkGuaranteeConfig::getGaranCheckoutPlacement();
        $values[BkGuaranteeConfig::SCOPE_MODE] = BkGuaranteeConfig::getScopeMode();

        $dir = _PS_MODULE_DIR_ . $this->module->name . '/views/templates/admin/';

        $this->context->smarty->assign([
            'bkguar_rows' => $rows,
            'bkguar_missing' => BkGuaranteeNotice::missingLanguages(),
            'bkguar_preview' => $preview,
            'bkguar_dir' => 'modules/bkguarantee/' . BkGuaranteeNotice::DIR,
            'bkguar_styles' => BkGuaranteeConfig::STYLES,
            'bkguar_style' => BkGuaranteeConfig::getStyle(),
            'bkguar_qr' => BkGuaranteeNotice::qrCheck(BkGuaranteeConfig::getWidth()),
            'bkguar_qr_garan' => BkGuaranteeNotice::qrCheck(
                BkGuaranteeConfig::getGaranWidth(),
                BkGuaranteeNotice::QR_RATIO_LABEL
            ),
            'bkguar_qr_ideal' => BkGuaranteeNotice::widthForComfortableQr(),
            'bkguar_garan_width' => BkGuaranteeConfig::getGaranWidth(),
            'bkguar_categories' => $categories,
            'bkguar_groups' => $groups,
            'bkguar_cat_in' => BkGuaranteeConfig::getIncludedCategories(),
            'bkguar_cat_out' => BkGuaranteeConfig::getExcludedCategories(),
            'bkguar_b2b' => BkGuaranteeConfig::getB2bGroups(),
            'bkguar_prod_out' => $this->productChips(BkGuaranteeConfig::getExcludedProducts()),
            'bkguar_v' => $values,
            'bkguar_switch' => $dir . '_switch.tpl',
            'bkguar_finder' => $dir . '_finder.tpl',
            'bkguar_search_url' => self::$currentIndex . '&token=' . $this->token . '&ajax=1&action=BkSearchProduct',
            'bkguar_action' => self::$currentIndex . '&token=' . $this->token,
            'bkguar_rules_url' => $this->context->link->getAdminLink('AdminBkGuaranteeRules'),
            'bkguar_summary' => $this->summary($rows),
            // Con el resumen final de PrestaShop, el tema pinta el hueco de encima del botón antes
            // del resumen: la etiqueta queda arriba del bloque de revisión y no pegada al botón.
            'bkguar_final_summary' => (bool) Configuration::get('PS_FINAL_SUMMARY_ENABLED'),
            // Las posiciones que ofrece la pantalla son las que tiene esta versión de PrestaShop.
            'bkguar_placements' => BkGuaranteeConfig::placements(),
            'bkguar_garan_co_placements' => BkGuaranteeConfig::garanCheckoutPlacements(),
            'bkguar_can_attach' => BkGuaranteeConfig::canAttach(),
            'bkguar_records_count' => (int) Db::getInstance()->getValue(
                'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . BkGuaranteeOrderRecord::TABLE . '`'
            ),
            'bkguar_records_url' => self::$currentIndex . '&token=' . $this->token . '&bkguarExportRecords=1',
        ]);

        return $this->context->smarty->fetch($dir . 'config.tpl');
    }

    /**
     * Tira de estado de la cabecera: lo que hay que poder leer sin abrir ninguna pestaña, en el
     * orden en que importa —si el módulo está sirviendo algo, si lo sirve en todos los idiomas y
     * si el código QR se escanea al ancho elegido.
     *
     * @param array $rows Cobertura por idioma
     *
     * @return array
     */
    private function summary(array $rows)
    {
        $on = BkGuaranteeConfig::isOn(BkGuaranteeConfig::ENABLED);
        $ready = 0;
        foreach ($rows as $row) {
            $ready += $row['ready'] ? 1 : 0;
        }
        $qr = BkGuaranteeNotice::qrCheck(BkGuaranteeConfig::getWidth());
        $qrWords = [
            'ok' => $this->module->t('scannable', [], 'Modules.Bkguarantee.Admin'),
            'tight' => $this->module->t('tight', [], 'Modules.Bkguarantee.Admin'),
            'bad' => $this->module->t('too small', [], 'Modules.Bkguarantee.Admin'),
        ];
        $blocks = Db::getInstance()->getRow(
            'SELECT SUM(`years` > 0) AS `garan`, SUM(`updates_mode` <> \'\') AS `updates`, SUM(`repair_mode` <> \'\') AS `repair`
             FROM `' . _DB_PREFIX_ . 'bk_guarantee_rule` WHERE `active` = 1'
        );

        return [
            [
                'icon' => 'power-off',
                'label' => $this->module->t('Notice', [], 'Modules.Bkguarantee.Admin'),
                'value' => $on
                    ? $this->module->t('Being served', [], 'Modules.Bkguarantee.Admin')
                    : $this->module->t('Off', [], 'Modules.Bkguarantee.Admin'),
                'level' => $on ? 'ok' : 'bad',
            ],
            [
                'icon' => 'flag',
                'label' => $this->module->t('Languages', [], 'Modules.Bkguarantee.Admin'),
                'value' => $ready . '/' . count($rows),
                'level' => $ready === count($rows) ? 'ok' : 'bad',
            ],
            [
                'icon' => 'qrcode',
                'label' => $this->module->t('QR code', [], 'Modules.Bkguarantee.Admin'),
                'value' => $qr['side'] . ' px, ' . $qrWords[$qr['level']],
                'level' => $qr['level'] === 'ok' ? 'ok' : ($qr['level'] === 'tight' ? 'warn' : 'bad'),
            ],
            [
                'icon' => 'certificate',
                'label' => $this->module->t('GARAN rules', [], 'Modules.Bkguarantee.Admin'),
                'value' => (string) (int) $blocks['garan'],
                'level' => 'info',
            ],
            [
                'icon' => 'refresh',
                'label' => $this->module->t('Software updates', [], 'Modules.Bkguarantee.Admin'),
                'value' => (string) (int) $blocks['updates'],
                'level' => 'info',
            ],
            [
                'icon' => 'wrench',
                'label' => $this->module->t('Repair', [], 'Modules.Bkguarantee.Admin'),
                'value' => (string) (int) $blocks['repair'],
                'level' => 'info',
            ],
        ];
    }

    /**
     * Nombre de cada producto excluido, para que las fichas digan algo más que un número.
     *
     * @param array $ids
     *
     * @return array
     */
    private function productChips(array $ids)
    {
        if (empty($ids)) {
            return [];
        }

        $rows = Db::getInstance()->executeS(
            'SELECT p.`id_product`, pl.`name` FROM `' . _DB_PREFIX_ . 'product` p
             INNER JOIN `' . _DB_PREFIX_ . 'product_lang` pl
                ON pl.`id_product` = p.`id_product` AND pl.`id_lang` = ' . (int) $this->context->language->id . '
             WHERE p.`id_product` IN (' . implode(',', array_map('intval', $ids)) . ')
             GROUP BY p.`id_product`'
        );

        $out = [];
        foreach ((array) $rows as $row) {
            $out[] = ['id' => (int) $row['id_product'], 'name' => $row['name']];
        }

        return $out;
    }

    private function renderInfoPanel()
    {
        $this->context->smarty->assign([
            'bk_remote' => $this->remote(),
            'bkguar_version' => $this->versionState(),
            'bkguar_display_name' => $this->module->displayName,
        ]);

        return $this->context->smarty->fetch(
            _PS_MODULE_DIR_ . $this->module->name . '/views/templates/admin/info-panel.tpl'
        );
    }

    /**
     * Módulos, artículos y última versión publicada, con caché de un día. Si no hay red se pinta
     * la lista que viaja con el módulo: el panel nunca se queda vacío.
     *
     * @return array
     */
    private function remote()
    {
        if ($this->remote !== null) {
            return $this->remote;
        }

        $remote = \BkModules\Registry\V2\Catalog::fetch(
            _PS_CACHE_DIR_ . 'bkguarantee_catalog.json',
            $this->context->language->iso_code,
            $this->module->name
        );

        if (empty($remote['catalog'])) {
            $remote['catalog'] = $this->getFallbackCatalog();
        }

        // Las imágenes se sirven desde la propia tienda: enlazadas a bkmodules.com son, para el
        // navegador, peticiones a otro sitio, y cualquier bloqueador del lado del cliente las
        // retiene sin cerrarlas —la pantalla se queda cargando sin fin.
        $remote = BkGuaranteeRemoteImage::localize($remote);

        $remote['links'] = array_merge(
            [
                'licenses' => 'https://bkmodules.com',
                'contact' => 'https://bkmodules.com',
                'blog' => 'https://bkmodules.com',
            ],
            array_filter(isset($remote['links']) ? $remote['links'] : [])
        );

        $this->remote = $remote;

        return $this->remote;
    }

    /**
     * Versión instalada frente a la última publicada.
     *
     * `known` distingue «estás al día» de «hoy no se ha podido preguntar»: sin red, o con un
     * módulo que todavía no tiene ninguna release, no se afirma ninguna de las dos cosas.
     *
     * @return array
     */
    private function versionState()
    {
        $remote = $this->remote();
        $latest = isset($remote['latest']['version']) ? (string) $remote['latest']['version'] : '';

        return [
            'installed' => $this->module->version,
            'latest' => $latest,
            'known' => $latest !== '',
            'outdated' => $latest !== '' && version_compare($this->module->version, $latest, '<'),
            'url' => !empty($remote['latest']['url']) ? $remote['latest']['url'] : $remote['links']['licenses'],
        ];
    }

    /**
     * Aviso de versión nueva: una actualización pendiente tiene que verse al abrir la pantalla.
     *
     * @return string
     */
    private function renderUpdateNotice()
    {
        $version = $this->versionState();

        if (!$version['outdated']) {
            return '';
        }

        $this->context->smarty->assign('bkguar_version', $version);

        return $this->context->smarty->fetch(
            _PS_MODULE_DIR_ . $this->module->name . '/views/templates/admin/update-notice.tpl'
        );
    }

    /**
     * Lista mínima para cuando bkmodules.com no contesta.
     *
     * @return array
     */
    private function getFallbackCatalog()
    {
        return [
            [
                'name' => 'B2B & VIES Validation',
                'description' => 'Professional registration validated against the EU VIES database.',
                'url' => 'https://bkmodules.com',
                'image' => '',
            ],
            [
                'name' => 'Right of Withdrawal',
                'description' => 'The online withdrawal function required by EU Directive 2023/2673.',
                'url' => 'https://bkmodules.com',
                'image' => '',
            ],
            [
                'name' => 'ALTCHA Anti-Spam',
                'description' => 'A captcha that runs on your own server, with no third-party keys.',
                'url' => 'https://bkmodules.com',
                'image' => '',
            ],
        ];
    }
}
