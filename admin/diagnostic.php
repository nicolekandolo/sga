<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/auth.php';

sga_admin_require_login();

$base = __DIR__ . '/../data/';
$sallesR = charger_salles($base . 'salles.json');
$promotionsR = charger_promotions($base . 'promotions.json');
$coursR = charger_cours($base . 'cours.json');
$optionsR = charger_options($base . 'options.json');
$planningR = charger_planning($base . 'planning.json');

$salles = $sallesR['data'] ?? [];
$promotions = $promotionsR['data'] ?? [];
$cours = $coursR['data'] ?? [];
$options = $optionsR['data'] ?? [];
$planning = $planningR['data'] ?? [];

$coh = sga_validate_coherence($salles, $promotions, $cours, $options);

$warnings = [];
$maxCap = 0;
foreach ($salles as $s) {
    $maxCap = max($maxCap, (int) ($s['capacite'] ?? 0));
}
foreach ($promotions as $p) {
    $eff = (int) ($p['effectif'] ?? 0);
    $id = (string) ($p['id'] ?? '');
    if ($eff > 0 && $maxCap > 0 && $eff > $maxCap) {
        $warnings[] = "Promotion {$id}: effectif {$eff} > capacite max salle {$maxCap} (cours tronc_commun impossibles a placer).";
    }
}

$conflicts = detecter_conflits($planning);

sga_render_header('Diagnostic - SGA', '..');
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">Diagnostic donnees & planning</h1>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card card-soft p-3">
            <h2 class="h5">Cohérence des donnees</h2>
            <?php if ($coh['ok']): ?>
                <div class="alert alert-success mb-0">OK: donnees coherentes.</div>
            <?php else: ?>
                <div class="alert alert-danger">
                    <div class="fw-bold mb-2">Problemes detectes</div>
                    <?php foreach ($coh['errors'] as $e): ?>
                        <div><?= htmlspecialchars($e, ENT_QUOTES, 'UTF-8'); ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($warnings)): ?>
                <div class="alert alert-warning mb-0">
                    <div class="fw-bold mb-2">Avertissements</div>
                    <?php foreach ($warnings as $w): ?>
                        <div><?= htmlspecialchars($w, ENT_QUOTES, 'UTF-8'); ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card card-soft p-3">
            <h2 class="h5">Conflits du planning courant</h2>
            <?php if (empty($planning)): ?>
                <div class="alert alert-secondary mb-0">Aucun planning charge.</div>
            <?php elseif (empty($conflicts)): ?>
                <div class="alert alert-success mb-0">Aucun conflit detecte.</div>
            <?php else: ?>
                <div class="alert alert-danger mb-0">
                    <?php foreach ($conflicts as $c): ?>
                        <div><?= htmlspecialchars($c, ENT_QUOTES, 'UTF-8'); ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
sga_render_footer();

