<?php
$currentPage = $currentPage ?? 'dashboard';
$role = $role ?? '';
$unread = (int) ($unreadMessages ?? 0);

$menus = [
    'admin' => [
        ['dashboard', 'Dashboard', 'i-grid'],
        ['users', 'Users', 'i-users'],
        ['alimentation', 'Alimentation', 'i-pill'],
        ['points-vente', 'Points de vente', 'i-map'],
        ['stocks', 'Prix et stocks', 'i-grid'],
        ['commandes', 'Commandes', 'i-doc'],
        ['articles-admin', 'Gestion articles', 'i-doc'],
        ['articles', 'Articles', 'i-news'],
        ['centres-admin', 'Gestion centres', 'i-grid'],
        ['centres', 'Centres', 'i-heart'],
        ['admin-blogs', 'Blogs', 'i-news'],
        ['admin-reactions', 'Réactions', 'i-heart'],
        ['admin-comments', 'Commentaires', 'i-note'],
        ['alerts', 'Signalements', 'i-bell'],
        ['events', 'Événements', 'i-calendar'],
        ['sponsors', 'Sponsors', 'i-award'],
        ['donations', 'Dons', 'i-gift'],
        ['donations-analytics', 'Analyse des dons', 'i-pulse'],
        ['profile', 'Profil', 'i-user'],
    ],
    'medecin' => [
        ['doctor', 'Dashboard', 'i-grid'],
        ['appointments', 'RDV', 'i-calendar'],
        ['diagnostics', 'Diagnostics', 'i-pulse'],
        ['updates', 'Mises à jour', 'i-bell'],
        ['messages', 'Messages', 'i-mail'],
        ['community', 'Événements', 'i-calendar'],
        ['articles', 'Articles', 'i-news'],
        ['centres', 'Centres', 'i-grid'],
        ['blog', 'Blog', 'i-news'],
        ['alerts', 'Signalements', 'i-bell'],
        ['profile', 'Profil', 'i-user'],
    ],
    'patient' => [
        ['patient', 'Mon suivi', 'i-heart'],
        ['appointments', 'RDV', 'i-calendar'],
        ['diagnostics', 'Diagnostics', 'i-pulse'],
        ['updates', 'Mises à jour', 'i-bell'],
        ['messages', 'Messages', 'i-mail'],
        ['carte', 'Points de vente', 'i-map'],
        ['commandes', 'Mes commandes', 'i-doc'],
        ['community', 'Événements', 'i-calendar'],
        ['articles', 'Articles', 'i-news'],
        ['centres', 'Centres', 'i-grid'],
        ['blog', 'Blog', 'i-news'],
        ['profile', 'Profil', 'i-user'],
    ],
    'proche' => [
        ['proche', 'Proche', 'i-users'],
        ['appointments', 'RDV', 'i-calendar'],
        ['updates', 'Mises à jour', 'i-bell'],
        ['analyses', 'Analyses', 'i-doc'],
        ['messages', 'Messages', 'i-mail'],
        ['community', 'Événements', 'i-calendar'],
        ['articles', 'Articles', 'i-news'],
        ['centres', 'Centres', 'i-grid'],
        ['blog', 'Blog', 'i-news'],
        ['profile', 'Profil', 'i-user'],
    ],
];
$items = $menus[$role] ?? [];
// Signalements : lien visible seulement pour l'administrateur et les médecins habilités ($alertBadge = null sinon)
$alertBadge = $alertBadge ?? null;
if ($alertBadge === null) {
    $items = array_values(array_filter($items, static fn (array $item): bool => $item[0] !== 'alerts'));
}
$homeKey = $items !== [] ? $items[0][0] : 'login';
$activeKey = $currentPage === 'article' ? 'articles' : $currentPage;
if (in_array($currentPage, ['users-show', 'users-create', 'users-edit'], true)) {
    $activeKey = 'users';
}
if (in_array($currentPage, ['events-show', 'events-create', 'events-edit'], true)) {
    $activeKey = 'events';
}
if (in_array($currentPage, ['sponsors-create', 'sponsors-edit'], true)) {
    $activeKey = 'sponsors';
}
if (in_array($currentPage, ['event-view', 'event-propose', 'donate'], true)) {
    $activeKey = 'community';
}
if ($currentPage === 'donations-create') {
    $activeKey = 'donations';
}
?>
    <aside class="sidebar" aria-label="Navigation latérale">
        <a class="sidebar-logo" href="index.php?page=<?php echo e($homeKey); ?>" aria-label="VIE — accueil de l'espace">
            <img src="assets/img/logo-vie.png" alt="VIE">
        </a>
        <nav class="sidebar-nav">
            <ul>
                <?php foreach ($items as $item): ?>
                    <li>
                        <a class="<?php echo navActive($item[0], $activeKey); ?>" href="index.php?page=<?php echo e($item[0]); ?>" title="<?php echo e($item[1]); ?>">
                            <svg class="ic"><use href="#<?php echo e($item[2]); ?>"/></svg>
                            <span><?php echo e($item[1]); ?></span>
                            <?php if ($item[0] === 'messages' && $unread > 0): ?><b class="nav-badge"><?php echo $unread > 99 ? '99+' : $unread; ?></b><?php endif; ?>
                            <?php if ($item[0] === 'alerts' && $alertBadge > 0): ?><b class="nav-badge"><?php echo $alertBadge > 99 ? '99+' : (int) $alertBadge; ?><i class="blog-sr"> à lire</i></b><?php endif; ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
        <a class="sidebar-site" href="home.php" title="Voir le site public (sans vous déconnecter)">
            <svg class="ic"><use href="#i-eye"/></svg>
            <span>Site public</span>
        </a>
        <form class="sidebar-out-form" method="post" action="index.php?page=logout">
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <button class="sidebar-out" type="submit" title="Déconnexion">
                <svg class="ic"><use href="#i-logout"/></svg>
                <span>Quitter</span>
            </button>
        </form>
    </aside>
