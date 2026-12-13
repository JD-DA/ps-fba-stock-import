<div class="panel">
  <h3><i class="icon-time"></i> {l s='Historique des expéditions' mod='fbastockimport'} <span class="badge">{$fba_total|intval}</span></h3>
  {if $fba_shipments}
    {include file="./_shipments_table.tpl"}
    {if $fba_pages > 1}
      <ul class="pagination">
        {for $p=1 to $fba_pages}
          <li class="{if $p == $fba_page}active{/if}"><a href="{$fba_urls.history|escape:'html':'UTF-8'}&amp;page={$p}">{$p}</a></li>
        {/for}
      </ul>
    {/if}
  {else}
    <p class="text-muted">{l s='Aucune expédition importée pour l\'instant.' mod='fbastockimport'}</p>
  {/if}
</div>
