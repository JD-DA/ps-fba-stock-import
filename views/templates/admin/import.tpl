<div class="panel fba-panel">
  <div class="fba-header">
    <div>
      <div class="fba-kicker">{l s='Nouvel import' mod='fbastockimport'}</div>
      <div class="fba-title-ref">{l s='Importer un fichier d\'expédition FBA' mod='fbastockimport'}</div>
      <div class="fba-subtitle">
        {l s='Envoyez le fichier CSV ou TSV téléchargé depuis Seller Central (Envoyer à Amazon). Vous pourrez vérifier les associations et les quantités avant que le stock soit modifié.' mod='fbastockimport'}
      </div>
    </div>
  </div>
  <form action="{$fba_urls.import|escape:'html':'UTF-8'}" method="post" enctype="multipart/form-data" class="fba-upload">
    <label class="fba-dropzone">
      <i class="icon-cloud-upload"></i>
      <span class="fba-dropzone-title js-fba-file-name">{l s='Choisir un fichier ou le déposer ici' mod='fbastockimport'}</span>
      <span class="fba-dropzone-hint">{l s='CSV ou TSV, %d Mo maximum' sprintf=[$fba_max_size_mb] mod='fbastockimport'}</span>
      <input type="file" name="fba_file" accept=".csv,.tsv,.txt" required>
    </label>
    <button type="submit" name="submitFbaFile" class="btn btn-primary btn-lg">
      <i class="icon-search"></i> {l s='Lire le fichier' mod='fbastockimport'}
    </button>
  </form>
</div>

{if $fba_recent}
  <div class="panel fba-panel">
    <div class="fba-header"><div><div class="fba-kicker">{l s='Dernières expéditions' mod='fbastockimport'}</div></div></div>
    {include file="./_shipments_table.tpl" fba_shipments=$fba_recent}
  </div>
{/if}
