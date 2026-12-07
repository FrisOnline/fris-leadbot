/*!
 * Fris Leadbot – lichtgewicht lead-chat (geen dependencies).
 * Configuratie komt uit window.FrisLeadbot (gezet door de WordPress-plugin).
 * Alle markup en CSS leven in een Shadow DOM: niets lekt naar of van het thema.
 */
(function () {
  'use strict';

  var C = window.FrisLeadbot;
  if (!C || window.__frisLeadbotLoaded) return;
  window.__frisLeadbotLoaded = true;

  var T = C.texts;
  var DAY = 864e5;
  var ST = C.style || {};
  var FIELDS = C.fields || { company: 'required', question: 'optional' };
  var METHOD_KEYS = (C.methods && C.methods.length) ? C.methods : ['call', 'whatsapp', 'email'];

  /* ---------- Opslag (faalt stil in private mode) ---------- */
  function store(type) {
    return {
      get: function (k) { try { return window[type].getItem('flb_' + k); } catch (e) { return null; } },
      set: function (k, v) { try { window[type].setItem('flb_' + k, v); } catch (e) {} }
    };
  }
  var LS = store('localStorage');
  var SS = store('sessionStorage');

  /* ---------- Herkomst vastleggen (UTM, gclid, eerste landingspagina) ---------- */
  (function captureAttribution() {
    var p = new URLSearchParams(location.search);
    var keys = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'gbraid', 'wbraid', 'fbclid', 'msclkid'];
    var found = {};
    keys.forEach(function (k) { if (p.get(k)) found[k] = p.get(k).slice(0, 200); });
    if (Object.keys(found).length) SS.set('attr', JSON.stringify(found));
    if (!SS.get('landing')) {
      SS.set('landing', location.href.split('#')[0]);
      SS.set('referrer', document.referrer || '(direct)');
    }
  })();

  function attribution() {
    var a = {};
    try { a = JSON.parse(SS.get('attr') || '{}'); } catch (e) {}
    a.landing = SS.get('landing') || '';
    a.referrer = SS.get('referrer') || '';
    return a;
  }

  /* ---------- Tracking (GTM dataLayer) ---------- */
  var state = { challenge: '', method: '', openedAt: 0 };
  function track(event, extra) {
    window.dataLayer = window.dataLayer || [];
    var payload = { event: event, leadbot_challenge: state.challenge || undefined, leadbot_method: state.method || undefined };
    for (var k in extra) payload[k] = extra[k];
    window.dataLayer.push(payload);
  }

  /* ---------- Iconen ---------- */
  var ICON = {
    chat: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/></svg>',
    close: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>',
    restart: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>',
    phone: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/></svg>',
    wa: '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.3-.4.7-1.4.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.8 11.8 0 0 0 4.5 4c1.7.7 2.3.8 3.2.6.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.1-.3-.2-.5-.3z"/></svg>',
    mail: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="M22 7l-10 6L2 7"/></svg>',
    send: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>'
  };

  /* ---------- Helpers ---------- */
  function el(tag, cls, html) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (html != null) n.innerHTML = html;
    return n;
  }
  function esc(s) {
    return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; });
  }
  function sleep(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }
  function waLink(text) {
    return 'https://wa.me/' + String(C.whatsapp).replace(/\D/g, '') + '?text=' + encodeURIComponent(text);
  }
  function fill(tpl, vars) {
    return String(tpl).replace(/\{(\w+)\}/g, function (_, k) { return vars[k] != null ? vars[k] : ''; });
  }

  /* ---------- Opbouw in Shadow DOM ---------- */
  var host = document.createElement('div');
  host.id = 'fris-leadbot';
  document.body.appendChild(host);
  var root = host.attachShadow ? host.attachShadow({ mode: 'open' }) : host;

  if (C.cssText) {
    root.appendChild(el('style', null, C.cssText));
  } else {
    var link = document.createElement('link');
    link.rel = 'stylesheet';
    link.href = C.cssUrl;
    root.appendChild(link);
  }

  var wrap = el('div', 'flb' + (ST.colors === 'eigen' ? ' flb--eigen' : '') + (ST.position === 'left' ? ' flb--left' : ''));
  wrap.setAttribute('data-state', 'hidden');
  // Kleuren uit de instellingen gaan vóór de design tokens van de site.
  for (var v in (ST.vars || {})) wrap.style.setProperty(v, ST.vars[v]);
  var avatar = C.avatarUrl ? '<img src="' + esc(C.avatarUrl) + '" alt="">' : esc(C.avatarLetter || T.avatarLetter || 'F');
  wrap.innerHTML =
    '<section class="flb-panel" role="dialog" aria-label="' + esc(T.panelLabel) + '">' +
      '<header class="flb-head">' +
        '<div class="flb-avatar">' + avatar + '</div>' +
        '<div class="flb-title"><strong>' + esc(T.title) + '</strong><span>' + esc(T.subtitle) + '</span></div>' +
        '<button type="button" class="flb-icon-btn" data-act="restart" aria-label="' + esc(T.restart) + '" title="' + esc(T.restart) + '">' + ICON.restart + '</button>' +
        '<button type="button" class="flb-icon-btn" data-act="close" aria-label="' + esc(T.close) + '" title="' + esc(T.close) + '">' + ICON.close + '</button>' +
      '</header>' +
      '<div class="flb-body" aria-live="polite"></div>' +
    '</section>' +
    '<button type="button" class="flb-launcher" aria-label="' + esc(T.launcher) + '">' + ICON.chat + '<span class="flb-dot"></span></button>';
  root.appendChild(wrap);

  var body = wrap.querySelector('.flb-body');
  var launcher = wrap.querySelector('.flb-launcher');
  var runId = 0; // voorkomt dat een oude flow doorloopt na 'opnieuw beginnen'

  function scrollDown() { body.scrollTop = body.scrollHeight; }
  function add(node) { body.appendChild(node); scrollDown(); return node; }

  async function bot(html, id) {
    var t = add(el('div', 'flb-msg bot flb-typing', '<i></i><i></i><i></i>'));
    await sleep(C.typingMs);
    if (id !== runId) { t.remove(); throw new Error('stale'); }
    t.className = 'flb-msg bot';
    t.innerHTML = html;
    scrollDown();
    return t;
  }
  function user(text) { add(el('div', 'flb-msg user')).textContent = text; }

  /* Keuzeknoppen. Een optie met 'href' wordt een echte link (WhatsApp opent zo zonder popup-blokkade). */
  function choices(options, id) {
    return new Promise(function (resolve, reject) {
      var box = add(el('div', 'flb-choices'));
      box.setAttribute('role', 'group');
      options.forEach(function (o) {
        var b = o.href ? el('a', 'flb-chip') : el('button', 'flb-chip');
        if (o.href) { b.href = o.href; b.target = '_blank'; b.rel = 'noopener'; } else { b.type = 'button'; }
        b.innerHTML = (o.icon ? ICON[o.icon] : '') + esc(o.label);
        b.addEventListener('click', function () {
          if (id !== runId) return reject(new Error('stale'));
          box.remove();
          user(o.label);
          resolve(o);
        });
        box.appendChild(b);
      });
      if (state.focusChoices) { var f = box.querySelector('.flb-chip'); if (f) f.focus({ preventScroll: true }); }
    });
  }

  /* Formulier in de chat. fields: [{name,label,type,required,autocomplete,optionalNote}] */
  function form(fields, submitLabel, id, onSubmit) {
    return new Promise(function (resolve, reject) {
      var f = el('form', 'flb-form');
      f.noValidate = true;
      fields.forEach(function (fd) {
        var wrapF = el('div', 'flb-field');
        var fid = 'flb-' + fd.name + '-' + id;
        var lab = el('label', null, esc(fd.label) + (fd.required ? '' : ' <em>(' + esc(T.optional) + ')</em>'));
        lab.htmlFor = fid;
        var input = fd.type === 'textarea' ? el('textarea') : el('input');
        if (fd.type !== 'textarea') input.type = fd.type || 'text';
        input.id = fid; input.name = fd.name;
        if (fd.autocomplete) input.autocomplete = fd.autocomplete;
        if (fd.placeholder) input.placeholder = fd.placeholder;
        if (fd.type === 'tel') input.inputMode = 'tel';
        input.addEventListener('input', function () {
          wrapF.classList.remove('has-error');
          wrapF.querySelector('.flb-error').textContent = '';
        });
        wrapF.appendChild(lab); wrapF.appendChild(input);
        wrapF.appendChild(el('div', 'flb-error'));
        f.appendChild(wrapF);
      });
      // Honeypot tegen spam-bots
      f.appendChild(el('div', 'flb-hp', '<label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label>'));
      if (onSubmit && C.privacyUrl) {
        f.appendChild(el('p', 'flb-privacy', esc(T.privacy) + ' <a href="' + esc(C.privacyUrl) + '" target="_blank" rel="noopener">' + esc(T.privacyLink) + '</a>.'));
      }
      var err = el('div', 'flb-form-error');
      err.setAttribute('role', 'alert');
      f.appendChild(err);
      var btn = el('button', 'flb-btn', esc(submitLabel) + ICON.send);
      btn.type = 'submit';
      f.appendChild(btn);
      add(f);
      if (state.focusChoices) f.querySelector('input,textarea').focus({ preventScroll: true });

      f.addEventListener('submit', async function (e) {
        e.preventDefault();
        if (id !== runId) return reject(new Error('stale'));
        var data = {}, ok = true;
        fields.forEach(function (fd) {
          var input = f.elements[fd.name];
          var v = input.value.trim();
          var msg = '';
          if (fd.required && !v) msg = T.errRequired;
          else if (v && fd.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v)) msg = T.errEmail;
          else if (v && fd.type === 'tel' && v.replace(/\D/g, '').length < 10) msg = T.errPhone;
          var w = input.parentNode;
          w.classList.toggle('has-error', !!msg);
          w.querySelector('.flb-error').textContent = msg;
          if (msg && ok) { input.focus(); ok = false; }
          data[fd.name] = v;
        });
        if (!ok) return;
        data.website = f.elements.website.value;
        if (!onSubmit) { f.remove(); return resolve(data); }
        btn.disabled = true; err.textContent = '';
        try {
          await onSubmit(data);
          f.remove();
          resolve(data);
        } catch (ex) {
          btn.disabled = false;
          err.innerHTML = esc(T.errSubmit) + (C.phoneDisplay ? ' <a href="tel:' + esc(C.phoneTel) + '" data-flb-call>' + esc(C.phoneDisplay) + '</a>' : '');
          var call = err.querySelector('[data-flb-call]');
          if (call) call.addEventListener('click', function () { track('leadbot_call_click'); });
        }
      });
    });
  }

  /* ---------- Verzenden ---------- */
  async function submit(data) {
    var payload = {
      challenge: state.challenge,
      method: state.method,
      company: data.company || '',
      name: data.name || '',
      phone: data.phone || '',
      email: data.email || '',
      question: data.question || state.question || '',
      page: location.href.split('#')[0],
      attribution: attribution(),
      website: data.website || '',
      elapsed: Date.now() - state.openedAt
    };
    if (C.demo) {
      await sleep(700);
      if (typeof C.onDemoSubmit === 'function') C.onDemoSubmit(payload);
      return;
    }
    var res = await fetch(C.restUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify(payload)
    });
    if (!res.ok) throw new Error('HTTP ' + res.status);
    var json = await res.json();
    if (!json || !json.success) throw new Error('failed');
  }

  /* ---------- Gesprek ---------- */
  var METHODS = {
    call: { key: 'call', label: T.mCall, icon: 'phone' },
    whatsapp: { key: 'whatsapp', label: T.mWhatsapp, icon: 'wa' },
    email: { key: 'email', label: T.mEmail, icon: 'mail' }
  };
  /* Actieve contactmethodes in de ingestelde volgorde; WhatsApp eventueel als echte link. */
  function methodOptions(waHref) {
    return METHOD_KEYS.filter(function (k) { return METHODS[k]; }).map(function (k) {
      if (k === 'whatsapp' && waHref) return { key: 'whatsapp', label: T.mWhatsapp, icon: 'wa', href: waHref };
      return METHODS[k];
    });
  }
  var F = {
    company: { name: 'company', label: T.fCompany, type: 'text', required: true, autocomplete: 'organization' },
    name: { name: 'name', label: T.fName, type: 'text', required: true, autocomplete: 'name' },
    mobile: { name: 'phone', label: T.fMobile, type: 'tel', required: true, autocomplete: 'tel', placeholder: T.phonePlaceholder },
    phone: { name: 'phone', label: T.fPhone, type: 'tel', required: true, autocomplete: 'tel', placeholder: T.phonePlaceholder },
    email: { name: 'email', label: T.fEmail, type: 'email', required: true, autocomplete: 'email' },
    question: { name: 'question', label: T.fQuestion, type: 'textarea', required: false }
  };
  function opt(field, required) { var c = {}; for (var k in field) c[k] = field[k]; c.required = required; return c; }
  /* Bedrijfsnaam: verplicht, optioneel of uit (instelling). */
  function companyField() {
    return FIELDS.company === 'off' ? [] : [opt(F.company, FIELDS.company !== 'optional')];
  }
  function waButton(text, href, source, id) {
    var b = bot(esc(text) + '<br><a class="flb-btn" style="margin-top:8px" href="' + esc(href) + '" target="_blank" rel="noopener" data-flb-wa>' + ICON.wa + esc(T.waButton) + '</a>', id);
    return b.then(function (n) {
      n.querySelector('[data-flb-wa]').addEventListener('click', function () { track('leadbot_whatsapp', { leadbot_wa_source: source }); });
      return n;
    });
  }

  async function thanks(data, id) {
    LS.set('done', String(Date.now()));
    track('leadbot_lead', { leadbot_lead_method: state.method });
    var first = (data.name || '').split(' ')[0];
    await bot(fill(esc(state.method === 'email' ? T.thanksEmail : T.thanksCall), { name: esc(first) }), id);
  }

  async function run() {
    var id = ++runId;
    body.innerHTML = '';
    state.challenge = ''; state.method = ''; state.question = '';
    state.openedAt = Date.now();
    try {
      await bot(esc(T.q1), id);
      var opts = (C.challenges || []).slice();
      if (C.other !== false) opts.push({ key: 'other', label: T.other || 'Iets anders' });
      var ch = opts.length > 1 ? await choices(opts, id) : opts[0];
      state.challenge = ch.label;
      track('leadbot_challenge');

      if (ch.key !== 'other') {
        await bot(fill(esc(T.help), { challenge: esc(ch.label.toLowerCase()) }), id);
        var waText = fill(T.waPrefill, { challenge: ch.label.toLowerCase() });
        var m = await choices(methodOptions(waLink(waText)), id);
        state.method = m.key;
        track('leadbot_method');

        if (m.key === 'whatsapp') {
          track('leadbot_whatsapp', { leadbot_wa_source: 'chip' });
          LS.set('done', String(Date.now()));
          await waButton(T.waOpened, waLink(waText), 'button', id);
          return;
        }
        await bot(esc(m.key === 'call' ? T.askCall : T.askEmail), id);
        var fields = companyField().concat([F.name, m.key === 'call' ? F.mobile : F.email]);
        if (FIELDS.question !== 'off') fields.push(F.question);
        var data = await form(fields, m.key === 'call' ? T.submitCall : T.submitEmail, id, submit);
        await thanks(data, id);
        return;
      }

      // Pad: iets anders
      await bot(esc(T.otherQ), id);
      var q = await form([{ name: 'question', label: T.fOtherQuestion, type: 'textarea', required: true }], T.next, id);
      state.question = q.question;
      user(q.question);
      await bot(esc(T.howContact), id);
      var m2 = await choices(methodOptions(), id);
      state.method = m2.key;
      track('leadbot_method');
      await bot(esc(T.askDetails), id);
      var needPhone = m2.key !== 'email';
      var data2 = await form(companyField().concat([F.name, opt(F.email, !needPhone), opt(F.phone, needPhone)]), T.submitOther, id, submit);
      await thanks(data2, id);
      if (m2.key === 'whatsapp') {
        var t = fill(T.waPrefillOther, { question: state.question });
        await waButton(T.waAfter, waLink(t), 'after_form', id);
      }
    } catch (e) {
      if (e && e.message !== 'stale' && window.console) console.error('[Fris Leadbot]', e);
    }
  }

  /* ---------- Openen / sluiten ---------- */
  function open(byUser) {
    state.focusChoices = !!byUser; // automatisch openen steelt geen focus
    wrap.setAttribute('data-state', 'open');
    track('leadbot_open', { leadbot_trigger: byUser ? 'click' : 'auto' });
    if (!body.childNodes.length) run();
  }
  function minimize() {
    wrap.setAttribute('data-state', 'min');
    LS.set('dismissed', String(Date.now()));
    track('leadbot_close');
    launcher.focus({ preventScroll: true });
  }

  launcher.addEventListener('click', function () { open(true); });
  wrap.querySelector('[data-act="close"]').addEventListener('click', minimize);
  wrap.querySelector('[data-act="restart"]').addEventListener('click', function () { state.focusChoices = true; run(); });
  wrap.addEventListener('keydown', function (e) { if (e.key === 'Escape' && wrap.getAttribute('data-state') === 'open') minimize(); });

  /* ---------- Start ---------- */
  var dismissed = +LS.get('dismissed') || 0;
  var done = +LS.get('done') || 0;
  var quiet = (Date.now() - dismissed < C.dismissDays * DAY) || (Date.now() - done < C.doneDays * DAY);

  setTimeout(function () {
    if (quiet) wrap.setAttribute('data-state', 'min');
    else open(false);
  }, C.delayMs);
})();
