<?php
// GET /api/stock.php?id_alim=3            -> stock du produit dans chaque point de vente
// GET /api/stock.php?id_alim=3&id_pv=1    -> disponibilité dans un point de vente
require __DIR__ . '/../db.php';
header('Content-Type: application/json; charset=utf-8');

$id_alim = (int)($_GET['id_alim'] ?? 0);
$id_pv   = (int)($_GET['id_pv'] ?? 0);
if ($id_alim <= 0) {
    http_response_code(400);
    echo json_encode(['erreur' => 'id_alim requis']);
    exit;
}

if ($id_pv > 0) {
    $st = $pdo->prepare("SELECT stock FROM alim_point_vente WHERE id_alim = ? AND id_pv = ?");
    $st->execute([$id_alim, $id_pv]);
    $row = $st->fetch();
    if (!$row) {
        http_response_code(404);
        echo json_encode(['erreur' => 'Produit non proposé dans ce point de vente']);
        exit;
    }
    echo json_encode(['id_alim' => $id_alim, 'id_pv' => $id_pv,
                      'stock' => (int)$row['stock'], 'disponible' => $row['stock'] > 0]);
} else {
    $st = $pdo->prepare("SELECT id_pv, stock, stock > 0 AS disponible
                         FROM alim_point_vente WHERE id_alim = ?");
    $st->execute([$id_alim]);
    echo json_encode($st->fetchAll());
}
