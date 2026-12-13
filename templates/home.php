<?php
/** @var array $equipment */
/** @var array $equipmentSummary */
/** @var array $lateReturns */
/** @var array $program */
/** @var ?string $error */
/** @var string $csrf */
/** @var ?array $user */
/** @var bool $canManage */
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Backstage — Orphéopolis</title>
    <link rel="stylesheet" href="/css/app.css">
    <?php require __DIR__ . '/partials/navigation-styles.php'; ?>
    <style>
        :root { --navy:#203d61; --blue:#2a7fb8; --red:#b31218; --yellow:#ffc622; --green:#1f7a4d; --paper:#f5f7fa; --white:#fff; --border:#dfe6ec; --text:#26384a; --muted:#697b8c }
        * { box-sizing:border-box }
        body { margin:0; min-height:100vh; color:var(--text); background:var(--paper); font-family:"Segoe UI",Arial,sans-serif; line-height:1.55 }
        a { color:var(--blue); text-decoration:none }
        .topbar { height:91px; background:#fff; border-bottom:3px solid var(--blue) }
        .topbar-inner { width:min(1180px,calc(100% - 40px)); height:91px; margin:auto; display:flex; align-items:center; justify-content:space-between }
        .brand { display:flex; align-items:center; gap:8px; color:var(--navy); font-size:1rem; font-weight:800 }
        .brand-logo { display:block; width:52px; height:48px; object-fit:contain }
        .main-nav { display:flex; align-items:center; gap:25px }
        .main-nav > span { color:var(--muted); margin-right:20px }
        .main-nav a { color:var(--navy); font-size:.92rem; font-weight:700 }
        .main-nav a[aria-current="page"] { color:var(--blue) }
        .main-nav .nav-button { display:flex; align-items:center; min-height:44px; margin-left:15px; padding:0 14px; border:1px solid #e3e8ed; border-radius:8px; background:#f8fafc; color:var(--navy) }
        .mockup-hero { min-height:230px; padding:38px max(58px,calc((100% - 1180px)/2)) 34px; background:#fff; border-bottom:1px solid var(--border) }
        .eyebrow { display:block; margin-bottom:8px; color:var(--blue); font-size:.78rem; font-weight:800; letter-spacing:.04em; text-transform:uppercase }
        .mockup-hero h1 { max-width:850px; margin:0; color:var(--navy); font-size:38px; line-height:1.12; letter-spacing:-.03em }
        .mockup-hero p { margin:14px 0 20px; color:#66798b }
        .mockup-actions { display:flex; gap:10px }
        .button { display:inline-flex; align-items:center; justify-content:center; min-height:42px; padding:9px 16px; border:0; border-radius:7px; background:var(--blue); color:#fff!important; font-weight:800 }
        .mockup-main { padding:28px 0 20px }
        .card-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:16px }
        .mockup-upcoming { width:min(1180px,calc(100% - 40px)); margin-left:auto; margin-right:auto }
        .card { min-height:112px; padding:20px 24px; border:1px solid var(--border); border-radius:10px; background:#fff }
        .card strong { display:block; margin-top:6px; color:var(--navy); font-size:27px }
        .card span { color:var(--muted); font-size:.85rem }
        .section { margin-top:28px }
        .section-heading h2 { margin:0 0 10px; color:var(--navy); font-size:18px }
        .panel { overflow:hidden; border:1px solid var(--border); border-radius:10px; background:#fff }
        .badge { display:inline-flex; align-items:center; border-radius:999px; padding:5px 9px; font-size:.78rem; font-weight:800 }
        .badge.ready { background:#e7f4ec; color:var(--green) }
        .badge.warning { background:#fff5cf; color:#755800 }
        .empty-state { padding:28px; color:var(--muted); text-align:center }
        .mockup-banner { width:min(1180px,calc(100% - 40px)); margin:28px auto 0!important; padding:10px 14px; border:0; border-left:4px solid var(--blue); border-radius:6px; background:#edf7fc; color:#587086; font-size:.82rem }
        @media (max-width:820px) {
            .topbar,.topbar-inner { height:auto; min-height:76px }
            .topbar-inner { padding:12px 0; align-items:flex-start; flex-direction:column }
            .main-nav { width:100%; overflow-x:auto; gap:12px }
            .main-nav > span { display:none }
            .mockup-hero { padding:30px 20px }
            .mockup-hero h1 { font-size:30px }
            .card-grid { grid-template-columns:1fr }
        }
    </style>
</head>
<body>
<?php $navPage = 'accueil'; require __DIR__ . '/partials/navigation.php'; ?>

<main>
    <div class="mockup-hero">
        <span class="eyebrow">Prochaine action · 13 déc. 2026</span>
        <h1>Préparer les actions solidaires d'Orphéopolis</h1>
        <p>Planifiez les activités, affectez les bénévoles sans conflit d'horaire et suivez le matériel prêt — avant de publier le programme.</p>
        <div class="mockup-actions">
            <a class="button" href="/dashboard">Ouvrir le tableau de bord</a>
            <a class="button secondary" style="background:white!important;color:#2a7fb8!important;border:1px solid #2a7fb8" href="#programme">Voir le programme publié</a>
        </div>
    </div>

    <div class="mockup-main">
        <div class="card-grid mockup-upcoming">
            <article class="card"><strong><?= count($program) ?> activités prêtes</strong><span><?= count($program) ?> activités publiées</span></article>
            <article class="card"><strong>Actions bénévoles</strong><span>Des équipes préparent chaque activité.</span></article>
            <article class="card"><strong><?= count($equipment) ?> matériels recensés</strong><span><?= count($lateReturns) ?> retour(s) en retard</span></article>
        </div>

        <section class="section mockup-upcoming" id="programme">
            <div class="section-heading"><h2>Actions solidaires à venir</h2></div>
            <div class="panel">
                <?php if ($program === []): ?>
                    <div class="empty-state">Aucune activité publiée pour le moment.</div>
                <?php else: ?>
                    <?php foreach ($program as $index => $activity): ?>
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:16px;padding:18px 16px;border-bottom:1px solid #dfe6ec">
                            <div>
                                <strong style="color:#203d61"><?= htmlspecialchars((string) $activity['activity_title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong>
                                <div style="color:#697b8c;font-size:.85rem"><?= htmlspecialchars((string) $activity['starts_at'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> — <?= htmlspecialchars((string) $activity['location'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
                            </div>
                            <span class="badge <?= $index === 1 ? 'warning' : 'ready' ?>"><?= $index === 1 ? 'À compléter' : 'Prête' ?></span>
                            <a href="/programme/<?= (int) $activity['activity_id'] ?>">Voir la fiche →</a>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    </div>

    <p class="mockup-banner" style="margin:28px 58px">Prototype pédagogique indépendant (BTS SIO) — sans affiliation avec Orphéopolis. Données fictives uniquement : aucune donnée personnelle réelle.</p>
</main>
</body>
</html>
