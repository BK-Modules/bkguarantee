<?php
/**
 * BkGuarantee — actualización a 1.4.0.
 *
 * GARAN por combinación y registro de lo que vio cada cliente al comprar. Crea las dos tablas del
 * registro (`bk_guarantee_order` y `bk_guarantee_order_line`) y registra los hooks nuevos: el que lo
 * guarda al validarse el pedido y el que lo enseña en la página del pedido. Las reglas existentes no
 * cambian: el filtro de combinaciones es un valor nuevo de `filter_type`, sin columnas nuevas.
 *
 * Los pedidos anteriores quedan sin registro: lo que vio aquel cliente ya no se puede reconstruir.
 * No pisa ningún ajuste y se puede ejecutar dos veces.
 *
 * @author BK Modules
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_1_4_0($module)
{
    if (!BkGuaranteeOrderRecord::installTables()) {
        BkGuaranteeLogger::error('Actualización a 1.4.0: no se pudieron crear las tablas del registro de pedidos');

        return false;
    }

    if (!$module->registerHooks()) {
        return false;
    }

    BkGuaranteeConfig::installDefaults();

    BkGuaranteeLogger::confirmation('Actualizado a ' . $module->version . ': GARAN por combinación y registro por pedido');

    \BkModules\Registry\V2\InstallReporter::report($module->name, $module->version, 'upgrade');

    return true;
}
