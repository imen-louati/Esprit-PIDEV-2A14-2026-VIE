<?php $hidden = fn(string $type, $id) => '<input type="hidden" name="csrf_token" value="' . e($csrfToken) . '"><input type="hidden" name="type" value="' . $type . '"><input type="hidden" name="id" value="' . (int) $id . '">'; ?>
<div class="page-head"><div><h1>Catégories et articles</h1></div></div>
<section class="card">
    <h2><?= $editCat ? 'Modifier la catégorie' : 'Nouvelle catégorie' ?></h2>
    <form class="form" method="post" action="index.php?page=articles-save"><?= $hidden('cat', $editCat['id_cat'] ?? 0) ?>
        <div class="field"><label for="nom">Nom</label><input id="nom" name="nom" value="<?= e($editCat['nom'] ?? '') ?>"></div>
        <button class="btn btn-primary">Enregistrer la catégorie</button>
    </form>
    <div class="table-wrap"><table><?php foreach ($categories as $c): ?><tr><td><?= e($c['nom']) ?></td><td><?= (int) $c['total'] ?> article(s)</td>
        <td><a class="btn btn-ghost btn-sm" href="index.php?page=articles-admin&amp;cat=<?= (int) $c['id_cat'] ?>">Modifier</a>
        <form method="post" action="index.php?page=articles-save"><?= $hidden('cat', $c['id_cat']) ?><button class="btn btn-danger btn-sm" name="do" value="delete">Supprimer</button></form></td></tr><?php endforeach; ?></table></div>
</section>
<section class="card mt">
    <h2><?= $edit ? 'Modifier l’article' : 'Nouvel article' ?></h2>
    <form class="form" method="post" action="index.php?page=articles-save"><?= $hidden('art', $edit['id_art'] ?? 0) ?>
        <div class="field"><label for="id_cat">Catégorie</label><select id="id_cat" name="id_cat"><?php foreach ($categories as $c): ?><option value="<?= (int) $c['id_cat'] ?>" <?= ($edit['id_cat'] ?? 0) == $c['id_cat'] ? 'selected' : '' ?>><?= e($c['nom']) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="titre">Titre</label><input id="titre" name="titre" value="<?= e($edit['titre'] ?? '') ?>"></div>
        <div class="field"><label for="contenu">Contenu</label><textarea id="contenu" name="contenu" rows="8"><?= e($edit['contenu'] ?? '') ?></textarea></div>
        <button class="btn btn-primary">Enregistrer l’article</button>
    </form>
    <div class="table-wrap"><table><?php foreach ($articles as $a): ?><tr><td><?= e($a['titre']) ?></td><td><?= e($a['categorie']) ?></td>
        <td><a class="btn btn-ghost btn-sm" href="index.php?page=articles-admin&amp;id=<?= (int) $a['id_art'] ?>">Modifier</a>
        <form method="post" action="index.php?page=articles-save"><?= $hidden('art', $a['id_art']) ?><button class="btn btn-danger btn-sm" name="do" value="delete">Supprimer</button></form></td></tr><?php endforeach; ?></table></div>
</section>
