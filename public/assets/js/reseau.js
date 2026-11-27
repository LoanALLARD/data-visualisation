/* RobinIA : réseau auteurs → images → sites (D3-force).
   Conteneur : <div data-reseau data-src="id-json" data-largeur="1200" data-hauteur="560" [data-explorer]>
   La mise en page est calculée une fois (positions stables), puis les filtres masquent ou estompent. */
(function () {
  'use strict';
  const { montrer, cacher, esc, nb, LABELS, COULEUR, TYPES } = window.RB;
  const ANGLES = { presse: -2.5, reseaux: -0.62, blogs: 0.55, ecommerce: 1.95, ia: 3.05 };
  const MOIS = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];

  function graine(s) { return () => { s = (s * 16807) % 2147483647; return (s - 1) / 2147483646; }; }

  function construire(el) {
    const d = JSON.parse(document.getElementById(el.dataset.src).textContent);
    const W = +el.dataset.largeur || 1000, H = +el.dataset.hauteur || 700;
    const cx = W / 2, cy = H / 2;
    const alea = graine(42);

    // --- Nœuds
    const centres = {};
    TYPES.forEach((t) => { centres[t] = { x: cx + Math.cos(ANGLES[t]) * W * 0.33, y: cy + Math.sin(ANGLES[t]) * H * 0.3 }; });
    const parId = new Map();
    const auteurs = d.auteurs.map((a, k) => {
      const ang = -Math.PI / 2 + (k * 2 * Math.PI) / d.auteurs.length + 0.3;
      const n = { id: 'a' + a.id, genre: 'a', ref: a, usages: 0, images: 0, hx: cx + Math.cos(ang) * W * 0.13, hy: cy + Math.sin(ang) * H * 0.17 };
      n.x = n.hx; n.y = n.hy; parId.set(n.id, n); return n;
    });
    const images = d.images.map((im) => {
      const a = parId.get('a' + im.auteur_id);
      const n = { id: 'i' + im.id, genre: 'i', ref: im, auteur: a, deg: 0, x: a.x + (alea() - 0.5) * 40, y: a.y + (alea() - 0.5) * 40 };
      a.images++; parId.set(n.id, n); return n;
    });
    const sites = d.sites.map((s) => {
      const c = centres[s.type];
      const n = { id: 's' + s.id, genre: 's', ref: s, type: s.type, deg: 0, x: c.x + (alea() - 0.5) * 80, y: c.y + (alea() - 0.5) * 80 };
      parId.set(n.id, n); return n;
    });
    const liens = d.liens.map((l) => {
      const im = parId.get('i' + l.i), si = parId.get('s' + l.s);
      im.deg++; si.deg++; im.auteur.usages++;
      return { source: im, target: si, type: si.type, mois: l.m };
    });
    const possede = images.map((im) => ({ source: im.auteur, target: im }));
    auteurs.forEach((a) => { a.r = 8 + Math.sqrt(a.usages) * 0.9; });
    images.forEach((i) => { i.r = 3 + Math.sqrt(i.deg) * 1.3; });
    sites.forEach((s) => { s.r = 2.4 + Math.min(Math.sqrt(s.deg) * 1.6, 10); });
    const noeuds = [...sites, ...images, ...auteurs];

    // --- Mise en page : grappes par type, auteurs au centre, images autour de leur auteur
    const sim = d3.forceSimulation(noeuds)
      .force('possede', d3.forceLink(possede).distance(34).strength(0.9))
      .force('reprise', d3.forceLink(liens).distance(140).strength(0.004))
      .force('x', d3.forceX((n) => (n.genre === 's' ? centres[n.type].x : n.genre === 'a' ? n.hx : n.auteur.x)).strength((n) => (n.genre === 's' ? 0.07 : n.genre === 'a' ? 0.6 : 0.05)))
      .force('y', d3.forceY((n) => (n.genre === 's' ? centres[n.type].y : n.genre === 'a' ? n.hy : n.auteur.y)).strength((n) => (n.genre === 's' ? 0.07 : n.genre === 'a' ? 0.6 : 0.05)))
      .force('collision', d3.forceCollide((n) => n.r + (n.genre === 's' ? 4 : 2)))
      .force('charge', d3.forceManyBody().strength((n) => (n.genre === 's' ? -22 : -10)))
      .stop();
    for (let i = 0; i < 320; i++) sim.tick();
    noeuds.forEach((n) => { n.x = Math.max(n.r + 4, Math.min(W - n.r - 4, n.x)); n.y = Math.max(n.r + 4, Math.min(H - n.r - 4, n.y)); });

    // --- Dessin
    el.style.aspectRatio = `${W} / ${H}`;
    const svg = d3.select(el).append('svg').attr('viewBox', `0 0 ${W} ${H}`).attr('role', 'img')
      .attr('aria-label', `Réseau : ${auteurs.length} auteurs reliés à leurs ${images.length} images, elles-mêmes reliées aux ${sites.length} sites qui les reprennent, regroupés par type de site.`);
    const courbe = (l) => {
      const a = l.source, b = l.target, mx = (a.x + b.x) / 2 + (b.y - a.y) * 0.12, my = (a.y + b.y) / 2 - (b.x - a.x) * 0.12;
      return `M${a.x},${a.y}Q${mx},${my} ${b.x},${b.y}`;
    };
    const gLiens = svg.append('g').selectAll('path').data(liens).join('path').attr('class', 'lien').attr('d', courbe).style('stroke', (l) => COULEUR[l.type]);
    const gPossede = svg.append('g').selectAll('line').data(possede).join('line').attr('class', 'lien-auteur')
      .attr('x1', (l) => l.source.x).attr('y1', (l) => l.source.y).attr('x2', (l) => l.target.x).attr('y2', (l) => l.target.y);

    // Flèches et noms des grappes (comme l'image de référence)
    // Position de chaque nom de grappe : au-delà du bord de la grappe, dans la direction opposée au centre
    const groupes = TYPES.filter((t) => sites.some((s) => s.type === t)).map((t) => {
      const membres = sites.filter((s) => s.type === t);
      const c = { x: d3.mean(membres, (s) => s.x), y: d3.mean(membres, (s) => s.y) };
      const rayon = d3.max(membres, (s) => Math.hypot(s.x - c.x, s.y - c.y) + s.r);
      let dx = c.x - cx, dy = c.y - cy;
      const lg = Math.hypot(dx, dy) || 1; dx /= lg; dy /= lg;
      const lx = Math.min(W * 0.9, Math.max(W * 0.1, c.x + dx * (rayon + 46)));
      const ly = Math.min(H * 0.94, Math.max(H * 0.06, c.y + dy * (rayon + 30)));
      const ex = c.x + dx * (rayon + 6), ey = c.y + dy * (rayon + 6);
      return { t, lx, ly, sx: ex + (lx - ex) * 0.6, sy: ey + (ly - ey) * 0.6, ex, ey };
    });
    svg.append('g').selectAll('path').data(groupes).join('path').attr('class', 'fleche').attr('d', (g) => {
      const a = Math.atan2(g.ey - g.sy, g.ex - g.sx);
      return `M${g.sx},${g.sy}L${g.ex},${g.ey}M${g.ex},${g.ey}L${g.ex - 9 * Math.cos(a - 0.45)},${g.ey - 9 * Math.sin(a - 0.45)}M${g.ex},${g.ey}L${g.ex - 9 * Math.cos(a + 0.45)},${g.ey - 9 * Math.sin(a + 0.45)}`;
    });

    const gNoeuds = svg.append('g').attr('class', 'glow').selectAll('circle').data(noeuds).join('circle')
      .attr('class', (n) => 'noeud ' + (n.genre === 'a' ? 'noeud-auteur' : n.genre === 'i' ? 'noeud-image' : ''))
      .attr('cx', (n) => n.x).attr('cy', (n) => n.y).attr('r', (n) => n.r)
      .style('fill', (n) => (n.genre === 's' ? COULEUR[n.type] : null))
      .attr('tabindex', (n) => (n.genre === 'a' ? 0 : null))
      .attr('role', (n) => (n.genre === 'a' ? 'button' : null))
      .attr('aria-label', (n) => (n.genre === 'a' ? `${n.ref.nom}, ${n.usages} usages` : null));
    const anneau = svg.append('circle').attr('class', 'selection').attr('r', 0).attr('opacity', 0);

    const html = d3.select(el);
    const etiquettes = html.selectAll('span.reseau-label').data(auteurs).join('span').attr('class', 'reseau-label')
      .style('left', (n) => (n.x / W) * 100 + '%').style('top', (n) => ((n.y + n.r - 10) / H) * 100 + '%').text((n) => n.ref.nom);
    html.selectAll('span.reseau-groupe').data(groupes).join('span').attr('class', 'reseau-groupe')
      .style('left', (g) => (g.lx / W) * 100 + '%').style('top', (g) => (g.ly / H) * 100 + '%')
      .html((g) => `<span class="sq" style="width:14px;height:14px;background:${COULEUR[g.t]}"></span>${LABELS[g.t]}`);

    // --- Info-bulles
    gNoeuds.on('pointermove', (evt, n) => {
      if (n.genre === 'a') montrer(evt, `<div class="tt-titre">${esc(n.ref.nom)}</div><div class="tt-sub">${esc(n.ref.metier)} · ${esc(n.ref.ville)}</div><div class="tt-sub">${n.images} images · ${nb(n.usages)} usages</div>`);
      else if (n.genre === 'i') montrer(evt, `<div class="tt-titre">${esc(n.ref.titre)}</div><div class="tt-sub">${esc(n.auteur.ref.nom)} · ${nb(n.deg)} usages</div><div class="tt-sub">Cliquer pour ouvrir la fiche</div>`);
      else montrer(evt, `<div class="tt-titre">${esc(n.ref.nom)}</div><div class="tt-sub">${LABELS[n.type]} · ${esc(n.ref.pays)}</div><div class="tt-sub">reprend ${n.deg} image${n.deg > 1 ? 's' : ''}</div>`);
    }).on('pointerleave', cacher);
    gNoeuds.filter((n) => n.genre === 'i').style('cursor', 'pointer').on('click', (evt, n) => { window.location.href = 'image.php?id=' + n.ref.id; });

    if (!('explorer' in el.dataset)) return;

    // ================= Explorateur : sélection, filtres, période =================
    const etat = { types: new Set(TYPES), mois: null, selection: null, voir: { a: true, i: true, s: true, noms: true } };
    const moisListe = Array.from(new Set(liens.map((l) => l.mois))).sort();

    function appliquer() {
      const actif = (l) => etat.types.has(l.type) && (!etat.mois || l.mois <= etat.mois);
      const sel = etat.selection;
      const lie = new Set();
      if (sel) {
        lie.add(sel);
        images.filter((i) => i.auteur === sel).forEach((i) => lie.add(i));
        liens.filter((l) => l.source.auteur === sel && actif(l)).forEach((l) => lie.add(l.target));
      }
      const visibleSite = new Set(liens.filter(actif).map((l) => l.target));
      gLiens.attr('display', (l) => (actif(l) && etat.voir.s && etat.voir.i ? null : 'none'))
        .classed('estompe', (l) => sel && l.source.auteur !== sel);
      gPossede.attr('display', etat.voir.a && etat.voir.i ? null : 'none').classed('estompe', (l) => sel && l.source !== sel);
      gNoeuds.attr('display', (n) => {
        if (n.genre === 'a') return etat.voir.a ? null : 'none';
        if (n.genre === 'i') return etat.voir.i ? null : 'none';
        return etat.voir.s && visibleSite.has(n) ? null : 'none';
      }).classed('estompe', (n) => sel && !lie.has(n));
      etiquettes.style('display', etat.voir.noms && etat.voir.a ? null : 'none').style('opacity', (n) => (sel && n !== sel ? 0.35 : 1));
      if (sel) anneau.attr('cx', sel.x).attr('cy', sel.y).attr('r', sel.r + 7).attr('opacity', 1); else anneau.attr('opacity', 0);
    }

    function selectionner(a) {
      etat.selection = a;
      appliquer();
      const p = document.getElementById('panneau-auteur');
      if (!p) return;
      p.hidden = !a;
      document.getElementById('panneau-vide').hidden = !!a;
      if (!a) return;
      const parType = {};
      TYPES.forEach((t) => { parType[t] = 0; });
      const sitesA = new Set();
      liens.filter((l) => l.source.auteur === a).forEach((l) => { parType[l.type]++; sitesA.add(l.target); });
      p.querySelector('[data-champ=initiales]').textContent = a.ref.nom.split(/\s+/).map((m, i, t) => (i === 0 || i === t.length - 1 ? m[0] : '')).join('').toUpperCase();
      p.querySelector('[data-champ=nom]').textContent = a.ref.nom;
      p.querySelector('[data-champ=meta]').textContent = `${a.ref.metier} · ${a.ref.ville}`;
      p.querySelector('[data-champ=images]').textContent = nb(a.images);
      p.querySelector('[data-champ=usages]').textContent = nb(a.usages);
      p.querySelector('[data-champ=sites]').textContent = nb(sitesA.size);
      const pile = p.querySelector('[data-champ=pile]');
      pile.innerHTML = TYPES.filter((t) => parType[t]).map((t) => `<span style="flex:${parType[t]} 1 0;background:${COULEUR[t]}"></span>`).join('');
      pile.setAttribute('aria-label', TYPES.map((t) => `${LABELS[t]} ${parType[t]}`).join(', '));
      p.querySelector('[data-champ=detail]').innerHTML = TYPES.slice().sort((x, y) => parType[y] - parType[x]).map((t) => `<span>${LABELS[t]} ${parType[t]}</span>`).join('');
      const top = images.filter((i) => i.auteur === a).sort((x, y) => y.deg - x.deg)[0];
      const lien = p.querySelector('[data-champ=lien]');
      if (top) { lien.href = 'image.php?id=' + top.ref.id; lien.textContent = `Voir « ${top.ref.titre} »`; }
    }

    gNoeuds.filter((n) => n.genre === 'a').style('cursor', 'pointer')
      .on('click', (evt, n) => selectionner(etat.selection === n ? null : n))
      .on('keydown', (evt, n) => { if (evt.key === 'Enter' || evt.key === ' ') { evt.preventDefault(); selectionner(etat.selection === n ? null : n); } });

    document.querySelectorAll('[data-filtre-type]').forEach((b) => b.addEventListener('click', () => {
      const t = b.dataset.filtreType;
      const on = b.getAttribute('aria-pressed') !== 'true';
      b.setAttribute('aria-pressed', on ? 'true' : 'false');
      on ? etat.types.add(t) : etat.types.delete(t);
      appliquer();
    }));
    document.querySelectorAll('[data-voir]').forEach((c) => c.addEventListener('change', () => { etat.voir[c.dataset.voir] = c.checked; appliquer(); }));

    const curseur = document.getElementById('periode');
    const lblPeriode = document.getElementById('periode-valeur');
    if (curseur && moisListe.length) {
      curseur.max = String(moisListe.length - 1);
      curseur.value = curseur.max;
      const maj = () => {
        const m = moisListe[+curseur.value];
        etat.mois = +curseur.value === moisListe.length - 1 ? null : m;
        const [an, mm] = m.split('-');
        lblPeriode.textContent = `jusqu’à ${MOIS[+mm - 1]} ${an}`;
        appliquer();
      };
      curseur.addEventListener('input', maj);
      document.getElementById('periode-debut').textContent = (([an, mm]) => `${MOIS[+mm - 1]} ${an}`)(moisListe[0].split('-'));
      maj();
    }

    const champ = document.getElementById('trouver');
    if (champ) {
      champ.addEventListener('input', () => {
        const t = champ.value.trim().toLowerCase();
        if (t.length < 2) return;
        const a = auteurs.find((n) => n.ref.nom.toLowerCase().includes(t)) || images.find((n) => n.ref.titre.toLowerCase().includes(t))?.auteur;
        if (a) selectionner(a);
      });
    }

    const initial = new URLSearchParams(window.location.search).get('auteur') || el.dataset.selection;
    selectionner(parId.get('a' + initial) || null);
  }

  document.querySelectorAll('[data-reseau]').forEach(construire);
})();
