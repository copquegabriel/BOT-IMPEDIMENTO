(() => {
  const $ = id => document.getElementById(id);

  // Cookies
  if (!localStorage.getItem('cookies_ok')) $('cookie').hidden = false;
  $('cookie-ok').onclick = () => { localStorage.setItem('cookies_ok', '1'); $('cookie').hidden = true; };

  // Service worker (precisa de HTTPS ou localhost)
  let reg = null;
  if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/sw.js').then(r => { reg = r; registerPeriodic(); }).catch(() => {});
  }
  async function registerPeriodic() {
    try {
      if (reg && 'periodicSync' in reg && Notification.permission === 'granted')
        await reg.periodicSync.register('alerts', { minInterval: 60 * 60 * 1000 });
    } catch (e) {}
  }

  // Instalar como app
  let deferred = null;
  window.addEventListener('beforeinstallprompt', e => { e.preventDefault(); deferred = e; if ($('install')) $('install').hidden = false; });
  if ($('install')) $('install').onclick = async () => { if (deferred) { deferred.prompt(); deferred = null; $('install').hidden = true; } };

  // Alertas
  const seen = new Set(JSON.parse(localStorage.getItem('notified') || '[]'));
  async function checkAlerts() {
    if (!('Notification' in window) || Notification.permission !== 'granted') return;
    try {
      const r = await fetch('/api.php?a=alerts', { credentials: 'same-origin' });
      if (!r.ok) return;
      for (const a of await r.json()) {
        if (seen.has(a.key)) continue;
        seen.add(a.key);
        const opts = { body: a.body, icon: '/assets/icon.svg', tag: a.key };
        if (reg) reg.showNotification(a.title, opts); else new Notification(a.title, opts);
      }
      localStorage.setItem('notified', JSON.stringify([...seen].slice(-300)));
    } catch (e) {}
  }
  const nb = $('notif');
  if (nb) {
    const paint = () => {
      if (!('Notification' in window)) { nb.hidden = true; return; }
      nb.querySelector('.lbl').textContent = Notification.permission === 'granted' ? 'Alertas ativos' : 'Ativar alertas';
    };
    paint();
    nb.onclick = async () => {
      if (Notification.permission !== 'granted') await Notification.requestPermission();
      paint(); registerPeriodic(); checkAlerts();
    };
  }
  checkAlerts();
  setInterval(checkAlerts, 5 * 60 * 1000);

  // Atualizar dados (admin)
  const sb = $('sync');
  if (sb) sb.onclick = async () => {
    const lb = sb.querySelector('.lbl'); sb.disabled = true; lb.textContent = 'Atualizando…';
    const log = $('synclog'); log.hidden = false; log.textContent = 'Buscando dados, pode levar um minuto…';
    try {
      const r = await fetch('/api.php?a=sync', { method: 'POST', credentials: 'same-origin' });
      const j = await r.json();
      log.textContent = (j.mode === 'demo' ? '[demonstração] ' : '') + j.log.join('\n');
      setTimeout(() => location.reload(), 2500);
    } catch (e) { log.textContent = 'Erro: ' + e; sb.disabled = false; lb.textContent = 'Atualizar dados'; }
  };
})();
