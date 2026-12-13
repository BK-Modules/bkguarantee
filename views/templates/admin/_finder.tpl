{**
 * Buscador por AJAX de productos o de combinaciones: se escribe el nombre o la referencia y se van
 * añadiendo fichas. El campo que viaja al servidor sigue siendo una lista de identificadores
 * separados por comas, así que la configuración no cambia de forma por haber cambiado la manera de
 * rellenarla. `url` es la acción que busca y `placeholder` el texto del campo.
 *}
<div class="bkguar-finder" data-target="{$name|escape:'htmlall':'UTF-8'}" data-url="{$url|escape:'htmlall':'UTF-8'}">
  <input type="hidden" name="{$name|escape:'htmlall':'UTF-8'}" value="{$value|escape:'htmlall':'UTF-8'}">
  <div class="input-group fixed-width-xxl">
    <span class="input-group-addon"><i class="icon-search"></i></span>
    <input type="text" class="form-control bkguar-finder__input" autocomplete="off"
           placeholder="{$placeholder|escape:'htmlall':'UTF-8'}">
  </div>
  <div class="bkguar-finder__results"></div>
  <div class="bkguar-finder__chips">
    {foreach from=$items item=it}
      <span class="bkguar-chip" data-id="{$it.id|intval}">
        {$it.name|escape:'htmlall':'UTF-8'} <small>#{$it.id|intval}</small>
        <a href="#" class="bkguar-chip__x" title="{$bkguar_module->t('Remove', [], 'Modules.Bkguarantee.Admin') nofilter}">&times;</a>
      </span>
    {/foreach}
  </div>
</div>
