{**
 * Registro de garantía de un pedido en el back office: lo que la tienda enseñaba al cliente cuando
 * compró, guardado al validarse el pedido (BkGuaranteeOrderRecord). Tarjeta de Bootstrap 4 en la
 * página de pedido de 1.7.7 en adelante y panel de Bootstrap 3 antes. Sin CSS propio: la página del
 * pedido no carga el del módulo, todo es marcado de Bootstrap.
 *}
{if $bkguar_card}<div class="card mt-2 bkguar-record"><div class="card-header"><h3 class="card-header-title">{else}<div class="panel bkguar-record"><div class="panel-heading"><i class="icon-certificate"></i> {/if}{$bkguar_module->t('Guarantee information shown to the customer', [], 'Modules.Bkguarantee.Admin')|escape:'htmlall':'UTF-8'}{if $bkguar_card}</h3></div><div class="card-body">{else}</div>{/if}

{if !$bkguar_record}
  <p class="text-muted">{$bkguar_module->t('This order has no record. Orders placed before version 1.4.0 of the module, or while it was uninstalled, have none.', [], 'Modules.Bkguarantee.Admin')|escape:'htmlall':'UTF-8'}</p>
{else}
  <p>{$bkguar_module->t('Saved when the order was placed. Keep it as proof if the customer makes a claim.', [], 'Modules.Bkguarantee.Admin')|escape:'htmlall':'UTF-8'}</p>

  <table class="table">
    <tbody>
    <tr><th scope="row">{$bkguar_module->t('EU harmonised notice', [], 'Modules.Bkguarantee.Admin')|escape:'htmlall':'UTF-8'}</th><td>
      {if $bkguar_record.order.notice_file}
        {$bkguar_module->t('Official file', [], 'Modules.Bkguarantee.Admin')|escape:'htmlall':'UTF-8'} <code>{$bkguar_record.order.notice_file|escape:'htmlall':'UTF-8'}</code> ({$bkguar_notice_lang|upper|escape:'htmlall':'UTF-8'})
        {if $bkguar_notice_url}
          · <a href="{$bkguar_notice_url|escape:'htmlall':'UTF-8'}" target="_blank" rel="noopener">{$bkguar_module->t('View it', [], 'Modules.Bkguarantee.Admin')|escape:'htmlall':'UTF-8'}</a>
        {else}
          <br><span class="text-warning">{$bkguar_module->t('The module now serves a different file. The fingerprint below identifies the one this customer saw.', [], 'Modules.Bkguarantee.Admin')|escape:'htmlall':'UTF-8'}</span>
        {/if}
        <br><small>SHA-1 {$bkguar_record.order.notice_sha1|escape:'htmlall':'UTF-8'}</small>
      {else}
        {$bkguar_module->t('Not shown', [], 'Modules.Bkguarantee.Admin')|escape:'htmlall':'UTF-8'}
      {/if}
    </td></tr>
    <tr><th scope="row">{$bkguar_module->t('Shown to the customer', [], 'Modules.Bkguarantee.Admin')|escape:'htmlall':'UTF-8'}</th><td>{if $bkguar_points}<ul class="list-unstyled">{foreach from=$bkguar_points item=bkguar_point}<li>{$bkguar_point|escape:'htmlall':'UTF-8'}</li>{/foreach}</ul>{else}{$bkguar_module->t('Nothing was shown to this customer', [], 'Modules.Bkguarantee.Admin')|escape:'htmlall':'UTF-8'}{/if}</td></tr>
    <tr><th scope="row">{$bkguar_module->t('Module version', [], 'Modules.Bkguarantee.Admin')|escape:'htmlall':'UTF-8'}</th><td>{$bkguar_record.order.module_version|escape:'htmlall':'UTF-8'}</td></tr>
    <tr><th scope="row">{$bkguar_module->t('Saved on', [], 'Modules.Bkguarantee.Admin')|escape:'htmlall':'UTF-8'}</th><td>{$bkguar_record.order.date_add|escape:'htmlall':'UTF-8'}</td></tr>
    </tbody>
  </table>

  {if $bkguar_record.lines}
    <table class="table">
      <thead><tr>
        <th>{$bkguar_module->t('Product', [], 'Modules.Bkguarantee.Admin')|escape:'htmlall':'UTF-8'}</th>
        <th>{$bkguar_module->t('Notice on the product page', [], 'Modules.Bkguarantee.Admin')|escape:'htmlall':'UTF-8'}</th>
        <th>GARAN</th>
        <th>{$bkguar_module->t('Software updates and repair', [], 'Modules.Bkguarantee.Admin')|escape:'htmlall':'UTF-8'}</th>
      </tr></thead>
      <tbody>
        {foreach from=$bkguar_record.lines item=bkguar_line}
          <tr>
            <td>{$bkguar_line.product_name|escape:'htmlall':'UTF-8'}</td>
            <td>{if $bkguar_line.notice}{$bkguar_module->t('Yes', [], 'Modules.Bkguarantee.Admin')|escape:'htmlall':'UTF-8'}{else}{$bkguar_module->t('No', [], 'Modules.Bkguarantee.Admin')|escape:'htmlall':'UTF-8'}{/if}</td>
            <td>{if $bkguar_line.garan_years}{$bkguar_module->t('%years% years', ['%years%' => $bkguar_line.garan_years], 'Modules.Bkguarantee.Admin')|escape:'htmlall':'UTF-8'} · {$bkguar_line.garan_brand|escape:'htmlall':'UTF-8'} · {$bkguar_line.garan_model|escape:'htmlall':'UTF-8'}{else}&mdash;{/if}</td>
            <td>
              {if $bkguar_line.durability}
                <ul>
                  {foreach from=$bkguar_line.durability item=bkguar_row}
                    <li>{$bkguar_row.label|escape:'htmlall':'UTF-8'}: {$bkguar_row.text|escape:'htmlall':'UTF-8'}</li>
                  {/foreach}
                </ul>
              {else}&mdash;{/if}
            </td>
          </tr>
        {/foreach}
      </tbody>
    </table>
  {/if}

  <a class="btn btn-default btn-outline-secondary" href="{$bkguar_export_url|escape:'htmlall':'UTF-8'}"><i class="icon-download"></i> {$bkguar_module->t('Download this record (CSV)', [], 'Modules.Bkguarantee.Admin')|escape:'htmlall':'UTF-8'}</a>
{/if}

{if $bkguar_card}</div></div>{else}</div>{/if}
