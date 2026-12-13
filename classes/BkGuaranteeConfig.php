<?php
/**
 * Única fuente de configuración del módulo: toda clave nueva entra aquí, no en el controlador.
 *
 * @author BK Modules
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class BkGuaranteeConfig
{
    /** Interruptor maestro */
    const ENABLED = 'BK_GUAR_ON';
    /** Aviso en la ficha de producto */
    const ON_PRODUCT = 'BK_GUAR_PRODUCT';
    /** Aviso en el resumen del pedido, antes de confirmar */
    const ON_CHECKOUT = 'BK_GUAR_CHECKOUT';
    /** Ancho máximo del aviso en píxeles */
    const WIDTH = 'BK_GUAR_WIDTH';
    /** Oculta el aviso a los clientes de grupos B2B */
    const HIDE_FOR_B2B = 'BK_GUAR_HIDE_B2B';
    /** Grupos considerados B2B, separados por comas */
    const B2B_GROUPS = 'BK_GUAR_B2B_GROUPS';
    /** Presentación: card | framed | plain | band */
    const STYLE = 'BK_GUAR_STYLE';
    /** Alineación dentro de su columna: left | center */
    const ALIGN = 'BK_GUAR_ALIGN';
    /** Punto de la ficha donde se pinta: info | thumbs | footer */
    const PLACEMENT = 'BK_GUAR_PLACEMENT';
    /** Etiqueta GARAN en la ficha de producto */
    const GARAN_ON = 'BK_GUAR_GARAN';
    /** Punto de la ficha donde va la etiqueta: info | thumbs | footer */
    const GARAN_PLACEMENT = 'BK_GUAR_GARAN_PLACE';
    /** Ancho máximo de la etiqueta en píxeles */
    const GARAN_WIDTH = 'BK_GUAR_GARAN_W';
    /** Visualización anidada de la etiqueta: se abre entera al primer clic */
    const GARAN_NESTED = 'BK_GUAR_GARAN_NEST';
    /** Etiqueta de cada producto del carrito inmediatamente antes del botón de compra */
    const GARAN_CHECKOUT = 'BK_GUAR_GARAN_CO';
    /** Punto del checkout donde va la etiqueta: confirmation | payment */
    const GARAN_CHECKOUT_PLACEMENT = 'BK_GUAR_GARAN_CO_PLACE';
    /** Actualizaciones de software y reparación en la ficha y en el correo */
    const DURABILITY = 'BK_GUAR_DURA';
    /** Punto de la ficha donde van: info | thumbs | footer */
    const DURABILITY_PLACEMENT = 'BK_GUAR_DURA_PLACE';
    /** Aviso en el correo de confirmación de pedido */
    const ON_EMAIL = 'BK_GUAR_EMAIL';
    /** Adjunta además el aviso al correo, para que llegue aunque el cliente bloquee imágenes */
    const EMAIL_ATTACH = 'BK_GUAR_EMAIL_ATT';
    /** Punto del checkout donde se pinta: payment | summary */
    const CHECKOUT_PLACEMENT = 'BK_GUAR_CO_PLACE';
    /** Alcance del catálogo: all | categories */
    const SCOPE_MODE = 'BK_GUAR_SCOPE';
    /** Categorías en las que se muestra cuando el alcance es 'categories' */
    const INCLUDED_CATEGORIES = 'BK_GUAR_CAT_IN';
    /** Categorías que nunca llevan aviso */
    const EXCLUDED_CATEGORIES = 'BK_GUAR_CAT_OUT';
    /** Productos que nunca llevan aviso */
    const EXCLUDED_PRODUCTS = 'BK_GUAR_PROD_OUT';
    /** Deja fuera los productos virtuales: servicios y contenido digital no son bienes */
    const SKIP_VIRTUAL = 'BK_GUAR_SKIP_VIRTUAL';
    /** Traza de depuración */
    const DEBUG = 'BK_GUAR_DEBUG';

    /** Alcances admitidos */
    const SCOPE_MODES = ['all', 'categories'];

    /** Presentaciones admitidas */
    const STYLES = ['card', 'framed', 'plain', 'band'];
    /** Alineaciones admitidas */
    const ALIGNS = ['left', 'center'];
    /**
     * Puntos de la ficha que tiene esta versión de PrestaShop, con el hook que los sirve. Cada
     * diferencia entre versiones vive aquí y solo aquí; el resto del módulo pregunta a estas listas.
     *
     *  - 1.7.1+: `info` bajo el bloque de compra, `thumbs` bajo la galería y `footer` al pie.
     *  - 1.6 y 1.7.0: `info` es displayProductButtons —dentro del bloque de compra, tras el botón,
     *    el hueco que 1.7.1 renombró a displayProductAdditionalInfo— y `footer`; la galería no tiene
     *    hook en esas fichas, así que `thumbs` no existe.
     *
     * @return array [posición => hook]
     */
    public static function placements()
    {
        if (version_compare(_PS_VERSION_, '1.7.1.0', '<')) {
            return [
                'info' => 'displayProductButtons',
                'footer' => 'displayFooterProduct',
            ];
        }

        return [
            'info' => 'displayProductAdditionalInfo',
            'thumbs' => 'displayAfterProductThumbs',
            'footer' => 'displayFooterProduct',
        ];
    }

    /**
     * Puntos del checkout admitidos, con el hook que los sirve. En 1.6 el resumen del pedido es el
     * carrito del primer paso (y del checkout de una página): displayShoppingCartFooter, bajo la
     * tabla de productos.
     *
     * displayCheckoutSubtotalDetails NO sirve: el tema solo lo dispara en la línea de gastos de
     * envío y dentro de un <small>, así que en un carrito sin transporte no llega a ejecutarse.
     *
     * @return array [posición => hook]
     */
    public static function checkoutPlacements()
    {
        return [
            'summary' => self::isPs16() ? 'displayShoppingCartFooter' : 'displayCheckoutSummaryTop',
            'payment' => 'displayPaymentTop',
        ];
    }

    /**
     * Puntos del último paso donde va la etiqueta GARAN, con el hook que los sirve.
     *
     * `confirmation` queda encima del botón de compra, pero el classic de 1.7 no dispara ese hook:
     * allí la etiqueta no saldría, y por eso la posición por defecto depende de la versión. En 1.6
     * el botón de compra es del módulo de pago y no hay hueco encima: solo existe `payment`.
     * `payment` está en todos los temas, arriba del paso de pago.
     *
     * @return array [posición => hook]
     */
    public static function garanCheckoutPlacements()
    {
        if (self::isPs16()) {
            return ['payment' => 'displayPaymentTop'];
        }

        return [
            'confirmation' => 'displayCheckoutBeforeConfirmation',
            'payment' => 'displayPaymentTop',
        ];
    }

    /**
     * El adjunto del correo necesita actionEmailSendBefore, que PrestaShop dispara desde 1.7.1. En
     * 1.6 y 1.7.0 el aviso viaja solo en el cuerpo, como imagen y como enlace.
     *
     * @return bool
     */
    public static function canAttach()
    {
        return version_compare(_PS_VERSION_, '1.7.1.0', '>=');
    }

    /**
     * 1.6: sin traductor de Symfony, sin plantillas `module:` y con los recursos del front en
     * displayHeader.
     *
     * @return bool
     */
    public static function isPs16()
    {
        return version_compare(_PS_VERSION_, '1.7.0.0', '<');
    }

    /**
     * Hook del back office donde se enseña el registro de garantía del pedido: la columna principal
     * de la página de pedido de Symfony desde 1.7.7, el pie de la ficha del pedido antes.
     *
     * @return string
     */
    public static function adminOrderHook()
    {
        return version_compare(_PS_VERSION_, '1.7.7.0', '>=') ? 'displayAdminOrderMainBottom' : 'displayAdminOrder';
    }

    /**
     * Hooks que el módulo registra en esta versión: los de cada punto que existe, los del correo, el
     * del pedido que guarda el registro, el que lo enseña en el back office y el de los recursos del
     * front. Solo los de la versión en curso, para no pintar dos veces en un tema que dispare a la vez
     * un hook antiguo y su sustituto.
     *
     * @return array
     */
    public static function hooks()
    {
        $hooks = array_merge(
            array_values(self::placements()),
            array_values(self::checkoutPlacements()),
            array_values(self::garanCheckoutPlacements()),
            ['actionEmailAddAfterContent', 'actionGetExtraMailTemplateVars', 'actionValidateOrder', self::adminOrderHook()],
            self::canAttach() ? ['actionEmailSendBefore'] : [],
            [self::isPs16() ? 'displayHeader' : 'actionFrontControllerSetMedia']
        );

        return array_values(array_unique($hooks));
    }

    /**
     * Ancho por debajo del cual el aviso deja de leerse. El mínimo se queda bajo a propósito —hay
     * temas con columnas estrechas—, pero la pantalla de configuración avisa de que a esos anchos
     * el código QR ya no se escanea, que es lo que el anexo I sí exige.
     */
    const WIDTH_MIN = 240;
    /** Ancho por encima del cual el aviso desborda la columna de cualquier tema */
    const WIDTH_MAX = 720;

    /**
     * @return array Claves con su valor por defecto
     */
    public static function getDefaults()
    {
        return [
            self::ENABLED => '1',
            self::ON_PRODUCT => '1',
            self::ON_CHECKOUT => '1',
            self::WIDTH => '620',
            self::HIDE_FOR_B2B => '0',
            self::B2B_GROUPS => '',
            self::STYLE => 'band',
            self::ALIGN => 'left',
            self::PLACEMENT => 'footer',
            self::CHECKOUT_PLACEMENT => 'summary',
            self::GARAN_ON => '1',
            self::GARAN_PLACEMENT => 'thumbs',
            self::GARAN_WIDTH => '420',
            self::GARAN_NESTED => '1',
            self::GARAN_CHECKOUT => '1',
            self::GARAN_CHECKOUT_PLACEMENT => self::defaultGaranCheckoutPlacement(),
            self::DURABILITY => '1',
            self::DURABILITY_PLACEMENT => 'info',
            self::ON_EMAIL => '1',
            self::EMAIL_ATTACH => '1',
            self::SCOPE_MODE => 'all',
            self::INCLUDED_CATEGORIES => '',
            self::EXCLUDED_CATEGORIES => '',
            self::EXCLUDED_PRODUCTS => '',
            self::SKIP_VIRTUAL => '0',
            self::DEBUG => '0',
        ];
    }

    /**
     * Da de alta, como valor global, las claves que falten. El global es el que heredan todas las
     * tiendas: escrito en la tienda del contexto, en multitienda las demás se quedarían sin la
     * clave y con la función apagada. Lo que una tienda ya tenga propio no se toca, y una
     * actualización nunca pisa un ajuste del comerciante.
     */
    public static function installDefaults()
    {
        foreach (self::getDefaults() as $key => $value) {
            if (!Configuration::hasKey($key)) {
                Configuration::updateGlobalValue($key, $value);
            }
        }
    }

    public static function uninstallKeys()
    {
        foreach (array_keys(self::getDefaults()) as $key) {
            Configuration::deleteByName($key);
        }
    }

    /**
     * @param string $key
     *
     * @return bool
     */
    public static function isOn($key)
    {
        return (bool) Configuration::get($key);
    }

    /**
     * El ancho se acota al leerlo, no al guardarlo: así un valor heredado de otra instalación o
     * escrito a mano en la base de datos tampoco puede dejar el aviso ilegible.
     *
     * @return int
     */
    public static function getWidth()
    {
        $width = (int) Configuration::get(self::WIDTH);

        return max(self::WIDTH_MIN, min(self::WIDTH_MAX, $width ?: 620));
    }

    /**
     * Los tres ajustes de presentación se validan al leerlos contra su lista blanca: un valor
     * heredado de otra instalación o escrito a mano en la base de datos no puede dejar la tarjeta
     * con una clase que el CSS no conoce.
     *
     * @return string
     */
    public static function getStyle()
    {
        $value = (string) Configuration::get(self::STYLE);

        return in_array($value, self::STYLES, true) ? $value : 'card';
    }

    /**
     * @return string
     */
    public static function getAlign()
    {
        $value = (string) Configuration::get(self::ALIGN);

        return in_array($value, self::ALIGNS, true) ? $value : 'left';
    }

    /**
     * @return string
     */
    public static function getPlacement()
    {
        return self::pick(self::PLACEMENT, self::placements(), 'info');
    }

    /**
     * @return string
     */
    public static function getGaranPlacement()
    {
        return self::pick(self::GARAN_PLACEMENT, self::placements(), 'thumbs');
    }

    /**
     * @return string
     */
    public static function getDurabilityPlacement()
    {
        return self::pick(self::DURABILITY_PLACEMENT, self::placements(), 'info');
    }

    /**
     * @return int
     */
    public static function getGaranWidth()
    {
        $width = (int) Configuration::get(self::GARAN_WIDTH);

        return max(180, min(520, $width ?: 420));
    }

    /**
     * @return string
     */
    public static function getCheckoutPlacement()
    {
        return self::pick(self::CHECKOUT_PLACEMENT, self::checkoutPlacements(), 'summary');
    }

    /**
     * @return string
     */
    public static function getGaranCheckoutPlacement()
    {
        return self::pick(self::GARAN_CHECKOUT_PLACEMENT, self::garanCheckoutPlacements(), self::defaultGaranCheckoutPlacement());
    }

    /**
     * Encima del botón desde PrestaShop 8, cuyo classic dispara displayCheckoutBeforeConfirmation;
     * en 1.7, arriba del paso de pago, el único punto que su classic tiene antes del botón.
     *
     * @return string
     */
    public static function defaultGaranCheckoutPlacement()
    {
        return version_compare(_PS_VERSION_, '8.0.0', '>=') ? 'confirmation' : 'payment';
    }

    /**
     * @return string
     */
    public static function getScopeMode()
    {
        $value = (string) Configuration::get(self::SCOPE_MODE);

        return in_array($value, self::SCOPE_MODES, true) ? $value : 'all';
    }

    /**
     * @return array Identificadores de grupo considerados B2B
     */
    public static function getB2bGroups()
    {
        return self::idList(self::B2B_GROUPS);
    }

    /**
     * @return array
     */
    public static function getIncludedCategories()
    {
        return self::idList(self::INCLUDED_CATEGORIES);
    }

    /**
     * @return array
     */
    public static function getExcludedCategories()
    {
        return self::idList(self::EXCLUDED_CATEGORIES);
    }

    /**
     * @return array
     */
    public static function getExcludedProducts()
    {
        return self::idList(self::EXCLUDED_PRODUCTS);
    }

    /**
     * Posición guardada si esta versión la tiene; si no, la de por defecto, y si tampoco existe aquí
     * (la galería en 1.6), la primera de la lista.
     *
     * @param string $key
     * @param array  $allowed [posición => hook]
     * @param string $default
     *
     * @return string
     */
    private static function pick($key, array $allowed, $default)
    {
        $value = (string) Configuration::get($key);
        if (isset($allowed[$value])) {
            return $value;
        }

        return isset($allowed[$default]) ? $default : (string) key($allowed);
    }

    /**
     * Las listas se guardan como texto separado por comas y se limpian al leerlas: así una lista
     * escrita a mano o traída de otra instalación no puede colar nada que no sea un identificador.
     *
     * @param string $key
     *
     * @return array
     */
    private static function idList($key)
    {
        $raw = (string) Configuration::get($key);
        $ids = array_filter(array_map('intval', preg_split('/[^0-9]+/', $raw)));

        return array_values(array_unique($ids));
    }
}
