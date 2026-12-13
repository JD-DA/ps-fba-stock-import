<div class="panel">
  <h3><i class="icon-upload"></i> {l s='Importer un fichier d\'expédition FBA' mod='fbastockimport'}</h3>
  <p>
    {l s='Envoie le fichier CSV ou TSV téléchargé depuis Seller Central (Envoyer à Amazon). Les quantités expédiées seront retirées du stock de la boutique.' mod='fbastockimport'}
  </p>
  <form action="{$fba_action|escape:'html':'UTF-8'}" method="post" enctype="multipart/form-data" class="form-inline">
    <div class="form-group">
      <input type="file" name="fba_file" accept=".csv,.tsv,.txt" required>
    </div>
    <button type="submit" name="submitFbaFile" class="btn btn-primary">
      <i class="icon-search"></i> {l s='Lire le fichier' mod='fbastockimport'}
    </button>
    <p class="help-block">{l s='Taille maximale : %d Mo.' sprintf=[$fba_max_size_mb] mod='fbastockimport'}</p>
  </form>
</div>

{if $fba_parsed}
  <div class="panel">
    <h3>
      <i class="icon-truck"></i>
      {l s='Expédition' mod='fbastockimport'}
      {if $fba_parsed.shipment_id}{$fba_parsed.shipment_id|escape:'html':'UTF-8'}{/if}
      <span class="badge">{$fba_parsed.lines|@count} SKU</span>
      <span class="badge">{$fba_parsed.total_units|intval} {l s='unités' mod='fbastockimport'}</span>
    </h3>
    <p>
      {if $fba_parsed.shipment_name}<strong>{$fba_parsed.shipment_name|escape:'html':'UTF-8'}</strong> &middot; {/if}
      {l s='Fichier' mod='fbastockimport'} : {$fba_filename|escape:'html':'UTF-8'}
    </p>

    {foreach $fba_parsed.warnings as $warning}
      <div class="alert alert-warning">{$warning|escape:'html':'UTF-8'}</div>
    {/foreach}

    <table class="table">
      <thead>
        <tr>
          <th>{l s='SKU' mod='fbastockimport'}</th>
          <th>{l s='Produit (titre Amazon)' mod='fbastockimport'}</th>
          <th>{l s='EAN' mod='fbastockimport'}</th>
          <th class="text-right">{l s='Quantité expédiée' mod='fbastockimport'}</th>
        </tr>
      </thead>
      <tbody>
        {foreach $fba_parsed.lines as $line}
          <tr>
            <td><code>{$line.sku|escape:'html':'UTF-8'}</code></td>
            <td>{$line.title|escape:'html':'UTF-8'}</td>
            <td>{$line.ean|escape:'html':'UTF-8'}</td>
            <td class="text-right"><strong>{$line.quantity|intval}</strong></td>
          </tr>
        {/foreach}
      </tbody>
    </table>
    <p class="help-block">
      {l s='Aperçu uniquement : le stock n\'est pas encore modifié. La correspondance des SKU et la validation arrivent dans la prochaine version.' mod='fbastockimport'}
    </p>
  </div>
{/if}
