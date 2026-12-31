<?php
use App\Models\AlertModel;
use App\Models\BlogModel;

$isBlog = $alert['type'] === 'blog';
$name = $alert['first_name'] . ' ' . $alert['last_name'];
$niveau = $alert['niveau'];
$ringColor = ['urgent' => 'var(--red)', 'eleve' => 'var(--amber)', 'moyen' => 'var(--blue)'][$niveau] ?? 'var(--muted)';
$num = static fn ($v): string => rtrim(rtrim(number_format((float) $v, 1, ',', ''), '0'), ',');
$parts = [
    ['emotions', 'Émotions détectées', 45],
    ['expressions', 'Expressions repérées', 40],
    ['contexte', 'Contexte (première personne, intensité, durée, répétition)', 15],
    ['protection', 'Signes positifs dans le message', 15],
];
?>
<div class="page-head">
    <div>
        <h1>Signalement de <?php echo e($name); ?></h1>
        <p><?php echo e(roleLabel($alert['auteur_role'])); ?> · signalé le <?php echo e(formatDate($alert['created_at'], true)); ?></p>
    </div>
    <div class="page-actions">
        <a class="btn btn-ghost" href="index.php?page=alerts">Retour à la liste</a>
        <a class="btn btn-blue" href="mailto:<?php echo e($alert['email']); ?>"><svg class="ic"><use href="#i-mail"/></svg>Écrire à <?php echo e($alert['first_name']); ?></a>
    </div>
</div>

<div class="grid main-side">
    <div class="stack">
        <section class="card">
            <div class="card-head">
                <h2><?php echo e(AlertModel::TYPES[$alert['type']]); ?></h2>
                <?php if ($isBlog && $role === 'admin' && $alert['contenu'] !== null): ?>
                    <a class="link" href="index.php?page=admin-blog-show&amp;id=<?php echo (int) $alert['page_blog']; ?>">Ouvrir la fiche du blog</a>
                <?php elseif ($alert['blog_statut'] === 'publie'): ?>
                    <a class="link" href="index.php?page=blog-show&amp;id=<?php echo (int) $alert['page_blog']; ?><?php echo $isBlog ? '' : '#comment-' . (int) $alert['id_commentaire']; ?>"><?php echo $isBlog ? 'Voir le blog' : 'Voir dans la discussion'; ?></a>
                <?php endif; ?>
            </div>
            <?php if ($alert['contenu'] === null): ?>
                <div class="empty-inline"><?php echo $isBlog ? 'Le blog' : 'Le commentaire'; ?> a été supprimé : son texte n'est pas conservé. Le suivi reste possible.</div>
            <?php else: ?>
                <?php if ((int) $alert['contenu_modifie'] === 1): ?>
                    <div class="alert alert-warning"><span>Ce texte a été modifié depuis le signalement. La priorité affichée est celle du texte d'origine.</span></div>
                <?php endif; ?>
                <blockquote class="alert-quote blog-text" dir="auto"><?php foreach ($segments as $s): ?><?php if ($s['categorie'] === null): ?><?php echo e($s['texte']); ?><?php else: ?><mark class="alert-mark" title="<?php echo e(AlertModel::CATEGORIES[$s['categorie']] ?? ''); ?>"><?php echo e($s['texte']); ?></mark><?php endif; ?><?php endforeach; ?></blockquote>
                <p class="blog-excerpt-cell"><?php if ($isBlog): ?>Statut : <?php echo e(BlogModel::STATUT_LABELS[$alert['blog_statut']] ?? ''); ?>, écrit le <?php else: ?>Sous le blog « <?php echo e($alert['titre']); ?> », <?php endif; ?><?php echo e(formatDate($alert['ecrit_le'], true)); ?></p>
            <?php endif; ?>
            <?php if ($expressions !== []): ?>
                <div class="alert-tags">
                    <?php foreach (array_unique(array_column($expressions, 'categorie')) as $cat): ?>
                        <span class="badge b-pink"><?php echo e(AlertModel::CATEGORIES[$cat] ?? $cat); ?></span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="card">
            <div class="card-head"><div><h2>Pourquoi ce score</h2><p>Analyse : <?php echo $alert['source'] === 'local' ? 'lexique local, sans API' : 'API ' . e($alert['source']) . ' et lexique local'; ?></p></div></div>
            <div class="alert-bars">
                <?php foreach ($parts as [$key, $label, $max]): ?>
                    <?php $value = (float) ($detail[$key] ?? 0); ?>
                    <?php if ($key === 'protection' && $value == 0) { continue; } ?>
                    <div class="alert-bar"><span><?php echo e($label); ?></span><span class="ds-bar"><i style="width:<?php echo (int) round(abs($value) / $max * 100); ?>%"></i></span><strong><?php echo ($value > 0 ? '+' : ($value < 0 ? '−' : '')) . $num(abs($value)); ?></strong></div>
                <?php endforeach; ?>
            </div>
            <?php if ((int) ($detail['plancher'] ?? 0) > 0): ?>
                <p class="alert-floor">Le score est relevé à <?php echo (int) $detail['plancher']; ?> : une expression sensible impose une priorité minimale.</p>
            <?php endif; ?>

            <?php if ($emotions !== []): ?>
                <h3 class="alert-sub">Intensité des émotions</h3>
                <div class="alert-bars">
                    <?php foreach ($emotions as $key => $value): ?>
                        <div class="alert-bar"><span><?php echo e(AlertModel::EMOTIONS[$key] ?? $key); ?></span><span class="ds-bar"><i style="width:<?php echo (int) round((float) $value * 100); ?>%"></i></span><strong><?php echo (int) round((float) $value * 100); ?> %</strong></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <div class="stack">
        <section class="card">
            <div class="alert-priority">
                <div class="ia-ring" style="--p:<?php echo (int) $alert['score']; ?>;--c:<?php echo $ringColor; ?>" role="img" aria-label="Score de priorité : <?php echo (int) $alert['score']; ?> sur 100"><span><?php echo (int) $alert['score']; ?></span></div>
                <div>
                    <small>Priorité de lecture</small>
                    <span class="badge <?php echo e(AlertModel::NIVEAU_BADGES[$niveau]); ?>"><?php echo e(AlertModel::NIVEAUX[$niveau]); ?></span>
                    <small>Indice de confiance</small>
                    <strong><?php echo (int) $alert['confiance']; ?> %</strong>
                </div>
            </div>
            <h3 class="alert-sub">Recommandation</h3>
            <p><?php echo e(AlertModel::RECOMMANDATIONS[$niveau]); ?></p>
            <p class="alert-disclaimer">Repérage automatique qui peut se tromper. Ce n'est ni un diagnostic, ni une évaluation de la dangerosité : votre lecture décide.</p>
        </section>

        <section class="card">
            <div class="card-head">
                <div><h2>Suivi</h2><?php if ($alert['mod_first'] !== null): ?><p>Dernière mise à jour par <?php echo e($alert['mod_first'] . ' ' . $alert['mod_last']); ?>, <?php echo e(formatDate($alert['updated_at'], true)); ?></p><?php endif; ?></div>
                <span class="badge <?php echo e(AlertModel::STATUT_BADGES[$alert['statut']]); ?>"><?php echo e(AlertModel::STATUTS[$alert['statut']]); ?></span>
            </div>
            <form class="alert-follow" method="post" action="index.php?page=alert-update">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                <input type="hidden" name="id" value="<?php echo (int) $alert['id_signalement']; ?>">
                <div class="field">
                    <label for="statut">Statut</label>
                    <select id="statut" name="statut">
                        <?php foreach (AlertModel::STATUTS as $value => $label): ?>
                            <option value="<?php echo e($value); ?>" <?php echo ($alert['statut'] === 'nouveau' ? 'en_cours' : $alert['statut']) === $value ? 'selected' : ''; ?>><?php echo e($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="note">Note interne</label>
                    <textarea id="note" name="note" maxlength="2000" placeholder="Visible seulement par l'équipe habilitée"><?php echo e($alert['note']); ?></textarea>
                </div>
                <button class="btn btn-primary btn-block" type="submit">Enregistrer le suivi</button>
            </form>
        </section>
    </div>
</div>
