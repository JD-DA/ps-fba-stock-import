{* Produit associé. Variables : $p (produit ou null), $ignored, $source, $url *}
<div class="fba-product-display">
  <div class="fba-product">
    <div class="fba-thumb">
      {if !$ignored && $p && $p.image}
        <img src="{$p.image|escape:'html':'UTF-8'}" alt="" loading="lazy">
      {elseif $ignored}
        <span class="fba-thumb-empty"><i class="icon-eye-slash"></i></span>
      {else}
        <span class="fba-thumb-empty{if !$p} fba-thumb-missing{/if}"><i class="icon-{if $p}picture{else}question{/if}"></i></span>
      {/if}
    </div>
    <div class="fba-product-info">
      {if $ignored}
        <div class="fba-product-name fba-muted">{l s='SKU ignoré' mod='fbastockimport'}</div>
        <div class="fba-product-meta">{l s='Ce SKU ne modifie pas le stock.' mod='fbastockimport'}</div>
      {elseif $p}
        <div class="fba-product-name">
          {if $url}<a href="{$url|escape:'html':'UTF-8'}" target="_blank" rel="noopener">{$p.name|escape:'html':'UTF-8'}</a>{else}{$p.name|escape:'html':'UTF-8'}{/if}
        </div>
        {if $p.variant}<div class="fba-product-variant">{$p.variant|escape:'html':'UTF-8'}</div>{/if}
        <div class="fba-product-meta">
          <span class="fba-ref">{$p.reference|escape:'html':'UTF-8'|default:'—'}</span>
          {if isset($source) && $source}
            {if $source == 'memory'}<span class="fba-pill fba-pill-info">{l s='Mémorisé' mod='fbastockimport'}</span>
            {elseif $source == 'reference'}<span class="fba-pill fba-pill-success">{l s='Même référence' mod='fbastockimport'}</span>
            {elseif $source == 'ean'}<span class="fba-pill fba-pill-warning">{l s='Trouvé par EAN' mod='fbastockimport'}</span>
            {elseif $source == 'manual'}<span class="fba-pill fba-pill-info">{l s='Choisi à la main' mod='fbastockimport'}</span>{/if}
          {/if}
        </div>
      {else}
        <div class="fba-product-name fba-danger">{l s='Aucun produit trouvé' mod='fbastockimport'}</div>
        <div class="fba-product-meta">{l s='Recherchez le produit correspondant ou ignorez ce SKU.' mod='fbastockimport'}</div>
      {/if}
    </div>
  </div>
</div>
