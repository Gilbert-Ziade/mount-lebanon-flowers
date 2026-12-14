// Admin form: shows each selected image right away, with its own "Added by" field.
// Without JavaScript the form still works: the server then uses the admin's username for every image.
(function () {
  var input = document.getElementById('image-input');
  var list = document.getElementById('upload-list');
  if (!input || !list) return;

  var defaultAuthor = list.dataset.defaultAuthor || '';
  var ALLOWED = ['image/jpeg', 'image/png', 'image/webp'];   // same rules as app/Services/ImageUploader.php
  var MAX_BYTES = 5 * 1024 * 1024;
  var canRemove = typeof DataTransfer === 'function';
  var previewUrls = [];

  // Draws one row per selected file. `names` (optional) restores the typed "Added by" values by position.
  function render(names) {
    previewUrls.forEach(function (url) { URL.revokeObjectURL(url); });
    previewUrls = [];
    list.innerHTML = '';

    var files = Array.from(input.files);
    list.hidden = files.length === 0;

    files.forEach(function (file, i) {
      var url = URL.createObjectURL(file);
      previewUrls.push(url);

      var item = document.createElement('div');
      item.className = 'upload-item';

      var img = document.createElement('img');
      img.src = url;
      img.alt = '';

      var body = document.createElement('div');
      body.className = 'upload-body';

      var fileName = document.createElement('div');
      fileName.className = 'upload-name';
      fileName.textContent = file.name;

      var label = document.createElement('label');
      label.textContent = 'Added by ';
      var text = document.createElement('input');
      text.type = 'text';
      text.name = 'images_added_by[]';            // one value per file, in the same order as the files
      text.maxLength = 120;
      text.value = names && names[i] !== undefined ? names[i] : defaultAuthor;
      label.appendChild(text);

      body.appendChild(fileName);
      body.appendChild(label);

      if (ALLOWED.indexOf(file.type) === -1 || file.size > MAX_BYTES) {
        var warn = document.createElement('div');
        warn.className = 'upload-warn';
        warn.textContent = 'Not saved: only JPG, PNG or WebP up to 5 MB.';
        body.appendChild(warn);
      }

      item.appendChild(img);
      item.appendChild(body);

      if (canRemove) {
        var remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'btn alt sm';
        remove.textContent = 'Remove';
        remove.addEventListener('click', function () { removeAt(i); });
        item.appendChild(remove);
      }

      list.appendChild(item);
    });
  }

  // Takes one file out of the selection (the form then sends only what is left).
  function removeAt(index) {
    var names = Array.from(list.querySelectorAll('input[name="images_added_by[]"]')).map(function (el) {
      return el.value;
    });
    names.splice(index, 1);

    var dt = new DataTransfer();
    Array.from(input.files).forEach(function (file, i) {
      if (i !== index) dt.items.add(file);
    });
    input.files = dt.files;
    render(names);
  }

  // A new selection replaces the old one, so every "Added by" starts from the admin's username.
  input.addEventListener('change', function () { render(null); });
})();

// Colors field: shows a swatch for each color as you type it (hex or CSS name).
// Anything the browser does not recognise is shown in red, so typos are visible before saving.
(function () {
  var input = document.querySelector('input[name="colors"]');
  var preview = document.getElementById('color-preview');
  if (!input || !preview) return;

  function render() {
    preview.innerHTML = '';
    input.value.split(',').map(function (s) { return s.trim(); }).filter(Boolean).forEach(function (value) {
      var valid = window.CSS && typeof CSS.supports === 'function' ? CSS.supports('color', value) : true;

      var chip = document.createElement('span');
      chip.className = 'color-chip' + (valid ? '' : ' invalid');

      var swatch = document.createElement('span');
      swatch.className = 'color-swatch';
      if (valid) swatch.style.background = value;

      var text = document.createElement('span');
      text.textContent = valid ? value : value + ' (unknown color)';

      chip.appendChild(swatch);
      chip.appendChild(text);
      preview.appendChild(chip);
    });
  }

  input.addEventListener('input', render);
  render();
})();
