// Envía los formularios marcados con data-endpoint a enviar.php y muestra el resultado.
(function () {
  [].forEach.call(document.querySelectorAll('form[data-endpoint]'), function (f) {
    var t = f.querySelector('input[name=t]'); if (t) t.value = Date.now();
    var note = document.getElementById(f.dataset.notice);
    var btn = f.querySelector('button[type=submit]');
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      btn.disabled = true; var txt = btn.textContent; btn.textContent = 'Enviando…';
      fetch(f.dataset.endpoint, { method: 'POST', body: new FormData(f) })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          note.textContent = d.msg; note.classList.toggle('err', !d.ok); note.style.display = 'block';
          if (d.ok) { f.reset(); f.style.display = 'none'; }
        })
        .catch(function () {
          note.textContent = 'No se ha podido enviar. Revisa tu conexión e inténtalo de nuevo.';
          note.classList.add('err'); note.style.display = 'block';
        })
        .finally(function () { btn.disabled = false; btn.textContent = txt; });
    });
  });
})();
