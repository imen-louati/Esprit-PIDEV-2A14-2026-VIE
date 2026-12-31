<div class="page-head"><div><h1>Articles</h1><p>Informations et sensibilisation par type de cancer</p></div></div>
<?php if ($reco !== []): ?>
<h2>Recommandés pour vous</h2>
<div class="grid cols-3">
    <?php foreach ($reco as $a): ?>
        <article class="card"><span class="badge b-pink"><?= e($a['raison']) ?></span>
            <h3><a href="index.php?page=article&amp;id=<?= (int) $a['id_art'] ?>"><?= e($a['titre']) ?></a></h3>
            <p class="muted"><?= e($a['categorie']) ?></p></article>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<section class="card mt">
    <form class="filters" method="get" action="index.php">
        <input type="hidden" name="page" value="articles">
        <div class="field"><label for="q">Recherche</label><input id="q" type="search" name="q" value="<?= e($f['q']) ?>"></div>
        <div class="field"><label for="cat">Catégorie</label><select id="cat" name="cat"><option value="0">Toutes</option>
            <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id_cat'] ?>" <?= $f['cat'] === (int) $c['id_cat'] ? 'selected' : '' ?>><?= e($c['nom']) ?> (<?= (int) $c['total'] ?>)</option><?php endforeach; ?>
        </select></div>
        <div class="field"><label for="tri">Trier par</label><select id="tri" name="tri">
            <?php foreach (['recent' => 'Plus récents', 'vues' => 'Plus lus', 'titre' => 'Titre'] as $k => $v): ?><option value="<?= $k ?>" <?= $f['tri'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?>
        </select></div>
        <div class="filters-actions"><button class="btn btn-blue">Filtrer</button></div>
    </form>
</section>
<?php if ($articles === []): ?><div class="empty-inline">Aucun article trouvé. Essayez une autre recherche.</div><?php endif; ?>
<?php foreach ($articles as $a): ?>
    <article class="card mt"><span class="badge b-blue"><?= e($a['categorie']) ?></span>
        <h3><a href="index.php?page=article&amp;id=<?= (int) $a['id_art'] ?>"><?= e($a['titre']) ?></a></h3>
        <p><?= e(mb_strimwidth($a['contenu'], 0, 180, '…')) ?></p>
        <p class="muted"><?= e(formatDate($a['created_at'])) ?>, <?= (int) $a['vues'] ?> vue(s)</p></article>
<?php endforeach; ?>
