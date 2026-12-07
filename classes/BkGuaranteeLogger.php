<?php
/**
 * Traza del módulo en fichero propio. Es la única vía de logging: nada de error_log ni de
 * PrestaShopLogger, que mezclarían estas líneas con las del núcleo.
 *
 * @author BK Modules
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class BkGuaranteeLogger
{
    const FILE = 'bkguarantee.log';
    /** Tamaño a partir del cual el fichero se rota */
    const MAX_BYTES = 1048576;
    /** Longitud máxima de una entrada: lo que pase se corta */
    const MAX_LENGTH = 2000;

    public static function error($message)
    {
        self::write('error', $message);
    }

    public static function warning($message)
    {
        self::write('warning', $message);
    }

    public static function confirmation($message)
    {
        self::write('confirmation', $message);
    }

    /**
     * Solo escribe con la traza encendida: en marcha normal el fichero no crece.
     */
    public static function debug($message)
    {
        if (BkGuaranteeConfig::isOn(BkGuaranteeConfig::DEBUG)) {
            self::write('debug', $message);
        }
    }

    /**
     * Fichero del registro, en el directorio de logs de PrestaShop (var/logs en 1.7.4+, app/logs en 1.7.0-1.7.3, log
     * en 1.6), que la tienda cierra al acceso web. Invariante: el registro nunca se escribe bajo modules/, que se sirve
     * tal cual.
     *
     * @return string
     */
    public static function path()
    {
        if (is_dir(_PS_ROOT_DIR_ . '/var/logs')) {
            $dir = '/var/logs/';
        } elseif (is_dir(_PS_ROOT_DIR_ . '/app/logs')) {
            $dir = '/app/logs/';
        } else {
            $dir = '/log/';
        }

        return _PS_ROOT_DIR_ . $dir . self::FILE;
    }

    /**
     * Lleva al registro de la tienda el que el módulo guardaba en su carpeta log/ y borra esa carpeta entera, de modo
     * que bajo modules/ no queda ningún registro descargable. Lo llaman install() y la actualización que lo publique.
     */
    public static function moveLegacyLog()
    {
        $legacy = _PS_MODULE_DIR_ . 'bkguarantee/log/';
        if (!is_dir($legacy)) {
            return;
        }
        if (is_file($legacy . self::FILE) && !is_file(self::path())) {
            @rename($legacy . self::FILE, self::path());
        }
        Tools::deleteDirectory($legacy);
    }

    private static function write($level, $message)
    {
        $file = self::path();
        if (is_file($file) && filesize($file) > self::MAX_BYTES) {
            @rename($file, $file . '.1');
        }

        // Una entrada, una línea: sin saltos ni caracteres de control, para que lo que llega de fuera no pueda fingir
        // otra línea, y con tope de longitud, para que un mensaje enorme no fuerce la rotación.
        $message = Tools::substr(preg_replace('/[\x00-\x1F\x7F]+/', ' ', (string) $message), 0, self::MAX_LENGTH);
        @file_put_contents($file, sprintf('[%s] %s: %s%s', date('Y-m-d H:i:s'), strtoupper($level), $message, PHP_EOL), FILE_APPEND);
    }
}
