<table class="fba-table fba-history">
  <thead>
    <tr>
      <th>{l s='Expédition' mod='fbastockimport'}</th>
      <th>{l s='Importée' mod='fbastockimport'}</th>
      <th>{l s='Validée' mod='fbastockimport'}</th>
      <th class="fba-col-qty">{l s='SKU' mod='fbastockimport'}</th>
      <th class="fba-col-qty">{l s='Unités' mod='fbastockimport'}</th>
      <th>{l s='Statut' mod='fbastockimport'}</th>
      <th class="fba-col-actions"></th>
    </tr>
  </thead>
  <tbody>
    {foreach $fba_shipments as $s}
      <tr class="fba-line">
        <td>
          <div class="fba-product-name">{$s.shipment_ref|escape:'html':'UTF-8'}</div>
          <div class="fba-product-meta">{$s.name|escape:'html':'UTF-8'}</div>
        </td>
        <td class="fba-muted">{dateFormat date=$s.date_add full=1}</td>
        <td>
          {if $s.date_validated}
            {dateFormat date=$s.date_validated full=1}
            {if $s.employee_name}<div class="fba-product-meta">{$s.employee_name|escape:'html':'UTF-8'}</div>{/if}
          {else}<span class="fba-muted">&ndash;</span>{/if}
        </td>
        <td class="fba-col-qty">
          <div class="fba-qty fba-qty-sm">{$s.nb_lines|intval}</div>
          {if $s.nb_ignored > 0}<div class="fba-qty-label">{$s.nb_ignored|intval} {l s='ignorés' mod='fbastockimport'}</div>{/if}
        </td>
        <td class="fba-col-qty">
          {if $s.status == 'done'}
            <div class="fba-qty fba-qty-sm">&minus;{$s.removed_units|intval}</div><div class="fba-qty-label">{l s='retirées' mod='fbastockimport'}</div>
          {else}
            <div class="fba-qty fba-qty-sm fba-muted">{$s.total_units|intval}</div><div class="fba-qty-label">{l s='prévues' mod='fbastockimport'}</div>
          {/if}
        </td>
        <td>
          {if $s.status == 'done'}<span class="fba-pill fba-pill-success">{l s='Validée' mod='fbastockimport'}</span>
          {elseif $s.status == 'draft'}<span class="fba-pill fba-pill-warning">{l s='À valider' mod='fbastockimport'}</span>
          {else}<span class="fba-pill fba-pill-danger">{l s='Interrompue' mod='fbastockimport'}</span>{/if}
        </td>
        <td class="fba-col-actions">
          <a class="btn btn-default btn-sm" href="{$fba_urls.base|escape:'html':'UTF-8'}&amp;view=shipment&amp;id_shipment={$s.id_fbastock_shipment|intval}">
            {if $s.status == 'draft'}<i class="icon-pencil"></i> {l s='Continuer' mod='fbastockimport'}{else}<i class="icon-eye"></i> {l s='Détail' mod='fbastockimport'}{/if}
          </a>
        </td>
      </tr>
    {/foreach}
  </tbody>
</table>
