(function () {
  var f = document.getElementById('f');
  if (!f) { try { localStorage.removeItem('bt_insc_rascunho'); } catch (e) {} return; }
  document.documentElement.classList.add('js');
  var passos = [].slice.call(f.querySelectorAll('.passo'));
  var barra = document.querySelector('.barra');
  var bV = document.getElementById('voltar'), bS = document.getElementById('seguinte'), bE = document.getElementById('enviar');
  var enc = document.getElementById('enc');
  var atual = parseInt(f.dataset.passo || '0', 10) || 0;
  var CHAVE = 'bt_insc_rascunho';

  function mostrar(i) {
    atual = i;
    passos.forEach(function (p, k) { p.classList.toggle('ativo', k === i); });
    bV.style.visibility = i === 0 ? 'hidden' : 'visible';
    bS.hidden = i === passos.length - 1; bE.hidden = !bS.hidden;
    barra.style.width = ((i + 1) / passos.length * 100) + '%';
  }

  function atualizarEnc() {
    var r = f.querySelector('input[name="acompanhante"]:checked');
    var on = !!r && r.value === '0';
    enc.hidden = !on;
    enc.querySelectorAll('input').forEach(function (el) { el.required = on; });
  }

  function msg(el, texto) {
    var q = el.closest('.q'); if (!q) return;
    var p = q.querySelector('.erro');
    if (!texto) { q.classList.remove('tem-erro'); if (p) p.remove(); return; }
    q.classList.add('tem-erro');
    if (!p) { p = document.createElement('p'); p.className = 'erro'; p.setAttribute('role', 'alert'); q.appendChild(p); }
    p.textContent = texto;
  }

  function validarPasso(i) {
    var ok = true, primeiro = null, vistos = {};
    passos[i].querySelectorAll('input,select').forEach(function (el) {
      if (el.closest('[hidden]') || el.type === 'hidden') return;
      var erro = '';
      if (el.type === 'radio') {
        if (vistos[el.name]) return; vistos[el.name] = 1;
        if (!f.querySelector('input[name="' + el.name + '"]:checked')) erro = 'Escolha uma opção.';
      } else if (el.required && !el.value.trim()) erro = 'Campo obrigatório.';
      else if (!el.checkValidity()) erro = el.type === 'email' ? 'Indique um e-mail válido.' : el.type === 'tel' ? 'Indique só números, ex.: 923 456 789.' : 'Verifique este campo.';
      msg(el, erro);
      if (erro) { ok = false; primeiro = primeiro || el; }
    });
    if (primeiro) { primeiro.closest('.q').scrollIntoView({ behavior: 'smooth', block: 'center' }); if (primeiro.type !== 'radio') primeiro.focus({ preventScroll: true }); }
    return ok;
  }

  function guardar() {
    try {
      var d = {};
      new FormData(f).forEach(function (v, k) { if (k !== 'csrf' && k !== 'site') d[k] = v; });
      localStorage.setItem(CHAVE, JSON.stringify(d));
    } catch (e) {}
  }
  function restaurar() {
    if (f.querySelector('.erro')) return; // o servidor já devolveu os valores
    try {
      var d = JSON.parse(localStorage.getItem(CHAVE) || 'null'); if (!d) return;
      Object.keys(d).forEach(function (k) {
        var els = f.querySelectorAll('[name="' + k + '"]');
        els.forEach(function (el) {
          if (el.type === 'radio') el.checked = el.value === d[k];
          else if (el.type !== 'hidden' || !el.value) el.value = d[k];
        });
      });
    } catch (e) {}
  }

  bS.addEventListener('click', function () {
    if (!validarPasso(atual)) return;
    mostrar(atual + 1); guardar();
    f.scrollIntoView({ behavior: 'smooth', block: 'start' });
  });
  bV.addEventListener('click', function () { mostrar(Math.max(0, atual - 1)); f.scrollIntoView({ behavior: 'smooth', block: 'start' }); });
  f.addEventListener('change', function (e) {
    if (e.target.name === 'acompanhante') atualizarEnc();
    msg(e.target, ''); guardar();
  });
  f.addEventListener('submit', function (e) {
    atualizarEnc();
    for (var i = 0; i < passos.length; i++) { if (!validarPasso(i)) { mostrar(i); e.preventDefault(); validarPasso(i); return; } }
    bE.disabled = true; bE.textContent = 'A enviar…';
  });
  f.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && e.target.tagName === 'INPUT' && atual < passos.length - 1) { e.preventDefault(); bS.click(); }
  });

  restaurar(); atualizarEnc(); mostrar(atual);
})();
