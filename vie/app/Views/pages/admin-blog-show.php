<?php
use App\Models\BlogModel;
use App\Core\SimilarityService;
use App\Models\ReactionModel;

$author = $blog['first_name'] . ' ' . $blog['last_name'];
$id = (int) $blog['id_blog'];
$statut = $blog['statut'];
$statutBadge = ['en_attente' => 'b-amber', 'publie' => 'b-green', 'refuse' => 'b-red'];
?>
<div class="page-head">
    <div>
        <h1><?php echo e($blog['titre']); ?></h1>
        <p>Par <?php echo e($author); ?> · envoyé le <?php echo e(formatDate($blog['created_at'], true)); ?></p>
    </div>
    <div class="page-actions">
        <a class="btn btn-ghost" href="index.php?page=admin-blogs">Retour à la liste</a>
        <a class="btn btn-blue" href="index.php?page=admin-blog-edit&amp;id=<?php echo $id; ?>"><svg class="ic"><use href="#i-note"/></svg>Modifier</a>
        <form method="post" action="index.php?page=admin-blog-delete" data-confirm="Supprimer définitivement ce blog, ses réactions et ses commentaires ? Cette action est irréversible.">
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <input type="hidden" name="id" value="<?php echo $id; ?>">
            <button class="btn btn-danger" type="submit"><svg class="ic"><use href="#i-trash"/></svg>Supprimer</button>
        </form>
    </div>
</div>

<section class="card blog-moderation">
    <div class="card-head">
        <h2>Validation</h2>
        <span class="badge <?php echo e($statutBadge[$statut]); ?>"><?php echo e(BlogModel::STATUT_LABELS[$statut]); ?></span>
    </div>

    <?php if ($statut === 'en_attente'): ?>
        <p class="blog-mod-text">Ce blog attend votre décision : il n'est pas encore visible par la communauté.</p>
    <?php elseif ($statut === 'publie'): ?>
        <p class="blog-mod-text">Ce blog est visible par la communauté. Vous pouvez encore le décliner pour le retirer du site.</p>
    <?php else: ?>
        <p class="blog-mod-text">Ce blog a été décliné et n'est pas visible par la communauté.
            <?php if (!empty($blog['raison_refus'])): ?><br><strong>Motif :</strong> <?php echo e($blog['raison_refus']); ?><?php endif; ?></p>
    <?php endif; ?>

    <div class="blog-mod-actions">
        <?php if ($statut !== 'publie'): ?>
            <form method="post" action="index.php?page=admin-blog-moderate">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                <input type="hidden" name="id" value="<?php echo $id; ?>">
                <input type="hidden" name="return" value="show">
                <input type="hidden" name="do" value="accept">
                <button class="btn btn-ok" type="submit"><svg class="ic"><use href="#i-check"/></svg>Accepter et publier</button>
            </form>
        <?php endif; ?>
        <?php if ($statut !== 'refuse'): ?>
            <form class="blog-decline" method="post" action="index.php?page=admin-blog-moderate" data-confirm="Décliner ce blog ? Il ne sera pas visible par la communauté.">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                <input type="hidden" name="id" value="<?php echo $id; ?>">
                <input type="hidden" name="return" value="show">
                <input type="hidden" name="do" value="decline">
                <label class="blog-sr" for="motif">Motif du refus</label>
                <input id="motif" type="text" name="motif" maxlength="255" placeholder="Motif du refus (facultatif)">
                <button class="btn btn-danger" type="submit"><svg class="ic"><use href="#i-x"/></svg>Décliner</button>
            </form>
        <?php endif; ?>
    </div>
</section>

<section class="card mt ia-panel">
    <div class="card-head">
        <div>
            <h2>Publications similaires</h2>
            <p>Analyse automatique du texte, calculée sur ce serveur (contenu, titre et mots-clés).</p>
        </div>
    </div>
    <?php if ($similar === []): ?>
        <div class="empty-inline">Aucune publication similaire (seuil : <?php echo (int) $ia['similarity_min']; ?> %). Ce blog semble original.</div>
    <?php else: ?>
        <?php if ($similar[0]['score']['global'] >= (int) $ia['similarity_duplicate']): ?>
            <div class="alert alert-warning" role="status">
                Doublon probable : ce blog ressemble à <?php echo (int) $similar[0]['score']['global']; ?> % à « <?php echo e($similar[0]['titre']); ?> ». Vérifiez avant de l'accepter.
            </div>
        <?php endif; ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Blog publié</th><th>Contenu</th><th>Titre</th><th>Mots-clés</th><th>Global</th><th class="td-end">Action</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($similar as $row): ?>
                        <?php
                        [$levelLabel, $levelClass] = SimilarityService::level($row['score']['global'], $ia);
                        $levelBadge = ['danger' => 'b-red', 'warn' => 'b-amber', 'info' => 'b-blue'][$levelClass];
                        ?>
                        <tr>
                            <td><strong><?php echo e($row['titre']); ?></strong><small class="blog-excerpt-cell">Par <?php echo e($row['first_name'] . ' ' . $row['last_name']); ?></small></td>
                            <td><?php echo (int) $row['score']['contenu']; ?> %</td>
                            <td><?php echo (int) $row['score']['titre']; ?> %</td>
                            <td><?php echo (int) $row['score']['mots_cles']; ?> %</td>
                            <td><strong><?php echo (int) $row['score']['global']; ?> %</strong> <span class="badge <?php echo e($levelBadge); ?>"><?php echo e($levelLabel); ?></span></td>
                            <td><div class="row-actions"><a class="btn btn-sm btn-blue" href="index.php?page=admin-blog-compare&amp;id=<?php echo $id; ?>&amp;with=<?php echo (int) $row['id_blog']; ?>">Comparer</a></div></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<div class="grid main-side mt">
    <section class="card">
        <div class="card-head">
            <div class="tags">
                <span class="badge <?php echo e(roleBadge($blog['auteur_role'])); ?>"><?php echo e(roleLabel($blog['auteur_role'])); ?></span>
            </div>
            <p>Blog #<?php echo $id; ?></p>
        </div>
        <div class="blog-text"><?php echo e($blog['contenu']); ?></div>
    </section>

    <aside class="card">
        <div class="card-head">
            <h2>Réactions</h2>
            <p><?php echo (int) $blog['nb_reactions']; ?> au total</p>
        </div>
        <div class="blog-chips">
            <?php foreach (ReactionModel::TYPES as $type => $label): ?>
                <span class="blog-chip"><?php echo e($label); ?> <strong><?php echo (int) $counts[$type]; ?></strong></span>
            <?php endforeach; ?>
        </div>
    </aside>
</div>

<section class="card mt">
    <div class="card-head">
        <div>
            <h2>Résumé de la discussion</h2>
            <p>Synthèse automatique des commentaires (calcul sur ce serveur).</p>
        </div>
    </div>
    <?php
    $anchorBase = 'index.php?page=admin-blog-show&id=' . $id;
    require __DIR__ . '/../partials/discussion_summary.php';
    ?>
</section>

<section class="card mt">
    <div class="card-head">
        <h2>Commentaires</h2>
        <p><?php echo (int) $blog['nb_commentaires']; ?> au total</p>
    </div>
    <?php if ($comments === []): ?>
        <div class="empty-inline">Aucun commentaire pour ce blog.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Auteur</th><th>Commentaire</th><th>Date</th><th class="td-end">Action</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($comments as $c): ?>
                        <?php $name = $c['first_name'] . ' ' . $c['last_name']; ?>
                        <tr>
                            <td><div class="person"><span class="avatar <?php echo e(avatarClass($c['auteur_role'])); ?>"><?php echo e(initials($name)); ?></span><div><strong><?php echo e($name); ?></strong><small><?php echo e(roleLabel($c['auteur_role'])); ?></small></div></div></td>
                            <td class="blog-text"><?php echo e($c['contenu']); ?></td>
                            <td><?php echo e(formatDate($c['created_at'], true)); ?></td>
                            <td>
                                <div class="row-actions">
                                    <form method="post" action="index.php?page=admin-comment-delete" data-confirm="Supprimer ce commentaire ?">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="id" value="<?php echo (int) $c['id_commentaire']; ?>">
                                        <input type="hidden" name="return" value="show">
                                        <input type="hidden" name="blog" value="<?php echo $id; ?>">
                                        <button class="btn btn-sm btn-danger" type="submit" aria-label="Supprimer le commentaire de <?php echo e($name); ?>"><svg class="ic"><use href="#i-trash"/></svg></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="card mt">
    <div class="card-head">
        <h2>Qui a réagi</h2>
        <p>Les 100 réactions les plus récentes</p>
    </div>
    <?php if ($reactors === []): ?>
        <div class="empty-inline">Aucune réaction pour ce blog.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Utilisateur</th><th>Réaction</th><th>Date</th><th class="td-end">Action</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($reactors as $r): ?>
                        <?php $name = $r['first_name'] . ' ' . $r['last_name']; ?>
                        <tr>
                            <td><div class="person"><span class="avatar <?php echo e(avatarClass($r['role'])); ?>"><?php echo e(initials($name)); ?></span><div><strong><?php echo e($name); ?></strong><small><?php echo e(roleLabel($r['role'])); ?></small></div></div></td>
                            <td><?php echo e(ReactionModel::TYPES[$r['type']]); ?></td>
                            <td><?php echo e(formatDate($r['created_at'], true)); ?></td>
                            <td>
                                <div class="row-actions">
                                    <form method="post" action="index.php?page=admin-reaction-delete" data-confirm="Supprimer cette réaction ?">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="id" value="<?php echo (int) $r['id_reaction']; ?>">
                                        <button class="btn btn-sm btn-danger" type="submit" aria-label="Supprimer la réaction de <?php echo e($name); ?>"><svg class="ic"><use href="#i-trash"/></svg></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
