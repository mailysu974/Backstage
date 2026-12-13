<?php
$currentPage = $navPage ?? ($page ?? '');
$currentUser = isset($user) && is_array($user) ? $user : null;
$navigationCsrf = isset($csrf) && is_string($csrf) ? $csrf : '';
$logoPath = dirname(__DIR__, 2) . '/public/images/orpheopolis-mark.jpg';
$logoContents = file_get_contents($logoPath);
if ($logoContents === false) {
    throw new RuntimeException('Logo Orphéopolis introuvable : ' . $logoPath);
}
$logoSource = 'data:image/jpeg;base64,' . base64_encode($logoContents);
$escapeNavigation = static fn (mixed $value): string => htmlspecialchars(
    (string) $value,
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);
?>
<header class="shared-topbar">
    <div class="shared-topbar-inner">
        <a class="shared-brand" href="/" aria-label="Accueil Orphéopolis Backstage">
            <img class="shared-brand-logo" src="<?= $logoSource ?>" alt="Logo Orphéopolis">
            <span class="shared-brand-name">Orphéopolis<small>Backstage</small></span>
        </a>
        <nav class="shared-main-nav" aria-label="Navigation principale">
            <span>Actions solidaires</span>
            <a href="/" <?= in_array($currentPage, ['accueil', 'public-program'], true) ? 'aria-current="page"' : '' ?>>Accueil</a>
            <a href="/dashboard" <?= $currentPage === 'dashboard' ? 'aria-current="page"' : '' ?>>Tableau de bord</a>
            <?php if ($currentUser !== null): ?>
                <a href="/activities" <?= $currentPage === 'activities' || $currentPage === 'activity' ? 'aria-current="page"' : '' ?>>Activités</a>
                <a href="/events" <?= $currentPage === 'events' ? 'aria-current="page"' : '' ?>>Événements</a>
            <?php endif; ?>
            <a href="/equipment" <?= $currentPage === 'equipment' ? 'aria-current="page"' : '' ?>>Matériel</a>
            <?php if ($currentUser !== null): ?>
                <a class="shared-nav-button" href="/dashboard">
                    <?= $escapeNavigation($currentUser['role'] ?? 'Responsable') ?>
                </a>
                <form class="shared-logout-form" method="post" action="/logout">
                    <input type="hidden" name="csrf" value="<?= $escapeNavigation($navigationCsrf) ?>">
                    <button class="shared-logout-button" type="submit">Déconnexion</button>
                </form>
            <?php else: ?>
                <a class="shared-nav-button" href="/login" <?= $currentPage === 'login' ? 'aria-current="page"' : '' ?>>Responsable d'action</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
