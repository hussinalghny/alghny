/* Club Iraqi — admin helpers: source toggle, auto duration + thumbnail, upload progress. */
(() => {
  const form = document.getElementById('vform');
  if (!form) return;

  const toggle = () => {
    const src = form.querySelector('input[name=source]:checked')?.value || 'upload';
    form.querySelectorAll('[data-src]').forEach(el => { el.hidden = el.dataset.src !== src; });
  };
  form.querySelectorAll('input[name=source]').forEach(r => r.addEventListener('change', toggle));
  toggle();

  const thumbInput = document.getElementById('vthumb');
  const thumbPv = document.getElementById('thumbpv');
  const durInput = document.getElementById('vdur');
  const fileInput = document.getElementById('vfile');

  thumbInput?.addEventListener('change', () => {
    const f = thumbInput.files[0];
    if (f) { thumbPv.src = URL.createObjectURL(f); thumbPv.hidden = false; }
  });

  // Read duration + grab a frame for the thumbnail (no FFmpeg needed on shared hosting).
  fileInput?.addEventListener('change', () => {
    const f = fileInput.files[0];
    if (!f) return;
    const v = document.createElement('video');
    v.preload = 'metadata';
    v.muted = true;
    v.playsInline = true;
    v.src = URL.createObjectURL(f);
    v.addEventListener('loadedmetadata', () => {
      const d = Math.round(v.duration || 0);
      if (d && durInput && !durInput.value) durInput.value = Math.floor(d / 60) + ':' + String(d % 60).padStart(2, '0');
      if (d && d < 75 && v.videoHeight > v.videoWidth) {
        const s = form.querySelector('input[name=format][value=short]');
        if (s) s.checked = true;
      }
      v.currentTime = Math.min(2, (v.duration || 2) / 3);
    });
    v.addEventListener('seeked', () => {
      if (thumbInput.files.length) return;
      const c = document.createElement('canvas');
      const scale = Math.min(1, 1280 / Math.max(v.videoWidth, v.videoHeight));
      c.width = Math.round(v.videoWidth * scale);
      c.height = Math.round(v.videoHeight * scale);
      c.getContext('2d').drawImage(v, 0, 0, c.width, c.height);
      c.toBlob(b => {
        if (!b) return;
        try {
          const dt = new DataTransfer();
          dt.items.add(new File([b], 'thumb.jpg', { type: 'image/jpeg' }));
          thumbInput.files = dt.files;
          thumbPv.src = URL.createObjectURL(b);
          thumbPv.hidden = false;
        } catch (_) {}
      }, 'image/jpeg', 0.85);
    }, { once: true });
  });

  // Upload with a progress bar.
  form.addEventListener('submit', e => {
    if (!fileInput || !fileInput.files.length || !window.FormData) return;
    e.preventDefault();
    const box = form.querySelector('.progress');
    box.hidden = false;
    const bar = box.querySelector('i');
    const txt = box.querySelector('span');
    form.querySelectorAll('button').forEach(b => (b.disabled = true));
    const xhr = new XMLHttpRequest();
    xhr.open('POST', form.action);
    xhr.upload.onprogress = ev => {
      if (!ev.lengthComputable) return;
      const p = Math.round((ev.loaded / ev.total) * 100);
      bar.style.width = p + '%';
      txt.textContent = 'جارٍ الرفع ' + p + '% — ' + (ev.loaded / 1048576).toFixed(1) + ' / ' + (ev.total / 1048576).toFixed(1) + ' MB';
    };
    xhr.onload = () => { location.href = xhr.responseURL || form.action; };
    xhr.onerror = () => { txt.textContent = 'فشل الرفع. تحقق من الاتصال أو حدود الاستضافة.'; form.querySelectorAll('button').forEach(b => (b.disabled = false)); };
    xhr.send(new FormData(form));
  });
})();

/* Mobile: drawer menu, table labels for card layout, flash auto-hide. */
(() => {
  const body = document.body, scrim = document.getElementById('scrim'), btn = document.getElementById('menuBtn');
  const open = () => { body.classList.add('menu'); scrim.hidden = false; btn?.setAttribute('aria-expanded', 'true'); };
  const close = () => { body.classList.remove('menu'); btn?.setAttribute('aria-expanded', 'false'); setTimeout(() => { if (!body.classList.contains('menu')) scrim.hidden = true; }, 260); };
  btn?.addEventListener('click', open);
  document.getElementById('moreBtn')?.addEventListener('click', open);
  document.getElementById('closeBtn')?.addEventListener('click', close);
  scrim?.addEventListener('click', close);
  document.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });

  document.querySelectorAll('.tw table').forEach(t => {
    const heads = [...t.querySelectorAll('thead th')].map(th => th.textContent.trim());
    t.querySelectorAll('tbody tr').forEach(tr => [...tr.children].forEach((td, i) => { if (!td.hasAttribute('data-label')) td.setAttribute('data-label', heads[i] || ''); }));
  });

  const f = document.querySelector('.flash:not(.err)');
  if (f && matchMedia('(max-width:980px)').matches) setTimeout(() => { f.style.transition = 'opacity .4s'; f.style.opacity = '0'; setTimeout(() => f.remove(), 400); }, 3500);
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

/* Import a video from a YouTube / Instagram link. */
(() => {
  const box = document.getElementById('imp');
  if (!box) return;
  const $ = id => document.getElementById(id);
  const err = m => { $('imp-err').textContent = m; $('imp-err').hidden = !m; };
  const post = (url, data) => fetch(url, { method: 'POST', headers: { 'X-CSRF-Token': box.dataset.csrf }, body: data, credentials: 'same-origin' }).then(r => r.json());
  const get = url => fetch(url, { credentials: 'same-origin', cache: 'no-store' }).then(r => r.json());

  const watchSetup = () => {
    const btn = $('imp-setup-btn'), log = $('imp-setup-log');
    btn.disabled = true; btn.textContent = 'جاري التجهيز…';
    const t = setInterval(() => get(box.dataset.tools).then(j => {
      if (j.setup_log) { log.hidden = false; log.textContent = j.setup_log; log.scrollTop = log.scrollHeight; }
      if (!j.setup_running) {
        clearInterval(t);
        if (j.ytdlp) location.reload();
        else { btn.disabled = false; btn.textContent = 'إعادة المحاولة'; err('فشل التجهيز. شوف السجل أعلاه.'); }
      }
    }).catch(() => {}), 3000);
  };
  const setup = e => { e?.preventDefault(); err(''); $('imp-setup').hidden = false; post(box.dataset.setup, new FormData()).then(j => j.ok ? watchSetup() : err(j.error)).catch(() => err('تعذّر الاتصال.')); };
  $('imp-setup-btn')?.addEventListener('click', setup);
  $('imp-resetup')?.addEventListener('click', setup);
  if ($('imp-setup-btn')?.disabled) watchSetup();

  $('imp-form')?.addEventListener('submit', e => {
    e.preventDefault();
    err('');
    const fd = new FormData(); fd.append('url', $('imp-url').value.trim());
    $('imp-go').disabled = true;
    post(box.dataset.start, fd).then(j => {
      if (!j.ok) { $('imp-go').disabled = false; return err(j.error || 'خطأ'); }
      $('imp-form').hidden = true; $('imp-run').hidden = false;
      const bar = box.querySelector('#imp-run .progress i'), txt = box.querySelector('#imp-run .progress span');
      const t0 = Date.now();
      const poll = () => get(box.dataset.status + '?id=' + j.id).then(s => {
        if (s.state === 'done') { location.href = box.dataset.next + '?import=' + j.id; return; }
        if (s.state === 'missing') { err('انتهت صلاحية العملية. جرّب مرة ثانية.'); return; }
        $('imp-step').textContent = s.step || '…';
        if (s.title) $('imp-title').textContent = s.title;
        bar.style.width = (s.pct || 0) + '%'; txt.textContent = s.pct ? s.pct + '%' : '';
        if (Date.now() - t0 > 45 * 60 * 1000) { err('التحميل طوّل كلش. جرّب مرة ثانية أو ارفع الملف بنفسك.'); return; }
        setTimeout(poll, 2000);
      }).catch(() => setTimeout(poll, 4000));
      poll();
    }).catch(() => { $('imp-go').disabled = false; err('تعذّر الاتصال.'); });
  });
})();
