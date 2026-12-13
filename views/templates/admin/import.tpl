<div class="panel">
  <h3><i class="icon-upload"></i> {l s='Importer un fichier d\'expédition FBA' mod='fbastockimport'}</h3>
  <p>
    {l s='Envoie le fichier CSV ou TSV téléchargé depuis Seller Central (Envoyer à Amazon). Tu pourras vérifier les associations et les quantités avant que le stock soit modifié.' mod='fbastockimport'}
  </p>
  <form action="{$fba_urls.import|escape:'html':'UTF-8'}" method="post" enctype="multipart/form-data" class="form-inline">
    <div class="form-group">
      <input type="file" name="fba_file" accept=".csv,.tsv,.txt" required>
    </div>
    <button type="submit" name="submitFbaFile" class="btn btn-primary">
      <i class="icon-search"></i> {l s='Lire le fichier' mod='fbastockimport'}
    </button>
    <p class="help-block">{l s='Taille maximale : %d Mo.' sprintf=[$fba_max_size_mb] mod='fbastockimport'}</p>
  </form>
</div>

{if $fba_recent}
  <div class="panel">
    <h3><i class="icon-time"></i> {l s='Dernières expéditions' mod='fbastockimport'}</h3>
    {include file="./_shipments_table.tpl" fba_shipments=$fba_recent}
  </div>
{/if}
