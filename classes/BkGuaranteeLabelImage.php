<?php
/**
 * Compone la etiqueta GARAN como imagen, para donde no hay navegador que la monte: el correo.
 *
 * En el front la etiqueta es el arte oficial vaciado más un SVG encima. En un correo no hay SVG que
 * valga, así que aquí se dibuja lo mismo con GD sobre el mismo fichero y en las mismas coordenadas.
 * Los elementos que la norma declara intocables siguen siendo píxeles del Diario Oficial: solo se
 * escriben los tres campos editables.
 *
 * @author BK Modules
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class BkGuaranteeLabelImage
{
    /** Arte oficial con los tres campos vaciados */
    const ART = 'views/img/garan-blank.png';
    /**
     * Las mismas coordenadas y tamaños que usa el SVG del front, en píxeles del espacio del arte
     * (741 x 780). GD mide la letra en puntos a 96 ppp: cada tamaño se convierte con PT_PER_PX antes
     * de dibujar o medir, o la letra sale un tercio más grande que en la ficha.
     */
    const BRAND_X = 20;
    const MODEL_X = 727;
    const FIELD_Y = 207;
    const YEARS_X = 22;
    const YEARS_Y = 414;
    const FIELD_SIZE = 29;
    const YEARS_SIZE = 222;
    const PT_PER_PX = 0.75;
    /** Hueco mínimo entre marca y modelo, y tamaño por debajo del cual se recorta la marca */
    const FIELD_GAP = 24;
    const FIELD_MIN_SIZE = 18;
    /**
     * Caja libre de los años en el arte: de YEARS_X hasta el calendario y de la fila de marca y
     * modelo hasta la línea base. Los años encogen hasta caber en ella.
     */
    const YEARS_MAX_RIGHT = 322;
    const YEARS_MAX_TOP = 224;
    /** Calidad del JPEG: alta, porque el QR tiene que seguir leyéndose */
    const QUALITY = 92;
    /** Tope de etiquetas por pedido: un correo con veinte adjuntos no lo quiere nadie */
    const MAX_PER_ORDER = 5;

    /**
     * @param array $label years, brand, model
     *
     * @return string|null Contenido JPEG, o null si no se pudo componer
     */
    public static function render(array $label)
    {
        if (!function_exists('imagettftext')) {
            BkGuaranteeLogger::warning('GD sin soporte de TrueType: la etiqueta no viaja en el correo');

            return null;
        }

        $art = _PS_MODULE_DIR_ . 'bkguarantee/' . self::ART;
        $image = @imagecreatefrompng($art);
        if (!$image) {
            BkGuaranteeLogger::error('No se pudo abrir el arte de la etiqueta: ' . $art);

            return null;
        }

        $black = imagecolorallocate($image, 0, 0, 0);
        $regular = self::font('Inter-Regular.ttf');
        $extraBold = self::font('Inter-ExtraBold.ttf');

        if ($regular === null || $extraBold === null) {
            imagedestroy($image);

            return null;
        }

        $layout = self::layout($label, $regular, $extraBold);
        foreach ($layout as $text) {
            imagettftext($image, $text['size'] * self::PT_PER_PX, 0, $text['x'], $text['y'], $black, $text['font'], $text['text']);
        }

        // JPEG y no PNG: el arte viene de una foto y en PNG cada etiqueta pesa 400 kB, que en un
        // pedido con varios modelos convierte el correo en un ladrillo. La calidad se deja alta
        // para que el QR siga leyéndose.
        ob_start();
        imagejpeg($image, null, self::QUALITY);
        $jpeg = ob_get_clean();
        imagedestroy($image);

        return $jpeg ?: null;
    }

    /**
     * Texto y tamaño de cada campo de la etiqueta, con las medidas reales del texto en la tipografía
     * del arte. Es la única regla de maquetación: la usan la imagen del correo (layout()) y el SVG de
     * la ficha y del checkout (garan.tpl recibe `brand`, `model`, `field_size` y `years_size`).
     *
     * INVARIANTE: ningún campo pisa a otro ni sale de su hueco del arte. Marca y modelo comparten la
     * fila: si no caben con FIELD_GAP entre ellos, encogen juntos hasta FIELD_MIN_SIZE y, si aun así no
     * caben, se recorta la marca con «…» (el modelo identifica el producto y solo se recorta si ni solo
     * cabe en la fila). Los años encogen hasta caber en su caja, de uno a tres dígitos.
     *
     * Sin GD con TrueType o sin las tipografías no hay con qué medir: se devuelven los tamaños del arte.
     *
     * @param array $label years, brand, model
     *
     * @return array years, brand, model (ya recortados si hace falta), field_size, years_size (px)
     */
    public static function fit(array $label)
    {
        $out = [
            'years' => (int) $label['years'],
            'brand' => (string) $label['brand'],
            'model' => (string) $label['model'],
            'field_size' => self::FIELD_SIZE,
            'years_size' => self::YEARS_SIZE,
        ];
        $regular = self::font('Inter-Regular.ttf');
        $extraBold = self::font('Inter-ExtraBold.ttf');
        if (!function_exists('imagettfbbox') || $regular === null || $extraBold === null) {
            return $out;
        }

        $brand = $out['brand'];
        $model = $out['model'];
        $room = self::MODEL_X - self::BRAND_X - self::FIELD_GAP;

        $size = self::FIELD_SIZE;
        $needed = self::measure($size, $regular, $brand)['width'] + self::measure($size, $regular, $model)['width'];
        if ($needed > $room) {
            $size = max(self::FIELD_MIN_SIZE, floor($size * $room / $needed));
        }
        // Un modelo que ni solo cabe en la fila se recorta también: salirse del arte es peor.
        while (self::measure($size, $regular, $model)['width'] > $room + self::FIELD_GAP && Tools::strlen($model) > 1) {
            $model = rtrim(Tools::substr(rtrim($model, '…'), 0, -1)) . '…';
        }
        $modelWidth = self::measure($size, $regular, $model)['width'];
        while ($brand !== '' && self::measure($size, $regular, $brand)['width'] + $modelWidth > $room) {
            $brand = rtrim(Tools::substr(rtrim($brand, '…'), 0, -1)) . '…';
            if ($brand === '…') {
                $brand = '';
            }
        }

        $years = (string) $out['years'];
        $yearsSize = self::YEARS_SIZE;
        $box = self::measure($yearsSize, $extraBold, $years);
        $scale = min(
            1,
            (self::YEARS_MAX_RIGHT - self::YEARS_X) / max(1, $box['width']),
            (self::YEARS_Y - self::YEARS_MAX_TOP) / max(1, $box['ascent'])
        );
        if ($scale < 1) {
            $yearsSize = floor($yearsSize * $scale);
        }

        return ['brand' => $brand, 'model' => $model, 'field_size' => $size, 'years_size' => $yearsSize] + $out;
    }

    /**
     * Dónde va cada campo en la imagen del correo, con el texto y los tamaños de fit().
     *
     * @param array  $label     years, brand, model
     * @param string $regular   Tipografía de marca y modelo
     * @param string $extraBold Tipografía de los años
     *
     * @return array Cada campo: text, font, size (px), x, y (línea base)
     */
    private static function layout(array $label, $regular, $extraBold)
    {
        $fit = self::fit($label);
        $years = (string) $fit['years'];
        $modelWidth = self::measure($fit['field_size'], $regular, $fit['model'])['width'];
        $yearsLeft = self::measure($fit['years_size'], $extraBold, $years)['left'];

        return [
            ['text' => $fit['brand'], 'font' => $regular, 'size' => $fit['field_size'], 'x' => self::BRAND_X, 'y' => self::FIELD_Y],
            ['text' => $fit['model'], 'font' => $regular, 'size' => $fit['field_size'], 'x' => self::MODEL_X - $modelWidth, 'y' => self::FIELD_Y],
            ['text' => $years, 'font' => $extraBold, 'size' => $fit['years_size'], 'x' => self::YEARS_X - $yearsLeft, 'y' => self::YEARS_Y],
        ];
    }

    /**
     * Medidas reales de un texto: ancho, alto sobre la línea base y margen izquierdo del primer glifo.
     *
     * @param float  $px
     * @param string $font
     * @param string $text
     *
     * @return array width, ascent, left (px)
     */
    private static function measure($px, $font, $text)
    {
        if ($text === '') {
            return ['width' => 0, 'ascent' => 0, 'left' => 0];
        }
        $box = imagettfbbox($px * self::PT_PER_PX, 0, $font, $text);

        return [
            'width' => max($box[2], $box[4]) - min($box[0], $box[6]),
            'ascent' => -min($box[5], $box[7]),
            'left' => min($box[0], $box[6]),
        ];
    }

    /**
     * @param string $file
     *
     * @return string|null
     */
    private static function font($file)
    {
        $path = _PS_MODULE_DIR_ . 'bkguarantee/views/fonts/' . $file;
        if (!is_file($path)) {
            BkGuaranteeLogger::error('Falta la tipografía ' . $file . ': la etiqueta no se puede componer');

            return null;
        }

        return $path;
    }

    /**
     * Etiquetas de las líneas de un pedido, cada una la de su combinación, sin repetir: dos unidades
     * o dos combinaciones del mismo modelo no generan dos adjuntos iguales.
     *
     * @param int $idOrder
     *
     * @return array Cada entrada: years, brand, model
     */
    public static function forOrder($idOrder)
    {
        // Se leen las líneas del pedido directamente: Order::getProducts() arrastra la pila de
        // precios y moneda, que en el envío de un correo no hace ninguna falta.
        $rows = Db::getInstance()->executeS(
            'SELECT DISTINCT `product_id`, `product_attribute_id` FROM `' . _DB_PREFIX_ . 'order_detail`
             WHERE `id_order` = ' . (int) $idOrder
        );
        if (empty($rows)) {
            return [];
        }

        $labels = [];
        foreach ($rows as $row) {
            $label = BkGuaranteeRule::labelFor((int) $row['product_id'], (int) $row['product_attribute_id']);
            if ($label === null) {
                continue;
            }

            $key = $label['years'] . '|' . $label['brand'] . '|' . $label['model'];
            $labels[$key] = $label;
        }

        if (count($labels) > self::MAX_PER_ORDER) {
            BkGuaranteeLogger::warning(sprintf(
                'El pedido %d tiene %d etiquetas distintas; solo viajan las %d primeras',
                (int) $idOrder,
                count($labels),
                self::MAX_PER_ORDER
            ));
            $labels = array_slice($labels, 0, self::MAX_PER_ORDER, true);
        }

        return array_values($labels);
    }
}
