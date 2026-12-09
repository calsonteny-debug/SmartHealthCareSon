'use strict';
/* DOM manipulation + Fetch API (async/await) — tanpa library. */
const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const token = () => $('meta[name=api-token]')?.content;

function toast(msg, ms = 4000) {
  const t = $('#toast');
  if (!t) return;
  t.textContent = msg; t.hidden = false;
  clearTimeout(toast.id); toast.id = setTimeout(() => (t.hidden = true), ms);
}

async function apiOnce(path, { method = 'GET', body } = {}) {
  const ctrl = new AbortController();
  const timer = setTimeout(() => ctrl.abort(), 20000);
  try {
    const res = await fetch('/api' + path, {
      method, signal: ctrl.signal,
      headers: { Accept: 'application/json', 'Content-Type': 'application/json', Authorization: 'Bearer ' + token() },
      body: body ? JSON.stringify(body) : undefined,
    });
    if (res.status === 204) return null;
    const data = await res.json().catch(() => ({}));
    if (res.status === 401) { location.href = '/login'; throw new Error('Sesi berakhir'); }
    if (!res.ok) {
      const first = data.errors ? Object.values(data.errors)[0][0] : null;
      throw new Error(first || data.message || `Terjadi kesalahan (${res.status})`);
    }
    return data;
  } catch (e) {
    if (e.name === 'AbortError') {
      const error = new Error('Server tidak merespons, coba lagi.');
      error.isTimeout = true;
      throw error;
    }
    if (e instanceof TypeError) throw new Error('Tidak dapat terhubung ke server.');
    throw e;
  } finally { clearTimeout(timer); }
}

/** timeout 20 dtk + 1x retry untuk GET */
async function api(path, opts = {}) {
  try {
    return await apiOnce(path, opts);
  } catch (e) {
    if (e.isTimeout && (!opts.method || opts.method === 'GET')) return apiOnce(path, opts);
    throw e;
  }
}

const fill = (sel, items, label, placeholder) => {
  sel.replaceChildren(new Option(placeholder, ''));
  items.forEach(i => sel.add(new Option(label(i), i.id)));  // Option => aman dari XSS (textContent)
  sel.disabled = items.length === 0;
};

document.addEventListener('DOMContentLoaded', () => {
  // Navigasi mobile
  const nt = $('.nav-toggle');
  nt?.addEventListener('click', () => { const o = $('#sidebar').classList.toggle('open'); nt.setAttribute('aria-expanded', o); });

  // Demo cepat di halaman login (hanya tampil di env local/testing): isi username & password lalu kirim
  $$('[data-demo] button[data-user]').forEach(b => b.addEventListener('click', () => {
    const f = b.closest('.auth-card').querySelector('form');
    f.elements.username.value = b.dataset.user; f.elements.password.value = 'password'; f.requestSubmit();
  }));

  // Konfirmasi hapus
  $$('form[data-confirm]').forEach(f => f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));

  // Validasi sisi klien (server tetap validasi ulang)
  $$('form[data-validate]').forEach(f => f.addEventListener('submit', e => {
    $$('.field-error', f).forEach(x => x.remove());
    let bad = false;
    $$('input,select,textarea', f).forEach(el => {
      if (!el.checkValidity()) {
        bad = true;
        const m = document.createElement('span'); m.className = 'field-error'; m.textContent = el.validationMessage;
        el.closest('label')?.append(m);
      }
    });
    const p = f.elements.password, c = f.elements.password_confirmation;
    if (p && c && p.value !== c.value) { bad = true; toast('Konfirmasi password tidak sama.'); }
    if (bad) e.preventDefault();
  }));

  // Form pendaftaran: cabang -> dokter -> jadwal (async)
  const reg = $('#reg-form');
  if (reg) {
    const [b, d, s, st] = ['#branch', '#doctor', '#schedule', '#reg-status'].map(x => $(x));
    b.addEventListener('change', async () => {
      fill(d, [], null, 'Memuat…'); fill(s, [], null, '— pilih dokter dulu —');
      if (!b.value) return fill(d, [], null, '— pilih cabang dulu —');
      try { fill(d, await api('/doctors?branch_id=' + b.value), x => `${x.nama_dokter} (${x.specialty.nama_spesialisasi})`, '— pilih dokter —'); }
      catch (e) { st.textContent = e.message; toast(e.message); }
    });
    d.addEventListener('change', async () => {
      if (!d.value) return;
      try {
        const list = await api('/schedules?doctor_id=' + d.value);
        fill(s, list, x => `${x.tanggal} · ${x.jam} · sisa ${x.sisa_kuota}`, list.length ? '— pilih jadwal —' : 'Tidak ada jadwal');
        $$('option', s).forEach(o => { const it = list.find(x => String(x.id) === o.value); if (it && it.sisa_kuota === 0) o.disabled = true; });
      } catch (e) { st.textContent = e.message; toast(e.message); }
    });
  }

  // Polling status antrean tiap 10 detik
  const badges = $$('[data-queue-id]');
  const refresh = async () => {
    for (const el of badges) {
      try {
        const q = await api(`/registrations/${el.dataset.queueId}/queue`);
        el.textContent = q.status_antrean_label ?? q.status_antrean ?? q.status_pendaftaran; el.dataset.state = q.status_antrean ?? '';
      } catch { /* jaringan putus: biarkan nilai terakhir */ }
    }
  };
  if (badges.length && token()) { refresh(); setInterval(() => !document.hidden && refresh(), 10000); }

  // CRUD obat via Fetch
  const mf = $('#med-form');
  if (mf) {
    mf.addEventListener('submit', async e => {
      e.preventDefault();
      const d = Object.fromEntries(new FormData(mf));
      try { await api('/medicines', { method: 'POST', body: { ...d, stok: +d.stok } }); toast('Obat ditambahkan.'); location.reload(); }
      catch (err) { toast(err.message); }
    });
    $('#med-table').addEventListener('change', async e => {
      if (!e.target.classList.contains('stok')) return;
      try { await api('/medicines/' + e.target.closest('tr').dataset.id, { method: 'PATCH', body: { stok: +e.target.value } }); toast('Stok diperbarui.'); }
      catch (err) { toast(err.message); }
    });
    $('#med-table').addEventListener('click', async e => {
      if (!e.target.classList.contains('del') || !confirm('Hapus obat ini?')) return;
      const tr = e.target.closest('tr');
      try { await api('/medicines/' + tr.dataset.id, { method: 'DELETE' }); tr.remove(); toast('Obat dihapus.'); }
      catch (err) { toast(err.message); }
    });
  }

  // Dashboard: segarkan ringkasan tiap 30 detik
  const sum = $('#summary');
  if (sum && token()) setInterval(async () => {
    try { const d = await api('/dashboard/summary'); $$('[data-k]', sum).forEach(n => (n.textContent = d[n.dataset.k])); } catch {}
  }, 30000);
});
