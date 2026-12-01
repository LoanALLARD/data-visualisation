// RobinIA : réseau auteurs → images → sites, dessiné avec D3.
(() => {
  const TYPES = ['presse', 'reseaux', 'blogs', 'ecommerce', 'ia'];
  const NOMS = { presse: 'Presse', reseaux: 'Réseaux sociaux', blogs: 'Blogs et sites', ecommerce: 'E-commerce', ia: 'Datasets IA' };
  // Position des grappes autour du centre : les types souvent associés sont voisins.
  const ANGLES = { presse: -2.5, reseaux: -0.62, ia: 0.55, ecommerce: 1.95, blogs: 3.05 };
  const MOIS = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
  const duree = matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 600;

  const $ = (s) => document.querySelector(s);
  const esc = (s) => String(s).replace(/[&<>"]/g, (c) => `&#${c.charCodeAt(0)};`);
  const pluriel = (n, mot) => `${n} ${mot}${n > 1 ? 's' : ''}`;
  const mois = (m) => `${MOIS[+m.slice(5) - 1]} ${m.slice(0, 4)}`;
  let graine = 42;
  const alea = () => (graine = (graine * 16807) % 2147483647) / 2147483647 - 0.5; // entre -0,5 et 0,5, toujours la même suite

  const zone = $('#reseau'), panneau = $('#fiche'), bulle = $('#bulle');
  const data = JSON.parse($('#donnees').textContent);
  const W = zone.clientWidth, H = zone.clientHeight;
  const haut = $('.commandes').offsetHeight + 16; // bande du haut occupée par les filtres et la recherche
  const cx = W / 2, cy = (H + haut) / 2;
  const centre = (t) => ({ x: cx + Math.cos(ANGLES[t]) * W * 0.34, y: cy + Math.sin(ANGLES[t]) * (H - haut) * 0.31 });

  // ---------- Données → nœuds et liens ----------
  const parId = new Map();
  const ajouter = (n) => { parId.set(n.id, n); return n; };
  const auteurs = data.auteurs.map((a) => ajouter({ id: 'a' + a.id, genre: 'auteur', ref: a, nom: a.nom, images: [], usages: 0 }));
  const images = data.images.map((i) => {
    const n = ajouter({ id: 'i' + i.id, genre: 'image', ref: i, nom: i.titre, auteur: parId.get('a' + i.auteur_id), sites: [] });
    n.auteur.images.push(n);
    return n;
  });
  const sites = data.sites.map((s) => {
    const c = centre(s.type);
    return ajouter({ id: 's' + s.id, genre: 'site', ref: s, nom: s.nom, type: s.type, images: [], x: c.x + alea() * 140, y: c.y + alea() * 110 });
  });
  const liens = data.liens.map((l) => {
    const i = parId.get('i' + l.i), s = parId.get('s' + l.s);
    i.sites.push(s); s.images.push(i); i.auteur.usages++;
    return { source: i, target: s, type: s.type, mois: l.m };
  });
  const possede = images.map((i) => ({ source: i.auteur, target: i }));

  // Chaque auteur se place du côté du type de site qui reprend le plus ses images.
  auteurs.forEach((a) => {
    const compte = Object.fromEntries(TYPES.map((t) => [t, 0]));
    a.images.forEach((i) => i.sites.forEach((s) => compte[s.type]++));
    const [t1, t2] = TYPES.slice().sort((x, y) => compte[y] - compte[x]);
    const w = compte[t1] ? Math.min(0.3, (compte[t2] / (compte[t1] + compte[t2])) * 0.6) : 0;
    const c1 = compte[t1] ? centre(t1) : { x: cx, y: cy }, c2 = centre(t2);
    a.cx = cx + (c1.x + (c2.x - c1.x) * w - cx) * 0.7;
    a.cy = cy + (c1.y + (c2.y - c1.y) * w - cy) * 0.7;
    a.x = a.cx; a.y = a.cy;
    a.images.forEach((i) => { i.x = a.x + alea() * 30; i.y = a.y + alea() * 30; });
  });
  // Deux tailles possibles : selon les usages, ou selon le nombre de liens du point dans le réseau
  // (pour un auteur : ses images et les sites qui les reprennent).
  auteurs.forEach((a) => {
    a.rUsages = 8 + Math.sqrt(a.usages) * 0.9;
    a.liens = a.images.length + new Set(a.images.flatMap((i) => i.sites)).size;
  });
  images.forEach((i) => { i.rUsages = 3 + Math.sqrt(i.sites.length) * 1.2; i.liens = i.sites.length + 1; });
  sites.forEach((s) => { s.rUsages = 2.5 + Math.min(Math.sqrt(s.images.length) * 1.5, 9); s.liens = s.images.length; });
  const noeuds = [...sites, ...images, ...auteurs];
  const rayonLiens = d3.scaleSqrt().domain([1, d3.max(noeuds, (n) => n.liens)]).range([3, 16]);
  const parLiens = $('#taille-liens');
  const tailles = () => noeuds.forEach((n) => { n.r = parLiens.checked ? rayonLiens(n.liens) : n.rUsages; });
  tailles();

  // Un point et tout ce qui lui est relié
  const voisins = (n) => new Set([n, ...(n.genre === 'auteur' ? n.images.flatMap((i) => [i, ...i.sites])
    : n.genre === 'image' ? [n.auteur, ...n.sites] : n.images)]);

  // ---------- Mise en place par simulation de forces ----------
  const cibleX = (n) => (n.genre === 'site' ? centre(n.type).x : n.genre === 'auteur' ? n.cx : n.auteur.x);
  const cibleY = (n) => (n.genre === 'site' ? centre(n.type).y : n.genre === 'auteur' ? n.cy : n.auteur.y);
  const force = (s, a, i) => (n) => ({ site: s, auteur: a, image: i }[n.genre]);
  const ecartAuteurs = d3.forceCollide(60); // garde de la place pour les noms des auteurs
  const init = ecartAuteurs.initialize;
  ecartAuteurs.initialize = (ns, ...r) => init.call(ecartAuteurs, ns.filter((n) => n.genre === 'auteur'), ...r);
  const sim = d3.forceSimulation(noeuds)
    .force('possede', d3.forceLink(possede).distance(36))
    .force('reprise', d3.forceLink(liens).distance(150).strength(0.002))
    .force('x', d3.forceX(cibleX).strength(force(0.09, 0.35, 0.05)))
    .force('y', d3.forceY(cibleY).strength(force(0.09, 0.35, 0.05)))
    .force('collision', d3.forceCollide((n) => n.r + 3))
    .force('auteurs', ecartAuteurs)
    .force('charge', d3.forceManyBody().strength(force(-22, -12, -12)))
    .alphaDecay(0.025);

  // ---------- Dessin ----------
  const svg = d3.select(zone).append('svg').attr('viewBox', [0, 0, W, H]);
  const fond = svg.append('rect').attr('width', W).attr('height', H).attr('fill', 'transparent');
  const g = svg.append('g');
  const lignes = g.append('g').selectAll('line').data([...possede, ...liens]).join('line')
    .attr('class', (l) => 'lien ' + (l.type || 'possede'));
  const groupes = g.append('g').selectAll('text').data(TYPES).join('text').attr('class', 'groupe').text((t) => NOMS[t]);
  const points = g.append('g').selectAll('circle').data(noeuds).join('circle')
    .attr('class', (n) => `point ${n.genre} ${n.type || ''}`).attr('r', (n) => n.r)
    .attr('tabindex', (n) => (n.genre === 'auteur' ? 0 : null));
  const anneau = g.append('circle').attr('class', 'anneau');
  const etiquettes = g.append('g').selectAll('text').data([...auteurs, ...images]).join('text')
    .attr('class', (n) => 'etiquette ' + n.genre).text((n) => n.nom);

  function dessiner() {
    noeuds.forEach((n) => {
      n.x = Math.max(n.r, Math.min(W - n.r, n.x));
      n.y = Math.max(haut + n.r, Math.min(H - n.r, n.y));
    });
    lignes.attr('x1', (l) => l.source.x).attr('y1', (l) => l.source.y).attr('x2', (l) => l.target.x).attr('y2', (l) => l.target.y);
    points.attr('cx', (n) => n.x).attr('cy', (n) => n.y);
    etiquettes.attr('x', (n) => n.x).attr('y', (n) => (n.genre === 'auteur' ? n.y + n.r + 14 / k : n.y - n.r - 4 / k));
    groupes.each(function (t) { // le nom de chaque grappe, juste au-dessus d'elle
      const membres = sites.filter((s) => s.type === t);
      d3.select(this).attr('x', d3.mean(membres, (s) => s.x)).attr('y', Math.max(haut + 14, d3.min(membres, (s) => s.y) - 12));
    });
    if (etat.sel) anneau.attr('cx', etat.sel.x).attr('cy', etat.sel.y).attr('r', etat.sel.r + 5 / k);
  }
  sim.on('tick', dessiner);

  // ---------- Zoom ----------
  let k = 1;
  const zoom = d3.zoom().scaleExtent([0.6, 8]).on('zoom', (e) => {
    g.attr('transform', e.transform);
    k = e.transform.k;
    bulle.hidden = true;
    // Les textes gardent la même taille à l'écran.
    etiquettes.style('font-size', 12 / k + 'px');
    groupes.style('font-size', 14 / k + 'px');
    afficherEtiquettes();
    dessiner();
  });
  svg.call(zoom).on('dblclick.zoom', null);
  const aller = (t) => svg.transition().duration(duree).call(zoom.transform, t);
  const centrer = (n) => aller(d3.zoomIdentity.translate(W / 2, cy).scale(Math.max(k, 2)).translate(-n.x, -n.y));
  function cadrer(liste) {
    const [x0, x1] = d3.extent(liste, (n) => n.x), [y0, y1] = d3.extent(liste, (n) => n.y);
    const s = Math.min(4, 0.8 / Math.max((x1 - x0 + 40) / W, (y1 - y0 + 40) / (H - haut)));
    aller(d3.zoomIdentity.translate(W / 2, cy).scale(s).translate(-(x0 + x1) / 2, -(y0 + y1) / 2));
  }
  document.querySelectorAll('[data-zoom]').forEach((b) => b.addEventListener('click', () => {
    const z = +b.dataset.zoom;
    if (z) svg.transition().duration(duree / 2).call(zoom.scaleBy, z);
    else aller(d3.zoomIdentity);
  }));

  // Déplacer un point à la souris
  points.call(d3.drag().clickDistance(4)
    .on('start', (e, n) => { if (!e.active) sim.alphaTarget(0.2).restart(); n.fx = n.x; n.fy = n.y; })
    .on('drag', (e, n) => { n.fx = e.x; n.fy = e.y; })
    .on('end', (e, n) => { if (!e.active) sim.alphaTarget(0); n.fx = n.fy = null; }));

  // ---------- Survol : bulle d'information ; Maj + survol : aperçu des liens ----------
  const texteBulle = (n) => n.genre === 'auteur'
    ? `<b>${esc(n.nom)}</b><br>${esc(n.ref.metier)} · ${esc(n.ref.ville)}<br>${pluriel(n.images.length, 'image')} · ${pluriel(n.usages, 'usage')}`
    : n.genre === 'image'
      ? `<b>${esc(n.nom)}</b><br>${esc(n.auteur.nom)} · ${pluriel(n.sites.length, 'usage')}`
      : `<b>${esc(n.nom)}</b><br>${NOMS[n.type]} · ${esc(n.ref.pays_nom)}<br>reprend ${pluriel(n.images.length, 'image')}`;
  let apercu = null, pointeur = null;
  function montrerApercu(n) {
    if (n === apercu) return;
    apercu = n;
    zone.classList.toggle('apercu', !!n);
    if (!n) return;
    const v = voisins(n);
    points.classed('vu', (m) => v.has(m));
    lignes.classed('vu', (l) => v.has(l.source) && v.has(l.target));
  }
  points.on('pointermove', (e, n) => {
    bulle.innerHTML = texteBulle(n) + '<br><small>Maj : ses liens · clic : sa fiche</small>';
    bulle.hidden = false;
    bulle.style.left = Math.min(e.clientX + 14, innerWidth - bulle.offsetWidth - 8) + 'px';
    bulle.style.top = Math.min(e.clientY + 14, innerHeight - bulle.offsetHeight - 8) + 'px';
    montrerApercu(e.shiftKey ? n : null);
  }).on('pointerleave', () => { bulle.hidden = true; montrerApercu(null); });
  // Un point peut passer sous une souris immobile (animation, zoom) : on cherche ce qui est sous le pointeur.
  zone.addEventListener('pointermove', (e) => { pointeur = [e.clientX, e.clientY]; });
  zone.addEventListener('pointerleave', () => { pointeur = null; });
  addEventListener('keydown', (e) => {
    if (e.key !== 'Shift' || e.repeat || e.target.matches('input') || !pointeur) return;
    const sous = document.elementFromPoint(...pointeur);
    if (sous && sous.matches('.point')) montrerApercu(d3.select(sous).datum());
  });
  addEventListener('keyup', (e) => { if (e.key === 'Shift') montrerApercu(null); });
  addEventListener('blur', () => montrerApercu(null));

  // ---------- Sélection, filtres et fiche ----------
  const etat = { sel: null, types: new Set(TYPES), depuis: '0000', jusqua: '9999', voir: { auteur: true, image: true, site: true, noms: true } };

  function afficherEtiquettes(v = etat.sel && voisins(etat.sel)) {
    etiquettes
      .attr('display', (n) => (n.genre === 'auteur' ? etat.voir.auteur && etat.voir.noms : etat.voir.image && (k >= 2.2 || n === etat.sel)) ? null : 'none')
      .classed('pale', (n) => v && !v.has(n));
  }
  function appliquer() {
    const actif = (l) => !l.type || (etat.types.has(l.type) && l.mois >= etat.depuis && l.mois <= etat.jusqua);
    const sitesActifs = new Set(liens.filter(actif).map((l) => l.target));
    const visible = (n) => etat.voir[n.genre] && (n.genre !== 'site' || sitesActifs.has(n));
    const v = etat.sel && voisins(etat.sel);
    points.attr('display', (n) => (visible(n) ? null : 'none')).classed('pale', (n) => v && !v.has(n));
    lignes.attr('display', (l) => (actif(l) && visible(l.source) && visible(l.target) ? null : 'none'))
      .classed('pale', (l) => v && !(v.has(l.source) && v.has(l.target)));
    groupes.attr('display', (t) => (etat.types.has(t) && etat.voir.site ? null : 'none'));
    afficherEtiquettes(v);
    anneau.attr('display', etat.sel ? null : 'none');
    dessiner();
  }

  function repartition(listeSites) {
    const c = Object.fromEntries(TYPES.map((t) => [t, 0]));
    listeSites.forEach((s) => c[s.type]++);
    const presents = TYPES.filter((t) => c[t]).sort((a, b) => c[b] - c[a]);
    if (!presents.length) return '<p class="discret">Aucun usage repéré.</p>';
    return `<div class="barre">${presents.map((t) => `<span class="${t}" style="flex:${c[t]}"></span>`).join('')}</div>
      <ul class="legende">${presents.map((t) => `<li class="${t}"><i></i>${NOMS[t]}<b>${c[t]}</b></li>`).join('')}</ul>`;
  }
  const liste = (imgs, detail) => `<ul class="liste">${imgs.map((i) =>
    `<li><button data-id="${i.id}"><span>${esc(i.nom)}</span><small>${detail(i)}</small></button></li>`).join('')}</ul>`;
  const chiffres = (paires) => `<dl class="chiffres">${paires.map(([nom, n]) => `<div><dt>${nom}</dt><dd>${n}</dd></div>`).join('')}</dl>`;

  function fiche(n) {
    if (!n) { panneau.innerHTML = '<p class="genre">Fiche</p><p class="discret">Cliquez sur un point du réseau pour afficher sa fiche.</p>'; return; }
    let html;
    if (n.genre === 'auteur') {
      const tous = n.images.flatMap((i) => i.sites);
      html = `<p class="genre">Auteur</p><h2>${esc(n.nom)}</h2><p class="discret">${esc(n.ref.metier)} · ${esc(n.ref.ville)}</p>
        ${chiffres([['Images', n.images.length], ['Usages', n.usages], ['Sites', new Set(tous).size]])}
        <h3>Repris par</h3>${repartition(tous)}<h3>Ses images</h3>
        ${liste(n.images.slice().sort((a, b) => b.sites.length - a.sites.length), (i) => pluriel(i.sites.length, 'usage'))}`;
    } else if (n.genre === 'image') {
      const pays = d3.rollups(n.sites, (v) => v.length, (s) => s.ref.pays_nom).sort((a, b) => b[1] - a[1]);
      html = `<p class="genre">Image</p>${n.ref.url_image ? `<img src="${esc(n.ref.url_image)}" alt="">` : ''}<h2>${esc(n.nom)}</h2>
        <p class="discret">par <button class="lien-texte" data-id="${n.auteur.id}">${esc(n.auteur.nom)}</button></p>
        ${chiffres([['Usages', n.sites.length], ['Pays', pays.length]])}
        <h3>Reprise par</h3>${repartition(n.sites)}
        ${pays.length ? `<h3>Pays des sites</h3><p class="discret">${pays.map(([p, c]) => `${esc(p)} ${c}`).join(', ')}</p>` : ''}`;
    } else {
      html = `<p class="genre ${n.type}"><i></i>${NOMS[n.type]}</p><h2>${esc(n.nom)}</h2><p class="discret">${esc(n.ref.pays_nom)}</p>
        ${chiffres([['Images', n.images.length], ['Auteurs', new Set(n.images.map((i) => i.auteur)).size]])}
        <h3>Images reprises</h3>${liste(n.images, (i) => esc(i.auteur.nom))}`;
    }
    panneau.innerHTML = html + '<button class="large" data-liens>Voir tous ses liens</button>';
  }

  function selectionner(n) {
    etat.sel = n;
    appliquer();
    fiche(n);
  }
  points.on('click', (e, n) => {
    if (n === etat.sel) return selectionner(null);
    selectionner(n);
    centrer(n);
  }).on('keydown', (e, n) => { if (e.key === 'Enter') { selectionner(n); centrer(n); } });
  fond.on('click', () => selectionner(null));
  panneau.addEventListener('click', (e) => {
    const b = e.target.closest('button');
    if (b && b.dataset.id) { selectionner(parId.get(b.dataset.id)); centrer(etat.sel); }
    if (b && 'liens' in b.dataset) cadrer([...voisins(etat.sel)]);
  });

  document.querySelectorAll('[data-type]').forEach((b) => b.addEventListener('click', () => {
    const actif = b.getAttribute('aria-pressed') !== 'true';
    b.setAttribute('aria-pressed', actif);
    etat.types[actif ? 'add' : 'delete'](b.dataset.type);
    appliquer();
  }));
  document.querySelectorAll('[data-voir]').forEach((c) => c.addEventListener('change', () => {
    etat.voir[c.dataset.voir] = c.checked;
    appliquer();
  }));
  parLiens.addEventListener('change', () => {
    tailles();
    points.transition().duration(duree).attr('r', (n) => n.r);
    sim.force('collision').radius((n) => n.r + 3);
    sim.alpha(0.3).restart();
  });

  const listeMois = [...new Set(liens.map((l) => l.mois))].sort();
  const dernier = listeMois.length - 1, depuis = $('#depuis'), jusqua = $('#jusqua');
  depuis.max = jusqua.max = jusqua.value = dernier;
  function periode() {
    const a = +depuis.value, b = +jusqua.value;
    etat.depuis = listeMois[a];
    etat.jusqua = listeMois[b];
    $('#debut').textContent = mois(listeMois[a]);
    $('#fin').textContent = b === dernier ? 'aujourd’hui' : mois(listeMois[b]);
    $('.periode').style.cssText = `--a: ${a / dernier}; --b: ${b / dernier}`;
    appliquer();
  }
  // Les poignées restent séparées : la tranche dure au moins 3 mois.
  const ECART = 2;
  depuis.addEventListener('input', () => { depuis.value = Math.min(depuis.value, jusqua.value - ECART); periode(); });
  jusqua.addEventListener('input', () => { jusqua.value = Math.max(jusqua.value, +depuis.value + ECART); periode(); });
  periode();

  $('#recherche').addEventListener('input', (e) => {
    const t = e.target.value.trim().toLowerCase();
    const n = t.length > 1 && [...auteurs, ...images, ...sites].find((m) => m.nom.toLowerCase().includes(t));
    if (n) { selectionner(n); centrer(n); }
  });

  // ---------- Départ : Camille Roussel, ou l'élément demandé dans l'adresse (?auteur=1, ?image=12, ?site=5) ----------
  const q = new URLSearchParams(location.search);
  const demande = parId.get(q.has('image') ? 'i' + q.get('image') : q.has('site') ? 's' + q.get('site') : 'a' + (q.get('auteur') || ''));
  selectionner(demande || parId.get('a1') || null);
  if (demande) sim.on('end.depart', () => { sim.on('end.depart', null); centrer(demande); });
})();
