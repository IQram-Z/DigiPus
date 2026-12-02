/* DigiPus · interaksi halaman profil anggota */
(() => {
  const $  = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const csrf = $('meta[name="csrf-token"]')?.content;

  /* ---------- Toast ---------- */
  const toastEl = $('#toast'); let toastT;
  const toast = msg => {
    if (!toastEl) return;
    toastEl.textContent = msg; toastEl.classList.add('show');
    clearTimeout(toastT); toastT = setTimeout(() => toastEl.classList.remove('show'), 2200);
  };

  /* ---------- Modal ---------- */
  const openModal  = id => { const m = document.getElementById(id); if (m) { m.hidden = false; m.querySelector('input,textarea')?.focus(); } };
  const closeModal = m  => { m.hidden = true; };
  $$('[data-modal-open]').forEach(b => b.addEventListener('click', () => openModal(b.dataset.modalOpen)));
  $$('.modal').forEach(m => {
    m.addEventListener('click', e => { if (e.target === m || e.target.closest('[data-modal-close]')) closeModal(m); });
  });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') $$('.modal:not([hidden])').forEach(closeModal); });

  /* ---------- Pengaturan (disimpan di browser) ---------- */
  $$('[data-setting]').forEach(cb => {
    const k = 'digipus.' + cb.dataset.setting;
    let v = null; try { v = localStorage.getItem(k); } catch { /* penyimpanan diblokir */ }
    if (v !== null) cb.checked = v === '1';
    cb.addEventListener('change', () => {
      try { localStorage.setItem(k, cb.checked ? '1' : '0'); } catch { /* abaikan */ }
      toast('Pengaturan disimpan');
    });
  });

  /* ---------- Ganti foto (disimpan ke server -> users.foto) ---------- */
  const input = $('#avatarInput');
  $('[data-avatar-trigger]')?.addEventListener('click', () => input?.click());
  input?.addEventListener('change', async () => {
    const file = input.files[0]; if (!file) return;
    const fd = new FormData(); fd.append('avatar', file);
    try {
      const res = await fetch(window.DIGIPUS.avatarUrl, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
        body: fd
      });
      const d = await res.json().catch(() => ({}));
      if (!res.ok) { toast(d.errors?.avatar?.[0] || d.message || 'Foto gagal diunggah'); return; }
      $$('#avatar, .id-card__photo').forEach(box => {
        box.innerHTML = `<img src="${d.url}?v=${Date.now()}" alt="Foto profil">`;
      });
      toast('Foto profil diperbarui');
    } catch {
      toast('Foto gagal diunggah, coba lagi');
    }
    input.value = '';
  });

  /* ---------- Helper gambar kartu anggota (.png) ---------- */
  const roundRect = (ctx, x, y, w, h, r) => {
    const rad = Math.min(r, w / 2, h / 2);
    ctx.beginPath();
    ctx.moveTo(x + rad, y);
    ctx.arcTo(x + w, y, x + w, y + h, rad);
    ctx.arcTo(x + w, y + h, x, y + h, rad);
    ctx.arcTo(x, y + h, x, y, rad);
    ctx.arcTo(x, y, x + w, y, rad);
    ctx.closePath();
  };

  const extractCardInfo = () => {
    const card = $('.id-card') || $('[data-id-card]') || document.body;
    const cardText = card.innerText || '';
    const nameVal =
      card.querySelector('[data-card-name], .id-card__name')?.textContent?.trim() ||
      $('#uName')?.textContent?.trim() ||
      'Demo Anggota';
    const idVal =
      card.querySelector('[data-card-id], .id-card__id')?.textContent?.trim() ||
      (cardText.match(/DP-\d{4}-\d+/i)?.[0]) ||
      $('.member-id')?.textContent?.replace(/^ID\s*Member\s*:\s*/i, '').trim() ||
      'DP-2026-0142';
    const expVal =
      card.querySelector('[data-card-expiry], .id-card__expiry')?.textContent?.trim() ||
      (cardText.match(/Berlaku\s+sampai\s+[^\n]+/i)?.[0]?.trim()) ||
      '';
    const photoEl = card.querySelector('.id-card__photo img') || $('#avatar img');
    const qrCanvasEl = card.querySelector('.id-card__qr canvas, canvas[data-code], .id-card canvas');
    return { card, nameVal, idVal, expVal, photoEl, qrCanvasEl };
  };

  const getRealQrCanvas = async (qrCanvasEl, idVal) => {
    if (qrCanvasEl && qrCanvasEl.width > 0 && qrCanvasEl.height > 0) {
      return qrCanvasEl;
    }
    if (typeof window.DigiPusQR === 'function') {
      const tmp = document.createElement('canvas');
      await window.DigiPusQR(tmp, idVal, { keepSize: true });
      return tmp;
    }
    return null;
  };

  const buildFallbackCanvas = async (nameVal, idVal, expVal, photoEl, qrCanvasEl) => {
    const realQr = await getRealQrCanvas(qrCanvasEl, idVal);
    const scale = 2;
    const w = 680;
    const h = 400;
    const canvas = document.createElement('canvas');
    canvas.width = w * scale;
    canvas.height = h * scale;
    const ctx = canvas.getContext('2d');
    ctx.scale(scale, scale);

    ctx.save();
    roundRect(ctx, 0, 0, w, h, 28);
    ctx.clip();

    const grad = ctx.createLinearGradient(0, 0, w, h);
    grad.addColorStop(0, '#181064');
    grad.addColorStop(1, '#26198c');
    ctx.fillStyle = grad;
    ctx.fillRect(0, 0, w, h);

    ctx.fillStyle = 'rgba(255, 255, 255, 0.06)';
    ctx.beginPath();
    ctx.arc(w - 20, 15, 135, 0, Math.PI * 2);
    ctx.fill();

    ctx.fillStyle = '#f97316';
    ctx.beginPath();
    ctx.arc(22, h - 14, 72, 0, Math.PI * 2);
    ctx.fill();

    ctx.fillStyle = '#ffffff';
    ctx.font = '800 28px Inter, system-ui, -apple-system, sans-serif';
    ctx.fillText('DigiPus.', 36, 58);

    ctx.fillStyle = 'rgba(255, 255, 255, 0.78)';
    ctx.font = '600 13px Inter, system-ui, -apple-system, sans-serif';
    ctx.fillText('KARTU ANGGOTA', w - 155, 52);

    const px = 36, py = 172, pw = 116, ph = 132;
    ctx.save();
    roundRect(ctx, px, py, pw, ph, 18);
    ctx.clip();
    ctx.fillStyle = 'rgba(255, 255, 255, 0.14)';
    ctx.fillRect(px, py, pw, ph);
    if (photoEl && photoEl.complete && photoEl.naturalWidth > 0) {
      try {
        const ir = photoEl.naturalWidth / photoEl.naturalHeight;
        const br = pw / ph;
        let sx = 0, sy = 0, sw = photoEl.naturalWidth, sh = photoEl.naturalHeight;
        if (ir > br) {
          sw = photoEl.naturalHeight * br;
          sx = (photoEl.naturalWidth - sw) / 2;
        } else {
          sh = photoEl.naturalWidth / br;
          sy = (photoEl.naturalHeight - sh) / 2;
        }
        ctx.drawImage(photoEl, sx, sy, sw, sh, px, py, pw, ph);
      } catch {
        // Lewati jika gambar memblokir export canvas
      }
    }
    ctx.restore();

    ctx.strokeStyle = 'rgba(255, 255, 255, 0.35)';
    ctx.lineWidth = 2;
    roundRect(ctx, px, py, pw, ph, 18);
    ctx.stroke();

    const tx = 176;
    ctx.fillStyle = 'rgba(255, 255, 255, 0.72)';
    ctx.font = '500 14px Inter, system-ui, -apple-system, sans-serif';
    ctx.fillText('Nama Anggota', tx, 194);

    ctx.fillStyle = '#ffffff';
    ctx.font = '700 28px Inter, system-ui, -apple-system, sans-serif';
    ctx.fillText(nameVal, tx, 228);

    ctx.fillStyle = 'rgba(255, 255, 255, 0.72)';
    ctx.font = '500 14px Inter, system-ui, -apple-system, sans-serif';
    ctx.fillText('ID Anggota', tx, 266);

    ctx.fillStyle = '#ffffff';
    ctx.font = '800 26px Inter, system-ui, -apple-system, sans-serif';
    ctx.fillText(idVal, tx, 298);

    if (expVal) {
      ctx.fillStyle = 'rgba(255, 255, 255, 0.82)';
      ctx.font = '500 14px Inter, system-ui, -apple-system, sans-serif';
      ctx.fillText(expVal, tx, 328);
    }

    const qx = w - 154, qy = 176, qs = 124;
    ctx.fillStyle = '#ffffff';
    roundRect(ctx, qx, qy, qs, qs, 18);
    ctx.fill();

    if (realQr) {
      try {
        ctx.drawImage(realQr, qx + 10, qy + 10, qs - 20, qs - 20);
      } catch {
        // Lewati jika canvas tidak bisa digambar
      }
    }

    ctx.restore();
    return canvas;
  };

  const buildCardCanvas = async () => {
    const { card, nameVal, idVal, expVal, photoEl, qrCanvasEl } = extractCardInfo();
    await getRealQrCanvas(qrCanvasEl, idVal);

    if (typeof window.html2canvas === 'function' && card && card !== document.body) {
      try {
        const captured = await window.html2canvas(card, {
          scale: 2,
          useCORS: true,
          allowTaint: true,
          backgroundColor: null,
        });
        return { canvas: captured, idVal };
      } catch {
        // Jatuh ke fallback canvas jika html2canvas gagal
      }
    }

    const fallback = await buildFallbackCanvas(nameVal, idVal, expVal, photoEl, qrCanvasEl);
    return { canvas: fallback, idVal };
  };

  const triggerDownload = (canvas, idVal) => {
    const safeId = idVal.replace(/[^a-zA-Z0-9_-]+/g, '-') || 'anggota';
    const fileName = `Kartu-Anggota-${safeId}.png`;
    if (canvas.toBlob) {
      canvas.toBlob(blob => {
        if (blob) {
          const url = URL.createObjectURL(blob);
          const a = document.createElement('a');
          a.href = url;
          a.download = fileName;
          document.body.appendChild(a);
          a.click();
          a.remove();
          setTimeout(() => URL.revokeObjectURL(url), 1500);
          return;
        }
        const a = document.createElement('a');
        a.href = canvas.toDataURL('image/png');
        a.download = fileName;
        document.body.appendChild(a);
        a.click();
        a.remove();
      }, 'image/png');
      return;
    }
    const a = document.createElement('a');
    a.href = canvas.toDataURL('image/png');
    a.download = fileName;
    document.body.appendChild(a);
    a.click();
    a.remove();
  };

  const copyFallback = text => {
    const inp = document.createElement('input');
    inp.value = text;
    document.body.appendChild(inp);
    inp.select();
    document.execCommand('copy');
    inp.remove();
  };

  /* ---------- Kartu anggota (Unduh PNG & Bagikan) ---------- */
  document.addEventListener('click', async e => {
    if (e.target.closest('#btnDownload, [data-download-card]')) {
      e.preventDefault();
      try {
        const { canvas, idVal } = await buildCardCanvas();
        triggerDownload(canvas, idVal);
        toast('Kartu anggota diunduh');
      } catch (err) {
        console.error(err);
        toast('Gagal mengunduh kartu');
      }
      return;
    }

    if (e.target.closest('#btnShare, [data-share-card]')) {
      e.preventDefault();
      const data = {
        title: 'Kartu Anggota DigiPus',
        text: 'Kartu anggota DigiPus saya',
        url: location.href,
      };
      try {
        if (navigator.share) {
          await navigator.share(data);
        } else if (navigator.clipboard?.writeText) {
          await navigator.clipboard.writeText(location.href);
          toast('Tautan disalin');
        } else {
          copyFallback(location.href);
          toast('Tautan disalin');
        }
      } catch (err) {
        if (err?.name !== 'AbortError') {
          try {
            copyFallback(location.href);
            toast('Tautan disalin');
          } catch {
            toast('Tidak dapat membagikan tautan');
          }
        }
      }
    }
  });
})();