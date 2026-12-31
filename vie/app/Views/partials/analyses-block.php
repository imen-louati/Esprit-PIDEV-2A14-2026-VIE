<?php
// Analyses jointes à un diagnostic.
// Variables attendues : $list (analyses du diagnostic), $diagId, $role, $csrfToken.
?>
<?php if ($list !== [] || $role === 'patient'): ?>
    <div class="analysis-block">
        <small class="muted">Analyses<?php echo $list !== [] ? ' (' . count($list) . ')' : ''; ?></small>
        <?php if ($list === []): ?>
            <p class="muted">Aucune analyse jointe.</p>
        <?php else: ?>
            <ul class="analysis-list">
                <?php foreach ($list as $a): ?>
                    <li>
                        <span class="analysis-name"><svg class="ic"><use href="#i-doc"/></svg><strong><?php echo e($a['title']); ?></strong>
                            <span class="muted"><?php echo e(formatDate($a['created_at'])); ?> · <?php echo e(formatFileSize((int) $a['size_bytes'])); ?></span></span>
                        <span class="analysis-actions">
                            <a class="btn btn-sm btn-soft" href="index.php?page=analyses-download&amp;id=<?php echo (int) $a['id']; ?>" target="_blank" rel="noopener">Ouvrir</a>
                            <a class="btn btn-sm btn-ghost" href="index.php?page=analyses-download&amp;id=<?php echo (int) $a['id']; ?>&amp;dl=1">Télécharger</a>
                            <?php if ($role === 'patient'): ?>
                                <form method="post" action="index.php?page=analyses-delete" data-confirm="Supprimer cette analyse ? Cette action est définitive.">
                                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                    <input type="hidden" name="id" value="<?php echo (int) $a['id']; ?>">
                                    <button class="btn btn-sm btn-danger" type="submit">Supprimer</button>
                                </form>
                            <?php endif; ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if ($role === 'patient'): ?>
            <details class="analysis-add">
                <summary class="btn btn-sm btn-soft"><svg class="ic"><use href="#i-plus"/></svg>Ajouter une analyse</summary>
                <form class="analysis-form" method="post" action="index.php?page=analyses-add" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <input type="hidden" name="diagnostic_id" value="<?php echo (int) $diagId; ?>">
                    <div class="field">
                        <label for="an-title-<?php echo (int) $diagId; ?>">Titre</label>
                        <input id="an-title-<?php echo (int) $diagId; ?>" name="title" type="text" minlength="3" maxlength="150" placeholder="Ex. Bilan sanguin de janvier" required>
                    </div>
                    <div class="field">
                        <label for="an-file-<?php echo (int) $diagId; ?>">Fichier</label>
                        <input id="an-file-<?php echo (int) $diagId; ?>" name="file" type="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required>
                        <p class="hint">PDF, JPG ou PNG, 5 Mo maximum. Votre médecin les voit ; vos proches aussi si vous activez « Analyses » dans Mon suivi.</p>
                    </div>
                    <button class="btn btn-sm btn-primary" type="submit">Ajouter</button>
                </form>
            </details>
        <?php endif; ?>
    </div>
<?php endif; ?>
