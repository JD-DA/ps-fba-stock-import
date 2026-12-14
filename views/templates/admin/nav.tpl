<ul class="nav nav-tabs fba-nav">
  <li class="{if $fba_view == 'import'}active{/if}"><a href="{$fba_urls.import|escape:'html':'UTF-8'}"><i class="icon-upload"></i> {l s='Nouvel import' mod='fbastockimport'}</a></li>
  <li class="{if $fba_view == 'history' || $fba_view == 'shipment'}active{/if}"><a href="{$fba_urls.history|escape:'html':'UTF-8'}"><i class="icon-time"></i> {l s='Historique des expéditions' mod='fbastockimport'}</a></li>
  <li class="{if $fba_view == 'mappings'}active{/if}"><a href="{$fba_urls.mappings|escape:'html':'UTF-8'}"><i class="icon-link"></i> {l s='Associations SKU' mod='fbastockimport'}</a></li>
  <li class="{if $fba_view == 'help'}active{/if} fba-nav-help"><a href="{$fba_urls.help|escape:'html':'UTF-8'}"><i class="icon-question-circle"></i> {l s='Aide' mod='fbastockimport'}</a></li>
</ul>
<div id="fba-app" data-ajax-url="{$fba_urls.ajax|escape:'html':'UTF-8'}"></div>
