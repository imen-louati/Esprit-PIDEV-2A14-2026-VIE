<p><a class="btn btn-ghost btn-sm" href="index.php?page=articles">Retour aux articles</a></p>
<article class="card">
    <span class="badge b-blue"><?= e($a['categorie']) ?></span>
    <h1><?= e($a['titre']) ?></h1>
    <p class="muted"><?= e($a['auteur'] ?: 'Équipe VIE') ?>, <?= e(formatDate($a['created_at'])) ?>, <?= max(1, (int) ceil(count(preg_split('/\s+/u', $a['contenu'])) / 200)) ?> min de lecture</p>
    <p><?= nl2br(e($a['contenu'])) ?></p>
</article>
<?php if ($reco !== []): ?>
<h2 class="mt">À lire ensuite</h2>
<div class="grid cols-3">
    <?php foreach ($reco as $r): ?><article class="card"><h3><a href="index.php?page=article&amp;id=<?= (int) $r['id_art'] ?>"><?= e($r['titre']) ?></a></h3><p class="muted"><?= e($r['raison']) ?></p></article><?php endforeach; ?>
</div>
<?php endif; ?>
