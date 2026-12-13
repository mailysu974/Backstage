<?php
/** @var ?string $error */
/** @var string $csrf */
/** @var ?array $user */
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion — Backstage</title>
    <link rel="stylesheet" href="/css/app.css">
    <?php require __DIR__ . '/partials/navigation-styles.php'; ?>
    <style>
        *{box-sizing:border-box} body.auth-page{min-height:100vh;margin:0;display:flex;flex-direction:column;padding:0;background:#f5f7fa;font-family:"Segoe UI",Arial,sans-serif;color:#26384a}
        .auth-card{width:min(420px,calc(100% - 32px));margin:auto;padding:34px;border:1px solid #dfe6ec;border-radius:14px;background:#fff;box-shadow:0 12px 32px rgba(32,61,97,.10)}
        .eyebrow{display:block;margin-bottom:8px;color:#b31218;font-size:.78rem;font-weight:800;letter-spacing:.12em;text-transform:uppercase}.auth-card h1{margin:6px 0 8px;color:#203d61}.auth-card form{display:grid;gap:16px;margin-top:24px}.auth-card label{color:#203d61;font-size:.86rem;font-weight:750}.auth-card input{width:100%;min-height:44px;margin-top:7px;padding:9px 11px;border:1px solid #bccbd8;border-radius:8px;font:inherit}.auth-card button{width:100%;min-height:44px;border:0;border-radius:8px;background:#2a7fb8;color:#fff;font:inherit;font-weight:800}.error{padding:12px 14px;border:1px solid #ecc0bd;border-radius:10px;background:#fff4f2;color:#8f1d14}.auth-card a{color:#2a7fb8;text-decoration:none}
    </style>
</head>
<body class="auth-page">
    <?php $navPage = 'login'; require __DIR__ . '/partials/navigation.php'; ?>
    <main class="auth-card">
        <h1>Connexion</h1>
        <p>Accédez à votre espace de préparation.</p>
        <?php if ($error !== null): ?>
            <p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
        <?php endif; ?>
        <?php if ($user === null): ?>
            <form method="post" action="/login">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                <label>Email
                    <input name="email" type="email" autocomplete="email" placeholder="prenom.nom@example.test" required>
                </label>
                <label>Mot de passe
                    <input name="password" type="password" autocomplete="current-password" required>
                </label>
                <button type="submit">Se connecter</button>
            </form>
        <?php else: ?>
            <p class="notice">Vous êtes déjà connecté.</p>
            <a class="button secondary" href="/dashboard">Ouvrir le tableau de bord</a>
        <?php endif; ?>
    </main>
</body>
</html>
