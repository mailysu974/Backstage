<?php
/** @var string $page */
/** @var string $title */
/** @var ?array $user */
/** @var string $csrf */
/** @var bool $canManage */
$escapeSite = static fn (mixed $value): string => htmlspecialchars(
    (string) $value,
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> — Backstage</title>
    <?php require __DIR__ . '/partials/navigation-styles.php'; ?>
    <style>
        :root{--navy:#203d61;--blue:#2a7fb8;--red:#b31218;--yellow:#ffc622;--green:#1f7a4d;--paper:#f5f7fa;--border:#dfe6ec;--muted:#697b8c}
        *{box-sizing:border-box} body{margin:0;background:var(--paper);color:#26384a;font-family:"Segoe UI",Arial,sans-serif;line-height:1.55}
        a{color:var(--blue);text-decoration:none}.topbar{height:91px;background:#fff;border-bottom:3px solid var(--blue)}
        .topbar-inner{width:min(1180px,calc(100% - 40px));height:91px;margin:auto;display:flex;align-items:center;justify-content:space-between}
        .brand{display:flex;align-items:center;gap:10px;color:var(--navy);font-weight:800}.brand-logo{display:block;width:52px;height:48px;object-fit:contain}.brand-name{color:#b31218;font-size:1.08rem;line-height:1.1}.brand-name small{display:block;margin-top:3px;color:var(--navy);font-size:.72rem;font-weight:650}
        .main-nav{display:flex;align-items:center;gap:24px}.main-nav>a{color:var(--navy);font-size:.92rem;font-weight:700}.main-nav>a[aria-current="page"]{color:var(--blue)}
        .nav-user{min-height:44px;padding:9px 14px;border:1px solid #e3e8ed;border-radius:8px;background:#f8fafc;color:var(--navy);font-weight:700}
        main{width:min(1180px,calc(100% - 40px));margin:0 auto}.breadcrumb{padding:22px 0 10px;color:var(--muted);font-size:.86rem}
        .page-header{display:flex;align-items:flex-end;justify-content:space-between;margin:8px 0 22px}.page-header h1{margin:0;color:var(--navy);font-size:38px;letter-spacing:-.03em}
        .button,.logout-button{display:inline-flex;align-items:center;justify-content:center;min-height:42px;padding:8px 15px;border:0;border-radius:7px;background:var(--blue);color:#fff;font:inherit;font-weight:800;cursor:pointer}
        .logout-button{background:#fff;border:1px solid #b8c8d6;color:var(--navy)}
        .panel{overflow:hidden;margin-bottom:18px;border:1px solid var(--border);border-radius:10px;background:#fff}
        .panel-title{display:flex;align-items:center;justify-content:space-between;padding:16px 18px;border-bottom:1px solid var(--border)}
        .panel-title h2{margin:0;color:var(--navy);font-size:18px}table{width:100%;border-collapse:collapse}th,td{padding:13px 16px;border-bottom:1px solid var(--border);text-align:left}th{background:#edf3f7;color:var(--navy);font-size:.78rem;text-transform:uppercase}tr:last-child td{border-bottom:0}
        .badge{display:inline-flex;padding:5px 9px;border-radius:999px;background:#edf3f7;color:var(--navy);font-size:.78rem;font-weight:800}.badge.ready{background:#e7f4ec;color:var(--green)}.badge.warning{background:#fff5cf;color:#755800}.badge.danger{background:#fff4f2;color:#9c1c16}
        .cards{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin:12px 0 24px}.card{padding:18px;border:1px solid var(--border);border-radius:10px;background:#fff}.card strong{display:block;color:var(--navy);font-size:25px}.card span{color:var(--muted);font-size:.84rem}
        .progress{height:10px;margin-top:12px;border-radius:999px;background:#edf1f4;overflow:hidden}.progress>span{display:block;height:100%;border-radius:999px;background:var(--blue)}
        .info-grid{display:grid;grid-template-columns:2fr 1fr;gap:16px}.empty{padding:24px;text-align:center;color:var(--muted)}
        .flash{margin:12px 0;padding:12px 14px;border:1px solid #b8d7e8;border-radius:8px;background:#edf7fc;color:#204e69}
        .row-actions{display:flex;align-items:center;gap:8px;white-space:nowrap}.small-button{display:inline-flex;align-items:center;justify-content:center;min-height:34px;padding:5px 10px;border:1px solid #b8c8d6;border-radius:6px;background:#fff;color:var(--navy);font:inherit;font-size:.84rem;font-weight:750;cursor:pointer}.small-button.danger{border-color:#e4b7b3;color:#9c1c16}
        .inline-form{display:flex;align-items:center;gap:8px;flex-wrap:wrap;padding:14px 16px}.inline-form select,.inline-form input{min-height:38px;padding:7px 9px;border:1px solid #bccbd7;border-radius:6px;background:white;font:inherit}.inline-form label{font-size:.84rem;font-weight:700;color:var(--navy)}.inline-form .grow{flex:1;min-width:170px}.panel-body{padding:14px 16px}
        .list-filters{display:flex;align-items:flex-end;gap:12px;flex-wrap:wrap;margin:0 0 18px;padding:14px;border:1px solid var(--border);border-radius:10px;background:#fff}.list-filters label{display:grid;gap:5px;color:var(--navy);font-size:.82rem;font-weight:700}.list-filters input,.list-filters select{min-height:38px;max-width:220px;padding:7px 9px;border:1px solid #bccbd7;border-radius:6px;background:#fff;font:inherit}.filter-error{border-color:#ecc0bd;background:#fff4f2;color:#8f1d14}
        .prototype{margin:24px 0;padding:10px 14px;border-left:4px solid var(--blue);border-radius:6px;background:#edf7fc;color:#587086;font-size:.82rem}
        @media(max-width:820px){.topbar,.topbar-inner{height:auto;min-height:76px}.topbar-inner{padding:12px 0;align-items:flex-start;flex-direction:column}.main-nav{width:100%;overflow-x:auto;gap:12px}.page-header{align-items:flex-start;flex-direction:column}.cards,.info-grid{grid-template-columns:1fr}table{min-width:620px}.panel{overflow-x:auto}main{width:calc(100% - 24px)}}
    </style>
</head>
<body>
<?php require __DIR__ . '/partials/navigation.php'; ?>
<main>
    <?php if ($page !== 'accueil'): ?><div class="breadcrumb"><?= htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div><?php endif; ?>
    <?php if (($flash ?? null) !== null): ?><div class="flash" role="status"><?= htmlspecialchars((string) $flash, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div><?php endif; ?>
    <?php if ($page === 'accueil'): ?>
        <div class="page-header"><div><span style="color:#2a7fb8;font-weight:800;font-size:.78rem">PROCHAINE ACTION · 13 DÉC. 2026</span><h1>Préparer les actions solidaires d'Orphéopolis</h1></div></div>
        <p>Planifiez les activités, affectez les bénévoles sans conflit d'horaire et suivez le matériel prêt.</p>
        <div class="cards">
            <div class="card"><strong><?= count($activities ?? []) ?></strong><span>Activités suivies</span></div>
            <div class="card"><strong><?= (int) ($assignedVolunteerCount ?? 0) ?> / <?= (int) ($activeVolunteerCount ?? 0) ?></strong><span>Bénévoles affectés</span></div>
            <div class="card"><strong><?= (int) ($lateReturnCount ?? 0) ?></strong><span>Retour(s) de matériel en retard</span></div>
        </div>
        <section class="panel">
            <div class="panel-title"><h2>Actions solidaires à venir</h2><a class="button" href="/activities">Voir les activités</a></div>
            <?php foreach ($activities ?? [] as $activity): ?>
                <div style="display:flex;align-items:center;justify-content:space-between;padding:16px;border-bottom:1px solid #dfe6ec">
                    <div><strong style="color:#203d61"><?= htmlspecialchars((string) $activity['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong><div style="color:#697b8c;font-size:.84rem"><?= htmlspecialchars((string) $activity['starts_at'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> — <?= htmlspecialchars((string) $activity['location'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div></div>
                    <span class="badge <?= in_array($activity['preparation_status'], ['READY', 'PUBLISHED'], true) ? 'ready' : ($activity['preparation_status'] === 'TO_REVIEW' ? 'danger' : 'warning') ?>"><?= htmlspecialchars((string) $activity['preparation_label'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                    <a href="/activities/<?= (int) $activity['id'] ?>">Ouvrir →</a>
                </div>
            <?php endforeach; ?>
        </section>
    <?php elseif ($page === 'events'): ?>
        <div class="page-header"><h1>Événements</h1><?php if ($canManage): ?><a class="button" href="/manage/events/new">Ajouter un événement</a><?php endif; ?></div>
        <?php if ($filterError !== null): ?><p class="flash filter-error" role="alert"><?= $escapeSite($filterError) ?></p><?php endif; ?>
        <form class="list-filters" method="get" action="/events" aria-label="Filtres des événements">
            <label>Rechercher<input type="search" name="q" value="<?= $escapeSite($filters['q']) ?>" placeholder="Nom ou description"></label>
            <label>État<select name="status"><option value="">Tous les états</option><?php foreach ($statusOptions as $value => $label): ?><option value="<?= $escapeSite($value) ?>" <?= $filters['status'] === $value ? 'selected' : '' ?>><?= $escapeSite($label) ?></option><?php endforeach; ?></select></label>
            <label>À partir du<input type="date" name="from" value="<?= $escapeSite($filters['from'] ?? '') ?>"></label>
            <label>Jusqu’au<input type="date" name="to" value="<?= $escapeSite($filters['to'] ?? '') ?>"></label>
            <label>Trier par<select name="sort"><?php foreach ($sortOptions as $value => $label): ?><option value="<?= $escapeSite($value) ?>" <?= $filters['sort'] === $value ? 'selected' : '' ?>><?= $escapeSite($label) ?></option><?php endforeach; ?></select></label>
            <button class="small-button" type="submit">Filtrer</button><a class="small-button" href="/events">Effacer</a>
        </form>
        <section class="panel"><table><thead><tr><th>Événement</th><th>Période</th><th>Activités</th><th>État</th><?php if ($canManage): ?><th>Actions</th><?php endif; ?></tr></thead><tbody>
        <?php foreach ($events as $event): ?>
            <?php $activityCount = (int) ($eventActivityCounts[(int) $event['id']] ?? 0); ?>
            <tr><td><strong><?= $escapeSite($event['title']) ?></strong><?php if (!empty($event['description'])): ?><div style="color:#697b8c"><?= $escapeSite($event['description']) ?></div><?php endif; ?></td><td><?= $escapeSite($event['starts_at']) ?><br>au <?= $escapeSite($event['ends_at']) ?></td><td><span class="badge <?= $activityCount > 0 ? 'ready' : 'warning' ?>"><?= $activityCount ?> activité<?= $activityCount > 1 ? 's' : '' ?></span><?php if ($activityCount === 0): ?><div style="color:#755800;font-size:.82rem">À compléter</div><?php endif; ?></td><td><span class="badge <?= $event['status'] === 'PUBLISHED' ? 'ready' : 'warning' ?>"><?= $escapeSite($statusOptions[$event['status']] ?? $event['status']) ?></span></td>
                <?php if ($canManage): ?><td><div class="row-actions"><a class="small-button" href="/manage/events/<?= (int) $event['id'] ?>/edit">Modifier</a><form method="post" action="/manage/events/<?= (int) $event['id'] ?>/delete"><input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><button class="small-button danger" type="submit">Supprimer</button></form></div></td><?php endif; ?>
            </tr>
        <?php endforeach; ?>
        <?php if ($events === []): ?><tr><td class="empty" colspan="<?= $canManage ? 5 : 4 ?>"><?= $filtersActive ? 'Aucun événement ne correspond à ces filtres.' : 'Aucun événement enregistré.' ?></td></tr><?php endif; ?>
        </tbody></table></section>
    <?php elseif ($page === 'activities'): ?>
        <div class="page-header"><h1>Activités</h1><?php if ($canManage): ?><a class="button" href="/manage/activities/new">Ajouter une activité</a><?php endif; ?></div>
        <?php if ($filterError !== null): ?><p class="flash filter-error" role="alert"><?= $escapeSite($filterError) ?></p><?php endif; ?>
        <form class="list-filters" method="get" action="/activities" aria-label="Filtres des activités">
            <label>Rechercher<input type="search" name="q" value="<?= $escapeSite($filters['q']) ?>" placeholder="Nom, lieu ou description"></label>
            <label>Événement<select name="event_id"><option value="">Tous les événements</option><?php foreach ($eventOptions as $eventOption): ?><option value="<?= (int) $eventOption['id'] ?>" <?= $filters['event_id'] === (int) $eventOption['id'] ? 'selected' : '' ?>><?= $escapeSite($eventOption['title']) ?></option><?php endforeach; ?></select></label>
            <label>État<select name="status"><option value="">Tous les états</option><?php foreach ($statusOptions as $value => $label): ?><option value="<?= $escapeSite($value) ?>" <?= $filters['status'] === $value ? 'selected' : '' ?>><?= $escapeSite($label) ?></option><?php endforeach; ?></select></label>
            <label>À partir du<input type="date" name="from" value="<?= $escapeSite($filters['from'] ?? '') ?>"></label>
            <label>Jusqu’au<input type="date" name="to" value="<?= $escapeSite($filters['to'] ?? '') ?>"></label>
            <label>Trier par<select name="sort"><?php foreach ($sortOptions as $value => $label): ?><option value="<?= $escapeSite($value) ?>" <?= $filters['sort'] === $value ? 'selected' : '' ?>><?= $escapeSite($label) ?></option><?php endforeach; ?></select></label>
            <button class="small-button" type="submit">Filtrer</button><a class="small-button" href="/activities">Effacer</a>
        </form>
        <section class="panel"><table><thead><tr><th>Activité</th><th>Lieu</th><th>Créneau</th><th>Effectif</th><th>État</th><?php if ($canManage): ?><th>Actions</th><?php endif; ?></tr></thead><tbody>
        <?php foreach ($activities as $activity): $complete=(int)$activity['assigned'] >= (int)$activity['minimum']; ?>
            <tr><td><a href="/activities/<?= (int)$activity['id'] ?>"><strong><?= htmlspecialchars((string)$activity['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></a></td><td><?= htmlspecialchars((string)$activity['location'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td><td><?= htmlspecialchars((string)$activity['starts_at'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td><td><span class="badge <?= $complete?'ready':'warning' ?>"><?= (int)$activity['assigned'] ?> / <?= (int)$activity['minimum'] ?></span></td><td><span class="badge <?= in_array($activity['preparation_status'], ['READY', 'PUBLISHED'], true) ? 'ready' : ($activity['preparation_status'] === 'TO_REVIEW' ? 'danger' : 'warning') ?>"><?= htmlspecialchars((string)$activity['preparation_label'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span></td>
                <?php if ($canManage): ?><td><div class="row-actions"><a class="small-button" href="/manage/activities/<?= (int)$activity['id'] ?>/edit">Modifier</a><form method="post" action="/manage/activities/<?= (int)$activity['id'] ?>/delete" onsubmit="return confirm('La suppression effacera aussi les affectations, allocations matérielles et incidents liés. Le journal d’audit sera conservé. Continuer ?')"><input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><button class="small-button danger" type="submit">Supprimer</button></form></div></td><?php endif; ?>
            </tr>
        <?php endforeach; ?>
        <?php if ($activities === []): ?><tr><td class="empty" colspan="<?= $canManage ? 6 : 5 ?>"><?= $filtersActive ? 'Aucune activité ne correspond à ces filtres.' : 'Aucune activité enregistrée.' ?></td></tr><?php endif; ?>
        </tbody></table></section>
    <?php elseif ($page === 'volunteers'): ?>
        <div class="page-header"><h1>Bénévoles</h1><?php if ($canManage): ?><a class="button" href="/manage/volunteers/new">Ajouter un bénévole</a><?php endif; ?></div>
        <section class="panel"><table><thead><tr><th>Bénévole</th><th>Email</th><th>Statut</th><?php if ($canManage): ?><th>Actions</th><?php endif; ?></tr></thead><tbody>
        <?php foreach ($volunteers as $volunteer): ?><tr><td><strong><?= htmlspecialchars((string)$volunteer['first_name'].' '.$volunteer['last_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></td><td><?= htmlspecialchars((string)$volunteer['email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td><td><span class="badge <?= (bool)$volunteer['is_active']?'ready':'danger' ?>"><?= (bool)$volunteer['is_active']?'Actif':'Inactif' ?></span></td><?php if ($canManage): ?><td><div class="row-actions"><a class="small-button" href="/manage/volunteers/<?= (int) $volunteer['id'] ?>/edit">Modifier</a><form method="post" action="/manage/volunteers/<?= (int) $volunteer['id'] ?>/delete"><input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><button class="small-button danger" type="submit">Supprimer</button></form></div></td><?php endif; ?></tr><?php endforeach; ?>
        <?php if ($volunteers === []): ?><tr><td class="empty" colspan="<?= $canManage ? 4 : 3 ?>">Aucun bénévole enregistré.</td></tr><?php endif; ?>
        </tbody></table></section>
    <?php elseif ($page === 'equipment'): ?>
        <div class="page-header"><h1>Matériel</h1><?php if ($canManage): ?><a class="button" href="/manage/equipment/new">Ajouter du matériel</a><?php endif; ?></div>
        <section class="panel"><table><thead><tr><th>Matériel</th><th>Quantité</th><th>Statut</th><?php if ($canManage): ?><th>Actions</th><?php endif; ?></tr></thead><tbody>
        <?php foreach ($equipment as $item): ?><tr><td><strong><?= htmlspecialchars((string)$item['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></td><td><?= (int)$item['quantity'] ?></td><td><span class="badge <?= $item['status']==='AVAILABLE'?'ready':'warning' ?>"><?= htmlspecialchars((string)$item['status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span></td><?php if ($canManage): ?><td><div class="row-actions"><a class="small-button" href="/manage/equipment/<?= (int) $item['id'] ?>/edit">Modifier</a><form method="post" action="/manage/equipment/<?= (int) $item['id'] ?>/delete"><input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><button class="small-button danger" type="submit">Supprimer</button></form></div></td><?php endif; ?></tr><?php endforeach; ?>
        <?php if ($equipment === []): ?><tr><td class="empty" colspan="<?= $canManage ? 4 : 3 ?>">Aucun matériel enregistré.</td></tr><?php endif; ?>
        </tbody></table></section>
    <?php elseif ($page === 'incidents'): ?>
        <div class="page-header"><h1>Incidents</h1><?php if ($canManage): ?><a class="button" href="/manage/incidents/new">Signaler un incident</a><?php endif; ?></div>
        <section class="panel"><table><thead><tr><th>Titre</th><th>Description</th><th>Statut</th><?php if ($canManage): ?><th>Actions</th><?php endif; ?></tr></thead><tbody>
        <?php foreach ($incidents as $incident): ?><tr><td><strong><?= htmlspecialchars((string)$incident['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></td><td><?= htmlspecialchars((string)$incident['description'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td><td><span class="badge <?= $incident['status']==='RESOLVED'?'ready':'danger' ?>"><?= htmlspecialchars((string)$incident['status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span></td><?php if ($canManage): ?><td><div class="row-actions"><a class="small-button" href="/manage/incidents/<?= (int) $incident['id'] ?>/edit">Modifier</a><form method="post" action="/manage/incidents/<?= (int) $incident['id'] ?>/delete"><input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><button class="small-button danger" type="submit">Supprimer</button></form></div></td><?php endif; ?></tr><?php endforeach; ?>
        <?php if ($incidents === []): ?><tr><td class="empty" colspan="<?= $canManage ? 4 : 3 ?>">Aucun incident signalé.</td></tr><?php endif; ?>
        </tbody></table></section>
    <?php elseif ($page === 'activity'): ?>
        <div class="breadcrumb"><a href="/activities">Activités</a> / <?= htmlspecialchars((string)$activity['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
        <div class="page-header"><div><h1><?= htmlspecialchars((string)$activity['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1><span class="badge <?= in_array($activity['preparation_status'], ['READY', 'PUBLISHED'], true) ? 'ready' : ($activity['preparation_status'] === 'TO_REVIEW' ? 'danger' : 'warning') ?>"><?= htmlspecialchars((string)$activity['preparation_label'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span> <span class="badge">Score <?= (int)$activity['preparation_score'] ?> / 100</span></div><?php if ($canManage): ?><a class="button" href="/manage/activities/<?= (int) $activity['id'] ?>/edit">Modifier l’activité</a><?php endif; ?></div>
        <?php $assignedCount=count($assignedUsers); $complete=$assignedCount >= (int)$activity['minimum']; ?>
        <?php if (!$complete || $activity['preparation_status'] === 'TO_REVIEW'): ?><div style="margin-bottom:16px;padding:14px;border:1px solid #efb9b5;border-radius:8px;background:#fff4f2;color:#9c1c16"><strong><?= $activity['preparation_status'] === 'TO_REVIEW' ? 'Effectif insuffisant — activité à revoir.' : 'Équipe incomplète.' ?></strong> <?= $assignedCount ?> / <?= (int)$activity['minimum'] ?> bénévoles minimum.</div><?php endif; ?>
        <?php if ($canManage && $activity['preparation_status'] !== 'PUBLISHED' && $activity['preparation_status'] !== 'CANCELLED'): ?>
            <form method="post" action="/activities/<?= (int) $activity['id'] ?>/ready" style="margin-bottom:16px">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                <button class="button" type="submit" <?= !$complete ? 'title="Affectez assez de bénévoles avant de déclarer prête"' : '' ?>>Déclarer prête</button>
            </form>
        <?php endif; ?>
        <div class="cards" style="grid-template-columns:1fr 1fr 1fr">
            <div class="card"><strong><?= htmlspecialchars((string)$activity['starts_at'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong><span>Créneau</span></div>
            <div class="card"><strong><?= htmlspecialchars((string)$activity['location'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong><span>Lieu</span></div>
            <div class="card"><strong><?= $assignedCount ?> / <?= (int)$activity['minimum'] ?></strong><span>Équipe bénévole</span><div class="progress"><span style="width:<?= min(100, $assignedCount*100/(int)$activity['minimum']) ?>%"></span></div></div>
        </div>
        <div class="info-grid">
            <section class="panel"><div class="panel-title"><h2>Équipe bénévole</h2><span class="badge"><?= $assignedCount ?> / <?= (int) $activity['minimum'] ?></span></div>
            <?php if ($canManage): ?>
                <?php $assignedIds = array_map(static fn (array $member): int => (int) $member['id'], $assignedUsers); ?>
                <?php $unassignedVolunteers = array_values(array_filter($availableVolunteers, static fn (array $volunteer): bool => !in_array((int) $volunteer['id'], $assignedIds, true))); ?>
                <?php if ($unassignedVolunteers !== []): ?>
                    <form class="inline-form" method="post" action="/activities/<?= (int) $activity['id'] ?>/assignments">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                        <label class="grow" for="volunteer_id">Ajouter un bénévole</label>
                        <select class="grow" id="volunteer_id" name="user_id" required><option value="">Choisir…</option>
                            <?php foreach ($unassignedVolunteers as $volunteer): ?>
                                <option value="<?= (int) $volunteer['id'] ?>"><?= htmlspecialchars((string) $volunteer['first_name'] . ' ' . $volunteer['last_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="small-button" type="submit">Affecter</button>
                    </form>
                <?php else: ?>
                    <div class="empty">Aucun autre bénévole actif à affecter.</div>
                <?php endif; ?>
            <?php endif; ?>
            <?php if ($assignedUsers===[]): ?><div class="empty">Aucun bénévole affecté.</div><?php else: foreach ($assignedUsers as $assignedUser): ?><div style="display:flex;align-items:center;justify-content:space-between;padding:14px 16px;border-bottom:1px solid #dfe6ec"><strong><?= htmlspecialchars((string)$assignedUser['first_name'].' '.$assignedUser['last_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong><?php if ($canManage): ?><form method="post" action="/assignments/<?= (int) $assignedUser['assignment_id'] ?>/cancel"><input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><button class="small-button danger" type="submit">Retirer</button></form><?php endif; ?></div><?php endforeach; endif; ?>
            </section>
            <div>
                <section class="panel"><div class="panel-title"><h2>Matériel affecté</h2></div>
                    <?php if ($canManage): ?>
                        <?php $allocatedEquipmentIds = array_map(static fn (array $allocation): int => (int) $allocation['equipment_id'], $allocations); ?>
                        <?php $unallocatedEquipment = array_values(array_filter($availableEquipment, static fn (array $equipmentItem): bool => !in_array((int) $equipmentItem['id'], $allocatedEquipmentIds, true))); ?>
                        <?php if ($unallocatedEquipment !== []): ?>
                            <form class="inline-form" method="post" action="/activities/<?= (int) $activity['id'] ?>/equipment-allocations">
                                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                <label class="grow" for="equipment_id">Réserver du matériel</label>
                                <select class="grow" id="equipment_id" name="equipment_id" required><option value="">Choisir…</option><?php foreach ($unallocatedEquipment as $equipmentItem): ?><option value="<?= (int) $equipmentItem['id'] ?>"><?= htmlspecialchars((string) $equipmentItem['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> (stock <?= (int) $equipmentItem['quantity'] ?>)</option><?php endforeach; ?></select>
                                <input type="number" name="quantity" min="1" value="1" required aria-label="Quantité">
                                <button class="small-button" type="submit">Réserver</button>
                            </form>
                        <?php else: ?>
                            <div class="empty">Aucun autre matériel disponible.</div>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php if ($allocations===[]): ?><div class="empty">Aucun matériel.</div><?php else: foreach ($allocations as $allocation): ?><div style="display:flex;align-items:center;justify-content:space-between;padding:14px 16px;border-bottom:1px solid #dfe6ec"><span><?= htmlspecialchars((string)($allocation['equipment']['name'] ?? 'Matériel'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> × <?= (int)$allocation['quantity_requested'] ?> <span class="badge"><?= htmlspecialchars((string) $allocation['status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span></span><?php if ($canManage && $allocation['status'] !== 'CANCELLED'): ?><form method="post" action="/equipment-allocations/<?= (int) $allocation['id'] ?>/cancel"><input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><button class="small-button danger" type="submit">Annuler</button></form><?php endif; ?></div><?php endforeach; endif; ?>
                </section>
                <section class="panel"><div class="panel-title"><h2>Incidents</h2></div><?php if ($incidents===[]): ?><div class="empty">Aucun incident signalé.</div><?php else: foreach ($incidents as $incident): ?><div style="padding:14px 16px"><strong><?= htmlspecialchars((string)$incident['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></div><?php endforeach; endif; ?></section>
            </div>
        </div>
    <?php endif; ?>
    <p class="prototype">Prototype pédagogique indépendant (BTS SIO) — sans affiliation avec Orphéopolis. Données fictives uniquement.</p>
</main>
</body>
</html>
