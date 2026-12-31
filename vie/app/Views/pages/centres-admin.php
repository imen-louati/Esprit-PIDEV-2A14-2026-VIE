<?php $hidden = fn(string $type, $id) => '<input type="hidden" name="csrf_token" value="' . e($csrfToken) . '"><input type="hidden" name="type" value="' . $type . '"><input type="hidden" name="id" value="' . (int) $id . '">'; ?>
<div class="page-head"><div><h1>Gestion des centres</h1></div></div>
<section class="card">
    <h2><?= $editC ? 'Modifier le centre' : 'Nouveau centre' ?></h2>
    <form class="form" method="post" action="index.php?page=centres-save"><?= $hidden('centre', $editC['id_centre'] ?? 0) ?>
        <div class="field"><label for="nom">Nom</label><input id="nom" name="nom" value="<?= e($editC['nom'] ?? '') ?>"></div>
        <div class="field"><label for="ville">Ville</label><input id="ville" name="ville" value="<?= e($editC['ville'] ?? '') ?>"></div>
        <button class="btn btn-primary">Enregistrer le centre</button>
    </form>
    <div class="table-wrap"><table><?php foreach ($centres as $c): ?><tr><td><?= e($c['nom']) ?></td><td><?= e($c['ville']) ?></td>
        <td><a class="btn btn-ghost btn-sm" href="index.php?page=centres-admin&amp;centre=<?= (int) $c['id_centre'] ?>">Modifier</a>
        <form method="post" action="index.php?page=centres-save"><?= $hidden('centre', $c['id_centre']) ?><button class="btn btn-danger btn-sm" name="do" value="delete">Supprimer</button></form></td></tr><?php endforeach; ?></table></div>
</section>
<section class="card mt">
    <h2><?= $editE ? 'Modifier l’équipement' : 'Nouvel équipement' ?></h2>
    <form class="form" method="post" action="index.php?page=centres-save"><?= $hidden('equip', $editE['id_equip'] ?? 0) ?>
        <div class="field"><label for="id_centre">Centre</label><select id="id_centre" name="id_centre"><?php foreach ($centres as $c): ?><option value="<?= (int) $c['id_centre'] ?>" <?= ($editE['id_centre'] ?? 0) == $c['id_centre'] ? 'selected' : '' ?>><?= e($c['nom']) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="nom_e">Nom de l’équipement</label><input id="nom_e" name="nom" value="<?= e($editE['nom'] ?? '') ?>"></div>
        <div class="field"><label for="etat">État</label><select id="etat" name="etat"><?php foreach ($etats as $s): ?><option <?= ($editE['etat'] ?? '') === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
        <button class="btn btn-primary">Enregistrer l’équipement</button>
    </form>
    <div class="table-wrap"><table><?php foreach ($equipements as $q): ?><tr><td><?= e($q['nom']) ?></td><td><?= e($q['centre']) ?></td><td><?= e($q['etat']) ?></td>
        <td><a class="btn btn-ghost btn-sm" href="index.php?page=centres-admin&amp;equip=<?= (int) $q['id_equip'] ?>">Modifier</a>
        <form method="post" action="index.php?page=centres-save"><?= $hidden('equip', $q['id_equip']) ?><button class="btn btn-danger btn-sm" name="do" value="delete">Supprimer</button></form></td></tr><?php endforeach; ?></table></div>
</section>
