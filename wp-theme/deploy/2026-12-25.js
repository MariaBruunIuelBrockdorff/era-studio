// Runs in wp-admin (theme file editor), one step per call: await era('check'), then 'write', 'pages', 'products', 'flush'.
// 'check' writes nothing. Every old text must be found exactly once, otherwise nothing is saved.
window.era = async (step, sha) => {
  const D = await (await fetch(`https://raw.githubusercontent.com/MariaBruunIuelBrockdorff/era-studio/${sha}/wp-theme/deploy/2026-12-25.json`)).json();
  const doc = async u => new DOMParser().parseFromString(await (await fetch(u)).text(), 'text/html');
  const g = async f => { const d = await doc('/wp-admin/theme-editor.php?file=' + encodeURIComponent(f) + '&theme=era-studio'); return { t: d.querySelector('#newcontent').value.replace(/\r\n/g, '\n'), n: d.querySelector('#nonce').value }; };
  const save = async (f, t) => {
    const { n } = await g(f), b = new URLSearchParams({ action: 'edit-theme-plugin-file', nonce: n, theme: 'era-studio', file: f, newcontent: t });
    const r = await (await fetch('/wp-admin/admin-ajax.php', { method: 'POST', body: b })).json();
    return r.success ? ((await g(f)).t.trimEnd() === t.trimEnd() ? 'ok' : 'AFVIGER') : JSON.stringify(r).slice(0, 300);
  };
  const cnt = (t, s) => t.split(s).length - 1, CSS = '/* ===== ERA custom made';
  if (step === 'check' || step === 'write') {
    const F = {}, bad = [];
    for (const f of ['functions.php', 'inc/request-form.php', 'style.css', 'partials/front.php', 'partials/borde.php']) F[f] = (await g(f)).t;
    if (step === 'check') localStorage.setItem('era-backup-2512', JSON.stringify(F));
    const N = { ...F };
    for (const [f, o, n] of D.h) { const k = f === 'partials' ? 'partials/front.php' : 'functions.php'; if (cnt(N[k], o) !== 1) bad.push([f, cnt(N[k], o), o.slice(0, 80)]); else N[k] = N[k].replace(o, () => n); }
    if (N['functions.php'].includes('ERA anmeldelser (Maria')) bad.push('anmeldelser ligger der allerede'); else N['functions.php'] = N['functions.php'].trimEnd() + '\n\n' + D.anm;
    const [o, n] = D.files['inc/request-form.php']; if (F['inc/request-form.php'].trimEnd() !== o.trimEnd()) bad.push('request-form afviger'); N['inc/request-form.php'] = n;
    if (cnt(N['style.css'], CSS) !== 1) bad.push('css'); else N['style.css'] = N['style.css'].slice(0, N['style.css'].indexOf(CSS)) + D.css;
    N['style.css'] = N['style.css'].replace(/\/\* Calacatta Viola Fungo \(334\)[^\n]*\n\.postid-334[^\n]*\n/, '');
    for (const f of ['partials/front.php', 'partials/borde.php']) { const d = N[f]; N[f] = d.replace(/<div class="prods">(<a class="prod" href="\/p\/carrara-coffee(?:(?!<a class="prod" href="\/p\/calacatta-viola-fungo).)*)<a class="prod" href="\/p\/calacatta-viola-fungo\/">.*?<\/a>/s, '<div class="prods three">$1'); if (d === N[f] || N[f].includes('fungo')) bad.push(f); }
    if (bad.length || step === 'check') return { bad, len: Object.fromEntries(Object.entries(N).map(([k, v]) => [k, [F[k].length, v.length]])) };
    const out = {}; for (const f of ['inc/request-form.php', 'style.css', 'partials/front.php', 'partials/borde.php', 'functions.php']) out[f] = await save(f, N[f]); return out;
  }
  const nonce = (await (await fetch('/wp-admin/admin-ajax.php?action=rest-nonce')).text()).trim();
  const api = async (u, m = 'GET', b) => { const r = await fetch('/wp-json' + u, { method: m, headers: { 'X-WP-Nonce': nonce, 'Content-Type': 'application/json' }, body: b && JSON.stringify(b) }); const j = await r.json(); if (!r.ok) throw Error(u + ' ' + JSON.stringify(j).slice(0, 200)); return j; };
  if (step === 'pages') {
    const out = [], bk = {};
    for (const [type, id] of [['pages', 214], ['pages', 15], ['posts', 2293]]) {
      const c = (await api(`/wp/v2/${type}/${id}?context=edit`)).content.raw; bk[id] = c;
      if (cnt(c, '1.500 kr. ekstra.') !== 1) { out.push([id, 'antal', cnt(c, '1.500 kr. ekstra.')]); continue; }
      await api(`/wp/v2/${type}/${id}`, 'POST', { content: c.replace('1.500 kr. ekstra.', '1.875 kr. ekstra inkl. moms.') }); out.push([id, 'rettet']);
    }
    localStorage.setItem('era-backup-2512-sider', JSON.stringify(bk));
    const [p] = await api('/wp/v2/pages?slug=delivery-in-europe');
    for (const [slug, title] of [['travertine-dining-tables', 'Travertine dining tables'], ['travertine-coffee-tables', 'Travertine coffee tables'], ['marble-tables', 'Marble tables']]) {
      const e = await api('/wp/v2/pages?slug=' + slug + '&status=any'); out.push([slug, e.length ? 'fandtes' : (await api('/wp/v2/pages', 'POST', { slug, title, status: 'publish', parent: p.id })).id]);
    }
    return out;
  }
  if (step === 'products') {
    const N = { 879: 'Langt travertin spisebord', 856: 'Kvadratisk travertin spisebord', 984: 'Ovalt travertin spisebord, 200 cm', 2173: 'Ovalt travertin spisebord', 647: 'Rundt travertin spisebord', 2158: 'Rundt marmor spisebord i hvid Carrara', 866: 'Firkantet travertin sofabord', 871: '3 travertin sofaborde i forskellige højder', 2050: 'Carrara marmor sofabord, 50 x 50 cm', 854: 'Calacatta marmor sofabord, 50 x 50 cm', 243: 'Firkantet Calacatta Viola sofabord', 335: 'Rundt Calacatta Viola sidebord' };
    const bk = {}, out = [];
    for (const id of [...Object.keys(N), 878, 334]) { const p = await api('/wc/v3/products/' + id); bk[id] = [p.name, p.slug, p.status]; }
    localStorage.setItem('era-backup-2512-varer', JSON.stringify(bk));
    for (const id in N) { const r = await api('/wc/v3/products/' + id, 'PUT', { name: N[id] }); out.push([id, r.slug === bk[id][1] ? 'ok' : 'SLUG ' + r.slug]); }
    for (const id of [878, 334]) out.push([id, (await api('/wc/v3/products/' + id, 'PUT', { status: 'draft' })).status]);
    return out;
  }
  if (step === 'flush') { const a = [...(await doc('/wp-admin/admin.php?page=w3tc_dashboard')).querySelectorAll('a')].map(x => x.getAttribute('href') || '').find(h => h.includes('w3tc_flush_all')); const s = []; for (let i = 0; i < 2; i++) s.push((await fetch(a)).status); return s; }
};
