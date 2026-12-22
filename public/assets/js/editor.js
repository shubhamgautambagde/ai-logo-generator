// Logo editor: preview theme, save state via JSON API, SVG + transparent PNG export.
(function () {
  'use strict';

  var grid = document.querySelector('.editor-grid');
  if (!grid) return;

  var projectId = grid.dataset.projectId;
  var conceptId = parseInt(grid.dataset.conceptId, 10);
  var csrf = grid.dataset.csrf;
  var statusEl = document.getElementById('editor-status');
  var preview = document.getElementById('logo-preview');

  function setStatus(text, ok) {
    if (!statusEl) return;
    statusEl.textContent = text;
    statusEl.style.color = ok === false ? '#b91c1c' : '#15803d';
  }

  // Light / dark preview background (exported files stay transparent).
  document.querySelectorAll('[data-bg]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.querySelectorAll('[data-bg]').forEach(function (b) { b.classList.remove('is-active'); });
      btn.classList.add('is-active');
      preview.dataset.bg = btn.dataset.bg;
    });
  });

  // Switch working concept.
  document.querySelectorAll('.concept-pick').forEach(function (btn) {
    btn.addEventListener('click', function () {
      conceptId = parseInt(btn.dataset.id, 10);
      fetch('/api/concepts/' + projectId + '/' + conceptId + '/select', {
        method: 'POST',
        headers: { 'X-CSRF-Token': csrf, 'Accept': 'application/json' }
      }).then(function (res) {
        if (res.ok) window.location.reload();
      });
    });
  });

  function collectPayload() {
    var form = document.getElementById('editor-form');
    var data = new FormData(form);
    var hidden = [];
    document.querySelectorAll('input[name="hidden_layers[]"]').forEach(function (cb, index) {
      if (!cb.checked) hidden.push(index);
    });
    return {
      concept_id: conceptId,
      name: (data.get('name') || '').trim(),
      tagline: (data.get('tagline') || '').trim(),
      font: data.get('font'),
      lockup: data.get('lockup'),
      show_tagline: data.get('show_tagline') === '1',
      palette_colors: Array.prototype.map.call(document.querySelectorAll('input[name="palette_colors[]"]'), function (i) { return i.value; }),
      hidden_layers: hidden
    };
  }

  document.getElementById('editor-save').addEventListener('click', function (event) {
    event.preventDefault();
    setStatus('Saving…');
    fetch('/api/editor/' + projectId + '/state', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': csrf },
      body: JSON.stringify(collectPayload())
    }).then(function (res) {
      return res.json().then(function (data) { return { res: res, data: data }; });
    }).then(function (r) {
      if (!r.res.ok) throw new Error((r.data.error && r.data.error.message) || 'Save failed');
      preview.innerHTML = r.data.data.svg;
      setStatus('Saved.', true);
    }).catch(function (err) { setStatus(err.message, false); });
  });

  document.getElementById('export-svg').addEventListener('click', function () {
    setStatus('Preparing SVG…');
    fetch('/api/export/prepare', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': csrf },
      body: JSON.stringify({ project_id: parseInt(projectId, 10), concept_id: conceptId, format: 'svg' })
    }).then(function (res) { return res.json(); }).then(function (data) {
      if (data.error) throw new Error(data.error.message);
      window.location.href = data.data.download_url;
      setStatus('SVG ready.', true);
    }).catch(function (err) { setStatus(err.message, false); });
  });

  document.getElementById('export-png').addEventListener('click', function () {
    setStatus('Rendering PNG…');
    var svgEl = preview.querySelector('svg');
    if (!svgEl) { setStatus('No logo to render.', false); return; }
    var viewBox = (svgEl.getAttribute('viewBox') || '0 0 512 512').split(/\s+/).map(Number);
    var w = viewBox[2], h = viewBox[3];
    var scale = 2;
    var xml = new XMLSerializer().serializeToString(svgEl);
    var blob = new Blob([xml], { type: 'image/svg+xml;charset=utf-8' });
    var url = URL.createObjectURL(blob);
    var img = new Image();
    img.onload = function () {
      var canvas = document.createElement('canvas');
      canvas.width = w * scale;
      canvas.height = h * scale;
      var ctx = canvas.getContext('2d');
      ctx.clearRect(0, 0, canvas.width, canvas.height);
      ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
      URL.revokeObjectURL(url);
      canvas.toBlob(function (pngBlob) {
        var fd = new FormData();
        fd.append('project_id', projectId);
        fd.append('concept_id', conceptId);
        fd.append('png', pngBlob, 'logo.png');
        fetch('/api/export/png', { method: 'POST', headers: { 'X-CSRF-Token': csrf, 'Accept': 'application/json' }, body: fd })
          .then(function (res) { return res.json(); })
          .then(function (data) {
            if (data.error) throw new Error(data.error.message);
            window.location.href = data.data.download_url;
            setStatus('PNG ready.', true);
          })
          .catch(function (err) { setStatus(err.message, false); });
      }, 'image/png');
    };
    img.onerror = function () { setStatus('SVG render failed in the browser.', false); };
    img.src = url;
  });
})();
