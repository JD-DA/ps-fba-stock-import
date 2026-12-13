<div class="panel">
  <h3>
    <i class="icon-truck"></i>
    {l s='Expédition' mod='fbastockimport'} {$fba_shipment.shipment_ref|escape:'html':'UTF-8'}
    <span class="badge">{$fba_lines|@count} SKU</span>
    <span class="badge">{$fba_shipment.total_units|intval} {l s='unités' mod='fbastockimport'}</span>
    {if $fba_is_draft}
      <span class="label label-warning">{l s='À valider' mod='fbastockimport'}</span>
    {elseif $fba_shipment.status == 'done'}
      <span class="label label-success">{l s='Validée' mod='fbastockimport'}</span>
    {else}
      <span class="label label-danger">{l s='Interrompue' mod='fbastockimport'}</span>
    {/if}
  </h3>
  <p>
    {if $fba_shipment.name}<strong>{$fba_shipment.name|escape:'html':'UTF-8'}</strong> &middot; {/if}
    {l s='Fichier' mod='fbastockimport'} : {$fba_shipment.filename|escape:'html':'UTF-8'}
    &middot; {l s='importé le' mod='fbastockimport'} {dateFormat date=$fba_shipment.date_add full=1}
    {if $fba_shipment.date_validated}
      &middot; {l s='validé le' mod='fbastockimport'} {dateFormat date=$fba_shipment.date_validated full=1}
      {if $fba_shipment.employee_name}{l s='par' mod='fbastockimport'} {$fba_shipment.employee_name|escape:'html':'UTF-8'}{/if}
      &middot; <strong>{$fba_shipment.removed_units|intval} {l s='unités retirées' mod='fbastockimport'}</strong>
    {/if}
  </p>

  {if $fba_is_draft}
    <div class="alert alert-info">
      {l s='Vérifie les associations et les quantités, puis valide : chaque ligne sera enregistrée comme mouvement de stock « Envoi Amazon FBA » rattaché à cette expédition.' mod='fbastockimport'}
    </div>
  {/if}

  <form method="post" action="{$fba_urls.base|escape:'html':'UTF-8'}&amp;view=shipment&amp;id_shipment={$fba_shipment.id_fbastock_shipment|intval}" class="fba-shipment-form">
    <input type="hidden" name="id_shipment" value="{$fba_shipment.id_fbastock_shipment|intval}">
    <table class="table fba-lines">
      <thead>
        <tr>
          <th>{l s='SKU Amazon' mod='fbastockimport'}</th>
          <th>{l s='Produit PrestaShop' mod='fbastockimport'}</th>
          <th class="text-right">{l s='Expédié' mod='fbastockimport'}</th>
          <th class="fba-col-stock">{l s='Stock' mod='fbastockimport'}</th>
          {if !$fba_is_draft}<th>{l s='Mouvement' mod='fbastockimport'}</th>{/if}
        </tr>
      </thead>
      <tbody>
        {foreach $fba_lines as $line}
          {assign var=unresolved value=(!$line.ignored && !$line.product)}
          <tr class="fba-line{if $line.ignored} fba-ignored{/if}{if $fba_is_draft && $unresolved} fba-unresolved{/if}"
              data-line-id="{$line.id_fbastock_shipment_line|intval}" data-sku="{$line.sku|escape:'html':'UTF-8'}">
            <td class="fba-col-sku">
              <code>{$line.sku|escape:'html':'UTF-8'}</code>
              <div class="fba-title">{$line.title|escape:'html':'UTF-8'}</div>
              {if $line.ean}<small class="text-muted">EAN {$line.ean|escape:'html':'UTF-8'}</small>{/if}
            </td>
            <td class="fba-product-cell">
              {include file="./_product.tpl" p=$line.product ignored=$line.ignored source=$line.match_source url=$line.product_url}
              {if $fba_is_draft}{include file="./_picker.tpl"}{/if}
            </td>
            <td class="text-right"><strong>{$line.quantity|intval}</strong></td>
            <td class="fba-col-stock">
              {if $fba_is_draft}
                {if $line.product}{assign var=initial value=$line.product.quantity}{else}{assign var=initial value=0}{/if}
                <span class="fba-ignored-note">{l s='Non modifié' mod='fbastockimport'}</span>
                <div class="fba-delta" data-initial-quantity="{if $line.product}{$initial|intval}{/if}">
                  <div class="fba-delta-quantity">
                    <span class="initial-quantity">{if $line.product}{$initial|intval}{else}&ndash;{/if}</span>
                    <span class="quantity-update">
                      <span class="fba-arrow">&#10230;</span>
                      <span class="new-quantity">{if $line.product}{($initial + $line.delta_input)|intval}{else}&ndash;{/if}</span>
                    </span>
                  </div>
                  <div class="fba-delta-container">
                    <label>{l s='Ajouter ou retirer des articles' mod='fbastockimport'}</label>
                    <input type="number" step="1" class="form-control fba-delta-input" name="delta[{$line.id_fbastock_shipment_line|intval}]"
                           value="{$line.delta_input|intval}"{if $line.ignored} disabled{/if}>
                  </div>
                </div>
              {elseif $line.ignored}
                <span class="text-muted">{l s='Non modifié' mod='fbastockimport'}</span>
              {else}
                <div class="fba-delta fba-delta-done">
                  <div class="fba-delta-quantity">
                    <span class="initial-quantity">{$line.quantity_before|intval}</span>
                    <span class="quantity-update quantity-modified">
                      <span class="fba-arrow">&#10230;</span>
                      <span class="new-quantity{if $line.quantity_after < 0} fba-negative{/if}">{$line.quantity_after|intval}</span>
                    </span>
                    <span class="fba-delta-badge">{if $line.delta > 0}+{/if}{$line.delta|intval}</span>
                  </div>
                </div>
              {/if}
            </td>
            {if !$fba_is_draft}
              <td>{if $line.id_stock_mvt}#{$line.id_stock_mvt|intval}{else}&ndash;{/if}</td>
            {/if}
          </tr>
        {/foreach}
      </tbody>
    </table>

    {if $fba_is_draft}
      <div class="panel-footer">
        <button type="submit" name="submitFbaDeleteDraft" class="btn btn-default pull-left js-fba-confirm"
                data-confirm="{l s='Supprimer ce brouillon ? Le stock n\'a pas été modifié.' mod='fbastockimport'}">
          <i class="process-icon-delete"></i> {l s='Supprimer le brouillon' mod='fbastockimport'}
        </button>
        <span class="fba-unresolved-msg text-danger"{if !$fba_unresolved} hidden{/if}>
          <span class="js-fba-unresolved-count">{$fba_unresolved|intval}</span> {l s='SKU à associer ou ignorer avant de valider' mod='fbastockimport'}
        </span>
        <button type="submit" name="submitFbaValidate" class="btn btn-primary pull-right js-fba-validate js-fba-confirm"{if $fba_unresolved} disabled{/if}
                data-confirm="{l s='Valider l\'expédition et retirer ces quantités du stock ?' mod='fbastockimport'}">
          <i class="process-icon-save"></i> {l s='Valider et mettre à jour le stock' mod='fbastockimport'}
        </button>
      </div>
    {/if}
  </form>
</div>
