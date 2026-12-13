<?php
/** @var array $activity */
$escape = static fn (mixed $value): string => htmlspecialchars(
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
    <title><?= $escape($activity['activity_title']) ?> — Backstage</title>
    <link rel="stylesheet" href="/css/app.css">
    <?php require __DIR__ . '/partials/navigation-styles.php'; ?>
    <style>
        main{width:min(900px,calc(100% - 32px));margin:40px auto}
        .public-activity{padding:28px;border:1px solid #dfe6ec;border-radius:12px;background:#fff}
        .public-activity h1{margin:0 0 8px;color:#203d61}
        .public-activity h2{margin:0 0 24px;color:#697b8c;font-size:1.05rem}
        .public-activity dl{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
        .public-activity dt{color:#697b8c;font-size:.85rem}
        .public-activity dd{margin:4px 0 0;color:#203d61;font-weight:700}
        .public-description{margin-top:24px}
        @media(max-width:600px){.public-activity{padding:20px}.public-activity dl{grid-template-columns:1fr}}
    </style>
</head>
<body>
<?php $navPage = 'public-program'; $user = null; $csrf = ''; require __DIR__ . '/partials/navigation.php'; ?>
<main>
    <p><a href="/">← Retour au programme</a></p>
    <article class="public-activity">
        <h1><?= $escape($activity['activity_title']) ?></h1>
        <h2><?= $escape($activity['event_title']) ?></h2>
        <dl>
            <div><dt>Lieu</dt><dd><?= $escape($activity['location']) ?></dd></div>
            <div><dt>Début</dt><dd><?= $escape($activity['starts_at']) ?></dd></div>
            <div><dt>Fin</dt><dd><?= $escape($activity['ends_at']) ?></dd></div>
        </dl>
        <?php if (!empty($activity['activity_description'])): ?>
            <div class="public-description"><?= nl2br($escape($activity['activity_description'])) ?></div>
        <?php endif; ?>
    </article>
    <p class="prototype">Prototype pédagogique indépendant — informations publiées uniquement.</p>
</main>
</body>
</html>
