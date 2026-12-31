<div class="page-head"><div><h1>Centres et équipements</h1><p>Trouvez un centre et l’état de ses équipements</p></div></div>
<?php
$uid = $user->getId();
$peutPublier = in_array($role, ['patient', 'proche'], true);
$form = fn(string $do, int $id = 0) => '<input type="hidden" name="csrf_token" value="' . e($csrfToken) . '"><input type="hidden" name="do" value="' . $do . '"><input type="hidden" name="id" value="' . $id . '">';
?>
<?php if ($reservations !== []): ?>
<section class="card mt"><h2><?= $role === 'admin' ? 'Réservations à venir' : 'Mes réservations' ?></h2>
    <div class="table-wrap"><table><?php foreach ($reservations as $r): ?><tr>
        <td><?= e(formatDate($r['date_res'])) ?></td><td><?= e($r['equipement']) ?></td><td><?= e($r['centre']) ?></td>
        <?php if ($role === 'admin'): ?><td><?= e($r['first_name'] . ' ' . $r['last_name']) ?></td><?php endif; ?>
        <td><form method="post" action="index.php?page=centres-action"><?= $form('annuler', (int) $r['id_res']) ?><button class="btn btn-danger btn-sm">Annuler</button></form></td>
    </tr><?php endforeach; ?></table></div>
</section>
<?php endif; ?>
<?php if ($reco !== []): ?>
<h2>Centres recommandés</h2>
<div class="grid cols-3">
    <?php foreach ($reco as $c): ?><article class="card"><span class="badge b-pink">Score <?= (int) $c['score'] ?>/100</span>
        <h3><?= e($c['nom']) ?></h3><p class="muted"><?= e($c['ville']) ?>, <?= (int) $c['dispo'] ?> équipement(s) disponible(s)</p></article><?php endforeach; ?>
</div>
<?php endif; ?>
<section class="card mt">
    <form class="filters" method="get" action="index.php">
        <input type="hidden" name="page" value="centres">
        <div class="field"><label for="q">Recherche</label><input id="q" type="search" name="q" value="<?= e($f['q']) ?>"></div>
        <div class="field"><label for="ville">Ville</label><select id="ville" name="ville"><option value="">Toutes</option>
            <?php foreach ($villes as $v): ?><option value="<?= e($v) ?>" <?= $f['ville'] === $v ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="tri">Trier par</label><select id="tri" name="tri">
            <?php foreach (['nom' => 'Nom', 'ville' => 'Ville', 'dispo' => 'Disponibilité', 'note' => 'Note'] as $k => $v): ?><option value="<?= $k ?>" <?= $f['tri'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></div>
        <div class="filters-actions"><button class="btn btn-blue">Filtrer</button></div>
    </form>
</section>
<?php if ($centres === []): ?><div class="empty-inline">Aucun centre trouvé.</div><?php endif; ?>
<?php foreach ($centres as $c): ?>
    <article class="card mt"><span class="badge b-blue"><?= e($c['ville']) ?></span><h3><?= e($c['nom']) ?></h3>
        <p class="muted"><?= (int) $c['dispo'] ?> disponible(s) sur <?= (int) $c['total'] ?></p>
        <?php foreach ($equipements as $q): if ($q['id_centre'] == $c['id_centre']): ?><p><?= e($q['nom']) ?> : <?= e($q['etat']) ?></p><?php endif; endforeach; ?>
        <?php $libres = array_filter($equipements, fn($q) => $q['id_centre'] == $c['id_centre'] && $q['etat'] === 'disponible'); ?>
        <?php if ($peutPublier && $libres !== []): ?>
        <form class="filters" method="post" action="index.php?page=centres-action"><?= $form('reserver') ?>
            <div class="field"><label for="eq<?= (int) $c['id_centre'] ?>">Équipement</label><select id="eq<?= (int) $c['id_centre'] ?>" name="id_equip"><?php foreach ($libres as $q): ?><option value="<?= (int) $q['id_equip'] ?>"><?= e($q['nom']) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label for="d<?= (int) $c['id_centre'] ?>">Date</label><input id="d<?= (int) $c['id_centre'] ?>" type="date" name="date_res" min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+60 days')) ?>" required></div>
            <div class="filters-actions"><button class="btn btn-primary">Réserver</button></div>
        </form>
        <?php endif; ?>
        <h4>Avis <?= $c['nb_avis'] ? '(' . number_format((float) $c['note'], 1, ',', '') . '/5, ' . (int) $c['nb_avis'] . ')' : '' ?></h4>
        <?php $mien = null; foreach ($avis as $a): if ($a['id_centre'] != $c['id_centre']) continue; if ($a['id_user'] == $uid) $mien = $a; ?>
            <p><strong><?= e($a['first_name']) ?></strong> <?= (int) $a['note'] ?>/5 : <?= e($a['commentaire']) ?></p>
            <?php if ($a['id_user'] == $uid || $role === 'admin'): ?><form method="post" action="index.php?page=centres-action"><?= $form('supprimer-avis', (int) $a['id_avis']) ?><button class="btn btn-ghost btn-sm">Supprimer cet avis</button></form><?php endif; ?>
        <?php endforeach; ?>
        <?php if ($peutPublier): ?>
        <form class="form" method="post" action="index.php?page=centres-action"><?= $form('avis') ?><input type="hidden" name="id_centre" value="<?= (int) $c['id_centre'] ?>">
            <div class="field"><label for="n<?= (int) $c['id_centre'] ?>">Note</label><select id="n<?= (int) $c['id_centre'] ?>" name="note"><?php for ($n = 5; $n >= 1; $n--): ?><option <?= ($mien['note'] ?? 5) == $n ? 'selected' : '' ?>><?= $n ?></option><?php endfor; ?></select></div>
            <div class="field"><label for="t<?= (int) $c['id_centre'] ?>">Commentaire</label><input id="t<?= (int) $c['id_centre'] ?>" name="commentaire" minlength="3" maxlength="500" required value="<?= e($mien['commentaire'] ?? '') ?>"></div>
            <button class="btn btn-blue"><?= $mien ? 'Modifier mon avis' : 'Publier mon avis' ?></button>
        </form>
        <?php endif; ?>
    </article>
<?php endforeach; ?>
