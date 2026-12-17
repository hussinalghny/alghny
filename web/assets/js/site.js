/* Club Iraqi — website interactions (likes, saves, comments, reports, blocks). */
(() => {
  const BASE = document.querySelector('meta[name=base]').content;
  const CSRF = document.querySelector('meta[name=csrf]').content;
  const AUTH = document.body.dataset.auth === '1';
  const $ = (s, r = document) => r.querySelector(s);
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const fmt = n => n >= 1e6 ? (n / 1e6).toFixed(1).replace('.0', '') + 'M' : n >= 1e3 ? (n / 1e3).toFixed(1).replace('.0', '') + 'K' : String(n);

  const toast = msg => {
    const d = document.createElement('div');
    d.textContent = msg;
    $('#toast').append(d);
    setTimeout(() => d.remove(), 2800);
  };

  async function api(path, opts = {}) {
    const res = await fetch(BASE + '/api/' + path, {
      method: opts.method || 'GET',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF, Accept: 'application/json' },
      body: opts.body ? JSON.stringify(opts.body) : undefined,
    });
    let data = {};
    try { data = await res.json(); } catch (_) {}
    if (!res.ok || data.ok === false) {
      if (res.status === 401) { location.href = BASE + '/login?next=' + encodeURIComponent(location.pathname.replace(new URL(BASE).pathname, '').replace(/^\//, '')); throw new Error('auth'); }
      const fields = data.fields ? Object.values(data.fields).join(' ') : '';
      throw new Error(fields || (data.error && data.error !== 'validation' ? data.error : 'تعذّر تنفيذ الطلب.'));
    }
    return data;
  }

  const needAuth = () => {
    if (AUTH) return false;
    location.href = BASE + '/login?next=' + encodeURIComponent(location.pathname.replace(new URL(BASE).pathname, '').replace(/^\//, ''));
    return true;
  };

  function modal(html) {
    const m = $('#modal');
    m.innerHTML = '<div class="mbox" role="dialog" aria-modal="true">' + html + '</div>';
    m.hidden = false;
    return m;
  }
  const closeModal = () => { $('#modal').hidden = true; $('#modal').innerHTML = ''; };

  const REASONS = { abuse: 'محتوى مسيء أو خطاب كراهية', harassment: 'تحرّش أو تنمّر', spam: 'رسائل مزعجة (سبام)', misinformation: 'معلومات مضلّلة', sexual: 'محتوى جنسي أو غير لائق', violence: 'عنف أو تهديد', copyright: 'انتهاك حقوق نشر', other: 'سبب آخر' };

  function report(type, id) {
    if (needAuth()) return;
    modal('<h3>سبب الإبلاغ</h3>' + Object.entries(REASONS).map(([k, v]) => `<button class="opt" data-reason="${k}">${v}</button>`).join('') + '<button class="btn ghost wide" data-close>إلغاء</button>');
    $('#modal').onclick = async e => {
      if (e.target.closest('[data-close]') || e.target.id === 'modal') return closeModal();
      const b = e.target.closest('[data-reason]');
      if (!b) return;
      try { const r = await api('report', { method: 'POST', body: { type, id: +id, reason: b.dataset.reason } }); toast(r.message); } catch (err) { toast(err.message); }
      closeModal();
    };
  }

  async function block(userId, btn) {
    if (needAuth()) return;
    if (!confirm('حظر هذا المستخدم؟ لن ترى تعليقاته ولن يرى تعليقاتك.')) return;
    try { const r = await api('block', { method: 'POST', body: { user_id: +userId, blocked: true } }); toast(r.message); if (btn) btn.closest('.cm')?.remove(); loadComments(true); } catch (err) { toast(err.message); }
  }

  document.addEventListener('click', async e => {
    const like = e.target.closest('[data-like]');
    if (like) {
      e.preventDefault();
      if (needAuth()) return;
      try {
        const r = await api('like', { method: 'POST', body: { type: like.dataset.like, id: +like.dataset.id } });
        like.classList.toggle('on', r.liked);
        const c = like.querySelector('[data-count]');
        if (c) c.textContent = fmt(r.likes);
      } catch (err) { toast(err.message); }
      return;
    }
    const save = e.target.closest('[data-save]');
    if (save) {
      e.preventDefault();
      if (needAuth()) return;
      try { const r = await api('save', { method: 'POST', body: { type: save.dataset.save, id: +save.dataset.id } }); save.classList.toggle('on', r.saved); toast(r.saved ? 'حُفظ في المحفوظات' : 'أُزيل من المحفوظات'); } catch (err) { toast(err.message); }
      return;
    }
    const share = e.target.closest('[data-share]');
    if (share) {
      e.preventDefault();
      const url = share.dataset.share;
      if (navigator.share) { try { await navigator.share({ url, title: document.title }); } catch (_) {} return; }
      try { await navigator.clipboard.writeText(url); toast('نُسخ الرابط'); } catch (_) { prompt('انسخ الرابط:', url); }
      return;
    }
    const rep = e.target.closest('[data-report]');
    if (rep) { e.preventDefault(); report(rep.dataset.report, rep.dataset.id); return; }
    const blk = e.target.closest('[data-block]');
    if (blk) {
      e.preventDefault();
      if (needAuth()) return;
      const isOn = blk.classList.contains('on');
      if (!isOn && !confirm('حظر هذا المستخدم؟ لن ترى تعليقاته ولن يرى تعليقاتك.')) return;
      try { const r = await api('block', { method: 'POST', body: { user_id: +blk.dataset.block, blocked: !isOn } }); blk.classList.toggle('on', r.blocked); blk.querySelector('span').textContent = r.blocked ? 'إلغاء الحظر' : 'حظر'; toast(r.message); } catch (err) { toast(err.message); }
      return;
    }
    const menu = e.target.closest('[data-cmenu]');
    if (menu) {
      e.preventDefault();
      const cm = menu.closest('.cm');
      const mine = cm.dataset.mine === '1';
      modal('<h3>خيارات التعليق</h3>' + (mine ? '<button class="opt" data-a="del">حذف التعليق</button>' : '<button class="opt" data-a="rep">الإبلاغ عن التعليق</button><button class="opt" data-a="repu">الإبلاغ عن المستخدم</button><button class="opt" data-a="block">حظر المستخدم</button>') + '<button class="btn ghost wide" data-close>إلغاء</button>');
      $('#modal').onclick = async ev => {
        if (ev.target.closest('[data-close]') || ev.target.id === 'modal') return closeModal();
        const a = ev.target.closest('[data-a]')?.dataset.a;
        if (!a) return;
        closeModal();
        if (a === 'del') { try { await api('comments/' + cm.dataset.id + '/delete', { method: 'POST' }); cm.remove(); toast('حُذف التعليق'); } catch (err) { toast(err.message); } }
        if (a === 'rep') report('comment', cm.dataset.id);
        if (a === 'repu') report('user', cm.dataset.user);
        if (a === 'block') block(cm.dataset.user, menu);
      };
    }
  });

  /* comments */
  const box = $('#comments');
  let before = 0;
  const cmHTML = c => `<div class="cm" data-id="${c.id}" data-user="${c.user.id}" data-mine="${c.mine ? 1 : 0}">
      <a href="${BASE}/u/${esc(c.user.username)}">${c.user.avatar ? `<span class="av" style="width:38px;height:38px"><img src="${esc(c.user.avatar)}" alt=""></span>` : `<span class="av" style="width:38px;height:38px">${esc((c.user.name || '?')[0])}</span>`}</a>
      <div><span class="who"><a href="${BASE}/u/${esc(c.user.username)}">${esc(c.user.name)}</a>${c.user.role === 'staff' ? ' · فريق المنصة' : ''}</span> <span class="mt">${esc(c.created_at.slice(0, 16).replace('T', ' '))}</span><p>${esc(c.body)}</p></div>
      ${AUTH ? '<button class="menu" data-cmenu aria-label="خيارات">•••</button>' : '<span></span>'}</div>`;

  async function loadComments(reset) {
    if (!box) return;
    if (reset) { before = 0; box.querySelector('[data-list]').innerHTML = ''; }
    try {
      const r = await api(`comments?type=${box.dataset.type}&id=${box.dataset.id}${before ? '&before=' + before : ''}`);
      box.querySelector('[data-list]').insertAdjacentHTML('beforeend', r.items.map(cmHTML).join('') || (before ? '' : '<p class="mt">لا تعليقات بعد. كن أول من يعلّق.</p>'));
      before = r.next_before || 0;
      box.querySelector('[data-more]').hidden = !r.has_more;
    } catch (_) {}
  }
  if (box) {
    loadComments(true);
    box.querySelector('[data-more]').addEventListener('click', () => loadComments(false));
    const form = box.querySelector('[data-comment-form]');
    if (form) form.addEventListener('submit', async e => {
      e.preventDefault();
      const ta = form.querySelector('textarea');
      const btn = form.querySelector('button');
      btn.disabled = true;
      try {
        const r = await api('comments', { method: 'POST', body: { type: box.dataset.type, id: +box.dataset.id, body: ta.value } });
        ta.value = '';
        if (r.pending) toast(r.message);
        else { const l = box.querySelector('[data-list]'); l.querySelector('p.mt')?.remove(); l.insertAdjacentHTML('afterbegin', cmHTML(r.comment)); }
      } catch (err) { toast(err.message); }
      btn.disabled = false;
    });
  }

  /* shorts: autoplay the one in view */
  const shorts = $('#shorts');
  if (shorts) {
    const vids = [...shorts.querySelectorAll('video')];
    const io = new IntersectionObserver(es => es.forEach(en => { if (en.isIntersecting && en.intersectionRatio > .6) { en.target.muted = false; en.target.play().catch(() => { en.target.muted = true; en.target.play().catch(() => {}); }); } else en.target.pause(); }), { root: shorts, threshold: [0, .6, 1] });
    vids.forEach(v => { io.observe(v); v.addEventListener('click', () => v.paused ? v.play() : v.pause()); });
  }

  document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });
})();

/* Confirmations and auto-submit without inline handlers (keeps the Content-Security-Policy strict). */
document.addEventListener('submit', e => {
  const f = e.target.closest('[data-confirm]');
  if (f && !confirm(f.dataset.confirm)) { e.preventDefault(); e.stopImmediatePropagation(); }
}, true);
document.addEventListener('click', e => {
  const b = e.target.closest('button[data-confirm]');
  if (b && !b.closest('form[data-confirm]') && !confirm(b.dataset.confirm)) { e.preventDefault(); e.stopImmediatePropagation(); }
}, true);
document.addEventListener('change', e => { if (e.target.matches('[data-autosubmit]')) e.target.form?.submit(); });
