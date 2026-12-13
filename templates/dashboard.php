<?php
/** @var array $user */
/** @var array $activities */
/** @var array $missions */
/** @var ?string $error */
/** @var string $csrf */
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tableau de bord — Backstage</title>
    <link rel="stylesheet" href="/css/app.css">
    <?php require __DIR__ . '/partials/navigation-styles.php'; ?>
    <style>
        :root{--navy:#203d61;--blue:#2a7fb8;--border:#dfe6ec;--paper:#f5f7fa}*{box-sizing:border-box}body{margin:0;background:var(--paper);color:#26384a;font-family:"Segoe UI",Arial,sans-serif}.topbar{height:91px;background:#fff;border-bottom:3px solid var(--blue)}.topbar-inner{width:min(1180px,calc(100% - 40px));height:91px;margin:auto;display:flex;align-items:center;justify-content:space-between}.brand{display:flex;align-items:center;gap:8px;color:var(--navy);text-decoration:none;font-weight:800}.brand-logo{display:block;width:52px;height:48px;object-fit:contain}.main-nav{display:flex;align-items:center;gap:18px}.main-nav a{color:var(--navy);text-decoration:none;font-weight:700;font-size:.88rem}.main-nav a[aria-current="page"]{color:var(--blue)}.logout-form{margin:0}.logout-form button{min-height:40px;padding:8px 12px;border:1px solid #b8c8d6;border-radius:8px;background:#fff;color:var(--navy);font:inherit;font-weight:800}main{width:min(1180px,calc(100% - 40px));margin:auto}.page-header{margin:28px 0 20px}.eyebrow{color:#b31218;font-size:.78rem;font-weight:800}.page-header h1{margin:6px 0;color:var(--navy);font-size:38px}.page-header p{color:#697b8c}.dashboard-summary{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}.metric{padding:16px;border:1px solid var(--border);border-radius:10px;background:#fff}.metric strong{display:block;color:var(--navy);font-size:25px}.metric span{color:#697b8c}.section{margin-top:28px}.section-heading h2{color:var(--navy)}.table-wrap{overflow-x:auto;border:1px solid var(--border);border-radius:10px;background:#fff}table{width:100%;border-collapse:collapse}th,td{padding:13px 16px;border-bottom:1px solid var(--border);text-align:left}th{background:#edf3f7;color:var(--navy);text-transform:uppercase;font-size:.78rem}.badge{display:inline-flex;padding:5px 9px;border-radius:999px;background:#edf3f7;color:var(--navy);font-weight:800;font-size:.78rem}.badge.ready{background:#e7f4ec;color:#1f7a4d}.badge.warning{background:#fff5cf;color:#755800}.error{padding:12px;border:1px solid #ecc0bd;border-radius:8px;background:#fff4f2;color:#8f1d14}@media(max-width:820px){.topbar,.topbar-inner{height:auto;min-height:76px}.topbar-inner{padding:12px 0;align-items:flex-start;flex-direction:column}.main-nav{width:100%;overflow-x:auto}.dashboard-summary{grid-template-columns:1fr}}
    </style>
</head>
<body>
    <?php $navPage = 'dashboard'; require __DIR__ . '/partials/navigation.php'; ?>
    <main class="site-shell">
        <div class="page-header">
            <div>
                <span class="eyebrow">Espace <?= htmlspecialchars((string) $user['role'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                <h1>Tableau de bord</h1>
                <p>Bonjour <?= htmlspecialchars((string) $user['first_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>, voici l'état de préparation des actions.</p>
            </div>
        </div>

        <?php if ($error !== null): ?>
            <p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
        <?php endif; ?>

        <?php if ($missions !== []): ?>
            <div class="dashboard-summary">
                <div class="metric"><strong><?= count($missions) ?></strong><span>Mission(s) assignée(s)</span></div>
            </div>
            <section class="section">
                <div class="section-heading"><h2>Mes missions</h2></div>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Activité</th><th>Lieu</th><th>Début</th><th>Fin</th><th>État</th></tr></thead>
                        <tbody>
                        <?php foreach ($missions as $mission): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars((string) $mission['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></td>
                                <td><?= htmlspecialchars((string) $mission['location'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string) $mission['starts_at'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string) $mission['ends_at'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                <td><span class="badge <?= $mission['status'] === 'PUBLISHED' ? 'ready' : 'warning' ?>"><?= htmlspecialchars((string) $mission['status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php else: ?>
            <?php
            $readyCount = 0;
            $reviewCount = 0;
            foreach ($activities as $activity) {
                if (in_array($activity['preparation_status'], ['READY', 'PUBLISHED'], true)) {
                    $readyCount++;
                }
                if ($activity['preparation_status'] === 'TO_REVIEW') {
                    $reviewCount++;
                }
            }
            ?>
            <div class="dashboard-summary">
                <div class="metric"><strong><?= count($activities) ?></strong><span>Activités suivies</span></div>
                <div class="metric"><strong><?= $readyCount ?></strong><span>Activités prêtes</span></div>
                <div class="metric"><strong><?= count($activities) - $readyCount ?></strong><span>À compléter / à revoir</span></div>
            </div>
            <?php if ($reviewCount > 0): ?>
                <p class="error" role="alert">Attention : <?= $reviewCount ?> activité(s) déclarée(s) prête(s) ont maintenant un effectif insuffisant. Vérifiez le tableau de bord.</p>
            <?php endif; ?>
            <section class="section">
                <div class="section-heading"><h2>Activités et effectifs</h2></div>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Activité</th><th>Lieu</th><th>Effectif</th><th>État</th><th>Score</th></tr></thead>
                        <tbody>
                        <?php foreach ($activities as $activity): ?>
                            <?php $complete = (int) $activity['assigned'] >= (int) $activity['minimum']; ?>
                            <tr>
                                <td><strong><?= htmlspecialchars((string) $activity['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></td>
                                <td><?= htmlspecialchars((string) $activity['location'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                <td><span class="badge <?= $complete ? 'ready' : 'warning' ?>"><?= (int) $activity['assigned'] ?> / <?= (int) $activity['minimum'] ?></span></td>
                                <td><span class="badge <?= $activity['preparation_status'] === 'READY' || $activity['preparation_status'] === 'PUBLISHED' ? 'ready' : ($activity['preparation_status'] === 'TO_REVIEW' ? 'danger' : 'warning') ?>"><?= htmlspecialchars((string) $activity['preparation_label'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span></td>
                                <td><span class="badge <?= $activity['preparation_color'] === 'GREEN' ? 'ready' : ($activity['preparation_color'] === 'RED' ? 'danger' : 'warning') ?>"><?= (int) $activity['preparation_score'] ?> / 100</span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endif; ?>
    </main>
</body>
</html>
