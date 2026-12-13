{* Variable optionnelle : $open (afficher la recherche d'emblée) *}
<div class="fba-picker-actions">
  <button type="button" class="fba-link js-fba-edit"><i class="icon-search"></i> {l s='Changer de produit' mod='fbastockimport'}</button>
  <button type="button" class="fba-link js-fba-ignore"><i class="icon-eye-slash"></i> {l s='Ignorer' mod='fbastockimport'}</button>
</div>
<div class="fba-picker"{if !isset($open) || !$open} hidden{/if}>
  <input type="text" class="form-control js-fba-search" autocomplete="off"
         placeholder="{l s='Rechercher par nom, référence ou EAN…' mod='fbastockimport'}">
  <div class="fba-results"></div>
</div>
