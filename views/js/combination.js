/**
 * Etiqueta GARAN de la combinación elegida en la ficha.
 *
 * Cuando las combinaciones de un producto no llevan todas la misma etiqueta, la ficha trae una
 * variante por etiqueta (garan-combinations.tpl) y aquí se enseña la de la combinación elegida. El
 * tema solo repinta algunos trozos de la ficha al cambiar de combinación —el bloque de compra, y en
 * 1.6 ninguno—, así que el pie de la ficha y la galería dependen de esto.
 *
 * La combinación llega de quien la conoce: desde 1.7, el evento `updatedProduct` de PrestaShop, que
 * trae `id_product_attribute`; en 1.6, el campo `#idCombination` que fija product.js del tema, leído
 * al cargar la página entera y en cada `hashchange`, que el tema provoca al elegir una combinación.
 *
 * Una caja solo cambia si alguna de sus variantes nombra la combinación: la de una vista rápida de
 * otro producto no le toca.
 */
(function () {
    'use strict';

    function show(id) {
        id = String(id || '');
        if (id === '' || id === '0') {
            return;
        }

        document.querySelectorAll('[data-bkgaran-combinations]').forEach(function (box) {
            var variants = box.querySelectorAll('[data-bkgaran-for]');
            var match = null;
            variants.forEach(function (variant) {
                if ((' ' + variant.getAttribute('data-bkgaran-for') + ' ').indexOf(' ' + id + ' ') !== -1) {
                    match = variant;
                }
            });
            if (!match) {
                return;
            }
            variants.forEach(function (variant) {
                variant.hidden = variant !== match;
            });
        });
    }

    function fromField() {
        var field = document.getElementById('idCombination');
        if (field) {
            show(field.value);
        }
    }

    function init() {
        if (window.prestashop && typeof window.prestashop.on === 'function') {
            window.prestashop.on('updatedProduct', function (data) {
                if (data && data.id_product_attribute) {
                    show(data.id_product_attribute);
                }
            });

            return;
        }

        window.addEventListener('hashchange', fromField);
        if (document.readyState === 'complete') {
            fromField();
        } else {
            window.addEventListener('load', fromField);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
