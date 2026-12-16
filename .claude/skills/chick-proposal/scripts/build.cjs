#!/usr/bin/env node
// Builds the Chick proposal outputs from <outdir>/content.json (written by Claude) and <outdir>/facts.json (from collect.cjs).
// Usage: node build.cjs <outdir>
// Outputs (as selected in content.outputs): <file_name>.pdf, email.txt, whatsapp.txt, plus preview/sheet.png.
const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');
const { chromium } = require('playwright');

const SKILL = path.resolve(__dirname, '..');
const REPO = path.resolve(SKILL, '..', '..', '..');
const OUT = path.resolve(process.argv[2] || '.');
const C = JSON.parse(fs.readFileSync(path.join(OUT, 'content.json'), 'utf8'));
const F = fs.existsSync(path.join(OUT, 'facts.json')) ? JSON.parse(fs.readFileSync(path.join(OUT, 'facts.json'), 'utf8')) : {};
const CH = JSON.parse(fs.readFileSync(path.join(SKILL, 'chick.json'), 'utf8'));
const outputs = C.outputs || ['pdf', 'email', 'whatsapp'];
const type = C.type || 'ecommerce';
const esc = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
const html = (s) => String(s ?? ''); // fields ending in _html may contain <em>/<br>/<span class="big">
const fr = (n, d = 1) => Number(n).toFixed(d).replace('.', ',');
const kb = (n) => Math.round(n).toLocaleString('fr-CA').replace(/ |,/g, ' ');
const need = (cond, msg) => { if (!cond) { console.error('content.json: ' + msg); process.exit(1); } };

// ---------- colours
const hex = (h) => { h = h.replace('#', ''); if (h.length === 3) h = [...h].map(c => c + c).join(''); return [0, 2, 4].map(i => parseInt(h.slice(i, i + 2), 16)); };
const mix = (a, b, t) => '#' + hex(a).map((v, i) => Math.round(v * (1 - t) + hex(b)[i] * t).toString(16).padStart(2, '0')).join('');
const B = Object.assign({ dark: '#1c2a17', accent: '#d8631a', accent2: '#2f8a3b', sun: '#f5b81c', cream: '#fcf8f0' }, C.brand || {});
const T = {
  ...B, dark8: mix(B.dark, '#ffffff', .1), acc72: mix(B.accent, '#ffffff', .72), acc90: mix(B.accent, '#ffffff', .9), acc85: mix(B.accent, '#ffffff', .85),
  darkdeep: mix(B.dark, '#000000', .45), onDark85: mix(B.dark, '#ffffff', .85), onDark75: mix(B.dark, '#ffffff', .75), onDark90: mix(B.dark, '#ffffff', .9),
  onDark30: mix(B.dark, '#ffffff', .3), onDark35: mix(B.dark, '#ffffff', .35), onDark80: mix(B.dark, '#ffffff', .8), darkLock: mix(B.dark, '#000000', .3),
  lockTop: mix(B.dark, '#ffffff', .15), lockBot: mix(B.dark, '#000000', .4), acc2dark: mix(B.accent2, '#000000', .25), acc2light: mix(B.accent2, '#ffffff', .9),
  onAcc75: mix(B.accent, '#ffffff', .75), onAcc88: mix(B.accent, '#ffffff', .88), onAcc45: mix(B.accent, '#ffffff', .45),
};
const tpl = (file) => fs.readFileSync(path.join(SKILL, 'templates', file), 'utf8').replace(/\{\{(\w+)\}\}/g, (_, k) => { if (!(k in T)) throw new Error('colour token ' + k); return T[k]; });
const fontsCss = `<link rel="stylesheet" href="file://${path.join(SKILL, 'assets', 'fonts.css')}">`;

// ---------- images
const IMG = path.join(OUT, 'img'); fs.mkdirSync(IMG, { recursive: true });
const jobs = []; const seen = new Map();
const prep = (src, mode, extra = {}) => {
  if (!src) return null;
  const key = src + '|' + mode + '|' + JSON.stringify(extra);
  if (seen.has(key)) return seen.get(key);
  const abs = path.isAbsolute(src) ? src : path.join(OUT, src);
  if (!fs.existsSync(abs)) { console.warn('missing image', src); return null; }
  const name = `${mode}-${seen.size + 1}.jpg`;
  jobs.push({ src: abs, out: path.join(IMG, name), mode, ...extra }); seen.set(key, name); return name;
};
const ref = (f) => `file://${path.join(SKILL, 'assets', 'ref', f)}`;
const imgUrl = (n) => n ? `file://${path.join(IMG, n)}` : '';

const client = C.client || {}; need(client.name, 'client.name is required');
const logo = prep(C.logo && C.logo.file, 'logo');
const icon = prep(C.logo && C.logo.file, 'icon', C.logo && C.logo.icon_box ? { box: C.logo.icon_box } : {});
const M = C.mockup || {};
const mImg = { tiles: (M.tiles || []).map(t => prep(t.img, t.fit || 'photo')), rayons: (M.rayons || []).map(r => prep(r.img, r.fit || 'product')), products: (M.products || []).map(p => prep(p.img, p.fit || 'product')) };
const auditShot = C.audit && C.audit.shot ? prep(C.audit.shot.file, 'crop', C.audit.shot.crop ? { box: C.audit.shot.crop } : {}) : null;
fs.writeFileSync(path.join(OUT, 'img-jobs.json'), JSON.stringify(jobs, null, 1));
execFileSync('python3', ['-I', path.join(__dirname, 'images.py'), path.join(OUT, 'img-jobs.json')], { stdio: 'inherit' });

// ---------- mockup page
const mockHtml = () => {
  const h = M.hero || {};
  return `<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">${fontsCss}<style>${tpl('mock.css')}</style></head><body>
<div class="bar">${html(M.bar_html)}</div>
<header><div class="hd"><a class="logo"><img src="${imgUrl(logo)}" alt=""></a>
 <div class="search"><span>${esc(M.search || 'Rechercher…')}</span><i></i></div>
 <div class="acts"><span class="lang">FR · EN</span><span class="acc">Mon compte</span>${type === 'ecommerce' ? '<span class="cart">Panier · 3</span>' : `<span class="cart">${esc(M.cta_button || 'Nous joindre')}</span>`}</div></div>
<nav class="cats">${(M.nav || []).map((n, i) => `<span${i === 0 && M.nav_first_promo !== false ? ' class="promo"' : ''}>${esc(n)}</span>`).join('')}</nav></header>
<section class="hero"><div class="hcard"><div class="kick">${esc(h.kick)}</div><h1>${html(h.h1_html)}</h1><p>${esc(h.p)}</p>
 <div class="btns"><a class="btn btn--y">${esc(h.btn1)}</a>${h.btn2 ? `<a class="btn btn--o">${esc(h.btn2)}</a>` : ''}</div></div>
 <div class="hside">${(M.tiles || []).slice(0, 2).map((t, i) => `<div class="tile${i ? ' tile--sun' : ''}"><img src="${imgUrl(mImg.tiles[i])}" alt=""><div><span class="tag">${esc(t.tag)}</span><h3>${esc(t.title)}</h3><p>${esc(t.text)}</p></div></div>`).join('')}</div></section>
${(M.rayons || []).length ? `<section class="sec"><h2>${esc(M.rayons_title || 'Nos rayons')} <a>Tout voir →</a></h2><div class="rayons">${M.rayons.slice(0, 7).map((r, i) => `<div class="ray"><img src="${imgUrl(mImg.rayons[i])}" alt="">${esc(r.label)}</div>`).join('')}</div></section>` : ''}
${(M.products || []).length ? `<section class="sec"><h2>${esc(M.products_title || 'Les favoris de nos clients')} <a>${esc(M.products_link || 'Voir la boutique →')}</a></h2><div class="grid">${M.products.slice(0, 5).map((p, i) => `<div class="card"><img src="${imgUrl(mImg.products[i])}" alt="">${p.badge !== false && type === 'ecommerce' ? '<span class="st">En stock</span>' : ''}<h4>${esc(p.name)}</h4><p class="u">${esc(p.unit)}</p><div class="row"><span class="pr">${p.price != null ? fr(p.price, 2) + ' $' : `<small>${esc(p.price_label || 'Votre prix')}</small>`}</span>${type === 'ecommerce' ? '<span class="add">+</span>' : ''}</div></div>`).join('')}</div></section>` : ''}
${M.band ? `<section class="band"><div><div><h3>${esc(M.band.title)}</h3><p>${esc(M.band.text)}</p></div><a class="btn">${esc(M.band.btn)}</a></div></section>` : ''}
<section class="trust">${(M.trust || []).slice(0, 4).map(t => `<div><b>${esc(t.b)}</b>${esc(t.t)}</div>`).join('')}</section>
</body></html>`;
};

// ---------- proposal pages
const pages = []; let pageNo = 0; let kickNo = 0;
const foot = (t) => `<div class="foot"><span>${esc(t || `${client.name} · Proposition de nouveau site`)}</span><span><b>${pageNo}</b></span></div>`;
const kick = (label) => `<p class="kick">${String(++kickNo).padStart(2, '0')} · ${esc(label)}</p>`;
const add = (fn) => { pageNo++; pages.push(fn()); };
const ref_ = CH.reference; const RM = ref_.metrics;
const LH = F.lighthouse || {};

const P = {
  cover: () => { const c = C.cover || {}; return `<section class="page cover"><div class="stripe"></div><div class="in">
  <div class="brandrow"><span class="lg"><img src="${imgUrl(icon)}" alt=""></span><span><b>${esc(client.name)}</b><small>Proposition · Nouveau site web</small></span></div>
  <p class="kick">${esc(c.kick)}</p><h1>${html(c.h1_html || (type === 'ecommerce' ? 'Un site frais et clair,<br>pour <em>vendre en ligne</em><br>sept jours sur sept.' : 'Un site frais et clair,<br>qui vous amène<br><em>de nouveaux clients.</em>'))}</h1>
  <p class="lead">${esc(c.lead)}</p><div class="chips">${(c.chips || []).slice(0, 5).map(s => `<span>${esc(s)}</span>`).join('')}</div></div>
 <div class="devices"><div class="laptop"><div class="scr"><img src="${imgUrl('new-desktop.jpg')}" alt=""></div><div class="base"></div></div><div class="phone"><img src="${imgUrl('new-phone.jpg')}" alt=""></div></div>
 <div class="pill"><span>Démo gratuite</span><small>${type === 'ecommerce' ? 'Avec vos vrais produits.' : 'Avec vos vrais contenus.'}<br>Sans engagement.</small></div>
 <div class="by"><b>${esc(CH.agency)}</b><br>${esc(CH.website)} · ${esc(C.date_label)}</div></section>`; },

  about: () => { const a = C.about || {}; return `<section class="page page--cream"><div class="kente"></div><p class="kick">Qui sommes-nous</p>
 <h2>${html(a.h2_html || `${esc(CH.agency)}, spécialiste des<br><em>épiceries africaines en ligne.</em>`)}</h2>
 <p class="lead">${esc(a.lead)}</p>
 <div class="route"><span>${esc((a.route || [])[0] || 'D’Afrique')}<small>${esc((a.route_sub || [])[0] || 'Vos produits, vos marques, vos saveurs')}</small></span><i></i><span>${esc((a.route || [])[1] || 'au Canada')}<small>${esc((a.route_sub || [])[1] || 'Vos clients, sur leur téléphone, 7 jours sur 7')}</small></span></div>
 <div class="about">${(a.points || []).slice(0, 3).map((p, i) => `<div><span class="num">${i + 1}</span><b>${esc(p.title)}</b><p>${esc(p.text)}</p></div>`).join('')}</div>
 ${(CH.references || []).length > 1 ? `<p class="kick" style="color:var(--g7);margin-top:5mm">Nos références</p><div class="refs" style="margin-top:2mm">${CH.references.slice(0, 2).map(r => `<div><div class="browser"><div class="bar"><i></i><i></i><i></i><span>${esc(r.url)}</span></div><img src="${ref(r.shot)}" alt=""></div><h3>${esc(r.name)}, ${esc(r.city)}</h3><p>${esc(r.summary)}</p><p class="u">${esc(r.url)}</p></div>`).join('')}</div>` : `<div class="ref"><div class="browser"><div class="bar"><i></i><i></i><i></i><span>${esc(ref_.url)}</span></div><img src="${ref('mcr-desktop.jpg')}" alt=""></div>
  <div><p class="kick" style="color:var(--g7)">Notre référence</p><h3>${esc(ref_.name)}, ${esc(ref_.city)}</h3><p>${esc(ref_.summary)} Les captures de cette proposition viennent de ce site.</p><p style="font-weight:700;color:var(--g9);margin:0">Visitez-le : ${esc(ref_.url)}</p></div></div>`}
 ${foot(`${CH.agency} · ${CH.website} · ${CH.email}`)}</section>`; },

  audit: () => { const a = C.audit || {}; return `<section class="page page--cream"><div class="kente"></div>${kick(a.kick || 'Votre site aujourd’hui')}
 <h2>${html(a.h2_html)}</h2><p class="lead">${esc(a.lead)}</p>
 <div class="top">${auditShot ? `<figure style="margin:0"><div class="alert"><img src="${imgUrl(auditShot)}" alt=""></div><figcaption>${esc(a.shot.caption)}</figcaption></figure>` : '<div></div>'}
  <div class="keep"><h3>${esc(a.keep_title || 'Ce que nous gardons')}</h3><ul>${(a.keep || []).slice(0, 5).map(k => `<li>${esc(k)}</li>`).join('')}</ul></div></div>
 <div class="issues">${(a.issues || []).slice(0, 8).map((s, i) => `<div class="iss"><span class="n">${i + 1}</span><div><h3>${html(s.title_html)}</h3><p>${esc(s.text)}</p></div></div>`).join('')}</div>
 ${foot(a.foot || `Évaluation du site public faite le ${C.eval_date}`)}</section>`; },

  plus: () => { const p = C.plus || {}; const st = p.stages || ['Être trouvé', 'Choisir', type === 'ecommerce' ? 'Payer' : 'Contacter', 'Revenir'];
    return `<section class="page"><div class="kente"></div>${kick('Ce que nous apportons de plus')}
 <h2>${html(p.h2_html || `${['Zéro', 'Un', 'Deux', 'Trois', 'Quatre', 'Cinq', 'Six', 'Sept', 'Huit', 'Neuf', 'Dix', 'Onze', 'Douze'][(p.items || []).length] || (p.items || []).length} plus, un seul but :<br><em>${type === 'ecommerce' ? 'vendre davantage.' : 'gagner des clients.'}</em>`)}</h2>
 <p class="lead">${esc(p.lead || 'Chaque nouveauté agit sur une étape du parcours de vos clients. Voici ce qu’elle change pour vos ventes.')}</p>
 <div class="funnel">${st.map((s, i) => `<span><b>${i + 1}</b>${esc(s)}</span>`).join('')}</div>
 <div class="plus">${(p.items || []).slice(0, 12).map(it => `<div><i class="s${it.stage || 1}">${esc(it.stage === 5 ? 'Votre équipe' : st[(it.stage || 1) - 1])}</i><h3>${esc(it.title)}</h3><p>${esc(it.text)}</p><em>→ ${esc(it.effect)}</em></div>`).join('')}</div>
 ${foot()}</section>`; },

  mockup: () => `<section class="page page--cream"><div class="kente"></div>${kick('Votre futur site')}
 <h2>${html(M.h2_html || 'Tout ce qu’un client cherche,<br><em>dès le premier écran.</em>')}</h2><p class="lead">${esc(M.lead)}</p>
 <div class="future"><div class="browser"><div class="bar"><i></i><i></i><i></i><span>${esc(client.domain)}</span></div><img src="${imgUrl('new-desktop-full.jpg')}" alt=""></div>
  <div><div class="phone"><img src="${imgUrl('new-phone-shop.jpg')}" alt=""></div><ol class="callouts">${(M.callouts || []).slice(0, 6).map(c => `<li><b>${esc(c.b)}</b>${esc(c.t)}</li>`).join('')}</ol></div></div>
 ${foot(M.foot || 'Maquette à titre d’exemple : textes et sections adaptés avec vous pendant la démo.')}</section>`,

  speed: () => { const s = C.speed || {}; const hm = LH.home_mobile, sm = LH.shop_mobile;
    const bar = (title, sub, theirs, ours, unit, d) => `<div class="bk"><h3>${title}</h3><p class="u">${sub}</p>
   <div class="br"><span class="lab">Votre site</span><span class="trk"><span class="bad" style="width:100%"></span></span><b class="v bad-t">${unit === 'Ko' ? kb(theirs) : fr(theirs, d)} ${unit}</b></div>
   <div class="br"><span class="lab">Avec ${esc(CH.agency)}</span><span class="trk"><span class="good" style="width:${Math.max(6, Math.min(100, Math.round(ours / theirs * 100)))}%"></span></span><b class="v">${unit === 'Ko' ? kb(ours) : fr(ours, d)} ${unit}</b></div></div>`;
    return `<section class="page"><div class="kente"></div>${kick('Un site plus rapide')}
 <h2>${html(s.h2_html || 'Chaque seconde d’attente<br><em>coûte des ventes.</em>')}</h2><p class="lead">${esc(s.lead)}</p>
 <div class="bars">${bar('Affichage de l’accueil sur téléphone', 'Temps avant de voir le contenu principal (Google Lighthouse, mobile)', hm.lcp_s, RM.home_mobile_lcp_s, 's', 1)}
 ${sm ? bar('Affichage de la boutique sur téléphone', 'Même mesure, page boutique', sm.lcp_s, RM.shop_mobile_lcp_s, 's', 1) : ''}
 ${bar('Poids de la page d’accueil', 'Ce que le téléphone doit télécharger', hm.total_kb, RM.home_mobile_kb, 'Ko')}</div>
 <div class="scores"><div><span class="ring bad-r">${hm.scores.performance}</span><b>Votre accueil</b>Score de performance Google sur téléphone</div>
  ${sm ? `<div><span class="ring bad-r">${sm.scores.performance}</span><b>Votre boutique</b>Même mesure, page boutique</div>` : `<div><span class="ring bad-r">${(LH.home_desktop || {}).scores ? LH.home_desktop.scores.performance : '–'}</span><b>Votre accueil</b>Même mesure, sur ordinateur</div>`}
  <div><span class="ring">${RM.home_mobile_score}</span><b>Accueil ${esc(CH.agency)}</b>Même mesure, ${esc(ref_.url)}</div></div>
 <div class="feat">${(s.how || []).slice(0, 2).map(h => `<div class="fc"><span class="ic">Comment</span><h3>${esc(h.title)}</h3><p>${esc(h.text)}</p></div>`).join('')}</div>
 ${foot(`Mesures du ${C.eval_date} : Google Lighthouse (mobile) et temps de réponse du serveur.`)}</section>`; },

  online: () => { const o = C.online || {}; return `<section class="page page--cream"><div class="kente"></div>${kick('Commander en ligne')}
 <h2>${html(o.h2_html || 'Du panier à la porte,<br><em>sans un seul appel.</em>')}</h2><p class="lead">${esc(o.lead)}</p>
 <div class="feat" style="margin-top:5mm">
  <div class="fc"><span class="ic">Paiement</span><h3>Payer en ligne ou au magasin</h3><p>Carte de crédit, Apple Pay et Google Pay. Le client peut aussi payer à la cueillette.</p></div>
  <div class="fc"><span class="ic">Livraison</span><h3>Prix selon la distance</h3><p>Le prix se calcule selon la distance en voiture jusqu’à l’adresse. Vous choisissez vos zones, vos prix et le montant pour la livraison gratuite.</p></div>
  <div class="fc"><span class="ic">Cueillette</span><h3>${esc(o.pickup_title || 'Le client choisit son heure')}</h3><p>${esc(o.pickup_text || 'Plages horaires selon vos heures d’ouverture, avec un délai de préparation que vous fixez.')}</p></div>
  <div class="fc"><span class="ic">Suivi</span><h3>Courriels à chaque étape</h3><p>« En préparation », « Prête pour la cueillette », « En livraison » : le client sait où en est sa commande.</p></div></div>
 <div class="wide"><img src="${ref('f-dlv.jpg')}" alt=""></div>
 <p class="cap">Exemple réel : la page « Livraison et cueillette » du ${esc(ref_.name)} (${esc(ref_.city)}), avec une carte et un prix par zone. ${esc(o.map_note || '')}</p>
 ${foot()}</section>`; },

  whatsapp: () => { const w = C.whatsapp || {}; return `<section class="page"><div class="kente"></div>${kick('Commande par WhatsApp')}
 <h2>Vos clients sont sur WhatsApp.<br><em>Leurs commandes aussi.</em></h2>
 <p class="lead">Un bouton « Commander via WhatsApp » sur chaque produit et dans le panier. Le client n’a besoin ni de compte ni de carte : il envoie sa commande complète dans votre discussion WhatsApp.</p>
 <div class="phones3">
  <figure><div class="phone"><img src="${ref('w-form.jpg')}" alt=""></div><figcaption><b>1. Le client remplit 3 champs</b>Nom, téléphone, livraison ou cueillette. Le prix de livraison s’affiche tout de suite.</figcaption></figure>
  <figure><div class="phone"><img src="${ref('w-done.jpg')}" alt=""></div><figcaption><b>2. Il envoie sur WhatsApp</b>Le message contient les produits, les prix et le total. Il n’a plus qu’à appuyer sur Envoyer.</figcaption></figure>
  <figure><div class="phone"><img src="${ref('w-app.jpg')}" alt=""></div><figcaption><b>3. Vous confirmez</b>La commande arrive dans votre application, avec l’adresse, le bouton Appeler et le bouton WhatsApp.</figcaption></figure></div>
 <div class="ribbon"><span class="dot">+</span><p><b>Pourquoi ça fait vendre :</b> ${esc(w.ribbon || 'la diaspora vit sur WhatsApp. Vos clients commandent là où ils parlent déjà à leur famille, sans créer de compte, et chaque commande est enregistrée sur le site comme les autres (stock, rapports, historique).')}</p></div>
 <div class="weDo" style="margin-top:5mm"><div><b>Aucun compte à créer</b>Idéal pour les clients pressés ou peu à l’aise avec les formulaires.</div><div><b>Payé à la livraison ou au retrait</b>Avec une commande complète et un total exact.</div><div><b>Rien ne se perd</b>Chaque commande WhatsApp compte dans le stock et les rapports.</div></div>
 ${foot(`Captures : commande WhatsApp en service sur ${ref_.url} (commande d’essai).`)}</section>`; },

  grow: () => { const g = C.grow || {}; return `<section class="page page--cream"><div class="kente"></div>${kick('Attirer et fidéliser')}
 <h2>Des outils qui font <em>revenir</em><br>vos clients.</h2><p class="lead">${esc(g.lead || 'Les mêmes outils tournent déjà sur le site d’une épicerie africaine du Québec. Ils s’activent ou se désactivent en un clic.')}</p>
 <div class="phones">
  <figure><div class="phone"><img src="${ref('f-wheel.jpg')}" alt=""></div><figcaption><b>Roue de bienvenue</b>Un cadeau pour la première commande, et le parrainage entre amis.</figcaption></figure>
  <figure><div class="phone"><img src="${ref('f-flash.jpg')}" alt=""></div><figcaption><b>Ventes éclair</b>Un produit à prix réduit, avec un compte à rebours et une quantité limitée.</figcaption></figure>
  <figure><div class="phone"><img src="${ref('f-wag.jpg')}" alt=""></div><figcaption><b>Inscription WhatsApp</b>Vos clients s’inscrivent à votre liste de diffusion.</figcaption></figure>
  <figure><div class="phone"><img src="${ref('f-fbt.jpg')}" alt=""></div><figcaption><b>Souvent achetés ensemble</b>Suggestions tirées des vraies commandes : le panier grossit tout seul.</figcaption></figure></div>
 <div class="feat"><div class="fc"><span class="ic ic--r">Courriel</span><h3>Rappel de panier oublié</h3><p>Un client qui a accepté vos courriels et quitte sans payer reçoit un rappel avec ses produits.</p></div>
  <div class="fc"><span class="ic ic--r">Promotions</span><h3>Une page « Promotions »</h3><p>Vos rabais de la semaine en ligne et en magasin, faciles à partager.</p></div></div>
 <h3 style="margin-top:5mm">Ce qui vous rend unique, enfin bien raconté</h3>
 <div class="svc">${(g.unique || []).slice(0, 4).map(u => `<div><b>${esc(u.b)}</b>${esc(u.t)}</div>`).join('')}</div>
 ${foot(`Captures : outils en service sur ${ref_.url}, adaptés à vos couleurs pour vous.`)}</section>`; },

  app: () => `<section class="page"><div class="kente"></div>${kick('Votre application de gestion')}
 <h2>${html((C.app || {}).h2_html || 'Tout le magasin<br><em>dans votre poche.</em>')}</h2>
 <p class="lead">Une application web pour votre équipe, qui s’installe sur l’écran d’accueil d’un iPhone ou d’un Android, sans passer par une boutique d’applications.</p>
 <div class="appgrid">
  <figure><div class="phone lock"><div class="lk"><span class="tm">18:02</span><span class="dt">vendredi 12 décembre</span>
    <div class="nt"><div class="nh"><span class="ai"><img src="${imgUrl(icon)}" alt=""></span>COMMANDES<em>maintenant</em></div><b>Nouvelle commande n° 1024 : 46,85 $</b><span>Livraison · 6 articles · payée</span></div>
    <div class="nt"><div class="nh"><span class="ai"><img src="${imgUrl(icon)}" alt=""></span>COMMANDES<em>il y a 4 min</em></div><b>Commande WhatsApp n° 1023 : 28,40 $</b><span>Retrait 18 h 30 · 3 articles · à confirmer sur WhatsApp</span></div>
   </div></div><figcaption><b>Alerte instantanée</b>Le téléphone sonne dès qu’une commande arrive, même écran verrouillé.</figcaption></figure>
  <figure><div class="phone"><img src="${ref('f-app.jpg')}" alt=""></div><figcaption><b>Commandes et clients</b>À traiter, terminées, total du jour. Chaque fiche montre le client : appeler, WhatsApp, adresse dans Maps.</figcaption></figure>
  <figure><div class="phone"><img src="${ref('a-flash.jpg')}" alt=""></div><figcaption><b>Ventes éclair en 30 secondes</b>Produit, rabais, heure de début, durée et quantité : la vente apparaît sur le site.</figcaption></figure>
  <figure><div class="phone"><img src="${ref('a-promos.jpg')}" alt=""></div><figcaption><b>Promotions</b>Ventes éclair programmées et rabais de la semaine, au même endroit.</figcaption></figure></div>
 <div class="feat"><div class="fc"><span class="ic">Produits</span><h3>Prix, stock et photos</h3><p>Changer un prix, marquer une rupture ou photographier un produit, directement depuis le téléphone.</p></div>
  <div class="fc"><span class="ic">Équipe</span><h3>Chacun son accès</h3><p>Caissiers et préparateurs voient les commandes ; seuls les gérants changent les prix et les promotions.</p></div></div>
 ${foot(`Captures de l’application en service au ${ref_.name} (noms masqués) ; notification : exemple.`)}</section>`,

  manage: () => { const m = C.manage || {}; return `<section class="page page--cream"><div class="kente"></div>${kick(type === 'ecommerce' ? 'Gérer le magasin' : 'Gérer votre site')}
 <h2>${html(m.h2_html || 'Simple pour votre équipe,<br><em>sûr pour vos clients.</em>')}</h2>
 <div class="split"><div><div class="phone"><img src="${ref('a-products.jpg')}" alt=""></div><p class="cap" style="margin-top:2.5mm">Les produits dans l’application : recherche, stock bas, ruptures, promos.</p></div>
  <div><ul class="list">${(m.bullets || []).slice(0, 4).map(b => `<li><b>${esc(b.b)}</b> ${esc(b.t)}</li>`).join('')}</ul></div></div>
 <h3 style="margin-top:4mm">${esc(m.table_title || 'Avant et après, en un coup d’œil')}</h3>
 <table class="vs"><tr><th>${esc((m.table_head || [])[0] || '')}</th><th>${esc((m.table_head || [])[1] || 'Aujourd’hui')}</th><th class="n">${esc((m.table_head || [])[2] || 'Nouveau site')}</th></tr>${(m.table || []).slice(0, 8).map(r => `<tr><td>${esc(r[0])}</td><td class="${m.table_head ? '' : 'o'}">${esc(r[1])}</td><td class="y">${esc(r[2])}</td></tr>`).join('')}</table>
 ${foot()}</section>`; },

  // generic page for business sites (or any extra topic): cards + optional table
  cards: (cp) => () => `<section class="page${cp.cream ? ' page--cream' : ''}"><div class="kente"></div>${kick(cp.kick)}
 <h2>${html(cp.h2_html)}</h2><p class="lead">${esc(cp.lead)}</p>
 ${cp.image ? `<div class="wide"><img src="${cp.image.ref ? ref(cp.image.ref) : imgUrl(prep(cp.image.file, 'photo', { keep_ratio: true, size: 2000 }))}" alt=""></div><p class="cap">${esc(cp.image.caption)}</p>` : ''}
 <div class="feat" style="margin-top:4mm">${(cp.cards || []).slice(0, 6).map(c => `<div class="fc"><span class="ic">${esc(c.tag)}</span><h3>${esc(c.title)}</h3><p>${esc(c.text)}</p></div>`).join('')}</div>
 ${cp.table ? `<table class="vs" style="margin-top:5mm"><tr><th></th><th>Aujourd’hui</th><th class="n">Nouveau site</th></tr>${cp.table.slice(0, 8).map(r => `<tr><td>${esc(r[0])}</td><td class="o">${esc(r[1])}</td><td class="y">${esc(r[2])}</td></tr>`).join('')}</table>` : ''}
 ${foot(cp.foot)}</section>`,

  how: () => { const h = C.how || {}; return `<section class="page"><div class="kente"></div>${kick('Comment ça se passe')}
 <h2>Vous voyez votre site<br><em>avant de décider.</em></h2>
 <p class="lead">${h.lead ? esc(h.lead) : `La démo est un vrai site qui fonctionne, ${type === 'ecommerce' ? 'avec vos produits' : 'avec vos textes et vos photos'}, sur une adresse de test. Votre site actuel reste en ligne pendant tout ce temps.`}</p>
 <div class="steps">${(h.steps || []).slice(0, 4).map((s, i) => `<div class="st"><span class="n">${i + 1}</span><div><h3>${esc(s.title)}${s.tag ? ` <span class="tag">${esc(s.tag)}</span>` : ''}</h3><p>${esc(s.text)}</p></div></div>`).join('')}</div>
 <h3>Ce que nous faisons pour vous</h3><div class="weDo">${(h.wedo || []).slice(0, 6).map(w => `<div><b>${esc(w.b)}</b>${esc(w.t)}</div>`).join('')}</div>
 ${foot()}</section>`; },

  cta: () => { const c = C.cta || {}; return `<section class="page cta"><div class="kente"></div><div class="in">${kick('Prochaine étape')}
  <h1>Demandez votre<br><em>démo gratuite.</em></h1><p class="lead">${esc(c.lead || `Voyez ${client.domain} transformé avant de prendre la moindre décision.`)}</p></div>
 <div class="card"><div><h2>Écrivez-nous « ${esc(c.code || 'Démo')} »</h2><p class="contact"><span>Courriel</span>${esc(CH.email)}</p><p class="contact"><span>Site web</span>${esc(CH.website)}</p>
   <p style="margin:4mm 0 0;font-size:9.4pt">Indiquez le nom d’une personne à joindre et le meilleur moment pour vous appeler. Nous vous répondons en français ou en anglais.</p></div>
  <div class="qr"><img src="${imgUrl('qr.png')}" alt="">Scannez pour nous écrire</div></div>
 <div class="promise"><div><b>Sans engagement</b>Vous voyez la démo, puis vous décidez.</div><div><b>${type === 'ecommerce' ? 'Avec vos vrais produits' : 'Avec vos vrais contenus'}</b>Pas un modèle vide : votre ${type === 'ecommerce' ? 'magasin' : 'entreprise'}.</div><div><b>${esc((c.promise3 || {}).b || 'Votre site reste en ligne')}</b>${esc((c.promise3 || {}).t || 'Rien ne change tant que vous n’avez pas dit oui.')}</div></div>
 <div class="sig"><span><b>${esc(CH.agency)}</b> · ${esc(CH.tagline)} · ${esc(CH.website)}</span><span>${esc(c.sig_right || `Proposition préparée pour ${client.name}`)}</span></div></section>`; },
};

(async () => {
  fs.mkdirSync(path.join(OUT, 'preview'), { recursive: true });
  if (outputs.includes('pdf')) {
    // mockup screenshots
    fs.writeFileSync(path.join(OUT, 'mock.html'), mockHtml());
    const b = await chromium.launch();
    let p = await (await b.newContext({ viewport: { width: 1440, height: 900 }, deviceScaleFactor: 2 })).newPage();
    await p.goto('file://' + path.join(OUT, 'mock.html')); await p.waitForTimeout(800);
    await p.screenshot({ path: path.join(IMG, 'new-desktop.jpg'), quality: 88 });
    await p.screenshot({ path: path.join(IMG, 'new-desktop-full.jpg'), fullPage: true, quality: 85 });
    p = await (await b.newContext({ viewport: { width: 390, height: 844 }, deviceScaleFactor: 3, isMobile: true })).newPage();
    await p.goto('file://' + path.join(OUT, 'mock.html')); await p.waitForTimeout(800);
    await p.screenshot({ path: path.join(IMG, 'new-phone.jpg'), quality: 88 });
    await p.evaluate(() => { const s = [...document.querySelectorAll('.sec')]; const t = s[1] || s[0]; if (t) window.scrollTo(0, t.offsetTop - 10); });
    await p.screenshot({ path: path.join(IMG, 'new-phone-shop.jpg'), quality: 88 });
    await b.close();
    // QR
    await require(path.join(SKILL, 'node_modules', 'qrcode')).toFile(path.join(IMG, 'qr.png'), `mailto:${CH.email}?subject=${encodeURIComponent(`Démo gratuite - ${client.name}`)}`, { width: 600, margin: 1, color: { dark: B.dark } });

    // page order
    const hasSpeed = LH.home_mobile && LH.home_mobile.lcp_s > RM.home_mobile_lcp_s + 0.3;
    const order = C.pages || (type === 'ecommerce'
      ? ['cover', 'about', 'audit', 'plus', 'mockup', 'speed', 'online', 'whatsapp', 'grow', 'app', 'manage', 'how', 'cta']
      : ['cover', 'about', 'audit', 'plus', 'mockup', 'speed', 'cards', 'how', 'cta']);
    let cardsIdx = 0;
    for (const k of order) {
      if (k === 'speed' && !hasSpeed && !(C.speed && C.speed.force)) { console.log('speed page skipped: their site is not slower than the reference'); continue; }
      if (k === 'cards') { for (const cp of (C.cards_pages || []).slice(cardsIdx)) add(P.cards(cp)); cardsIdx = 99; continue; }
      need(P[k], 'unknown page ' + k); add(P[k]);
    }
    const doc = `<!doctype html><html lang="fr"><head><meta charset="utf-8"><title>${esc(client.name)} · Proposition de nouveau site</title>${fontsCss}<style>${tpl('proposal.css')}</style></head><body>${pages.join('\n')}</body></html>`;
    fs.writeFileSync(path.join(OUT, 'proposal.html'), doc);
    const pdf = path.join(OUT, `${C.file_name || 'proposition'}.pdf`);
    const res = execFileSync('node', [path.join(REPO, 'presentation', 'tools', 'topdf.cjs'), path.join(OUT, 'proposal.html'), pdf]).toString();
    console.log(res.trim().split('\n').slice(-2).join('\n'));
    if (!/PDF safe/.test(res)) { console.error('PDF NOT SAFE — fix before sending'); process.exit(2); }
    if (/running into the footer: (?!none)/.test(res)) console.warn('WARNING: some pages run into the footer — shorten texts on those pages.');
    // preview sheet
    execFileSync('pdftoppm', ['-r', '50', '-png', pdf, path.join(OUT, 'preview', 'p')]);
    execFileSync('python3', ['-I', '-c', `
from PIL import Image;import glob
f=sorted(glob.glob(${JSON.stringify(path.join(OUT, 'preview', 'p-*.png'))}));ims=[Image.open(x) for x in f];w,h=ims[0].size;cols=7;rows=(len(ims)+cols-1)//cols
s=Image.new('RGB',(w*cols,h*rows),'white')
for i,im in enumerate(ims): s.paste(im,((i%cols)*w,(i//cols)*h))
s.save(${JSON.stringify(path.join(OUT, 'preview', 'sheet.png'))});print('preview',len(ims),'pages')`], { stdio: 'inherit' });
  }
  const sig = `${CH.signer_name}\n${CH.agency} · ${CH.website}\n${CH.email}\n${CH.phone}`;
  if (outputs.includes('email') && C.email) fs.writeFileSync(path.join(OUT, 'email.txt'), `Objet : ${C.email.subject}\n\n${C.email.body.trim()}\n\n${sig}\n`);
  if (outputs.includes('whatsapp') && C.whatsapp_msg) fs.writeFileSync(path.join(OUT, 'whatsapp.txt'), C.whatsapp_msg.trim() + '\n');
  console.log('done →', OUT);
})().catch(e => { console.error(e); process.exit(1); });
