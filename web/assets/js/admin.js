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
