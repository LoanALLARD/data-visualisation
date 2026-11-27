/* RobinIA : visualisations D3.
   Chaque conteneur porte data-viz="<type>" et data-src="<id du <script type=application/json>>".
   Les données sont injectées par PHP ; ce fichier les dessine au chargement. */
(function () {
  'use strict';

  const TYPES = ['presse', 'reseaux', 'blogs', 'ecommerce', 'ia'];
  const LABELS = { presse: 'Presse', reseaux: 'Réseaux sociaux', blogs: 'Blogs et sites', ecommerce: 'E-commerce', ia: 'Datasets IA' };
  const COULEUR = { presse: 'var(--c1)', reseaux: 'var(--c2)', blogs: 'var(--c3)', ecommerce: 'var(--c4)', ia: 'var(--c5)' };
  const MOIS = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
  const fr = d3.formatLocale({ decimal: ',', thousands: ' ', grouping: [3], currency: ['', ' €'] });
  const nb = fr.format(',d');
  const court = (v) => (v >= 1000 ? fr.format(',.1~f')(v / 1000) + ' k' : nb(v));
  const moisLabel = (m, avecAnnee) => { const [a, mm] = m.split('-'); return MOIS[+mm - 1] + (avecAnnee ? ' ' + a : ''); };

  /* ---------- Info-bulle partagée ---------- */
  const tip = document.getElementById('tooltip');
  function montrer(evt, html) {
    if (!tip) return;
    tip.innerHTML = html;
    tip.hidden = false;
    const pad = 14, r = tip.getBoundingClientRect();
    let x = evt.clientX + pad, y = evt.clientY + pad;
    if (x + r.width > window.innerWidth - 8) x = evt.clientX - r.width - pad;
    if (y + r.height > window.innerHeight - 8) y = evt.clientY - r.height - pad;
    tip.style.left = x + 'px';
    tip.style.top = y + 'px';
  }
  function cacher() { if (tip) tip.hidden = true; }
  const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  function donnees(el) {
    const src = document.getElementById(el.dataset.src);
    return src ? JSON.parse(src.textContent) : null;
  }

  /* ---------- Aire empilée par mois et par type ---------- */
  function areaStack(el, d) {
    const W = 1110, H = 370, m = { t: 20, r: 120, b: 40, l: 60 };
    const ordre = ['reseaux', 'blogs', 'presse', 'ecommerce', 'ia']; // la plus grosse couche en bas
    const lignes = d.lignes;
    const x = d3.scalePoint().domain(lignes.map((l) => l.mois)).range([m.l, W - m.r]);
    const series = d3.stack().keys(ordre)(lignes);
    const max = d3.max(series[series.length - 1], (p) => p[1]) || 1;
    const y = d3.scaleLinear().domain([0, max]).nice(4).range([H - m.b, m.t]);
    const svg = d3.select(el).append('svg').attr('class', 'viz').attr('viewBox', `0 0 ${W} ${H}`)
      .attr('role', 'img').attr('aria-label', d.resume || 'Usages par mois et par type de site');

    svg.append('g').selectAll('line').data(y.ticks(4)).join('line').attr('class', 'gridline')
      .attr('x1', m.l).attr('x2', W - m.r).attr('y1', y).attr('y2', y);
    svg.append('g').selectAll('text').data(y.ticks(4)).join('text').attr('class', 't-faint t-mono')
      .attr('x', m.l - 8).attr('y', (v) => y(v) + 4).attr('text-anchor', 'end').text(court);

    const aire = d3.area().x((p) => x(p.data.mois)).y0((p) => y(p[0])).y1((p) => y(p[1])).curve(d3.curveMonotoneX);
    svg.append('g').attr('class', 'glow').selectAll('path').data(series).join('path')
      .attr('d', aire).style('fill', (s) => COULEUR[s.key]);
    svg.append('g').selectAll('path').data(series).join('path')
      .attr('d', d3.line().x((p) => x(p.data.mois)).y((p) => y(p[1])).curve(d3.curveMonotoneX))
      .style('fill', 'none').style('stroke', 'var(--surface)').style('stroke-width', 1.5);

    // Étiquettes directes à droite, au milieu de chaque couche
    const der = lignes.length - 1;
    const pos = series.map((s) => ({ key: s.key, y: y((s[der][0] + s[der][1]) / 2) }));
    pos.sort((a, b) => b.y - a.y);
    for (let i = 1; i < pos.length; i++) if (pos[i - 1].y - pos[i].y < 15) pos[i].y = pos[i - 1].y - 15;
    svg.append('g').selectAll('text').data(pos).join('text')
      .attr('x', W - m.r + 8).attr('y', (p) => p.y + 4).text((p) => LABELS[p.key]);

    // Mois sur l'axe : un sur trois, avec l'année au premier et en janvier
    svg.append('g').selectAll('text').data(lignes.filter((l, i) => i % 3 === 0 || i === der)).join('text')
      .attr('class', 't-faint').attr('x', (l) => x(l.mois)).attr('y', H - 14).attr('text-anchor', 'middle')
      .text((l, i) => moisLabel(l.mois, i === 0 || l.mois.endsWith('-01')));

    // Survol : ligne verticale et détail du mois
    const curseur = svg.append('line').attr('y1', m.t).attr('y2', H - m.b).style('stroke', 'var(--fg-3)').style('stroke-dasharray', '3 3').attr('opacity', 0);
    svg.append('rect').attr('x', m.l).attr('y', m.t).attr('width', W - m.l - m.r).attr('height', H - m.t - m.b).style('fill', 'transparent')
      .on('pointermove', (evt) => {
        const [px] = d3.pointer(evt);
        const i = Math.max(0, Math.min(der, Math.round((px - m.l) / x.step())));
        const l = lignes[i];
        curseur.attr('x1', x(l.mois)).attr('x2', x(l.mois)).attr('opacity', 1);
        const total = TYPES.reduce((s, k) => s + l[k], 0);
        montrer(evt, `<div class="tt-titre">${moisLabel(l.mois, true)} · ${nb(total)} usages</div>` +
          ordre.slice().reverse().map((k) => `<div class="tt-sub"><span class="sq" style="background:${COULEUR[k]}"></span> ${LABELS[k]} : ${nb(l[k])}</div>`).join(''));
      })
      .on('pointerleave', () => { curseur.attr('opacity', 0); cacher(); });
  }

  /* ---------- Petite aire (une série) ---------- */
  function miniArea(el, d) {
    const W = 340, H = 170, m = { t: 26, r: 10, b: 30, l: 10 };
    const v = d.lignes.map((l) => TYPES.reduce((s, k) => s + l[k], 0));
    const x = d3.scaleLinear().domain([0, v.length - 1]).range([m.l, W - m.r]);
    const y = d3.scaleLinear().domain([0, d3.max(v) || 1]).nice(3).range([H - m.b, m.t]);
    const svg = d3.select(el).append('svg').attr('class', 'viz').attr('viewBox', `0 0 ${W} ${H}`)
      .attr('role', 'img').attr('aria-label', `Usages par mois, de ${nb(v[0])} à ${nb(v[v.length - 1])}.`);
    svg.append('g').selectAll('line').data(y.ticks(3)).join('line').attr('class', 'gridline').attr('x1', m.l).attr('x2', W - m.r).attr('y1', y).attr('y2', y);
    svg.append('path').datum(v).attr('d', d3.area().x((p, i) => x(i)).y0(y(0)).y1(y).curve(d3.curveMonotoneX)).style('fill', 'var(--accent-soft)');
    svg.append('path').datum(v).attr('d', d3.line().x((p, i) => x(i)).y(y).curve(d3.curveMonotoneX)).style('fill', 'none').style('stroke', 'var(--accent)').style('stroke-width', 2);
    const n = v.length - 1;
    svg.append('circle').attr('cx', x(n)).attr('cy', y(v[n])).attr('r', 4.5).style('fill', 'var(--accent)').style('stroke', 'var(--surface)').style('stroke-width', 2);
    svg.append('text').attr('class', 't-strong t-mono').attr('x', x(n)).attr('y', y(v[n]) - 10).attr('text-anchor', 'end').text(nb(v[n]));
    svg.append('text').attr('class', 't-faint').attr('x', m.l).attr('y', H - 8).text(moisLabel(d.lignes[0].mois, true));
    svg.append('text').attr('class', 't-faint').attr('x', W - m.r).attr('y', H - 8).attr('text-anchor', 'end').text(moisLabel(d.lignes[n].mois, true));
  }

  /* ---------- Cercles proportionnels en ligne (top pays) ---------- */
  function cercles(el, d) {
    const W = 340, H = 170, base = 112;
    const max = d3.max(d.items, (p) => p.n) || 1;
    const r = d3.scaleSqrt().domain([0, max]).range([0, 40]);
    const svg = d3.select(el).append('svg').attr('class', 'viz').attr('viewBox', `0 0 ${W} ${H}`).attr('role', 'img')
      .attr('aria-label', d.items.map((p) => `${p.label} ${nb(p.n)}`).join(', ') + '. L’aire de chaque cercle est proportionnelle au nombre d’usages.');
    let cx = 0;
    const pos = d.items.map((p) => { const rr = Math.max(r(p.n), 3); const c = cx + Math.max(rr, 36); cx = c + Math.max(rr, 36) + 4; return { ...p, rr, c }; });
    const k = W / Math.max(cx, W);
    const g = svg.append('g').attr('transform', `translate(${(W - cx * k) / 2},0)`);
    g.selectAll('circle').data(pos).join('circle').attr('cx', (p) => p.c * k).attr('cy', (p) => base - p.rr).attr('r', (p) => p.rr)
      .style('fill', 'var(--accent)').attr('opacity', 0.85)
      .on('pointermove', (evt, p) => montrer(evt, `<div class="tt-titre">${esc(p.label)}</div><div class="tt-sub">${nb(p.n)} usages</div>`))
      .on('pointerleave', cacher);
    g.selectAll('text.l').data(pos).join('text').attr('class', 'l').attr('x', (p) => p.c * k).attr('y', base + 26).attr('text-anchor', 'middle').text((p) => p.label);
    g.selectAll('text.v').data(pos).join('text').attr('class', 'v t-faint t-mono').attr('x', (p) => p.c * k).attr('y', base + 44).attr('text-anchor', 'middle').text((p) => court(p.n));
  }

  /* ---------- Carte de l'Europe en tuiles, cercles proportionnels ---------- */
  function carteTuiles(el, d) {
    const pas = 62, taille = 56, W = 7 * pas, H = 7 * pas;
    const max = d3.max(Object.values(d.valeurs)) || 1;
    const r = d3.scaleSqrt().domain([0, max]).range([0, 26]);
    const tuiles = Object.entries(d.tuiles).map(([code, [col, lig]]) => ({ code, col, lig, nom: d.noms[code], n: d.valeurs[code] || 0 }));
    const svg = d3.select(el).append('svg').attr('class', 'viz').attr('viewBox', `0 0 ${W} ${H}`).attr('role', 'img')
      .attr('aria-label', 'Carte en tuiles de l’Europe : ' + tuiles.filter((t) => t.n).sort((a, b) => b.n - a.n).slice(0, 6).map((t) => `${t.nom} ${nb(t.n)}`).join(', ') + '.');
    const g = svg.selectAll('g').data(tuiles).join('g').attr('transform', (t) => `translate(${t.col * pas + 3},${t.lig * pas + 3})`)
      .on('pointermove', (evt, t) => montrer(evt, `<div class="tt-titre">${esc(t.nom)}</div><div class="tt-sub">${t.n ? nb(t.n) + ' usages' : 'aucun usage'}</div>`))
      .on('pointerleave', cacher);
    g.append('rect').attr('width', taille).attr('height', taille).attr('rx', 3).style('fill', 'var(--surface-2)');
    g.filter((t) => t.n > 0).append('circle').attr('cx', taille / 2).attr('cy', taille / 2 + 4).attr('r', (t) => Math.max(2.5, r(t.n)))
      .attr('class', 'glow').style('fill', 'var(--accent)').attr('opacity', 0.85);
    g.append('text').attr('class', 't-mono').attr('x', 5).attr('y', 13).style('font-size', '10px').style('fill', 'var(--fg-2)')
      .style('paint-order', 'stroke').style('stroke', 'var(--surface-2)').style('stroke-width', 3).text((t) => t.code);
    if (d.legende) {
      const vals = [max, Math.round(max / 4), Math.max(1, Math.round(max / 20))];
      const ls = d3.select(d.legende).append('svg').attr('class', 'viz').attr('viewBox', '0 0 170 86').attr('width', 170).attr('height', 86).attr('aria-hidden', 'true');
      let x = 4;
      vals.forEach((v) => {
        const rr = Math.max(2.5, r(v));
        ls.append('circle').attr('cx', x + rr).attr('cy', 62 - rr).attr('r', rr).style('fill', 'var(--accent)').attr('opacity', 0.85);
        ls.append('text').attr('class', 't-mono').attr('x', x + rr).attr('y', 80).attr('text-anchor', 'middle').text(nb(v));
        x += 2 * Math.max(rr, 12) + 16;
      });
    }
  }

  /* ---------- Histogramme vertical ---------- */
  function histogramme(el, d) {
    const W = 460, H = 230, m = { t: 26, r: 4, b: 34, l: 44 };
    const x = d3.scaleBand().domain(d.items.map((p) => p.label)).range([m.l, W - m.r]).padding(0.32);
    const y = d3.scaleLinear().domain([0, d3.max(d.items, (p) => p.n) || 1]).nice(4).range([H - m.b, m.t]);
    const svg = d3.select(el).append('svg').attr('class', 'viz').attr('viewBox', `0 0 ${W} ${H}`).attr('role', 'img')
      .attr('aria-label', d.items.map((p) => `${p.label} : ${nb(p.n)}`).join(', '));
    svg.append('g').selectAll('line').data(y.ticks(4)).join('line').attr('class', 'gridline').attr('x1', m.l).attr('x2', W - m.r).attr('y1', y).attr('y2', y);
    svg.append('g').selectAll('text').data(y.ticks(4)).join('text').attr('class', 't-faint t-mono').attr('x', m.l - 6).attr('y', (v) => y(v) + 4).attr('text-anchor', 'end').text(court);
    svg.append('g').selectAll('rect').data(d.items).join('rect').attr('x', (p) => x(p.label)).attr('width', x.bandwidth())
      .attr('y', (p) => y(p.n)).attr('height', (p) => y(0) - y(p.n)).attr('rx', 3).style('fill', 'var(--s3)')
      .on('pointermove', (evt, p) => montrer(evt, `<div class="tt-titre">${esc(p.label)}</div><div class="tt-sub">${nb(p.n)} usages</div>`))
      .on('pointerleave', cacher);
    const top = d.items.reduce((a, b) => (b.n > a.n ? b : a));
    svg.append('text').attr('class', 't-strong t-mono').attr('x', x(top.label) + x.bandwidth() / 2).attr('y', y(top.n) - 8).attr('text-anchor', 'middle').text(nb(top.n));
    svg.append('g').selectAll('text').data(d.items).join('text').attr('class', 't-faint').attr('x', (p) => x(p.label) + x.bandwidth() / 2).attr('y', H - 12).attr('text-anchor', 'middle').text((p) => p.label);
  }

  /* ---------- Frise de diffusion : une ligne par type ---------- */
  function frise(el, d) {
    const W = 1180, H = 290, m = { t: 14, r: 30, b: 50, l: 170 };
    const parse = d3.utcParse('%Y-%m-%d');
    const debut = parse(d.debut), fin = parse(d.fin);
    const x = d3.scaleUtc().domain([debut, d3.utcMonth.offset(fin, 1)]).range([m.l, W - m.r]);
    const y = d3.scalePoint().domain(TYPES).range([m.t + 16, H - m.b - 16]);
    const svg = d3.select(el).append('svg').attr('class', 'viz').attr('viewBox', `0 0 ${W} ${H}`).style('min-width', '720px').attr('role', 'img')
      .attr('aria-label', d.resume || 'Frise de diffusion');
    const ticks = x.ticks(d3.utcMonth.every(3));
    svg.append('g').selectAll('line').data(ticks).join('line').attr('class', 'gridline').attr('x1', x).attr('x2', x).attr('y1', m.t).attr('y2', H - m.b);
    svg.append('g').selectAll('line').data(TYPES).join('line').style('stroke', 'var(--line)').attr('x1', m.l).attr('x2', W - m.r).attr('y1', y).attr('y2', y);
    svg.append('g').selectAll('text').data(TYPES).join('text').attr('x', 0).attr('y', (t) => y(t) + 4).text((t) => LABELS[t]);
    svg.append('g').selectAll('text').data(ticks).join('text').attr('class', 't-faint').attr('x', x).attr('y', H - m.b + 22).attr('text-anchor', 'middle')
      .text((t) => MOIS[t.getUTCMonth()] + (t.getUTCMonth() === 0 || +t === +ticks[0] ? ' ' + t.getUTCFullYear() : ''));
    const auj = parse(d.aujourdhui);
    svg.append('line').attr('x1', x(auj)).attr('x2', x(auj)).attr('y1', m.t).attr('y2', H - m.b).style('stroke', 'var(--accent)').style('stroke-dasharray', '4 4').style('stroke-width', 1.5);
    svg.append('text').attr('x', x(auj)).attr('y', H - 8).attr('text-anchor', 'end').text('aujourd’hui');
    svg.append('g').attr('class', 'glow').selectAll('circle').data(d.usages).join('circle')
      .attr('cx', (u) => x(parse(u.vu_le))).attr('cy', (u) => y(u.type)).attr('r', 7)
      .style('fill', (u) => COULEUR[u.type]).style('stroke', 'var(--surface)').style('stroke-width', 2)
      .on('pointermove', (evt, u) => montrer(evt, `<div class="tt-titre">${esc(u.site)}</div><div class="tt-sub">${LABELS[u.type]} · ${esc(u.pays)}</div><div class="tt-sub">${esc(u.date)}</div>`))
      .on('pointerleave', cacher);
  }

  const DESSINS = { aire: areaStack, 'mini-aire': miniArea, cercles, tuiles: carteTuiles, histogramme, frise };
  document.querySelectorAll('[data-viz]').forEach((el) => {
    const f = DESSINS[el.dataset.viz];
    const d = donnees(el);
    if (!f || !d) return;
    if (el.dataset.legende) d.legende = document.getElementById(el.dataset.legende);
    f(el, d);
  });

  window.RB = { montrer, cacher, esc, nb, court, LABELS, COULEUR, TYPES };
})();
