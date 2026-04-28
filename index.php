<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';

$base = __DIR__ . '/data/';
$messages = [];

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

if (isset($_GET['action']) && $_GET['action'] === 'generer') {
    $result = generer_planning($salles, $promotions, $cours, $options, sga_default_creneaux());
    $planning = $result['planning'];
    $save = sauvegarder_planning($planning, $base . 'planning.json');
    $messages[] = $save['message'];

    if (!empty($result['rejets'])) {
        foreach ($result['rejets'] as $rej) {
            $messages[] = $rej;
        }
    } else {
        $messages[] = 'Planning genere sans conflit.';
    }
}

if (isset($_GET['action']) && $_GET['action'] === 'rapport') {
    $content = generer_rapport($planning, $salles, sga_default_creneaux());
    $saveReport = sga_save_rapport($base . 'rapport_occupation.txt', $content);
    $messages[] = $saveReport['message'];
}

$conflicts = detecter_conflits($planning);

sga_render_header('SGA - Planning');
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Planning hebdomadaire</h1>
    <div class="d-flex gap-2">
        <?php $self = basename((string) ($_SERVER['PHP_SELF'] ?? 'index.php')); ?>
        <a href="<?= htmlspecialchars($self, ENT_QUOTES, 'UTF-8'); ?>?action=generer" class="btn btn-primary">Generer automatiquement</a>
        <a href="<?= htmlspecialchars($self, ENT_QUOTES, 'UTF-8'); ?>?action=rapport" class="btn btn-outline-primary">Generer rapport</a>
    </div>
</div>

<div class="card card-soft p-3 mb-4">
    <p class="mb-2">Semaine: lundi a vendredi, creneaux de 4h.</p>
    <p class="mb-0 text-muted">Regles actives: capacite, collision salle, collision groupe.</p>
</div>

<?php if (!empty($messages)): ?>
    <div class="alert alert-info">
        <?php foreach ($messages as $message): ?>
            <div><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if (!empty($conflicts)): ?>
    <div class="alert alert-danger">
        <h2 class="h6">Conflits detectes</h2>
        <?php foreach ($conflicts as $conflict): ?>
            <div><?= htmlspecialchars($conflict, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="alert alert-success">Aucun conflit detecte.</div>
<?php endif; ?>

<?= afficher_planning_html($planning); ?>

<?php
sga_render_footer();
