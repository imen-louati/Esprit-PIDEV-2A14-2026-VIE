<?php
/**
 * Résumé intelligent d'une discussion (métier IA, calcul local).
 * Variables : $summary (tableau de DiscussionSummaryService ou null), $comments, $ia, $anchorBase (préfixe des liens vers les commentaires, '' si absent).
 */
use App\Models\ReactionModel;

$anchorBase = $anchorBase ?? '';
$min = (int) ($ia['summary_min_comments'] ?? 3);
?>
<?php if ($summary === null): ?>
    <p class="ds-hint">Le résumé automatique de la discussion apparaît à partir de <?php echo $min; ?> commentaires (<?php echo count($comments); ?> pour l'instant).</p>
<?php else: ?>
    <div class="ds">
        <p class="ds-text"><?php echo e($summary['texte']); ?></p>

        <ul class="ds-facts">
            <li><strong><?php echo (int) $summary['nb_commentaires']; ?></strong> commentaires</li>
            <li><strong><?php echo (int) $summary['nb_participants']; ?></strong> participants</li>
            <li>du <strong><?php echo e(formatDate($summary['premier'])); ?></strong> au <strong><?php echo e(formatDate($summary['dernier'])); ?></strong></li>
            <?php if ($summary['plus_actif'] !== null): ?>
                <li>Plus actif : <strong><?php echo e($summary['plus_actif']['nom']); ?></strong> (<?php echo (int) $summary['plus_actif']['n']; ?>)</li>
            <?php endif; ?>
            <?php foreach ($summary['roles'] as $role => $nb): ?>
                <li><?php echo e(roleLabel($role)); ?> : <strong><?php echo (int) $nb; ?></strong></li>
            <?php endforeach; ?>
        </ul>

        <?php if ($summary['themes'] !== []): ?>
            <div class="ds-block">
                <h3>Thèmes qui reviennent</h3>
                <div class="ds-themes">
                    <?php foreach ($summary['themes'] as $t): ?>
                        <span class="ds-theme" title="Présent dans <?php echo (int) $t['commentaires']; ?> commentaire(s)"><?php echo e($t['mot']); ?> <small><?php echo (int) $t['commentaires']; ?></small></span>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="ds-block">
            <h3>Ton de la discussion</h3>
            <div class="ds-tones">
                <?php foreach ($summary['tons'] as $key => $t): ?>
                    <div class="ds-tone<?php echo $key === $summary['ton_dominant'] ? ' is-main' : ''; ?>">
                        <span><?php echo e(ucfirst($t['label'])); ?></span>
                        <span class="ds-bar" role="img" aria-label="<?php echo (int) $t['pourcentage']; ?> %"><i style="width: <?php echo (int) $t['pourcentage']; ?>%"></i></span>
                        <strong><?php echo (int) $t['pourcentage']; ?> %</strong>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if ($summary['points_cles'] !== []): ?>
            <div class="ds-block">
                <h3>Points clés</h3>
                <ul class="ds-points">
                    <?php foreach ($summary['points_cles'] as $p): ?>
                        <li>
                            <q><?php echo e($p['texte']); ?></q>
                            <small>— <a href="<?php echo e($anchorBase); ?>#comment-<?php echo (int) $p['id_commentaire']; ?>"><?php echo e($p['auteur']); ?></a>, <?php echo e(roleLabel($p['role'])); ?></small>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($summary['reaction_dominante'] !== null): ?>
            <p class="ds-foot">Réaction la plus donnée au blog : <strong><?php echo e($summary['reaction_dominante']['libelle']); ?></strong> (<?php echo (int) $summary['reaction_dominante']['nombre']; ?> sur <?php echo (int) $summary['nb_reactions']; ?>).</p>
        <?php endif; ?>
        <p class="ds-foot ds-note">Résumé généré automatiquement à partir des commentaires, sans service externe. Il peut manquer de nuance.</p>
    </div>
<?php endif; ?>
