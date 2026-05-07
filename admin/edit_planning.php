<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/auth.php';

sga_admin_require_login();

$base = __DIR__ . '/../data/';
$messages = [];

$salles = charger_salles($base . 'salles.json')['data'] ?? [];
$planning = charger_planning($base . 'planning.json')['data'] ?? [];
$creneaux = sga_default_creneaux();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = (string) ($_POST['csrf_token'] ?? '');
    if (!sga_csrf_validate($csrf)) {
        $messages[] = ['type' => 'danger', 'text' => 'Session invalide (CSRF). Recharge la page.'];
        goto render;
    }
    $index = sga_safe_int($_POST['index'] ?? -1);
    $creneau = sga_safe_string($_POST['creneau'] ?? '');
    $salle = sga_safe_id((string) ($_POST['id_salle'] ?? ''));
    if (!isset($planning[$index])) {
        $messages[] = ['type' => 'danger', 'text' => "Affectation #{$index} introuvable."];
    } else {
        $item = $planning[$index];
        $groupe = (string) ($item['id_groupe'] ?? '');
        $effectif = (int) ($item['effectif'] ?? 0);

        $testPlanning = $planning;
        unset($testPlanning[$index]);
        $testPlanning = array_values($testPlanning);

        if (!capacite_suffisante($salles, $salle, $effectif)) {
            $messages[] = ['type' => 'danger', 'text' => 'Capacite insuffisante pour cette salle.'];
        } elseif (!salle_disponible($testPlanning, $salle, $creneau)) {
            $messages[] = ['type' => 'danger', 'text' => 'Salle deja occupee sur ce creneau.'];
        } elseif (!creneau_libre_groupe($testPlanning, $groupe, $creneau)) {
            $messages[] = ['type' => 'danger', 'text' => 'Le groupe est deja occupe sur ce creneau.'];
        } else {
            $update = modifier_affectation($planning, $index, $creneau, $salle, $salles);
            $messages[] = ['type' => $update['ok'] ? 'success' : 'danger', 'text' => $update['message']];

            if ($update['ok']) {
                $planning = $update['data'];
                $save = sauvegarder_planning($planning, $base . 'planning.json');
                $messages[] = ['type' => $save['ok'] ? 'success' : 'danger', 'text' => $save['message']];
            }
        }
    }
}

render:
sga_render_header('Edition planning - SGA', '..');
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">Edition manuelle du planning</h1>
</div>

<?php foreach ($messages as $m): ?>
    <div class="alert alert-<?= htmlspecialchars($m['type'], ENT_QUOTES, 'UTF-8'); ?>">
        <?= htmlspecialchars($m['text'], ENT_QUOTES, 'UTF-8'); ?>
    </div>
<?php endforeach; ?>

<div class="card card-soft p-3 mb-4">
    <form method="post" class="row g-3">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(sga_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
        <div class="col-md-2">
            <label class="form-label" for="index">Index</label>
            <select class="form-select" id="index" name="index" required>
                <?php foreach ($planning as $i => $row): ?>
                    <?php
                    $label = (string) ($row['id_cours'] ?? '');
                    $label .= ' | ' . (string) ($row['id_groupe'] ?? '');
                    $label .= ' | ' . (string) ($row['creneau'] ?? '');
                    $label .= ' | ' . (string) ($row['id_salle'] ?? '');
                    ?>
                    <option value="<?= (int) $i; ?>"><?= htmlspecialchars("#{$i} - {$label}", ENT_QUOTES, 'UTF-8'); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-5">
            <label class="form-label" for="creneau">Nouveau creneau</label>
            <select class="form-select" id="creneau" name="creneau" required>
                <?php foreach ($creneaux as $c): ?>
                    <option value="<?= htmlspecialchars($c, ENT_QUOTES, 'UTF-8'); ?>"><?= htmlspecialchars($c, ENT_QUOTES, 'UTF-8'); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="id_salle">Nouvelle salle</label>
            <select class="form-select" id="id_salle" name="id_salle" required>
                <?php foreach ($salles as $s): ?>
                    <option value="<?= htmlspecialchars($s['id'], ENT_QUOTES, 'UTF-8'); ?>"><?= htmlspecialchars($s['id'], ENT_QUOTES, 'UTF-8'); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 d-flex align-items-end">
            <button class="btn btn-primary w-100" type="submit">Modifier</button>
        </div>
    </form>
</div>

<div class="card card-soft p-3">
    <h2 class="h5">Affectations actuelles</h2>
    <div class="table-responsive">
        <table class="table table-striped table-sm">
            <thead>
                <tr>
                    <th>Index</th>
                    <th>Creneau</th>
                    <th>Salle</th>
                    <th>Cours</th>
                    <th>Groupe</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($planning as $i => $row): ?>
                    <tr>
                        <td><?= (int) $i; ?></td>
                        <td><?= htmlspecialchars($row['creneau'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?= htmlspecialchars($row['id_salle'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?= htmlspecialchars($row['id_cours'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?= htmlspecialchars($row['id_groupe'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
sga_render_footer();
