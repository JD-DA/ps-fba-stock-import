<div class="panel fba-panel">
  <div class="fba-header">
    <div>
      <div class="fba-kicker">{l s='Toutes les expéditions' mod='fbastockimport'}</div>
      <div class="fba-title-ref">{l s='Historique' mod='fbastockimport'} <span class="fba-count">{$fba_total|intval}</span></div>
    </div>
  </div>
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
    <p class="fba-empty">{l s='Aucune expédition importée pour l\'instant.' mod='fbastockimport'}</p>
  {/if}
</div>
