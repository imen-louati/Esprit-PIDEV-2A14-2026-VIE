<div class="page-head">
    <div>
        <h1><?php echo $isAdmin ? 'Commandes' : 'Mes commandes'; ?></h1>
        <p><?php echo $isAdmin ? 'Toutes les commandes passées par les patients' : 'Historique de vos commandes'; ?></p>
    </div>
    <?php if (!$isAdmin): ?>
        <div class="page-actions">
            <a class="btn btn-primary" href="index.php?page=carte"><svg class="ic"><use href="#i-map"/></svg>Commander sur la carte</a>
        </div>
    <?php endif; ?>
</div>

<div class="grid cols-2">
    <article class="card stat"><div class="stat-icon i-blue"><svg class="ic"><use href="#i-doc"/></svg></div><div><small>Commandes</small><strong><?php echo count($rows); ?></strong></div></article>
    <article class="card stat"><div class="stat-icon i-pink"><svg class="ic"><use href="#i-pill"/></svg></div><div><small>Montant des commandes validées</small><strong><?php echo e(number_format($total, 3, ',', ' ')); ?> TND</strong></div></article>
</div>

<section class="card mt">
    <?php if ($rows === []): ?>
        <div class="empty-inline">Aucune commande pour le moment.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>N°</th><th>Date</th>
                        <?php if ($isAdmin): ?><th>Patient</th><?php endif; ?>
                        <th>Alimentation</th><th>Point de vente</th><th>Qté</th><th>Prix unitaire</th><th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td>#<?php echo (int) $row['id_commande']; ?></td>
                            <td><?php echo e(formatDate($row['date_commande'], true)); ?></td>
                            <?php if ($isAdmin): ?><td><?php echo e($row['patient_nom'] ?? '—'); ?></td><?php endif; ?>
                            <td><?php echo e($row['regime'] ?? 'Produit supprimé'); ?></td>
                            <td><?php echo e($row['nom'] ?? 'Point de vente supprimé'); ?><?php echo isset($row['ville']) ? '<small>' . e($row['ville']) . '</small>' : ''; ?></td>
                            <td><?php echo (int) $row['quantite']; ?></td>
                            <td><?php echo $row['prix_unitaire'] !== null ? e(number_format((float) $row['prix_unitaire'], 3, ',', ' ')) . ' TND' : '—'; ?></td>
                            <td><span class="badge <?php echo $row['statut'] === 'validee' ? 'b-green' : 'b-gray'; ?>"><?php echo $row['statut'] === 'validee' ? 'Validée' : 'Annulée'; ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
