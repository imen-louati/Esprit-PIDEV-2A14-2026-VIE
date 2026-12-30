<?php
// GET /api/points_vente.php
//   ?id_alim=3            -> points de vente proposant ce produit
//   ?lat=36.8&lng=10.18   -> ajoute distance_km et trie du plus proche au plus loin
require __DIR__ . '/../db.php';
header('Content-Type: application/json; charset=utf-8');

$id_alim = isset($_GET['id_alim']) ? (int)$_GET['id_alim'] : 0;
$hasPos  = isset($_GET['lat'], $_GET['lng']) && is_numeric($_GET['lat']) && is_numeric($_GET['lng']);

$select = "pv.id_pv, pv.nom, pv.adresse, pv.ville, pv.latitude, pv.longitude";
$from   = "FROM point_vente pv";
$where  = "WHERE pv.latitude IS NOT NULL AND pv.longitude IS NOT NULL";
$params = [];

if ($id_alim > 0) {
    $select .= ", apv.prix, apv.stock";
    $from   .= " JOIN alim_point_vente apv ON apv.id_pv = pv.id_pv";
    $where  .= " AND apv.id_alim = :id_alim";
    $params[':id_alim'] = $id_alim;
}

$order = "ORDER BY pv.ville, pv.nom";
if ($hasPos) {
    // Formule de Haversine (distance en km)
    $select .= ", 6371 * ACOS(LEAST(1, COS(RADIANS(:lat1)) * COS(RADIANS(pv.latitude))
                * COS(RADIANS(pv.longitude) - RADIANS(:lng1))
                + SIN(RADIANS(:lat2)) * SIN(RADIANS(pv.latitude)))) AS distance_km";
    $params[':lat1'] = $params[':lat2'] = (float)$_GET['lat'];
    $params[':lng1'] = (float)$_GET['lng'];
    $order = "ORDER BY distance_km ASC";
}

try {
    $st = $pdo->prepare("SELECT $select $from $where $order");
    $st->execute($params);
    echo json_encode($st->fetchAll(), JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['erreur' => 'Erreur serveur']);
}
