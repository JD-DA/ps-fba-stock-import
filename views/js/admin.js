/**
 * Expéditions FBA : widget de quantité, recherche de produit, associations.
 * JavaScript sans dépendance (fonctionne sur PrestaShop 1.7, 8 et 9).
 */
(function () {
  'use strict';

  function ready(fn) {
    if (document.readyState !== 'loading') {
      fn();
    } else {
      document.addEventListener('DOMContentLoaded', fn);
    }
  }

  function escapeHtml(str) {
    return String(str === null || str === undefined ? '' : str)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }

  function closest(el, selector) {
    while (el && el.nodeType === 1) {
      if (el.matches(selector)) {
        return el;
      }
      el = el.parentElement;
    }
    return null;
  }

  ready(function () {
    var app = document.getElementById('fba-app');
    if (!app) {
      return;
    }
    var ajaxUrl = app.getAttribute('data-ajax-url');

    function request(action, params) {
      var body = new URLSearchParams();
      body.append('ajax', '1');
      body.append('action', action);
      Object.keys(params).forEach(function (k) {
        body.append(k, params[k]);
      });
      return fetch(ajaxUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
        body: body.toString()
      }).then(function (r) {
        return r.json();
      });
    }

    /* ---------- Widget « stock actuel → stock après » ---------- */

    function refreshDelta(widget) {
      var rawInitial = widget.getAttribute('data-initial-quantity');
      var input = widget.querySelector('.fba-delta-input');
      if (rawInitial === null || rawInitial === '') {
        // Pas encore de produit associé : stock inconnu.
        widget.querySelector('.new-quantity').textContent = '–';
        widget.querySelector('.new-quantity').classList.remove('fba-negative');
        widget.querySelector('.quantity-update').classList.remove('quantity-modified');
        return;
      }
      var initial = parseInt(rawInitial, 10) || 0;
      var delta = parseInt(input.value, 10);
      if (isNaN(delta)) {
        delta = 0;
      }
      var newQty = initial + delta;
      var update = widget.querySelector('.quantity-update');
      var newEl = widget.querySelector('.new-quantity');
      newEl.textContent = newQty;
      update.classList.toggle('quantity-modified', delta !== 0 && !input.disabled);
      newEl.classList.toggle('fba-negative', newQty < 0);
    }

    document.querySelectorAll('.fba-delta').forEach(function (widget) {
      var input = widget.querySelector('.fba-delta-input');
      if (!input) {
        return;
      }
      refreshDelta(widget);
      input.addEventListener('input', function () {
        refreshDelta(widget);
        refreshUnresolved();
      });
    });

    /* ---------- Récapitulatif et SKU restant à associer ---------- */

    function setText(selector, value) {
      var el = document.querySelector(selector);
      if (el) {
        el.textContent = value;
      }
    }

    function refreshUnresolved() {
      var btn = document.querySelector('.js-fba-validate');
      if (!btn) {
        return;
      }
      var lines = document.querySelectorAll('.fba-shipment-form .fba-line');
      var count = 0, matched = 0, ignoredCount = 0, units = 0;
      lines.forEach(function (l) {
        if (l.classList.contains('fba-unresolved')) {
          count++;
        } else if (l.classList.contains('fba-ignored')) {
          ignoredCount++;
        } else {
          matched++;
          var inp = l.querySelector('.fba-delta-input');
          var v = inp ? parseInt(inp.value, 10) : 0;
          if (!isNaN(v)) {
            units -= v;
          }
        }
      });
      setText('.js-fba-stat-unresolved', count);
      setText('.js-fba-stat-matched', matched);
      setText('.js-fba-stat-ignored', ignoredCount);
      setText('.js-fba-stat-units', units);
      var box = document.querySelector('.js-fba-stat-unresolved-box');
      if (box) {
        box.classList.toggle('fba-stat-alert', count > 0);
      }
      btn.disabled = count > 0;
      var msg = document.querySelector('.fba-unresolved-msg');
      if (msg) {
        msg.hidden = count === 0;
        msg.querySelector('.js-fba-unresolved-count').textContent = count;
      }
    }

    /* ---------- Affichage du produit après modification ---------- */

    function renderProduct(row, res) {
      var ignored = !!res.ignored;
      var product = res.product;
      var display = row.querySelector('.fba-product-display');
      if (res.html) {
        var tmp = document.createElement('div');
        tmp.innerHTML = res.html;
        display.parentNode.replaceChild(tmp.firstElementChild, display);
      }
      row.classList.toggle('fba-ignored', ignored);
      row.classList.remove('fba-unresolved');

      var widget = row.querySelector('.fba-delta');
      if (widget) {
        var input = widget.querySelector('.fba-delta-input');
        input.disabled = ignored;
        var initial = ignored ? '' : product.quantity;
        widget.setAttribute('data-initial-quantity', initial);
        widget.querySelector('.initial-quantity').textContent = ignored ? '–' : initial;
        refreshDelta(widget);
      }
      var stockCell = row.querySelector('.js-fba-stock');
      if (stockCell) {
        stockCell.textContent = ignored ? '–' : product.quantity;
      }
      refreshUnresolved();
    }

    function saveMapping(row, params) {
      var lineId = row.getAttribute('data-line-id');
      var promise;
      if (lineId) {
        params.id_line = lineId;
        promise = request('setLineMapping', params);
      } else {
        var sku = row.getAttribute('data-sku');
        var newSku = row.querySelector('.js-fba-new-sku');
        if (newSku) {
          sku = newSku.value.trim();
        }
        if (!sku) {
          window.alert('Saisissez d\'abord le SKU Amazon.');
          return;
        }
        params.sku = sku;
        promise = request('setSkuMapping', params);
      }
      promise.then(function (res) {
        if (res.error) {
          window.alert(res.error);
          return;
        }
        if (row.classList.contains('fba-new-map')) {
          window.location.reload();
          return;
        }
        renderProduct(row, res);
        closePicker(row);
      }).catch(function () {
        window.alert('La sauvegarde a échoué, rechargez la page et réessayez.');
      });
    }

    /* ---------- Recherche de produit ---------- */

    function closePicker(row) {
      var picker = row.querySelector('.fba-picker');
      if (picker) {
        picker.hidden = true;
        picker.querySelector('.fba-results').innerHTML = '';
      }
    }

    var searchTimer = null;

    document.addEventListener('click', function (e) {
      var edit = closest(e.target, '.js-fba-edit');
      if (edit) {
        var row = closest(edit, '.fba-line');
        var picker = row.querySelector('.fba-picker');
        picker.hidden = !picker.hidden;
        if (!picker.hidden) {
          var input = picker.querySelector('.js-fba-search');
          if (!input.value) {
            input.value = row.getAttribute('data-sku') || '';
          }
          input.focus();
          input.dispatchEvent(new Event('input'));
        }
        return;
      }

      var ignore = closest(e.target, '.js-fba-ignore');
      if (ignore) {
        saveMapping(closest(ignore, '.fba-line'), { ignored: 1 });
        return;
      }

      var result = closest(e.target, '.js-fba-result');
      if (result) {
        e.preventDefault();
        saveMapping(closest(result, '.fba-line'), {
          ignored: 0,
          id_product: result.getAttribute('data-id-product'),
          id_product_attribute: result.getAttribute('data-id-product-attribute')
        });
        return;
      }

      var confirmBtn = closest(e.target, '.js-fba-confirm');
      if (confirmBtn && !window.confirm(confirmBtn.getAttribute('data-confirm'))) {
        e.preventDefault();
      }
    });

    document.addEventListener('input', function (e) {
      if (!e.target.classList || !e.target.classList.contains('js-fba-search')) {
        return;
      }
      var input = e.target;
      var results = closest(input, '.fba-picker').querySelector('.fba-results');
      clearTimeout(searchTimer);
      searchTimer = setTimeout(function () {
        var q = input.value.trim();
        if (q.length < 2) {
          results.innerHTML = '';
          return;
        }
        request('searchProducts', { q: q }).then(function (res) {
          if (!res.results || !res.results.length) {
            results.innerHTML = '<div class="fba-results-empty">Aucun produit trouvé pour « '
              + escapeHtml(q) + ' ».</div>';
            return;
          }
          results.innerHTML = res.results.map(function (p) {
            var thumb = p.image
              ? '<img src="' + escapeHtml(p.image) + '" alt="">'
              : '<span class="fba-thumb-empty"><i class="icon-picture"></i></span>';
            return '<a href="#" class="fba-result js-fba-result" data-id-product="' + p.id_product
              + '" data-id-product-attribute="' + p.id_product_attribute + '">'
              + '<span class="fba-thumb">' + thumb + '</span>'
              + '<span class="fba-result-info"><span class="fba-product-name">' + escapeHtml(p.name) + '</span>'
              + (p.variant ? '<span class="fba-product-variant" style="display:block">' + escapeHtml(p.variant) + '</span>' : '')
              + '<span class="fba-ref">' + escapeHtml(p.reference || '—') + '</span></span>'
              + '<span class="fba-result-stock"><strong>' + escapeHtml(p.quantity) + '</strong>en stock</span></a>';
          }).join('');
        });
      }, 250);
    });

    // Entrée dans la recherche : ne pas soumettre le formulaire de validation.
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && e.target.classList
        && (e.target.classList.contains('js-fba-search') || e.target.classList.contains('js-fba-new-sku'))) {
        e.preventDefault();
      }
    });

    /* ---------- Zone de dépôt du fichier ---------- */

    var dropzone = document.querySelector('.fba-dropzone');
    if (dropzone) {
      var fileInput = dropzone.querySelector('input[type=file]');
      var nameEl = dropzone.querySelector('.js-fba-file-name');
      fileInput.addEventListener('change', function () {
        if (fileInput.files.length) {
          nameEl.textContent = fileInput.files[0].name;
        }
      });
      ['dragenter', 'dragover'].forEach(function (ev) {
        dropzone.addEventListener(ev, function () { dropzone.classList.add('fba-dragover'); });
      });
      ['dragleave', 'drop'].forEach(function (ev) {
        dropzone.addEventListener(ev, function () { dropzone.classList.remove('fba-dragover'); });
      });
    }

    refreshUnresolved();
  });
})();
