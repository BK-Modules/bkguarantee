{**
 * Etiqueta GARAN de un producto cuyas combinaciones no llevan todas la misma.
 *
 * Una variante por etiqueta distinta, con las combinaciones a las que corresponde en
 * `data-bkgaran-for`; las combinaciones sin etiqueta tienen también su variante, vacía. Así cada
 * combinación del producto está en una sola variante, y combination.js sabe que un cambio de
 * combinación le toca a esta caja solo si alguna variante la nombra. Se ve la de la combinación que
 * enseña la ficha; dentro va la misma garan.tpl, que no se redibuja.
 *}
<div class="bkgaran-combinations" data-bkgaran-combinations>
  {foreach from=$bkgaran_variants item=bkgaran_variant}
    <div class="bkgaran-combination" data-bkgaran-for="{' '|implode:$bkgaran_variant.combinations|escape:'htmlall':'UTF-8'}"{if !$bkgaran_variant.current} hidden{/if}>
      {if $bkgaran_variant.label}
        {include file=$bkgaran_tpl
          bkgaran_years=$bkgaran_variant.label.years
          bkgaran_brand=$bkgaran_variant.label.brand
          bkgaran_model=$bkgaran_variant.label.model
          bkgaran_field_size=$bkgaran_variant.label.field_size
          bkgaran_years_size=$bkgaran_variant.label.years_size
          bkgaran_uid=$bkgaran_variant.uid}
      {/if}
    </div>
  {/foreach}
</div>
