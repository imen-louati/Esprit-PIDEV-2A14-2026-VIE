<?php
use App\Models\ReactionModel;

$author = $blog['first_name'] . ' ' . $blog['last_name'];
$id = (int) $blog['id_blog'];
$statut = $blog['statut'];

// Métiers IA : langue affichée, voix du navigateur de secours, lien vers l'original
$shownLang = $version['langue'];
$dir = $shownLang === 'ar' ? 'rtl' : 'ltr';
$voices = ['fr' => 'fr-FR', 'ar' => 'ar-SA', 'en' => 'en-US'];
$audioLang = $version['traduit'] ? $shownLang : '';
$baseUrl = 'index.php?page=blog-show&amp;id=' . $id;
$langQuery = $version['traduit'] ? '&amp;lang=' . e($shownLang) : '';
$summaryOn = $blogSummary !== null;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <?php require_once __DIR__ . '/../../../includes/head.php'; ?>
</head>
<body>
    <div class="page-bg" aria-hidden="true"></div>
    <?php require_once __DIR__ . '/../../../includes/navbar.php'; ?>

    <main>
        <section class="section blog-page">
            <div class="container">
                <?php foreach ($flashes as $flash): ?>
                    <div class="alert alert-<?php echo e($flash['type']); ?>" role="alert"><?php echo e($flash['message']); ?></div>
                <?php endforeach; ?>

                <?php if ($statut === 'en_attente'): ?>
                    <div class="alert alert-info" role="status">
                        <?php echo $isOwner
                            ? 'Votre blog est en attente de validation par l\'administrateur. Les autres utilisateurs ne le voient pas encore.'
                            : 'Ce blog est en attente de validation : il n\'est visible que par son auteur et par l\'administrateur.'; ?>
                    </div>
                <?php elseif ($statut === 'refuse'): ?>
                    <div class="alert alert-warning" role="status">
                        <?php echo $isOwner ? 'Votre blog a été refusé par l\'administrateur.' : 'Ce blog a été refusé : il n\'est visible que par son auteur et par l\'administrateur.'; ?>
                        <?php if (!empty($blog['raison_refus'])): ?><br><strong>Motif :</strong> <?php echo e($blog['raison_refus']); ?><?php endif; ?>
                        <?php if ($isOwner): ?><br>Modifiez-le pour le soumettre à nouveau.<?php endif; ?>
                    </div>
                <?php endif; ?>

                <a class="blog-back" href="index.php?page=blog">← Tous les blogs</a>

                <article class="blog-article glass">
                    <div class="blog-tags">
                        <span class="blog-tag"><?php echo e(roleLabel($blog['auteur_role'])); ?></span>
                    </div>
                    <div id="blog-reading" lang="<?php echo e($shownLang); ?>" dir="<?php echo e($dir); ?>">
                        <h1 id="blog-reading-title"><?php echo e($version['titre']); ?></h1>
                    </div>
                    <p class="blog-meta">Par <?php echo e($author); ?> · <?php echo e(formatDate($blog['created_at'], true)); ?></p>

                    <?php if ($user === null): ?>
                        <p class="ia-note"><a href="index.php?page=login">Connectez-vous</a> pour traduire cette publication (français, arabe, anglais) et l'écouter.</p>
                    <?php else: ?>
                        <div class="ia-toolbar">
                            <div class="ia-lang" role="group" aria-label="Langue d'affichage">
                                <a class="ia-chip<?php echo $version['traduit'] ? '' : ' is-active'; ?>" href="<?php echo $baseUrl; ?>">Original · <?php echo e($languages[$version['original']] ?? ''); ?></a>
                                <?php foreach ($languages as $code => $label): ?>
                                    <?php if ($code === $version['original']) { continue; } ?>
                                    <a class="ia-chip<?php echo ($version['traduit'] && $shownLang === $code) ? ' is-active' : ''; ?>" href="<?php echo $baseUrl . '&amp;lang=' . e($code); ?>" hreflang="<?php echo e($code); ?>">🌐 <?php echo e($label); ?></a>
                                <?php endforeach; ?>
                            </div>

                            <?php if ($canSummarize): ?>
                                <a class="ia-chip ia-chip-summary<?php echo $summaryOn ? ' is-active' : ''; ?>" href="<?php echo $baseUrl . $langQuery . ($summaryOn ? '' : '&amp;resume=1'); ?>" aria-pressed="<?php echo $summaryOn ? 'true' : 'false'; ?>"><?php echo $summaryOn ? '✨ Masquer le résumé' : '✨ Résumer ce blog'; ?></a>
                            <?php endif; ?>

                            <div class="ia-audio" data-mode="<?php echo $ttsCloud ? 'cloud' : 'browser'; ?>"
                                 data-src="index.php?page=blog-audio&amp;id=<?php echo $id; ?>&amp;lang=<?php echo e($audioLang); ?>"
                                 data-voice="<?php echo e($voices[$shownLang] ?? 'fr-FR'); ?>">
                                <button class="btn btn-ghost btn-sm" type="button" data-ia-play>🔊 Écouter</button>
                                <label class="blog-sr" for="ia-rate">Vitesse de lecture</label>
                                <select id="ia-rate" data-ia-rate>
                                    <option value="0.8">0,8×</option>
                                    <option value="1" selected>1×</option>
                                    <option value="1.25">1,25×</option>
                                    <option value="1.5">1,5×</option>
                                </select>
                                <span class="ia-status" role="status" aria-live="polite"></span>
                            </div>
                        </div>

                        <?php if ($version['traduit']): ?>
                            <p class="ia-note">Traduit automatiquement de <?php echo e($languages[$version['source']] ?? strtoupper((string) $version['source'])); ?> vers <?php echo e($languages[$shownLang]); ?> (<?php echo e($version['fournisseur']); ?>). La traduction peut contenir des erreurs. <a href="<?php echo $baseUrl; ?>">Voir l'original</a></p>
                        <?php elseif ($requestedLang !== '' && $version['erreur'] !== null): ?>
                            <p class="ia-note"><?php echo e($version['erreur']); ?></p>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php if ($blogSummary !== null): ?>
                        <?php $isAi = $blogSummary['fournisseur'] !== 'local'; ?>
                        <section class="ia-summary" aria-labelledby="ia-summary-title" lang="<?php echo e($shownLang); ?>" dir="<?php echo e($dir); ?>">
                            <header>
                                <h2 id="ia-summary-title">✨ Résumé du blog</h2>
                                <span class="ia-badge"><?php echo $isAi ? 'IA · ' . e($blogSummary['fournisseur']) : 'Extraction automatique'; ?></span>
                            </header>
                            <p><?php echo e($blogSummary['resume']); ?></p>
                            <?php if ($blogSummary['points'] !== []): ?>
                                <ul>
                                    <?php foreach ($blogSummary['points'] as $point): ?>
                                        <li><?php echo e($point); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                            <small>
                                <?php if ($isAi): ?>
                                    Résumé généré par une intelligence artificielle : il peut contenir des erreurs et ne remplace pas la lecture du témoignage.
                                <?php elseif ($blogSummaryAi): ?>
                                    Le service d'IA est indisponible pour le moment : voici les phrases les plus représentatives du texte.
                                <?php else: ?>
                                    Phrases les plus représentatives du texte (sans IA). Un résumé rédigé par une IA s'active en ajoutant une clé Gemini dans la configuration.
                                <?php endif; ?>
                            </small>
                        </section>
                    <?php endif; ?>

                    <div class="blog-text" id="blog-reading-text" lang="<?php echo e($shownLang); ?>" dir="<?php echo e($dir); ?>"><?php echo e($version['contenu']); ?></div>

                    <?php if ($isOwner): ?>
                        <div class="blog-owner-actions">
                            <a class="btn btn-ghost btn-sm" href="index.php?page=blog-edit&amp;id=<?php echo $id; ?>">Modifier</a>
                            <form method="post" action="index.php?page=blog-delete" data-confirm="Supprimer définitivement ce blog, ses réactions et ses commentaires ?">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="id" value="<?php echo $id; ?>">
                                <button class="btn btn-danger btn-sm" type="submit">Supprimer</button>
                            </form>
                        </div>
                    <?php endif; ?>
                </article>

                <?php if ($similar !== []): ?>
                    <section class="blog-similar glass" aria-labelledby="similar-title">
                        <h2 id="similar-title">Publications similaires</h2>
                        <p class="react-note">Des témoignages qui ressemblent à celui-ci, repérés automatiquement.</p>
                        <div class="ia-similar-list">
                            <?php foreach ($similar as $row): ?>
                                <a class="ia-similar" href="index.php?page=blog-show&amp;id=<?php echo (int) $row['id_blog']; ?>">
                                    <span><strong><?php echo e($row['titre']); ?></strong><small>Par <?php echo e($row['first_name'] . ' ' . $row['last_name']); ?></small></span>
                                    <span class="ia-pct" title="Ressemblance globale"><?php echo (int) $row['score']['global']; ?> %</span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>

                <?php if ($isPublished): ?>
                    <section class="blog-reactions glass" aria-labelledby="reactions-title">
                        <h2 id="reactions-title">Réactions</h2>

                        <div class="react-bar">
                            <?php foreach (ReactionModel::TYPES as $type => $label): ?>
                                <?php if ($canReact): ?>
                                    <form method="post" action="index.php?page=react">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="id_blog" value="<?php echo $id; ?>">
                                        <input type="hidden" name="type" value="<?php echo e($type); ?>">
                                        <button class="react-btn<?php echo $myReaction === $type ? ' is-active' : ''; ?>" type="submit" aria-pressed="<?php echo $myReaction === $type ? 'true' : 'false'; ?>">
                                            <?php echo e($label); ?> <strong><?php echo (int) $counts[$type]; ?></strong>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="react-btn"><?php echo e($label); ?> <strong><?php echo (int) $counts[$type]; ?></strong></span>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>

                        <?php if ($user === null): ?>
                            <p class="react-note"><a href="index.php?page=login">Connectez-vous</a> pour réagir et commenter.</p>
                        <?php elseif ($isOwner): ?>
                            <p class="react-note">Vous ne pouvez pas réagir à votre propre blog, mais vous pouvez répondre aux commentaires.</p>
                        <?php else: ?>
                            <p class="react-note">Cliquez sur votre réaction une seconde fois pour la retirer.</p>
                        <?php endif; ?>

                        <?php if ($reactors !== []): ?>
                            <div class="react-list">
                                <?php foreach ($reactors as $r): ?>
                                    <span><strong><?php echo e($r['first_name'] . ' ' . $r['last_name']); ?></strong> · <?php echo e(ReactionModel::TYPES[$r['type']]); ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </section>

                    <section class="blog-summary glass" id="resume" aria-labelledby="summary-title">
                        <h2 id="summary-title">Résumé de la discussion</h2>
                        <?php
                        $anchorBase = 'index.php?page=blog-show&id=' . $id;
                        require __DIR__ . '/../partials/discussion_summary.php';
                        ?>
                    </section>

                    <section class="blog-comments glass" id="commentaires" aria-labelledby="comments-title">
                        <h2 id="comments-title">Commentaires <span class="blog-count"><?php echo count($comments); ?></span></h2>

                        <?php if ($canComment): ?>
                            <form class="comment-form" method="post" action="index.php?page=comment-create" data-validate novalidate>
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="id_blog" value="<?php echo $id; ?>">
                                <div class="field">
                                    <label class="blog-sr" for="commentaire">Votre commentaire</label>
                                    <textarea id="commentaire" name="contenu" rows="3" minlength="2" maxlength="1000" placeholder="Écrivez un commentaire…" required></textarea>
                                </div>
                                <p class="comment-notice">Pour mieux soutenir la communauté, les commentaires sont analysés automatiquement : ceux qui expriment une détresse peuvent être lus par un modérateur ou un professionnel habilité. Ce n'est pas un diagnostic, et le site n'est pas surveillé en continu.</p>
                                <div class="comment-form-foot">
                                    <button class="btn btn-primary btn-sm" type="submit">Commenter</button>
                                </div>
                            </form>
                        <?php else: ?>
                            <p class="react-note"><a href="index.php?page=login">Connectez-vous</a> pour écrire un commentaire.</p>
                        <?php endif; ?>

                        <?php if ($comments === []): ?>
                            <p class="comment-empty">Aucun commentaire pour le moment. Soyez le premier à répondre.</p>
                        <?php else: ?>
                            <div class="comment-list">
                                <?php foreach ($comments as $c): ?>
                                    <?php
                                    $cName = $c['first_name'] . ' ' . $c['last_name'];
                                    $cMine = $userId !== 0 && $userId === (int) $c['id_auteur'];
                                    $cCanDelete = $cMine || $isOwner || $isAdmin;
                                    ?>
                                    <article class="comment" id="comment-<?php echo (int) $c['id_commentaire']; ?>">
                                        <span class="comment-avatar" aria-hidden="true"><?php echo e(initials($cName)); ?></span>
                                        <div class="comment-body">
                                            <div class="comment-bubble">
                                                <strong><?php echo e($cName); ?></strong>
                                                <span class="blog-tag"><?php echo e(roleLabel($c['auteur_role'])); ?></span>
                                                <p class="blog-text"><?php echo e($c['contenu']); ?></p>
                                            </div>
                                            <div class="comment-meta">
                                                <span><?php echo e(formatDate($c['created_at'], true)); ?><?php echo $c['updated_at'] !== $c['created_at'] ? ' · modifié' : ''; ?></span>
                                                <?php if ($cMine): ?>
                                                    <a class="comment-link" href="index.php?page=comment-edit&amp;id=<?php echo (int) $c['id_commentaire']; ?>">Modifier</a>
                                                <?php endif; ?>
                                                <?php if ($cCanDelete): ?>
                                                    <form class="comment-inline" method="post" action="index.php?page=comment-delete" data-confirm="Supprimer ce commentaire ?">
                                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                                        <input type="hidden" name="id" value="<?php echo (int) $c['id_commentaire']; ?>">
                                                        <button class="comment-link" type="submit">Supprimer</button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </section>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
    <?php require_once __DIR__ . '/../../../includes/scripts.php'; ?>
    <script src="assets/js/forms.js"></script>
    <script src="assets/js/ia.js"></script>
</body>
</html>
