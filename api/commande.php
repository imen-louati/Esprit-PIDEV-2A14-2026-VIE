<?php
// POST /api/commande.php  (id_alim, id_pv, id_patient si pas de session)
require __DIR__ . '/../db.php';
session_start();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['erreur' => 'Méthode POST requise']);
    exit;
}

$id_alim    = (int)($_POST['id_alim'] ?? 0);
$id_pv      = (int)($_POST['id_pv'] ?? 0);
// Adapte la clé de session à celle de ton login
$id_patient = (int)($_SESSION['id_patient'] ?? $_POST['id_patient'] ?? 0);

if ($id_alim <= 0 || $id_pv <= 0 || $id_patient <= 0) {
    http_response_code(400);
    echo json_encode(['erreur' => 'Paramètres manquants']);
    exit;
}

try {
    $pdo->beginTransaction();

    // Décrément atomique : ne réussit que si le stock est > 0 (jamais de stock négatif,
    // même si deux patients commandent en même temps).
    $up = $pdo->prepare("UPDATE alim_point_vente SET stock = stock - 1
                         WHERE id_alim = ? AND id_pv = ? AND stock > 0");
    $up->execute([$id_alim, $id_pv]);

    if ($up->rowCount() === 0) {
        $pdo->rollBack();
        http_response_code(409);
        echo json_encode(['erreur' => 'Stock insuffisant ou produit indisponible dans ce point de vente']);
        exit;
    }

    $info = $pdo->prepare("SELECT prix, stock FROM alim_point_vente WHERE id_alim = ? AND id_pv = ?");
    $info->execute([$id_alim, $id_pv]);
    $row = $info->fetch();

    $ins = $pdo->prepare("INSERT INTO commande (id_patient, id_alim, id_pv, quantite, prix_unitaire, statut)
                          VALUES (?, ?, ?, 1, ?, 'validee')");
    $ins->execute([$id_patient, $id_alim, $id_pv, $row['prix']]);
    $id_commande = (int)$pdo->lastInsertId();

    $pdo->commit();
    echo json_encode(['succes' => true, 'id_commande' => $id_commande,
                      'stock_restant' => (int)$row['stock']]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['erreur' => 'Erreur serveur']);
}
