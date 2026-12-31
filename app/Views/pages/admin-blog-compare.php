<?php
use App\Core\SimilarityService;

[$levelLabel, $levelClass] = SimilarityService::level($score['global'], $ia);
$levelBadge = ['danger' => 'b-red', 'warn' => 'b-amber', 'info' => 'b-blue'][$levelClass];
$idA = (int) $a['id_blog'];
$idB = (int) $b['id_blog'];
$rings = [
    ['Similarité du contenu', $score['contenu'], '#1E9E5C'],
    ['Similarité du titre', $score['titre'], '#2C92E5'],
    ['Mots-clés communs', $score['mots_cles'], '#6E4BD8'],
];
?>
<div class="page-head">
    <div>
        <h1>Comparaison de blogs</h1>
        <p>Analyse de similarité calculée sur ce serveur : contenu, titre et mots-clés.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-ghost" href="index.php?page=admin-blog-show&amp;id=<?php echo $idA; ?>">Retour au blog</a>
    </div>
</div>

<section class="card ia-results">
    <div class="card-head">
        <div>
            <h2>Résultats de l'analyse</h2>
            <p>Similarité globale : <strong><?php echo (int) $score['global']; ?> %</strong> (60 % contenu · 20 % titre · 20 % mots-clés)</p>
        </div>
        <span class="badge <?php echo e($levelBadge); ?>"><?php echo e($levelLabel); ?></span>
    </div>
    <div class="ia-rings">
        <?php foreach ($rings as [$label, $pct, $color]): ?>
            <div class="ia-ring-box">
                <strong><?php echo e($label); ?></strong>
                <div class="ia-ring" style="--p: <?php echo (int) $pct; ?>; --c: <?php echo e($color); ?>" role="img" aria-label="<?php echo e($label . ' : ' . (int) $pct . ' %'); ?>"><span><?php echo (int) $pct; ?>%</span></div>
                <small><i class="ia-dot" style="background: <?php echo e($color); ?>"></i> Commun : <?php echo (int) $pct; ?> %<br><i class="ia-dot ia-dot-off"></i> Différent : <?php echo 100 - (int) $pct; ?> %</small>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="card mt">
    <div class="card-head">
        <div>
            <h2>Analyse du contenu</h2>
            <p><mark class="ia-match">Surligné</mark> : phrases présentes dans les deux blogs.</p>
        </div>
    </div>
    <div class="ia-compare">
        <article class="ia-doc">
            <header>
                <small>Blog #<?php echo $idA; ?> · <?php echo e($a['first_name'] . ' ' . $a['last_name']); ?></small>
                <h3><?php echo e($a['titre']); ?></h3>
            </header>
            <div class="blog-text"><?php echo $htmlA; /* échappé par SimilarityService::highlight() */ ?></div>
        </article>
        <article class="ia-doc">
            <header>
                <small>Blog #<?php echo $idB; ?> · <?php echo e($b['first_name'] . ' ' . $b['last_name']); ?></small>
                <h3><?php echo e($b['titre']); ?></h3>
            </header>
            <div class="blog-text"><?php echo $htmlB; /* échappé par SimilarityService::highlight() */ ?></div>
        </article>
    </div>
</section>
