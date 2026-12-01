/* RobinIA : réseau auteurs → images → sites, en plein écran (D3-force).
   Conteneur : <div class="reseau" data-reseau data-src="id-json" [data-selection="a1"]>
   - molette : zoom ; glisser le fond : se déplacer ; glisser un point : le déplacer
   - survol : infobulle ; Maj + survol : le point et ses liens ressortent
   - clic : sélectionne le point, le recentre et met à jour le panneau latéral (#panneau-detail)
   - adresse : ?auteur=1, ?image=12 ou ?site=5 pour ouvrir le réseau sur un élément */
(function () {
  'use strict';

  /* ---------- Référentiels et petites fonctions ---------- */
  const TYPES = ['presse', 'reseaux', 'blogs', 'ecommerce', 'ia'];
  const LABELS = { presse: 'Presse', reseaux: 'Réseaux sociaux', blogs: 'Blogs et sites', ecommerce: 'E-commerce', ia: 'Datasets IA' };
  const COULEUR = { presse: 'var(--c1)', reseaux: 'var(--c2)', blogs: 'var(--c3)', ecommerce: 'var(--c4)', ia: 'var(--c5)' };
  // Ordre des grappes autour du cercle : les types souvent associés sont voisins
  // (presse–réseaux, réseaux–datasets IA, e-commerce–blogs, blogs–presse).
  const ANGLES = { presse: -2.5, reseaux: -0.62, ia: 0.55, ecommerce: 1.95, blogs: 3.05 };
  const MOIS = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
  const PARAM = { a: 'auteur', i: 'image', s: 'site' };
  const reduit = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const graine = (s) => () => { s = (s * 16807) % 2147483647; return (s - 1) / 2147483646; };
  const initiales = (nom) => { const m = nom.split(/\s+/); return (m[0][0] + m[m.length - 1][0]).toUpperCase(); };
  const nb = (v) => new Intl.NumberFormat('fr-FR').format(v);
  const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  /* ---------- Info-bulle ---------- */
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

  /** Barre empilée par type de site, avec sa légende chiffrée. */
  function pile(parType) {
    const tries = TYPES.slice().sort((a, b) => parType[b] - parType[a]).filter((t) => parType[t]);
    if (!tries.length) return '<p class="small muted">Aucun usage repéré.</p>';
    return `<div class="stack" role="img" aria-label="${TYPES.map((t) => `${LABELS[t]} ${parType[t]}`).join(', ')}">` +
      TYPES.filter((t) => parType[t]).map((t) => `<span style="flex:${parType[t]} 1 0;background:${COULEUR[t]}"></span>`).join('') + '</div>' +
      '<ul class="panneau-legende">' + tries.map((t) => `<li><span class="dot" style="background:${COULEUR[t]}"></span>${LABELS[t]}<span class="num strong">${parType[t]}</span></li>`).join('') + '</ul>';
  }

  function construire(el) {
    const d = JSON.parse(document.getElementById(el.dataset.src).textContent);
    // Le graphe occupe toute la place disponible : sa taille de départ sert de repère à la mise en page.
    const W = Math.max(320, el.clientWidth || 1000), H = Math.max(320, el.clientHeight || 700);
    // Bande du haut occupée par les commandes flottantes (filtres, recherche) : le réseau se place en dessous
    const calque = el.parentElement && el.parentElement.querySelector('.calque-haut');
    const haut = calque ? Math.min(H * 0.3, calque.offsetTop + calque.offsetHeight + 8) : 0;
    const Hu = H - haut; // hauteur utile
    const cx = W / 2, cy = haut + Hu / 2;
    let vw = W, vh = H; // taille actuelle de la zone visible (change si la fenêtre est redimensionnée)
    const panneau = document.getElementById('panneau-detail');
    const alea = graine(42);

    /* ---------- Données → nœuds et liens ---------- */
    const centres = {};
    TYPES.forEach((t) => { centres[t] = { x: cx + Math.cos(ANGLES[t]) * W * 0.34, y: cy + Math.sin(ANGLES[t]) * Hu * 0.31 }; });
    const parId = new Map();
    const auteurs = d.auteurs.map((a, k) => {
      const ang = -Math.PI / 2 + (k * 2 * Math.PI) / d.auteurs.length + 0.3;
      const n = { id: 'a' + a.id, genre: 'a', ref: a, usages: 0, images: [], voisins: new Set(),
        hx: cx + Math.cos(ang) * W * 0.17, hy: cy + Math.sin(ang) * Hu * 0.2 };
      parId.set(n.id, n); return n;
    });
    const images = d.images.map((im) => {
      const a = parId.get('a' + im.auteur_id);
      const n = { id: 'i' + im.id, genre: 'i', ref: im, auteur: a, deg: 0, sites: [], voisins: new Set([a]) };
      a.images.push(n); a.voisins.add(n); parId.set(n.id, n); return n;
    });
    const sites = d.sites.map((s) => {
      const c = centres[s.type];
      const n = { id: 's' + s.id, genre: 's', ref: s, type: s.type, deg: 0, images: [], voisins: new Set(), x: c.x + (alea() - 0.5) * 140, y: c.y + (alea() - 0.5) * 110 };
      parId.set(n.id, n); return n;
    });
    const liens = d.liens.map((l) => {
      const im = parId.get('i' + l.i), si = parId.get('s' + l.s);
      im.deg++; si.deg++; im.auteur.usages++;
      im.sites.push(si); si.images.push(im); im.voisins.add(si); si.voisins.add(im);
      return { source: im, target: si, type: si.type, mois: l.m };
    });
    const possede = images.map((im) => ({ source: im.auteur, target: im }));
    // Chaque auteur est placé du côté de la grappe qui reprend le plus ses images :
    // un auteur surtout repris par des datasets IA se retrouve du côté de la grappe « Datasets IA ».
    auteurs.forEach((a) => {
      const compte = Object.fromEntries(TYPES.map((t) => [t, 0]));
      a.images.forEach((i) => i.sites.forEach((s) => { compte[s.type]++; }));
      const [t1, t2] = TYPES.slice().sort((x, y) => compte[y] - compte[x]);
      if (compte[t1]) {
        // vers le type principal, légèrement décalé vers le second (au plus 30 %)
        const w = Math.min(0.3, (compte[t2] / (compte[t1] + compte[t2])) * 0.6);
        const px = centres[t1].x + (centres[t2].x - centres[t1].x) * w, py = centres[t1].y + (centres[t2].y - centres[t1].y) * w;
        a.hx = cx + (px - cx) * 0.7; a.hy = cy + (py - cy) * 0.7;
      }
      a.x = a.hx + (alea() - 0.5) * 20; a.y = a.hy + (alea() - 0.5) * 20;
      a.images.forEach((i) => { i.x = a.x + (alea() - 0.5) * 30; i.y = a.y + (alea() - 0.5) * 30; });
    });
    auteurs.forEach((a) => { a.r = 9 + Math.sqrt(a.usages) * 0.9; });
    images.forEach((i) => { i.r = 3.2 + Math.sqrt(i.deg) * 1.3; });
    sites.forEach((s) => { s.r = 2.6 + Math.min(Math.sqrt(s.deg) * 1.6, 10); });
    const noeuds = [...sites, ...images, ...auteurs];

    /* ---------- Forces ---------- */
    // Les auteurs gardent leurs distances, pour que leurs noms ne se chevauchent pas.
    const ecartAuteurs = d3.forceCollide(62).strength(0.9);
    const initEcart = ecartAuteurs.initialize;
    ecartAuteurs.initialize = (ns, ...r) => initEcart.call(ecartAuteurs, ns.filter((n) => n.genre === 'a'), ...r);
    const cibleX = (n) => (n.genre === 's' ? centres[n.type].x : n.genre === 'a' ? n.hx : n.auteur.x);
    const cibleY = (n) => (n.genre === 's' ? centres[n.type].y : n.genre === 'a' ? n.hy : n.auteur.y);
    const sim = d3.forceSimulation(noeuds)
      .force('possede', d3.forceLink(possede).distance(36).strength(0.9))
      .force('reprise', d3.forceLink(liens).distance(150).strength(0.002))
      .force('x', d3.forceX(cibleX).strength((n) => (n.genre === 's' ? 0.09 : n.genre === 'a' ? 0.35 : 0.05)))
      .force('y', d3.forceY(cibleY).strength((n) => (n.genre === 's' ? 0.09 : n.genre === 'a' ? 0.35 : 0.05)))
      .force('collision', d3.forceCollide((n) => n.r + (n.genre === 's' ? 4 : 2.5)))
      .force('auteurs', ecartAuteurs)
      .force('charge', d3.forceManyBody().strength((n) => (n.genre === 's' ? -22 : -12)))
      .alphaDecay(0.025)
      .stop();

    /* ---------- Structure SVG ---------- */
    const svg = d3.select(el).append('svg').attr('viewBox', `0 0 ${W} ${H}`).attr('role', 'img')
      .attr('aria-label', `Réseau : ${auteurs.length} auteurs reliés à leurs ${images.length} images, elles-mêmes reliées aux ${sites.length} sites qui les reprennent, regroupés par type de site.`);
    const fond = svg.append('rect').attr('class', 'fond').attr('width', W).attr('height', H);
    const scene = svg.append('g');
    const gLiens = scene.append('g').selectAll('path').data(liens).join('path').attr('class', 'lien').style('stroke', (l) => COULEUR[l.type]);
    const gPossede = scene.append('g').selectAll('line').data(possede).join('line').attr('class', 'lien-auteur');
    const gFleches = scene.append('g');
    const gNoeuds = scene.append('g').attr('class', 'glow').selectAll('circle').data(noeuds).join('circle')
      .attr('class', (n) => 'noeud ' + (n.genre === 'a' ? 'noeud-auteur' : n.genre === 'i' ? 'noeud-image' : 'noeud-site'))
      .attr('r', (n) => n.r)
      .style('fill', (n) => (n.genre === 's' ? COULEUR[n.type] : null))
      .attr('tabindex', (n) => (n.genre === 'a' ? 0 : null))
      .attr('role', (n) => (n.genre === 'a' ? 'button' : null))
      .attr('aria-label', (n) => (n.genre === 'a' ? `${n.ref.nom}, ${n.usages} usages` : null));
    const anneau = scene.append('circle').attr('class', 'selection').attr('opacity', 0);
    const gEtImages = scene.append('g').selectAll('text').data(images).join('text').attr('class', 'etq etq-image').text((n) => n.ref.titre);
    const gEtAuteurs = scene.append('g').selectAll('text').data(auteurs).join('text').attr('class', 'etq etq-auteur').text((n) => n.ref.nom);
    const groupesTypes = TYPES.filter((t) => sites.some((s) => s.type === t)).map((t) => ({ t }));
    const gEtGroupes = scene.append('g').selectAll('g').data(groupesTypes).join('g').attr('class', 'etq-groupe');
    gEtGroupes.append('rect').style('fill', (g) => COULEUR[g.t]);
    gEtGroupes.append('text').text((g) => LABELS[g.t]);

    /* ---------- Zoom et déplacement ---------- */
    let k = 1;
    const etat = { types: new Set(TYPES), mois: null, selection: null, voir: { a: true, i: true, s: true, noms: true } };
    const tailles = () => {
      // Les textes gardent la même taille à l'écran quel que soit le zoom.
      gEtAuteurs.style('font-size', 13 / k + 'px').style('stroke-width', 4 / k + 'px');
      gEtImages.style('font-size', 11 / k + 'px').style('stroke-width', 3 / k + 'px')
        .attr('display', (n) => (k >= 2.2 || etat.selection === n ? null : 'none'));
      gEtGroupes.select('text').style('font-size', 17 / Math.sqrt(k) + 'px');
      placerGroupes();
      placerEtiquettes();
      placerAnneau();
    };
    let mouvement = null;
    const enMouvement = () => { el.classList.add('en-mouvement'); clearTimeout(mouvement); mouvement = setTimeout(() => el.classList.remove('en-mouvement'), 180); };
    const zoom = d3.zoom().scaleExtent([0.7, 8]).translateExtent([[-W * 0.4, -H * 0.4], [W * 1.4, H * 1.4]])
      .filter((e) => e.type === 'wheel' || !e.button)
      .on('start', () => { el.classList.add('deplacement'); cacher(); })
      .on('zoom', (e) => { scene.attr('transform', e.transform); enMouvement(); if (e.transform.k !== k) { k = e.transform.k; tailles(); } })
      .on('end', () => el.classList.remove('deplacement'));
    svg.call(zoom).on('dblclick.zoom', null);
    // Cadre un ensemble de points (« Voir tous ses liens »)
    const zoomSur = (liste) => {
      if (!liste.length) return;
      const x0 = d3.min(liste, (n) => n.x - n.r), x1 = d3.max(liste, (n) => n.x + n.r);
      const y0 = d3.min(liste, (n) => n.y - n.r), y1 = d3.max(liste, (n) => n.y + n.r);
      const s = Math.max(1, Math.min(3.5, 0.8 / Math.max((x1 - x0) / vw, (y1 - y0) / vh)));
      const t = d3.zoomIdentity.translate(vw / 2, vh / 2).scale(s).translate(-(x0 + x1) / 2, -(y0 + y1) / 2);
      svg.transition().duration(reduit ? 0 : 750).call(zoom.transform, t);
    };
    // Amène un point au centre du graphe, avec un léger zoom (sans dézoomer si l'on est déjà plus près)
    const centrerSur = (n) => {
      if (!n) return;
      const s = Math.min(8, Math.max(k, 2));
      const t = d3.zoomIdentity.translate(vw / 2, vh / 2).scale(s).translate(-n.x, -n.y);
      svg.transition().duration(reduit ? 0 : 650).ease(d3.easeCubicInOut).call(zoom.transform, t);
    };
    const vueEntiere = () => d3.zoomIdentity.translate((vw - W) / 2, (vh - H) / 2);

    const controles = document.createElement('div');
    controles.className = 'reseau-controles';
    controles.innerHTML = '<button type="button" class="icon-btn" data-z="plus" aria-label="Zoomer">+</button>' +
      '<button type="button" class="icon-btn" data-z="moins" aria-label="Dézoomer">−</button>' +
      '<button type="button" class="icon-btn" data-z="reset" aria-label="Voir tout le réseau">⤢</button>';
    el.appendChild(controles);
    controles.addEventListener('click', (e) => {
      const b = e.target.closest('button'); if (!b) return;
      const tr = svg.transition().duration(reduit ? 0 : 350);
      if (b.dataset.z === 'plus') zoom.scaleBy(tr, 1.5);
      else if (b.dataset.z === 'moins') zoom.scaleBy(tr, 1 / 1.5);
      else zoom.transform(tr, vueEntiere());
    });

    // Fenêtre redimensionnée : la zone visible change de taille, le réseau reste centré
    new ResizeObserver(() => {
      const w = el.clientWidth, h = el.clientHeight;
      if (!w || !h || (w === vw && h === vh)) return;
      const t = d3.zoomTransform(svg.node());
      const centreX = (vw / 2 - t.x) / t.k, centreY = (vh / 2 - t.y) / t.k; // point du réseau au centre de l'écran
      vw = w; vh = h;
      svg.attr('viewBox', `0 0 ${vw} ${vh}`);
      fond.attr('width', vw).attr('height', vh);
      zoom.extent([[0, 0], [vw, vh]]);
      svg.call(zoom.transform, d3.zoomIdentity.translate(vw / 2 - centreX * t.k, vh / 2 - centreY * t.k).scale(t.k));
    }).observe(el);

    /* ---------- Dessin ---------- */
    const courbe = (l) => {
      const a = l.source, b = l.target, mx = (a.x + b.x) / 2 + (b.y - a.y) * 0.12, my = (a.y + b.y) / 2 - (b.x - a.x) * 0.12;
      return `M${a.x},${a.y}Q${mx},${my} ${b.x},${b.y}`;
    };
    function placerEtiquettes() {
      gEtAuteurs.attr('x', (n) => n.x).attr('y', (n) => n.y + n.r + 15 / k);
      gEtImages.attr('x', (n) => n.x).attr('y', (n) => n.y - n.r - 5 / k);
    }
    function placerAnneau() {
      const sel = etat.selection;
      anneau.attr('opacity', sel ? 1 : 0);
      if (sel) anneau.attr('cx', sel.x).attr('cy', sel.y).attr('r', sel.r + 7 / Math.sqrt(k));
    }
    function placerGroupes() {
      gEtGroupes.each(function (grp) {
        const membres = sites.filter((s) => s.type === grp.t);
        const c = { x: d3.mean(membres, (s) => s.x), y: d3.mean(membres, (s) => s.y) };
        const rayon = d3.max(membres, (s) => Math.hypot(s.x - c.x, s.y - c.y) + s.r);
        let dx = c.x - cx, dy = c.y - cy; const lg = Math.hypot(dx, dy) || 1; dx /= lg; dy /= lg;
        const g = d3.select(this), txt = g.select('text');
        const fs = 17 / Math.sqrt(k), carre = fs * 0.75, larg = (txt.node().getComputedTextLength() || 120) + carre + 8;
        const minX = larg / 2 + 8, maxX = W - larg / 2 - 64;
        let lx = c.x + dx * (rayon + 40), ly = c.y + dy * (rayon + 26);
        if (lx < minX || lx > maxX) {
          // Pas la place sur le côté : le nom passe au-dessus ou en dessous de la grappe
          lx = Math.max(minX, Math.min(maxX, c.x));
          ly = dy < 0.25 ? c.y - rayon - 16 : c.y + rayon + fs + 10;
        }
        grp.pos = { c, rayon, lx, ly: Math.max(haut + fs + 6, Math.min(H - 10, ly)), larg, fs, carre, g, txt };
      });
      // Deux noms qui se chevauchent (fenêtre étroite) : le second est décalé vers le haut ou le bas
      for (let i = 0; i < groupesTypes.length; i++) {
        for (let j = i + 1; j < groupesTypes.length; j++) {
          const a = groupesTypes[i].pos, b = groupesTypes[j].pos;
          const chevaucheX = Math.abs(a.lx - b.lx) < (a.larg + b.larg) / 2 + 6;
          const chevaucheY = Math.abs(a.ly - b.ly) < a.fs + 8;
          if (chevaucheX && chevaucheY) b.ly = Math.max(haut + b.fs + 6, Math.min(H - 10, a.ly + (b.ly >= a.ly ? 1 : -1) * (a.fs + 10)));
        }
      }
      groupesTypes.forEach((grp) => {
        const { c, rayon, lx, ly, larg, fs, carre, g, txt } = grp.pos;
        g.select('rect').attr('x', lx - larg / 2).attr('y', ly - carre + 1).attr('width', carre).attr('height', carre);
        txt.attr('x', lx - larg / 2 + carre + 8).attr('y', ly + 1);
        let ux = lx - c.x, uy = ly - fs / 3 - c.y; const lu = Math.hypot(ux, uy) || 1; ux /= lu; uy /= lu;
        grp.fleche = { x: c.x + ux * (rayon + 6), y: c.y + uy * (rayon + 6), lx, ly: ly - fs / 3 };
      });
      gFleches.selectAll('path').data(groupesTypes).join('path').attr('class', 'fleche').attr('d', (grp) => {
        const f = grp.fleche; const sx = f.x + (f.lx - f.x) * 0.55, sy = f.y + (f.ly - f.y) * 0.55;
        const a = Math.atan2(f.y - sy, f.x - sx);
        return `M${sx},${sy}L${f.x},${f.y}M${f.x},${f.y}L${f.x - 9 * Math.cos(a - 0.45)},${f.y - 9 * Math.sin(a - 0.45)}M${f.x},${f.y}L${f.x - 9 * Math.cos(a + 0.45)},${f.y - 9 * Math.sin(a + 0.45)}`;
      });
    }
    function dessiner() {
      noeuds.forEach((n) => { n.x = Math.max(n.r + 4, Math.min(W - n.r - 4, n.x)); n.y = Math.max(haut + n.r + 4, Math.min(H - n.r - 4, n.y)); });
      gLiens.attr('d', courbe);
      gPossede.attr('x1', (l) => l.source.x).attr('y1', (l) => l.source.y).attr('x2', (l) => l.target.x).attr('y2', (l) => l.target.y);
      gNoeuds.attr('cx', (n) => n.x).attr('cy', (n) => n.y);
      placerEtiquettes();
      placerGroupes();
      placerAnneau();
    }

    /* ---------- Survol : infobulle ; Maj + survol : le point et ses liens ressortent ---------- */
    function voisinage(n) {
      const set = new Set([n, ...n.voisins]);
      if (n.genre === 'a') n.images.forEach((i) => i.sites.forEach((s) => set.add(s)));
      return set;
    }
    const lienDans = (v) => (l) => v.has(l.source) && v.has(l.target);
    let survole = null, apercu = null;
    function montrerVoisins(n) {
      if (apercu === n) return;
      apercu = n;
      const v = voisinage(n);
      el.classList.add('survol');
      gNoeuds.classed('actif', (m) => v.has(m));
      gLiens.classed('actif', lienDans(v));
      gPossede.classed('actif', lienDans(v));
      gEtAuteurs.classed('actif', (m) => v.has(m));
    }
    function effacerVoisins() {
      if (!apercu) return;
      apercu = null;
      el.classList.remove('survol');
      gNoeuds.classed('actif', false); gLiens.classed('actif', false); gPossede.classed('actif', false); gEtAuteurs.classed('actif', false);
    }
    const infobulle = (evt, n) => {
      const astuce = '<div class="tt-sub tt-astuce">Maj : voir ses liens · clic : sélectionner</div>';
      if (n.genre === 'a') montrer(evt, `<div class="tt-titre">${esc(n.ref.nom)}</div><div class="tt-sub">${esc(n.ref.metier)} · ${esc(n.ref.ville)}</div><div class="tt-sub">${n.images.length} images · ${nb(n.usages)} usages</div>${astuce}`);
      else if (n.genre === 'i') montrer(evt, `<div class="tt-titre">${esc(n.ref.titre)}</div><div class="tt-sub">${esc(n.auteur.ref.nom)} · ${nb(n.deg)} usages</div>${astuce}`);
      else montrer(evt, `<div class="tt-titre">${esc(n.ref.nom)}</div><div class="tt-sub">${LABELS[n.type]} · ${esc(n.ref.pays_nom || n.ref.pays)}</div><div class="tt-sub">reprend ${n.deg} image${n.deg > 1 ? 's' : ''}</div>${astuce}`);
    };
    gNoeuds.on('pointerenter', (evt, n) => { survole = n; if (evt.shiftKey) montrerVoisins(n); })
      .on('pointermove', (evt, n) => { survole = n; infobulle(evt, n); if (evt.shiftKey) montrerVoisins(n); else effacerVoisins(); })
      .on('pointerleave', () => { survole = null; cacher(); effacerVoisins(); });

    // Dernière position du pointeur sur le graphe. Pendant l'animation ou après un zoom, un point peut
    // venir se placer sous une souris immobile sans que le navigateur ne signale d'entrée : on retrouve
    // alors le point réellement sous le pointeur au moment où Maj est enfoncée.
    let pointeur = null;
    el.addEventListener('pointermove', (e) => { pointeur = { x: e.clientX, y: e.clientY }; }, { passive: true });
    el.addEventListener('pointerleave', () => { pointeur = null; survole = null; });
    function noeudSousPointeur() {
      if (!pointeur) return null;
      const cible = document.elementFromPoint(pointeur.x, pointeur.y);
      return cible && cible.classList && cible.classList.contains('noeud') ? d3.select(cible).datum() : null;
    }
    const estMaj = (e) => e.key === 'Shift' || e.code === 'ShiftLeft' || e.code === 'ShiftRight' || e.keyCode === 16;
    const dansUnChamp = (e) => e.target instanceof Element && !!e.target.closest('input, textarea, select, [contenteditable]');
    window.addEventListener('keydown', (e) => {
      if (!estMaj(e) || e.repeat || dansUnChamp(e)) return;
      const n = noeudSousPointeur() || (pointeur ? survole : null);
      if (n) { survole = n; montrerVoisins(n); }
    });
    window.addEventListener('keyup', (e) => { if (estMaj(e) || !e.shiftKey) effacerVoisins(); });
    window.addEventListener('blur', effacerVoisins);

    /* ---------- Déplacer un point à la souris ---------- */
    gNoeuds.call(d3.drag().clickDistance(4)
      .on('start', (e, n) => { if (!e.active) sim.alphaTarget(0.2).restart(); n.fx = n.x; n.fy = n.y; cacher(); })
      .on('drag', (e, n) => { n.fx = e.x; n.fy = e.y; })
      .on('end', (e, n) => { if (!e.active) sim.alphaTarget(0); n.fx = null; n.fy = null; }));

    /* ---------- Panneau latéral : la fiche de l'élément sélectionné ---------- */
    const vignette = (i, sous) => `<li><button type="button" class="panneau-item" data-sel="${i.id}"><span class="ph ${esc(i.ref.visuel)}" style="width:56px;height:38px;flex:none;border-radius:8px"></span><span class="panneau-item-texte"><span class="small strong">${esc(i.ref.titre)}</span><span class="xs faint">${sous}</span></span></button></li>`;
    function rendrePanneau(n) {
      if (!panneau) return;
      if (!n) {
        panneau.innerHTML = '<p class="eyebrow">Détail</p><p class="small muted">Cliquez sur un auteur, une image ou un site du réseau pour afficher son détail ici.</p>';
        return;
      }
      const parType = Object.fromEntries(TYPES.map((t) => [t, 0]));
      let html = '';
      if (n.genre === 'a') {
        const sitesA = new Set();
        n.images.forEach((i) => i.sites.forEach((s) => { parType[s.type]++; sitesA.add(s); }));
        html = `<p class="eyebrow">Auteur sélectionné</p>
          <div class="panneau-entete"><span class="avatar" aria-hidden="true">${initiales(n.ref.nom)}</span><div><h2 class="t-4 strong">${esc(n.ref.nom)}</h2><p class="xs muted">${esc(n.ref.metier)} · ${esc(n.ref.ville)}</p></div></div>
          <dl class="panneau-chiffres"><div><dt>Images</dt><dd>${n.images.length}</dd></div><div><dt>Usages</dt><dd>${nb(n.usages)}</dd></div><div><dt>Sites</dt><dd>${sitesA.size}</dd></div></dl>
          <p class="xs faint">Usages par type de site</p>${pile(parType)}
          <p class="xs faint">Ses images, de la plus reprise à la moins reprise</p>
          <ul class="panneau-liste">${n.images.slice().sort((x, y) => y.deg - x.deg).map((i) => vignette(i, `${i.deg} usage${i.deg > 1 ? 's' : ''}`)).join('')}</ul>
          <button type="button" class="btn btn-ghost btn-sm" data-action="liens">Voir tous ses liens</button>`;
      } else if (n.genre === 'i') {
        const pays = {};
        n.sites.forEach((s) => { parType[s.type]++; const p = s.ref.pays_nom || s.ref.pays; pays[p] = (pays[p] || 0) + 1; });
        const paysTxt = Object.entries(pays).sort((a, b) => b[1] - a[1]).slice(0, 5).map(([p, c]) => `${esc(p)} ${c}`).join(' · ');
        html = `<p class="eyebrow">Image sélectionnée</p>
          <div class="ph ${esc(n.ref.visuel)}" style="aspect-ratio:3/2" role="img" aria-label="${esc(n.ref.titre)}"><span class="ph-label">Photo d'exemple</span></div>
          <h2 class="t-4 strong">${esc(n.ref.titre)}</h2>
          <p class="small muted">par <button type="button" class="lien-bouton" data-sel="${n.auteur.id}">${esc(n.auteur.ref.nom)}</button> · ${nb(n.deg)} usages</p>
          <p class="xs faint">Usages par type de site</p>${pile(parType)}
          ${paysTxt ? `<p class="xs faint">Pays des sites : ${paysTxt}</p>` : ''}
          <button type="button" class="btn btn-ghost btn-sm" data-action="liens">Voir tous ses liens</button>`;
      } else {
        html = `<p class="eyebrow">Site sélectionné</p>
          <p class="tag"><span class="dot" style="background:${COULEUR[n.type]}"></span>${LABELS[n.type]} · ${esc(n.ref.pays_nom || n.ref.pays)}</p>
          <h2 class="t-4 strong">${esc(n.ref.nom)}</h2>
          <p class="small muted">Reprend ${n.deg} image${n.deg > 1 ? 's' : ''}</p>
          <ul class="panneau-liste">${n.images.map((i) => vignette(i, esc(i.auteur.ref.nom))).join('')}</ul>
          <button type="button" class="btn btn-ghost btn-sm" data-action="liens">Voir tous ses liens</button>`;
      }
      panneau.innerHTML = html;
    }
    if (panneau) {
      panneau.addEventListener('click', (e) => {
        const cible = e.target.closest('[data-sel], [data-action]');
        if (!cible) return;
        if (cible.dataset.sel) { const n = parId.get(cible.dataset.sel); if (n) { selectionner(n); centrerSur(n); } }
        else if (cible.dataset.action === 'liens' && etat.selection) zoomSur([...voisinage(etat.selection)]);
      });
    }

    /* ---------- Sélection et filtres ---------- */
    function appliquer() {
      const actif = (l) => etat.types.has(l.type) && (!etat.mois || l.mois <= etat.mois);
      const sel = etat.selection;
      const lie = sel ? voisinage(sel) : null;
      const visibleSite = new Set(liens.filter(actif).map((l) => l.target));
      gLiens.attr('display', (l) => (actif(l) && etat.voir.s && etat.voir.i ? null : 'none')).classed('estompe', (l) => sel && !lienDans(lie)(l));
      gPossede.attr('display', etat.voir.a && etat.voir.i ? null : 'none').classed('estompe', (l) => sel && !lienDans(lie)(l));
      gNoeuds.attr('display', (n) => {
        if (n.genre === 'a') return etat.voir.a ? null : 'none';
        if (n.genre === 'i') return etat.voir.i ? null : 'none';
        return etat.voir.s && visibleSite.has(n) ? null : 'none';
      }).classed('estompe', (n) => sel && !lie.has(n));
      gEtAuteurs.attr('display', etat.voir.noms && etat.voir.a ? null : 'none').classed('estompe', (n) => sel && !lie.has(n));
      gEtImages.attr('display', (n) => (k >= 2.2 || sel === n ? null : 'none'));
      placerAnneau();
    }
    function selectionner(n) {
      etat.selection = n;
      appliquer();
      rendrePanneau(n);
    }

    gNoeuds.on('click', (evt, n) => {
      cacher();
      if (etat.selection === n) { selectionner(null); return; }
      selectionner(n);
      centrerSur(n);
    }).on('keydown', (evt, n) => {
      if (evt.key === 'Enter' || evt.key === ' ') { evt.preventDefault(); selectionner(n); centrerSur(n); }
    });
    // Clic sur le fond : on désélectionne
    fond.on('click', () => { if (etat.selection) selectionner(null); });

    document.querySelectorAll('[data-filtre-type]').forEach((b) => b.addEventListener('click', () => {
      const t = b.dataset.filtreType;
      const on = b.getAttribute('aria-pressed') !== 'true';
      b.setAttribute('aria-pressed', on ? 'true' : 'false');
      on ? etat.types.add(t) : etat.types.delete(t);
      appliquer();
    }));
    document.querySelectorAll('[data-voir]').forEach((c) => c.addEventListener('change', () => { etat.voir[c.dataset.voir] = c.checked; appliquer(); }));
    const moisListe = Array.from(new Set(liens.map((l) => l.mois))).sort();
    const curseur = document.getElementById('periode');
    const etqPeriode = document.getElementById('periode-valeur');
    if (curseur && moisListe.length) {
      curseur.max = String(moisListe.length - 1);
      curseur.value = curseur.max;
      const fmt = (m) => { const [an, mm] = m.split('-'); return `${MOIS[+mm - 1]} ${an}`; };
      const maj = () => {
        const m = moisListe[+curseur.value];
        etat.mois = +curseur.value === moisListe.length - 1 ? null : m;
        etqPeriode.textContent = `jusqu’à ${fmt(m)}`;
        appliquer();
      };
      curseur.addEventListener('input', maj);
      document.getElementById('periode-debut').textContent = fmt(moisListe[0]);
      maj();
    }
    const champ = document.getElementById('trouver');
    if (champ) {
      let attente = null;
      champ.addEventListener('input', () => {
        clearTimeout(attente);
        attente = setTimeout(() => {
          const t = champ.value.trim().toLowerCase();
          if (t.length < 2) return;
          const n = auteurs.find((a) => a.ref.nom.toLowerCase().includes(t)) || images.find((i) => i.ref.titre.toLowerCase().includes(t))
            || sites.find((s) => s.ref.nom.toLowerCase().includes(t));
          if (!n) return;
          selectionner(n);
          centrerSur(n);
        }, 250);
      });
    }

    /* ---------- Lancement ---------- */
    tailles();
    const q = new URLSearchParams(window.location.search);
    let initial = null;
    for (const [g, p] of Object.entries(PARAM)) if (q.get(p)) initial = parId.get(g + q.get(p));
    const depuisAdresse = !!initial;
    if (!initial && el.dataset.selection) initial = parId.get(el.dataset.selection);
    selectionner(initial || null);
    // Ouverture sur un élément (?auteur=, ?image=, ?site=) : on le recentre une fois la mise en place presque finie
    let dejaCentre = false;
    const fin = () => {
      if (dejaCentre) return;
      dejaCentre = true;
      if (depuisAdresse) centrerSur(initial);
    };
    if (reduit) {
      for (let i = 0; i < 320; i++) sim.tick();
      dessiner();
      fin();
    } else {
      sim.on('tick', () => { enMouvement(); dessiner(); if (sim.alpha() < 0.12) fin(); }).on('end', fin).restart();
    }
  }

  document.querySelectorAll('[data-reseau]').forEach(construire);
})();
