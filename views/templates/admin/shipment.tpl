<div class="panel fba-panel">
  <div class="fba-header">
    <div>
      <div class="fba-kicker">{l s='Expédition Amazon FBA' mod='fbastockimport'}</div>
      <div class="fba-title-ref">
        {$fba_shipment.shipment_ref|escape:'html':'UTF-8'}
        {if $fba_is_draft}
          <span class="fba-pill fba-pill-warning">{l s='À valider' mod='fbastockimport'}</span>
        {elseif $fba_shipment.status == 'done'}
          <span class="fba-pill fba-pill-success">{l s='Validée' mod='fbastockimport'}</span>
        {else}
          <span class="fba-pill fba-pill-danger">{l s='Interrompue' mod='fbastockimport'}</span>
        {/if}
      </div>
      <div class="fba-subtitle">
        {if $fba_shipment.name}{$fba_shipment.name|escape:'html':'UTF-8'} &middot; {/if}
        {$fba_shipment.filename|escape:'html':'UTF-8'}
      </div>
    </div>
    <div class="fba-dates">
      <div><span>{l s='Importée le' mod='fbastockimport'}</span> {dateFormat date=$fba_shipment.date_add full=1}</div>
      {if $fba_shipment.date_validated}
        <div><span>{l s='Validée le' mod='fbastockimport'}</span> {dateFormat date=$fba_shipment.date_validated full=1}</div>
        {if $fba_shipment.employee_name}<div><span>{l s='Par' mod='fbastockimport'}</span> {$fba_shipment.employee_name|escape:'html':'UTF-8'}</div>{/if}
      {/if}
    </div>
  </div>

  <div class="fba-stats">
    <div class="fba-stat">
      <div class="fba-stat-value">{$fba_lines|@count}</div>
      <div class="fba-stat-label">{l s='SKU dans le fichier' mod='fbastockimport'}</div>
    </div>
    <div class="fba-stat">
      <div class="fba-stat-value js-fba-stat-matched">{$fba_stats.matched|intval}</div>
      <div class="fba-stat-label">{l s='associés' mod='fbastockimport'}</div>
    </div>
    <div class="fba-stat">
      <div class="fba-stat-value js-fba-stat-ignored">{$fba_stats.ignored|intval}</div>
      <div class="fba-stat-label">{l s='ignorés' mod='fbastockimport'}</div>
    </div>
    {if $fba_is_draft}
      <div class="fba-stat{if $fba_unresolved} fba-stat-alert{/if} js-fba-stat-unresolved-box">
        <div class="fba-stat-value js-fba-stat-unresolved">{$fba_unresolved|intval}</div>
        <div class="fba-stat-label">{l s='à associer' mod='fbastockimport'}</div>
      </div>
    {/if}
    <div class="fba-stat fba-stat-main">
      <div class="fba-stat-value"><span class="js-fba-stat-units">{if $fba_is_draft}{$fba_stats.to_remove|intval}{else}{$fba_shipment.removed_units|intval}{/if}</span> <small>/ {$fba_shipment.total_units|intval}</small></div>
      <div class="fba-stat-label">{if $fba_is_draft}{l s='unités à retirer du stock' mod='fbastockimport'}{else}{l s='unités retirées du stock' mod='fbastockimport'}{/if}</div>
    </div>
  </div>

  {if $fba_is_draft}
    <p class="fba-help">
      <i class="icon-info-circle"></i>
      {l s='Vérifiez les associations et les quantités, puis validez : chaque ligne sera enregistrée comme mouvement de stock « Envoi Amazon FBA » rattaché à cette expédition.' mod='fbastockimport'}
    </p>
  {/if}

  <form method="post" action="{$fba_urls.base|escape:'html':'UTF-8'}&amp;view=shipment&amp;id_shipment={$fba_shipment.id_fbastock_shipment|intval}" class="fba-shipment-form">
    <input type="hidden" name="id_shipment" value="{$fba_shipment.id_fbastock_shipment|intval}">
    <table class="fba-table">
      <thead>
        <tr>
          <th class="fba-col-product">{l s='Produit PrestaShop' mod='fbastockimport'}</th>
          <th class="fba-col-amazon">{l s='Article Amazon' mod='fbastockimport'}</th>
          <th class="fba-col-qty">{l s='Expédié' mod='fbastockimport'}</th>
          <th class="fba-col-stock">{l s='Stock' mod='fbastockimport'}</th>
          {if !$fba_is_draft}<th class="fba-col-mvt">{l s='Mouvement' mod='fbastockimport'}</th>{/if}
        </tr>
      </thead>
      <tbody>
        {foreach $fba_lines as $line}
          {assign var=unresolved value=(!$line.ignored && !$line.product)}
          <tr class="fba-line{if $line.ignored} fba-ignored{/if}{if $fba_is_draft && $unresolved} fba-unresolved{/if}"
              data-line-id="{$line.id_fbastock_shipment_line|intval}" data-sku="{$line.sku|escape:'html':'UTF-8'}">
            <td class="fba-col-product fba-product-cell">
              {include file="./_product.tpl" p=$line.product ignored=$line.ignored source=$line.match_source url=$line.product_url}
              {if $fba_is_draft}{include file="./_picker.tpl" open=$unresolved}{/if}
            </td>
            <td class="fba-col-amazon">
              <div class="fba-sku">{$line.sku|escape:'html':'UTF-8'}</div>
              <div class="fba-amazon-title" title="{$line.title|escape:'html':'UTF-8'}">{$line.title|escape:'html':'UTF-8'}</div>
              <div class="fba-amazon-ids">
                {if $line.asin}<span>ASIN {$line.asin|escape:'html':'UTF-8'}</span>{/if}
                {if $line.ean}<span>EAN {$line.ean|escape:'html':'UTF-8'}</span>{/if}
              </div>
            </td>
            <td class="fba-col-qty">
              <div class="fba-qty">{$line.quantity|intval}</div>
              <div class="fba-qty-label">{l s='unités' mod='fbastockimport'}</div>
            </td>
            <td class="fba-col-stock">
              {if $fba_is_draft}
                {if $line.product}{assign var=initial value=$line.product.quantity}{else}{assign var=initial value=0}{/if}
                <span class="fba-ignored-note">{l s='Stock non modifié' mod='fbastockimport'}</span>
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
                <span class="fba-ignored-note fba-show">{l s='Stock non modifié' mod='fbastockimport'}</span>
              {else}
                <div class="fba-delta fba-delta-done">
                  <div class="fba-delta-quantity">
                    <span class="initial-quantity">{$line.quantity_before|intval}</span>
                    <span class="quantity-update quantity-modified">
                      <span class="fba-arrow">&#10230;</span>
                      <span class="new-quantity{if $line.quantity_after < 0} fba-negative{/if}">{$line.quantity_after|intval}</span>
                    </span>
                  </div>
                  <div class="fba-delta-badge">{if $line.delta > 0}+{/if}{$line.delta|intval} {l s='articles' mod='fbastockimport'}</div>
                </div>
              {/if}
            </td>
            {if !$fba_is_draft}
              <td class="fba-col-mvt">{if $line.id_stock_mvt}<span class="fba-ref">#{$line.id_stock_mvt|intval}</span>{else}<span class="fba-muted">&ndash;</span>{/if}</td>
            {/if}
          </tr>
        {/foreach}
      </tbody>
    </table>

    {if $fba_is_draft}
      <div class="fba-footer">
        <button type="submit" name="submitFbaDeleteDraft" class="btn btn-default js-fba-confirm"
                data-confirm="{l s='Supprimer ce brouillon ? Le stock n\'a pas été modifié.' mod='fbastockimport'}">
          <i class="icon-trash"></i> {l s='Supprimer le brouillon' mod='fbastockimport'}
        </button>
        <div class="fba-footer-right">
          <span class="fba-unresolved-msg"{if !$fba_unresolved} hidden{/if}>
            <i class="icon-warning"></i> <span class="js-fba-unresolved-count">{$fba_unresolved|intval}</span> {l s='SKU à associer ou ignorer avant de valider' mod='fbastockimport'}
          </span>
          <button type="submit" name="submitFbaValidate" class="btn btn-primary btn-lg js-fba-validate js-fba-confirm"{if $fba_unresolved} disabled{/if}
                  data-confirm="{l s='Valider l\'expédition et retirer ces quantités du stock ?' mod='fbastockimport'}">
            <i class="icon-check"></i> {l s='Valider et mettre à jour le stock' mod='fbastockimport'}
          </button>
        </div>
      </div>
    {/if}
  </form>
</div>
