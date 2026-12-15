/* Live logboek bij updates en herstel. Zonder JavaScript werken de formulieren gewoon, alleen zonder live voortgang. */
(function () {
  document.querySelectorAll('form[data-confirm]:not([data-live])').forEach(function (f) {
    f.addEventListener('submit', function (ev) { if (!confirm(f.dataset.confirm)) ev.preventDefault(); });
  });
  var box = document.getElementById('livelog');
  if (!box || !window.fetch || !window.FormData) return;
  var pre = box.querySelector('pre'), msg = box.querySelector('[data-msg]');
  document.querySelectorAll('form[data-live]').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      ev.preventDefault();
      if (f.dataset.confirm && !confirm(f.dataset.confirm)) return;
      var off = 0, sent = false, misses = 0, back = f.dataset.back || location.href, body = new FormData(f);
      box.hidden = false; pre.textContent = ''; msg.className = ''; msg.textContent = 'Bezig… Laat dit venster open.';
      document.querySelectorAll('button').forEach(function (b) { b.disabled = true; });
      box.scrollIntoView({ behavior: 'smooth', block: 'start' });
      fetch(f.getAttribute('action') || location.href, { method: 'POST', body: body, credentials: 'same-origin' })
        .catch(function () {}).then(function () { sent = true; });
      function done(status) {
        msg.className = 'flash ' + (status === 'done' ? 'flash-ok' : 'flash-err');
        msg.textContent = status === 'done' ? 'Klaar.'
          : status === 'failed' ? 'Mislukt. Alles is automatisch teruggezet; de website draait op de vorige versie.'
          : 'Mislukt, en terugzetten lukte niet volledig. De website staat in onderhoudsmodus: open de noodherstelpagina (recovery.php).';
        var a = document.createElement('a'); a.className = 'btn'; a.href = back; a.textContent = 'Verder';
        var p = document.createElement('p'); p.appendChild(a); box.appendChild(p);
      }
      (function poll() {
        fetch(f.dataset.live + '&o=' + off, { credentials: 'same-origin', cache: 'no-store' })
          .then(function (r) { return r.ok ? r.json() : null; }).catch(function () { return null; })
          .then(function (d) {
            if (d && typeof d.text === 'string') {
              pre.textContent += d.text; off = d.offset; pre.scrollTop = pre.scrollHeight;
              if (d.status && d.status !== 'running') return done(d.status);
            } else if (sent && ++misses > 2) { location.href = back; return; }
            setTimeout(poll, 1000);
          });
      })();
    });
  });
})();
