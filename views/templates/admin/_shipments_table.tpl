<table class="table">
  <thead>
    <tr>
      <th>{l s='Expédition' mod='fbastockimport'}</th>
      <th>{l s='Nom' mod='fbastockimport'}</th>
      <th>{l s='Importée le' mod='fbastockimport'}</th>
      <th>{l s='Validée le' mod='fbastockimport'}</th>
      <th>{l s='Par' mod='fbastockimport'}</th>
      <th class="text-right">{l s='SKU' mod='fbastockimport'}</th>
      <th class="text-right">{l s='Unités retirées' mod='fbastockimport'}</th>
      <th>{l s='Statut' mod='fbastockimport'}</th>
      <th></th>
    </tr>
  </thead>
  <tbody>
    {foreach $fba_shipments as $s}
      <tr>
        <td><strong>{$s.shipment_ref|escape:'html':'UTF-8'}</strong></td>
        <td>{$s.name|escape:'html':'UTF-8'}</td>
        <td>{dateFormat date=$s.date_add full=1}</td>
        <td>{if $s.date_validated}{dateFormat date=$s.date_validated full=1}{else}&ndash;{/if}</td>
        <td>{$s.employee_name|escape:'html':'UTF-8'}</td>
        <td class="text-right">{$s.nb_lines|intval}{if $s.nb_ignored > 0} <span class="text-muted">({$s.nb_ignored|intval} {l s='ignorés' mod='fbastockimport'})</span>{/if}</td>
        <td class="text-right">{if $s.status == 'done'}{$s.removed_units|intval}{else}<span class="text-muted">{$s.total_units|intval} {l s='prévues' mod='fbastockimport'}</span>{/if}</td>
        <td>
          {if $s.status == 'done'}<span class="label label-success">{l s='Validée' mod='fbastockimport'}</span>
          {elseif $s.status == 'draft'}<span class="label label-warning">{l s='À valider' mod='fbastockimport'}</span>
          {else}<span class="label label-danger">{l s='Interrompue' mod='fbastockimport'}</span>{/if}
        </td>
        <td class="text-right">
          <a class="btn btn-default btn-sm" href="{$fba_urls.base|escape:'html':'UTF-8'}&amp;view=shipment&amp;id_shipment={$s.id_fbastock_shipment|intval}">
            {if $s.status == 'draft'}<i class="icon-pencil"></i> {l s='Continuer' mod='fbastockimport'}{else}<i class="icon-eye"></i> {l s='Voir' mod='fbastockimport'}{/if}
          </a>
        </td>
      </tr>
    {/foreach}
  </tbody>
</table>
