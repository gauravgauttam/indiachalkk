/* India Chalk admin behaviour: CKEditor, uploads, media library, repeaters, slugs, SEO preview. */
(function () {
  'use strict';
  var A = window.ICA || {};
  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };

  /* ---------- CKEditor 5 (GPL build from jsDelivr) ---------- */
  function initEditor(textarea) {
    if (!window.CKEDITOR || textarea.dataset.ready) return;
    textarea.dataset.ready = '1';
    var K = window.CKEDITOR;
    var plugins = ['Essentials', 'Paragraph', 'Heading', 'Bold', 'Italic', 'Underline', 'Link', 'AutoLink', 'List', 'BlockQuote',
      'Image', 'ImageCaption', 'ImageStyle', 'ImageToolbar', 'ImageResize', 'ImageUpload', 'ImageInsertViaUrl', 'ImageInsert', 'SimpleUploadAdapter',
      'Table', 'TableToolbar', 'MediaEmbed', 'HorizontalLine', 'PasteFromOffice', 'RemoveFormat', 'SourceEditing', 'Alignment']
      .map(function (n) { return K[n]; }).filter(Boolean);
    var small = !!textarea.closest('.small');
    K.ClassicEditor.create(textarea, {
      licenseKey: 'GPL',
      plugins: plugins,
      toolbar: small
        ? ['bold', 'italic', 'link', 'bulletedList', 'numberedList', '|', 'undo', 'redo']
        : ['heading', '|', 'bold', 'italic', 'link', '|', 'bulletedList', 'numberedList', 'blockQuote', '|', 'insertImage', 'mediaEmbed', 'insertTable', 'horizontalLine', '|', 'alignment', 'removeFormat', 'sourceEditing', '|', 'undo', 'redo'],
      heading: { options: [
        { model: 'paragraph', title: 'Paragraph', class: 'ck-heading_paragraph' },
        { model: 'heading2', view: 'h2', title: 'Section heading (H2)', class: 'ck-heading_heading2' },
        { model: 'heading3', view: 'h3', title: 'Sub-heading (H3)', class: 'ck-heading_heading3' }
      ] },
      image: { toolbar: ['toggleImageCaption', 'imageTextAlternative', '|', 'imageStyle:inline', 'imageStyle:block', 'imageStyle:side'] },
      table: { contentToolbar: ['tableColumn', 'tableRow', 'mergeTableCells'] },
      link: { addTargetToExternalLinks: true, defaultProtocol: 'https://' },
      mediaEmbed: { previewsInData: true },
      simpleUpload: { uploadUrl: A.upload, headers: { 'X-CSRF-TOKEN': A.csrf, 'Accept': 'application/json' } }
    }).then(function (editor) {
      editor.model.document.on('change:data', function () { textarea.value = editor.getData(); });
      textarea._editor = editor;
    }).catch(function (err) { console.error('CKEditor failed to start', err); textarea.style.display = 'block'; });
  }
  $$('textarea[data-editor]').forEach(function (t) { if (!t.closest('template')) initEditor(t); });

  // Make sure editor content is written back before submit.
  $$('form').forEach(function (f) {
    f.addEventListener('submit', function () { $$('textarea[data-editor]', f).forEach(function (t) { if (t._editor) t.value = t._editor.getData(); }); });
  });

  /* ---------- Uploads ---------- */
  function upload(file) {
    var fd = new FormData(); fd.append('file', file);
    return fetch(A.upload, { method: 'POST', body: fd, headers: { 'X-CSRF-TOKEN': A.csrf, 'Accept': 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { return r.json().then(function (j) { if (!r.ok) throw new Error((j.errors && Object.values(j.errors)[0][0]) || j.message || 'Upload failed'); return j; }); });
  }

  function setImage(field, path, url) {
    var input = $('input[type=text]', field), prev = $('[data-preview]', field);
    input.value = path || '';
    prev.style.backgroundImage = url ? 'url("' + url + '")' : '';
    prev.textContent = url ? '' : 'No image yet';
  }

  document.addEventListener('change', function (e) {
    var t = e.target;
    if (t.matches('[data-upload]')) {
      var field = t.closest('[data-image-field]'); var prev = $('[data-preview]', field);
      prev.textContent = 'Uploading…';
      upload(t.files[0]).then(function (j) { setImage(field, j.path, j.url); }, function (err) { prev.textContent = err.message; });
      t.value = '';
    }
    if (t.matches('[data-upload-many]')) {
      var g = t.closest('[data-gallery]'), items = $('[data-items]', g);
      Array.prototype.forEach.call(t.files, function (file) {
        upload(file).then(function (j) { items.insertAdjacentHTML('beforeend', galleryItem(g.dataset.name, j.path, j.url)); }, function (err) { alert(err.message); });
      });
      t.value = '';
    }
  });
  document.addEventListener('input', function (e) {
    var f = e.target.closest('[data-image-field]');
    if (f && e.target.matches('input[type=text]')) {
      var v = e.target.value.trim(); var prev = $('[data-preview]', f);
      prev.style.backgroundImage = /^https?:\/\//.test(v) ? 'url("' + v + '")' : (v ? 'url("/storage/' + v.replace(/^\/+/, '') + '")' : '');
    }
  });
  function galleryItem(name, path, url) {
    return '<div class="item" style="background-image:url(\'' + url + '\')"><input type="hidden" name="' + name + '" value="' + path + '"><button type="button" aria-label="Remove image" data-remove>&times;</button></div>';
  }

  /* ---------- Media library ---------- */
  var modal = $('[data-media-modal]'), pickFor = null;
  document.addEventListener('click', function (e) {
    var t = e.target.closest('button'); if (!t) return;
    if (t.matches('[data-library]')) {
      pickFor = t.closest('[data-image-field]');
      modal.classList.add('on');
      fetch(A.media, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (list) {
        $('[data-media-grid]').innerHTML = list.length ? list.map(function (m) {
          return '<button type="button" data-pick="' + m.path + '" data-url="' + m.url + '" style="background-image:url(\'' + m.url + '\')" title="' + (m.name || '') + '"></button>';
        }).join('') : '<p>No uploads yet. Use Upload to add the first image.</p>';
      });
    }
    if (t.matches('[data-pick]') && pickFor) { setImage(pickFor, t.dataset.pick, t.dataset.url); modal.classList.remove('on'); }
    if (t.matches('[data-media-close]')) modal.classList.remove('on');
    if (t.matches('[data-clear-img]')) setImage(t.closest('[data-image-field]'), '', '');
    if (t.matches('[data-remove]') && t.closest('.gallery-field')) t.closest('.item').remove();

    /* Repeaters */
    if (t.matches('[data-add-row]')) {
      var rep = t.closest('[data-repeater]');
      var html = $('[data-template]', rep).innerHTML.replace(/__I__/g, 'n' + Date.now());
      var holder = document.createElement('div'); holder.innerHTML = html;
      var row = holder.firstElementChild;
      $('[data-rows]', rep).appendChild(row);
      $$('textarea[data-editor]', row).forEach(function (ta) { delete ta.dataset.ready; initEditor(ta); });
      var first = $('input[type=text], select', row); first && first.focus();
    }
    var rowEl = t.closest('[data-row]');
    if (rowEl && t.matches('[data-row-remove]') && confirm('Remove this item?')) rowEl.remove();
    if (rowEl && t.matches('[data-row-up]') && rowEl.previousElementSibling) rowEl.parentNode.insertBefore(rowEl, rowEl.previousElementSibling);
    if (rowEl && t.matches('[data-row-down]') && rowEl.nextElementSibling) rowEl.parentNode.insertBefore(rowEl.nextElementSibling, rowEl);
  });
  modal && modal.addEventListener('click', function (e) { if (e.target === modal) modal.classList.remove('on'); });

  // Live row titles
  document.addEventListener('input', function (e) {
    var row = e.target.closest('[data-row]');
    if (row && /\[(title|question)\]$/.test(e.target.name || '')) $('[data-row-title]', row).textContent = e.target.value || 'New item';
  });

  /* ---------- Checklist filter ---------- */
  document.addEventListener('input', function (e) {
    if (!e.target.matches('[data-checklist] input[type=search]')) return;
    var q = e.target.value.toLowerCase();
    $$('label', e.target.closest('[data-checklist]')).forEach(function (l) { l.style.display = l.textContent.toLowerCase().indexOf(q) === -1 ? 'none' : ''; });
  });

  /* ---------- Slugs ---------- */
  function slugify(s) { return s.toString().normalize('NFKD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/['’]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 120); }
  $$('[data-slug-from]').forEach(function (slug) {
    var src = $('[name="' + slug.dataset.slugFrom + '"]', slug.form);
    var touched = !!slug.value;
    slug.addEventListener('input', function () { touched = true; });
    src && src.addEventListener('input', function () { if (!touched) slug.value = slugify(src.value); });
  });

  /* ---------- SEO preview & counters ---------- */
  $$('[data-count]').forEach(function (c) {
    var input = document.getElementById(c.dataset.count), max = +c.dataset.max;
    var upd = function () { var n = input.value.length; c.textContent = n + ' / ' + max; c.classList.toggle('over', n > max); };
    input.addEventListener('input', upd); upd();
  });
  var t = $('#seo_title'), d = $('#meta_description');
  if (t) t.addEventListener('input', function () { $('[data-seo-t]').textContent = (t.value || 'Page title') + ' | India Chalk'; });
  if (d) d.addEventListener('input', function () { $('[data-seo-d]').textContent = d.value || 'The description that appears in Google results.'; });

  /* Warn before leaving with unsaved changes */
  var form = $('[data-resource-form]'), dirty = false;
  if (form) {
    form.addEventListener('input', function () { dirty = true; });
    form.addEventListener('submit', function () { dirty = false; });
    window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  }
})();
