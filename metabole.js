/*
 * metabole.eu — consenso ai cookie statistici, SteadyPost e modulo newsletter. Comune a tutte le pagine.
 *
 * - Banner con tre scelte sullo stesso piano: Rifiuta, Scegli, Accetta (linee guida del Garante del 10/6/2021).
 * - Il consenso sta nel cookie tecnico metabole_consenso=misura:1 / misura:0 (6 mesi, Path=/, SameSite=Lax,
 *   Secure). Un valore che non si capisce vale «non ha scelto». Il vecchio mb_cookie NON vale: non nominava SteadyPost.
 * - sito.js di SteadyPost (statistiche delle visite) si carica SOLO con il consenso, una volta.
 * - «Preferenze cookie» (qualsiasi elemento con data-preferenze-cookie) riapre il banner. Chi toglie il consenso:
 *   si cancella localStorage['sp-origine'] e si ricarica, perché uno script già partito non si spegne.
 * - Moduli form[data-metabole-newsletter]: l'iscrizione passa dal nostro server (/blog/iscrivi.php), quindi
 *   funziona anche per chi rifiuta le statistiche.
 */
(function () {
  'use strict';
  if (window.__metabole) return;
  window.__metabole = true;

  var SPAZIO = '704e0472-4a72-4c67-b12c-2b16be4995ff';
  var COOKIE = 'metabole_consenso';

  var T = {
    it: { testo: 'Usiamo cookie tecnici, sempre attivi. Con il tuo consenso usiamo anche <b>SteadyPost</b> per contare le visite e capire da dove arrivano. Vedi la <a href="/Metabole_Cookie.html">Cookie Policy</a>.', rifiuta: 'Rifiuta', scegli: 'Scegli', accetta: 'Accetta', tecnici: 'Tecnici — sempre attivi (lingua, scelta sui cookie)', stat: 'Statistiche — SteadyPost: pagina visitata, provenienza, clic dai post', salva: 'Salva le scelte', pref: 'Preferenze cookie', titolo: 'Cookie', nl_email: 'La tua email', nl_consenso: 'Accetto di ricevere la newsletter di MetaboleAI.', nl_bottone: 'Iscriviti', nl_ok: 'Quasi fatto: controlla la tua email e conferma l’iscrizione.', nl_spunta: 'Spunta la casella del consenso.', nl_errore: 'Non è andata: riprova tra poco.' },
    en: { testo: 'We use technical cookies, always on. With your consent we also use <b>SteadyPost</b> to count visits and see where they come from. See the <a href="/Metabole_Cookie.html">Cookie Policy</a>.', rifiuta: 'Decline', scegli: 'Choose', accetta: 'Accept', tecnici: 'Technical — always on (language, cookie choice)', stat: 'Statistics — SteadyPost: page visited, source, clicks from posts', salva: 'Save choices', pref: 'Cookie preferences', titolo: 'Cookies', nl_email: 'Your email', nl_consenso: 'I agree to receive the MetaboleAI newsletter.', nl_bottone: 'Subscribe', nl_ok: 'Almost done: check your email and confirm.', nl_spunta: 'Please tick the consent box.', nl_errore: 'Something went wrong: try again shortly.' },
    es: { testo: 'Usamos cookies técnicas, siempre activas. Con tu consentimiento usamos también <b>SteadyPost</b> para contar las visitas y saber de dónde llegan. Ver la <a href="/Metabole_Cookie.html">Política de cookies</a>.', rifiuta: 'Rechazar', scegli: 'Elegir', accetta: 'Aceptar', tecnici: 'Técnicas — siempre activas (idioma, elección de cookies)', stat: 'Estadísticas — SteadyPost: página visitada, origen, clics desde publicaciones', salva: 'Guardar', pref: 'Preferencias de cookies', titolo: 'Cookies', nl_email: 'Tu email', nl_consenso: 'Acepto recibir la newsletter de MetaboleAI.', nl_bottone: 'Suscribirme', nl_ok: 'Casi listo: revisa tu email y confirma.', nl_spunta: 'Marca la casilla del consentimiento.', nl_errore: 'No ha funcionado: inténtalo de nuevo.' },
    pt: { testo: 'Usamos cookies técnicos, sempre ativos. Com o seu consentimento usamos também o <b>SteadyPost</b> para contar as visitas e saber de onde vêm. Veja a <a href="/Metabole_Cookie.html">Política de cookies</a>.', rifiuta: 'Recusar', scegli: 'Escolher', accetta: 'Aceitar', tecnici: 'Técnicos — sempre ativos (idioma, escolha de cookies)', stat: 'Estatísticas — SteadyPost: página visitada, origem, cliques nas publicações', salva: 'Guardar', pref: 'Preferências de cookies', titolo: 'Cookies', nl_email: 'O seu email', nl_consenso: 'Aceito receber a newsletter da MetaboleAI.', nl_bottone: 'Subscrever', nl_ok: 'Quase pronto: verifique o seu email e confirme.', nl_spunta: 'Marque a caixa do consentimento.', nl_errore: 'Não funcionou: tente novamente.' },
    fr: { testo: 'Nous utilisons des cookies techniques, toujours actifs. Avec votre accord, nous utilisons aussi <b>SteadyPost</b> pour compter les visites et savoir d’où elles viennent. Voir la <a href="/Metabole_Cookie.html">Politique cookies</a>.', rifiuta: 'Refuser', scegli: 'Choisir', accetta: 'Accepter', tecnici: 'Techniques — toujours actifs (langue, choix des cookies)', stat: 'Statistiques — SteadyPost : page visitée, provenance, clics depuis les publications', salva: 'Enregistrer', pref: 'Préférences cookies', titolo: 'Cookies', nl_email: 'Votre email', nl_consenso: 'J’accepte de recevoir la newsletter de MetaboleAI.', nl_bottone: 'S’inscrire', nl_ok: 'Presque fini : vérifiez votre email et confirmez.', nl_spunta: 'Cochez la case du consentement.', nl_errore: 'Échec : réessayez dans un instant.' },
    de: { testo: 'Wir verwenden technische Cookies, immer aktiv. Mit Ihrer Einwilligung nutzen wir auch <b>SteadyPost</b>, um Besuche zu zählen und ihre Herkunft zu sehen. Siehe <a href="/Metabole_Cookie.html">Cookie-Richtlinie</a>.', rifiuta: 'Ablehnen', scegli: 'Auswählen', accetta: 'Akzeptieren', tecnici: 'Technisch — immer aktiv (Sprache, Cookie-Wahl)', stat: 'Statistik — SteadyPost: besuchte Seite, Herkunft, Klicks aus Beiträgen', salva: 'Speichern', pref: 'Cookie-Einstellungen', titolo: 'Cookies', nl_email: 'Ihre E-Mail', nl_consenso: 'Ich möchte den MetaboleAI-Newsletter erhalten.', nl_bottone: 'Anmelden', nl_ok: 'Fast geschafft: prüfen Sie Ihre E-Mail und bestätigen Sie.', nl_spunta: 'Bitte das Einwilligungsfeld ankreuzen.', nl_errore: 'Hat nicht geklappt: bitte später erneut versuchen.' },
    ru: { testo: 'Мы используем технические cookie, они всегда включены. С вашего согласия мы также используем <b>SteadyPost</b>, чтобы считать посещения и понимать, откуда они. См. <a href="/Metabole_Cookie.html">Политику cookie</a>.', rifiuta: 'Отклонить', scegli: 'Выбрать', accetta: 'Принять', tecnici: 'Технические — всегда включены (язык, выбор cookie)', stat: 'Статистика — SteadyPost: посещённая страница, источник, переходы из публикаций', salva: 'Сохранить', pref: 'Настройки cookie', titolo: 'Cookie', nl_email: 'Ваш email', nl_consenso: 'Согласен получать рассылку MetaboleAI.', nl_bottone: 'Подписаться', nl_ok: 'Почти готово: проверьте почту и подтвердите.', nl_spunta: 'Отметьте согласие.', nl_errore: 'Не получилось: попробуйте позже.' },
    zh: { testo: '我们使用必要的技术性 Cookie（始终启用）。经您同意，我们还会使用 <b>SteadyPost</b> 统计访问量及来源。详见 <a href="/Metabole_Cookie.html">Cookie 政策</a>。', rifiuta: '拒绝', scegli: '选择', accetta: '接受', tecnici: '技术性 — 始终启用（语言、Cookie 选择）', stat: '统计 — SteadyPost：访问页面、来源、来自帖子的点击', salva: '保存选择', pref: 'Cookie 偏好', titolo: 'Cookie', nl_email: '您的邮箱', nl_consenso: '我同意接收 MetaboleAI 的新闻简报。', nl_bottone: '订阅', nl_ok: '快完成了：请查收邮件并确认。', nl_spunta: '请勾选同意框。', nl_errore: '未成功，请稍后再试。' },
    ar: { testo: 'نستخدم ملفات تعريف ارتباط تقنية، مفعّلة دائمًا. وبموافقتك نستخدم أيضًا <b>SteadyPost</b> لعدّ الزيارات ومعرفة مصدرها. راجع <a href="/Metabole_Cookie.html">سياسة ملفات تعريف الارتباط</a>.', rifiuta: 'رفض', scegli: 'اختيار', accetta: 'قبول', tecnici: 'تقنية — مفعّلة دائمًا (اللغة، اختيار ملفات الارتباط)', stat: 'إحصاءات — SteadyPost: الصفحة المزارة، المصدر، النقرات من المنشورات', salva: 'حفظ الاختيارات', pref: 'تفضيلات ملفات الارتباط', titolo: 'ملفات الارتباط', nl_email: 'بريدك الإلكتروني', nl_consenso: 'أوافق على تلقي النشرة الإخبارية من MetaboleAI.', nl_bottone: 'اشترك', nl_ok: 'اقتربنا: تحقق من بريدك وأكّد الاشتراك.', nl_spunta: 'يرجى تحديد خانة الموافقة.', nl_errore: 'لم ينجح الأمر، حاول لاحقًا.' }
  };

  function lingua() { var l = (document.documentElement.getAttribute('lang') || 'it').slice(0, 2); return T[l] ? l : 'it'; }
  function t(k) { return T[lingua()][k] || T.it[k]; }

  /* ---------- consenso ---------- */
  function leggi() {
    var m = document.cookie.match(/(?:^|;\s*)metabole_consenso=([^;]*)/);
    if (!m) return null;
    var v = decodeURIComponent(m[1]);
    return v === 'misura:1' ? true : v === 'misura:0' ? false : null;
  }
  function scrivi(si) {
    document.cookie = COOKIE + '=' + (si ? 'misura:1' : 'misura:0') + '; Max-Age=' + (183 * 86400) +
      '; Path=/; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
  }

  var caricato = false;
  function caricaSteadyPost() {
    if (caricato || document.querySelector('script[data-steadypost-sito]')) return;
    caricato = true;
    var s = document.createElement('script');
    s.type = 'module';
    s.src = 'https://app.steadypost.ch/sito.js?s=' + encodeURIComponent(SPAZIO);
    s.setAttribute('data-steadypost-sito', '');
    document.head.appendChild(s);
  }

  /* ---------- banner ---------- */
  var stile = '.mb-ck{position:fixed;left:16px;right:16px;bottom:16px;z-index:9999;background:#0E403A;color:#fff;border-radius:18px;padding:18px 20px;box-shadow:0 20px 50px rgba(0,0,0,.28);max-width:820px;margin:0 auto;font-family:Inter,-apple-system,Segoe UI,Arial,sans-serif;font-size:13.5px;line-height:1.5}' +
    '.mb-ck p{margin:0;color:#DCEAE4}.mb-ck a{color:#8FE0C6;text-decoration:underline}' +
    '.mb-ck .mb-r{display:flex;gap:16px;align-items:center;flex-wrap:wrap}.mb-ck .mb-r p{flex:1;min-width:220px}' +
    '.mb-ck .mb-b{display:flex;gap:10px;flex-wrap:wrap}' +
    '.mb-ck button{border:1.5px solid rgba(255,255,255,.55);background:transparent;color:#fff;border-radius:100px;padding:10px 18px;font:inherit;font-weight:600;cursor:pointer;min-width:96px}' +
    '.mb-ck button:hover,.mb-ck button:focus-visible{background:rgba(255,255,255,.12);outline:none}' +
    '.mb-ck .mb-sc{margin-top:14px;padding-top:12px;border-top:1px solid rgba(255,255,255,.18);display:none}.mb-ck.mb-aperto .mb-sc{display:block}' +
    '.mb-ck label{display:flex;gap:10px;align-items:flex-start;margin:6px 0;color:#DCEAE4}.mb-ck input{margin-top:3px;accent-color:#12A386}' +
    '.mb-ck .mb-sc .mb-b{margin-top:10px}';

  var box = null;
  function testi() {
    if (!box) return;
    box.querySelector('[data-k=testo]').innerHTML = t('testo');
    ['rifiuta', 'scegli', 'accetta', 'salva'].forEach(function (k) { box.querySelector('[data-k=' + k + ']').textContent = t(k); });
    box.querySelector('[data-k=tecnici]').textContent = t('tecnici');
    box.querySelector('[data-k=stat]').textContent = t('stat');
    box.setAttribute('aria-label', t('titolo'));
    box.dir = lingua() === 'ar' ? 'rtl' : 'ltr';
  }
  function costruisci() {
    if (box) return box;
    var st = document.createElement('style'); st.textContent = stile; document.head.appendChild(st);
    box = document.createElement('div');
    box.className = 'mb-ck'; box.setAttribute('role', 'dialog'); box.setAttribute('aria-modal', 'false'); box.hidden = true;
    box.innerHTML = '<div class="mb-r"><p data-k="testo"></p><div class="mb-b">' +
      '<button type="button" data-k="rifiuta"></button><button type="button" data-k="scegli"></button><button type="button" data-k="accetta"></button></div></div>' +
      '<div class="mb-sc"><label><input type="checkbox" checked disabled> <span data-k="tecnici"></span></label>' +
      '<label><input type="checkbox" id="mb-stat"> <span data-k="stat"></span></label>' +
      '<div class="mb-b"><button type="button" data-k="salva"></button></div></div>';
    document.body.appendChild(box);
    box.querySelector('[data-k=rifiuta]').addEventListener('click', function () { decidi(false); });
    box.querySelector('[data-k=accetta]').addEventListener('click', function () { decidi(true); });
    box.querySelector('[data-k=scegli]').addEventListener('click', function () {
      box.querySelector('#mb-stat').checked = leggi() === true;
      box.classList.toggle('mb-aperto');
    });
    box.querySelector('[data-k=salva]').addEventListener('click', function () { decidi(box.querySelector('#mb-stat').checked); });
    testi();
    return box;
  }
  function mostra(aperto) {
    costruisci();
    box.classList.toggle('mb-aperto', !!aperto);
    if (aperto) box.querySelector('#mb-stat').checked = leggi() === true;
    box.hidden = false;
  }
  function decidi(si) {
    var prima = leggi();
    scrivi(si);
    if (box) box.hidden = true;
    if (si) { caricaSteadyPost(); return; }
    if (prima === true) {
      try { localStorage.removeItem('sp-origine'); } catch (e) { /* niente */ }
      location.reload();
    }
  }

  /* ---------- «Preferenze cookie» ---------- */
  function collegaPreferenze() {
    var el = document.querySelectorAll('[data-preferenze-cookie]');
    for (var i = 0; i < el.length; i++) {
      el[i].textContent = t('pref');
      if (el[i].__mb) continue;
      el[i].__mb = true;
      el[i].addEventListener('click', function (e) { e.preventDefault(); mostra(true); });
    }
  }

  /* ---------- newsletter (dal nostro server) ---------- */
  function testiNewsletter() {
    var el = document.querySelectorAll('[data-mb-t]');
    for (var i = 0; i < el.length; i++) {
      var k = el[i].getAttribute('data-mb-t');
      if (el[i].tagName === 'INPUT') el[i].placeholder = t(k); else el[i].textContent = t(k);
    }
  }
  function collegaNewsletter() {
    var forms = document.querySelectorAll('form[data-metabole-newsletter]');
    for (var i = 0; i < forms.length; i++) (function (f) {
      if (f.__mb) return;
      f.__mb = true;
      f.addEventListener('submit', function (e) {
        e.preventDefault();
        var esito = f.querySelector('[data-esito]');
        var dire = function (m) { if (esito) esito.textContent = m; };
        if (f.querySelector('[name=sito_web]') && f.querySelector('[name=sito_web]').value) return;
        var casella = f.querySelector('[name=consenso]');
        if (!casella || !casella.checked) { dire(t('nl_spunta')); return; }
        var etichetta = f.querySelector('[data-mb-t=nl_consenso]') || casella.closest('label');
        var b = f.querySelector('button'); if (b) b.disabled = true;
        fetch('/blog/iscrivi.php', {
          method: 'POST', headers: { 'Content-Type': 'application/json' }, credentials: 'omit',
          body: JSON.stringify({
            email: (f.querySelector('[name=email]') || {}).value || '',
            nome: (f.querySelector('[name=nome]') || {}).value || undefined,
            consenso: true,
            versione: (etichetta ? etichetta.textContent : '').replace(/\s+/g, ' ').trim().slice(0, 300),
            lingua: lingua(),
            pagina: location.pathname
          })
        }).then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { return { ok: r.ok, j: j }; }); })
          .then(function (x) {
            if (x.ok && x.j && x.j.ok) { f.reset(); dire(t('nl_ok')); } else { dire((x.j && x.j.errore) || t('nl_errore')); }
          })
          .catch(function () { dire(t('nl_errore')); })
          .then(function () { if (b) b.disabled = false; });
      });
    })(forms[i]);
  }

  /* ---------- avvio ---------- */
  function avvio() {
    var c = leggi();
    if (c === true) caricaSteadyPost();
    else if (c === null) mostra(false);
    collegaPreferenze();
    testiNewsletter();
    collegaNewsletter();
    /* Il sito cambia lingua senza ricaricare: si riscrivono i testi. */
    if (window.MutationObserver) new MutationObserver(function () { testi(); collegaPreferenze(); testiNewsletter(); })
      .observe(document.documentElement, { attributes: true, attributeFilter: ['lang'] });
  }
  document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', avvio) : avvio();
})();
