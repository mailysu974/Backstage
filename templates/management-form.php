<?php
/** @var string $resource */
/** @var string $resourcePath */
/** @var string $savePath */
/** @var ?array $item */
/** @var array $fields */
/** @var array $old */
/** @var array $selectedVolunteerIds */
/** @var string $title */
/** @var string $csrf */
/** @var ?string $flash */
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
    <title><?= $escape($title) ?> — Backstage</title>
    <?php require __DIR__ . '/partials/navigation-styles.php'; ?>
    <style>
        :root{--navy:#203d61;--blue:#2a7fb8;--red:#b31218;--paper:#f4f7fa;--border:#d9e3eb;--muted:#697b8c;--shadow:0 16px 38px rgba(32,61,97,.10)}
        *{box-sizing:border-box}body{margin:0;background:radial-gradient(circle at 85% 0%,rgba(42,127,184,.08),transparent 30rem),var(--paper);color:#26384a;font-family:"Segoe UI",Arial,sans-serif;line-height:1.55}
        main{width:min(980px,calc(100% - 40px));margin:38px auto 68px}.back{color:var(--blue);font-weight:700;text-decoration:none}.back:hover,.field-link:hover{text-decoration:underline}
        .page-intro{margin:22px 0 26px}.eyebrow{display:block;margin-bottom:8px;color:var(--red);font-size:.76rem;font-weight:800;letter-spacing:.12em;text-transform:uppercase}
        h1{margin:0;color:var(--navy);font-size:clamp(2rem,4vw,2.7rem);line-height:1.12;letter-spacing:-.035em}.page-intro p{margin:10px 0 0;color:var(--muted)}
        .form-card{overflow:hidden;border:1px solid var(--border);border-radius:16px;background:#fff;box-shadow:var(--shadow)}
        .form-card-head{padding:20px 28px;border-bottom:1px solid var(--border);background:linear-gradient(110deg,#fff,#f8fbfd)}
        .form-card-head h2{margin:0;color:var(--navy);font-size:1.14rem}.form-card-head p{margin:4px 0 0;color:var(--muted);font-size:.9rem}
        .form-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:22px 20px;padding:26px 28px 30px}
        .field{min-width:0}.field-wide{grid-column:1/-1}.field>label,.volunteer-group legend{display:block;margin:0 0 8px;padding:0;color:var(--navy);font-size:.94rem;font-weight:750}
        .field-label-row{display:flex;align-items:center;justify-content:space-between;gap:12px}.field-label-row label{margin-bottom:8px}.field-link{margin-bottom:8px;color:var(--blue);font-size:.86rem;font-weight:700;text-decoration:none}
        input,select,textarea{width:100%;min-height:48px;padding:10px 13px;border:1px solid #bdcbd7;border-radius:9px;background:#fff;color:#26384a;font:inherit;transition:border-color .15s,box-shadow .15s}
        textarea{min-height:132px;resize:vertical}.checkbox{display:flex;align-items:center;gap:11px;min-height:48px;color:var(--navy);font-weight:700}
        .checkbox input,.choice-card input{width:18px;height:18px;min-height:18px;margin:0;accent-color:var(--blue)}
        input:focus,select:focus,textarea:focus{border-color:var(--blue);outline:0;box-shadow:0 0 0 3px rgba(42,127,184,.16)}
        .volunteer-group{min-width:0;margin:0;padding:0;border:0}.choice-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
        .choice-card{display:flex;align-items:center;gap:11px;min-height:54px;padding:11px 13px;border:1px solid var(--border);border-radius:9px;background:#f9fbfc;cursor:pointer;transition:border-color .15s,background .15s}
        .choice-card:hover{border-color:#9fc6dc;background:#f1f8fc}.choice-card span{color:var(--navy);font-weight:650}
        .empty{padding:15px;border:1px dashed #bdcbd7;border-radius:9px;background:#f9fbfc;color:var(--muted)}
        .field small{display:block;margin-top:7px;color:var(--muted)}.flash{margin:0 0 18px;padding:12px 14px;border:1px solid #ecc0bd;border-radius:9px;background:#fff4f2;color:#8f1d14}
        .actions{display:flex;justify-content:flex-end;align-items:center;gap:12px;padding:18px 28px;border-top:1px solid var(--border);background:#fbfcfd}
        .button{display:inline-flex;align-items:center;justify-content:center;min-height:46px;padding:10px 18px;border:1px solid var(--blue);border-radius:8px;background:var(--blue);color:#fff;font:inherit;font-weight:800;text-decoration:none;cursor:pointer;transition:background .15s,transform .15s}
        .button:hover{background:#226d9c;transform:translateY(-1px);text-decoration:none}.button-secondary{border-color:#bdcbd7;background:#fff;color:var(--navy)}.button-secondary:hover{background:#f1f5f8}
        @media(max-width:640px){main{width:calc(100% - 24px);margin:26px auto 44px}.form-card-head{padding:17px 18px}.form-fields{grid-template-columns:1fr;gap:19px;padding:20px 18px 24px}.field-wide{grid-column:auto}.choice-grid{grid-template-columns:1fr}.actions{align-items:stretch;flex-direction:column-reverse;padding:16px 18px}.button{text-align:center}.page-intro{margin:18px 0 20px}}
    </style>
</head>
<body>
<?php $navPage = $resource; require __DIR__ . '/partials/navigation.php'; ?>
<main>
    <a class="back" href="<?= $escape($resourcePath) ?>">← Retour à la liste</a>
    <div class="page-intro"><span class="eyebrow">Gestion</span><h1><?= $escape($title) ?></h1><p>Renseignez les informations puis enregistrez vos modifications.</p></div>
    <?php if ($flash !== null): ?><div class="flash" role="alert"><?= $escape($flash) ?></div><?php endif; ?>
    <form class="form-card" method="post" action="<?= $escape($savePath) ?>">
        <input type="hidden" name="csrf" value="<?= $escape($csrf) ?>">
        <div class="form-card-head"><h2>Informations</h2><p>Les champs obligatoires doivent être renseignés.</p></div>
        <div class="form-fields">
        <?php foreach ($fields as $field): ?>
            <?php
            $name = $field['name'];
            $value = array_key_exists($name, $old)
                ? $old[$name]
                : ($item[$name] ?? ($name === 'is_active' ? true : ''));
            if ($name === 'min_volunteers' && (int) $value < 1) {
                $value = 1;
            }
            $required = !empty($field['required'])
                || ($item === null && !empty($field['required_on_create']));
            if ($field['type'] === 'datetime-local' && is_string($value) && $value !== '') {
                $value = str_replace(' ', 'T', substr($value, 0, 16));
            }
            $wide = in_array($field['type'], ['textarea', 'volunteer_picker'], true) || $name === 'title';
            ?>
            <div class="field<?= $wide ? ' field-wide' : '' ?>">
                <?php if ($field['type'] === 'checkbox'): ?>
                    <label class="checkbox">
                        <input type="checkbox" name="<?= $escape($name) ?>" value="1"
                            <?= filter_var($value, FILTER_VALIDATE_BOOL) ? 'checked' : '' ?>>
                        <?= $escape($field['label']) ?>
                    </label>
                <?php elseif ($field['type'] === 'volunteer_picker'): ?>
                    <fieldset class="volunteer-group"><legend><?= $escape($field['label']) ?></legend>
                    <input type="hidden" name="volunteer_ids_present" value="1">
                    <?php if ($field['choices'] === []): ?>
                        <div class="empty">Aucun bénévole n’est encore enregistré. Créez d’abord les comptes dans la page Bénévoles.</div>
                    <?php else: ?>
                        <div class="choice-grid">
                            <?php foreach ($field['choices'] as $volunteer): ?>
                                <?php
                                $volunteerId = (int) $volunteer['id'];
                                $isSelected = in_array($volunteerId, $selectedVolunteerIds, true);
                                ?>
                                <label class="choice-card">
                                    <input type="checkbox" name="volunteer_ids[]" value="<?= $volunteerId ?>" <?= $isSelected ? 'checked' : '' ?>>
                                    <span><?= $escape($volunteer['first_name'] . ' ' . $volunteer['last_name']) ?><?= !(bool) $volunteer['is_active'] ? ' (inactif)' : '' ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    </fieldset>
                <?php else: ?>
                    <div class="field-label-row">
                        <label for="<?= $escape($name) ?>"><?= $escape($field['label']) ?></label>
                        <?php if (($field['source'] ?? null) === 'events'): ?><a class="field-link" href="/events">Gérer les événements</a><?php endif; ?>
                    </div>
                    <?php if ($field['type'] === 'textarea'): ?>
                        <textarea id="<?= $escape($name) ?>" name="<?= $escape($name) ?>" <?= isset($field['maxlength']) ? 'maxlength="' . (int) $field['maxlength'] . '"' : '' ?> <?= $required ? 'required' : '' ?>><?= $escape($value) ?></textarea>
                    <?php elseif ($field['type'] === 'select'): ?>
                        <select id="<?= $escape($name) ?>" name="<?= $escape($name) ?>" <?= $required ? 'required' : '' ?>>
                            <?php if (!empty($field['source'])): ?>
                                <option value="">Choisir…</option>
                                <?php foreach ($field['choices'] as $choice): ?>
                                    <option value="<?= (int) $choice['id'] ?>" <?= (string) $value === (string) $choice['id'] ? 'selected' : '' ?>>
                                        <?= $escape($choice['title']) ?>
                                    </option>
                                <?php endforeach; ?>
                                <?php if ($field['source'] === 'events' && $field['choices'] === []): ?>
                                    <option value="" disabled>Aucun événement enregistré</option>
                                <?php endif; ?>
                            <?php else: ?>
                                <?php foreach ($field['options'] as $optionValue => $optionLabel): ?>
                                    <option value="<?= $escape($optionValue) ?>" <?= (string) $value === (string) $optionValue ? 'selected' : '' ?>>
                                        <?= $escape($optionLabel) ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            <?php if (($field['source'] ?? null) === 'events' && $field['choices'] === []): ?>
                                <small>Aucun événement disponible. Créez d’abord un événement depuis <a href="/events">la liste des événements</a>.</small>
                            <?php endif; ?>
                        </select>
                    <?php else: ?>
                        <input id="<?= $escape($name) ?>" type="<?= $escape($field['type']) ?>" name="<?= $escape($name) ?>"
                            value="<?= $escape($field['type'] === 'password' ? '' : $value) ?>"
                            <?= isset($field['maxlength']) ? 'maxlength="' . (int) $field['maxlength'] . '"' : '' ?>
                            <?= isset($field['minlength']) ? 'minlength="' . (int) $field['minlength'] . '"' : '' ?>
                            <?= isset($field['min']) ? 'min="' . (int) $field['min'] . '"' : '' ?>
                            <?= $required ? 'required' : '' ?>>
                    <?php endif; ?>
                    <?php if ($field['type'] === 'datetime-local'): ?>
                        <small>Renseignez la date et l’heure (ex. 20/05/2027 à 09:00).</small>
                        <small data-past-date-warning hidden role="status">Attention : cette date est passée. Vérifiez l’année; les dates passées restent autorisées pour l’historique.</small>
                    <?php endif; ?>
                    <?php if ($field['type'] === 'password' && $item !== null): ?>
                        <small>Laisser vide pour conserver le mot de passe actuel.</small>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        </div>
        <div class="actions">
            <a class="button button-secondary" href="<?= $escape($resourcePath) ?>">Annuler</a>
            <button class="button" type="submit">Enregistrer</button>
        </div>
    </form>
</main>
<script>
    document.querySelectorAll('input[type="datetime-local"]').forEach((input) => {
        const warning = input.parentElement.querySelector('[data-past-date-warning]');
        if (!warning) {
            return;
        }
        const updateWarning = () => {
            warning.hidden = !input.value || new Date(input.value).getTime() >= Date.now();
        };
        input.addEventListener('input', updateWarning);
        input.addEventListener('change', updateWarning);
        updateWarning();
    });
</script>
</body>
</html>
