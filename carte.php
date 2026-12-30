<?php
require __DIR__ . '/db.php';
// Adapte "regime" si ta colonne s'appelle autrement
$produits = $pdo->query("SELECT id_alim, regime FROM alimentation ORDER BY regime")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Points de vente</title>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<style>
  body { font-family: sans-serif; margin: 0; }
  #barre { padding: 10px; display: flex; gap: 8px; flex-wrap: wrap; align-items: center; background: #f3f4f6; }
  #map { height: calc(100vh - 56px); }
  button { cursor: pointer; }
</style>
</head>
<body>
<div id="barre">
  <label>Produit :
    <select id="produit">
      <option value="0">Tous les points de vente</option>
      <?php foreach ($produits as $p): ?>
        <option value="<?= (int)$p['id_alim'] ?>"><?= htmlspecialchars($p['regime']) ?> (#<?= (int)$p['id_alim'] ?>)</option>
      <?php endforeach; ?>
    </select>
  </label>
  <button id="btnProche">📍 Trouver le point de vente le plus proche</button>
  <span id="msg"></span>
</div>
<div id="map"></div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const map = L.map('map').setView([36.8065, 10.1815], 11);
L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
  maxZoom: 19, attribution: '&copy; OpenStreetMap'
}).addTo(map);

const couche = L.layerGroup().addTo(map);
const selProduit = document.getElementById('produit');
const msg = document.getElementById('msg');
let marqueurs = {};
let posUtilisateur = null;

const esc = s => String(s ?? '').replace(/[&<>"']/g,
  c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

function popup(pv, idAlim) {
  let h = `<b>${esc(pv.nom)}</b><br>${esc(pv.adresse)}<br>${esc(pv.ville)}`;
  if (pv.distance_km != null) h += `<br>≈ ${Number(pv.distance_km).toFixed(1)} km`;
  if (idAlim > 0) {
    h += `<br>Prix : ${esc(pv.prix)} — Stock : ${esc(pv.stock)}`;
    h += pv.stock > 0
      ? `<br><button onclick="commander(${idAlim}, ${pv.id_pv})">Commander</button>`
      : `<br><i>Rupture de stock</i>`;
  }
  return h;
}

async function charger() {
  const idAlim = +selProduit.value;
  const q = new URLSearchParams();
  if (idAlim) q.set('id_alim', idAlim);
  if (posUtilisateur) { q.set('lat', posUtilisateur.lat); q.set('lng', posUtilisateur.lng); }
  const pts = await (await fetch('api/points_vente.php?' + q)).json();

  couche.clearLayers(); marqueurs = {};
  pts.forEach(pv => {
    const m = L.marker([pv.latitude, pv.longitude]).bindPopup(popup(pv, idAlim));
    m.addTo(couche); marqueurs[pv.id_pv] = m;
  });
  if (posUtilisateur) L.circleMarker([posUtilisateur.lat, posUtilisateur.lng],
      {radius: 8, color: '#2563eb'}).addTo(couche).bindPopup('Vous êtes ici');
  if (pts.length && !posUtilisateur)
    map.fitBounds(pts.map(p => [p.latitude, p.longitude]), {padding: [40, 40]});
  return pts;
}

selProduit.addEventListener('change', () => { posUtilisateur = null; msg.textContent = ''; charger(); });

document.getElementById('btnProche').addEventListener('click', () => {
  if (!navigator.geolocation) { msg.textContent = 'Géolocalisation non supportée.'; return; }
  navigator.geolocation.getCurrentPosition(async pos => {
    posUtilisateur = {lat: pos.coords.latitude, lng: pos.coords.longitude};
    const pts = await charger();
    if (!pts.length) { msg.textContent = 'Aucun point de vente trouvé.'; return; }
    const p = pts[0];   // déjà trié par distance
    msg.textContent = `Le plus proche : ${p.nom} (${Number(p.distance_km).toFixed(1)} km)`;
    map.fitBounds([[posUtilisateur.lat, posUtilisateur.lng], [p.latitude, p.longitude]], {padding: [60, 60]});
    marqueurs[p.id_pv].openPopup();
  }, () => { msg.textContent = 'Position refusée ou indisponible.'; });
});

async function commander(idAlim, idPv) {
  const body = new URLSearchParams({id_alim: idAlim, id_pv: idPv});
  // Si tu as une session de connexion, retire cette ligne : api/commande.php la lit déjà.
  const idPatient = prompt('Votre identifiant patient :'); if (!idPatient) return;
  body.set('id_patient', idPatient);
  const r = await fetch('api/commande.php', {method: 'POST', body});
  const d = await r.json();
  alert(d.succes ? `Commande validée. Stock restant : ${d.stock_restant}` : d.erreur);
  charger();
}

charger();
</script>
</body>
</html>
