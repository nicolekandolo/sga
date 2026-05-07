<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/auth.php';

sga_admin_require_login();

$base = __DIR__ . '/../data/';
$messages = [];
$cours = charger_cours($base . 'cours.json')['data'] ?? [];
$promotions = charger_promotions($base . 'promotions.json')['data'] ?? [];
$options = charger_options($base . 'options.json')['data'] ?? [];

// Traitement des actions POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = (string) ($_POST['csrf_token'] ?? '');
    if (!sga_csrf_validate($csrf)) {
        $messages[] = ['type' => 'danger', 'text' => 'Session invalide (CSRF). Recharge la page.'];
        goto render;
    }

    $action = sga_safe_string($_POST['action'] ?? '');

    if ($action === 'delete') {
        $coursId = sga_safe_id((string) ($_POST['cours_id'] ?? ''));
        
        if ($coursId === '') {
            $messages[] = ['type' => 'danger', 'text' => 'ID cours invalide.'];
        } else {
            $coursFiltered = [];
            $found = false;
            
            foreach ($cours as $c) {
                if (($c['id'] ?? '') !== $coursId) {
                    $coursFiltered[] = $c;
                } else {
                    $found = true;
                }
            }
            
            if (!$found) {
                $messages[] = ['type' => 'danger', 'text' => "Le cours {$coursId} n'existe pas."];
            } else {
                $save = sga_save_json_file($base . 'cours.json', $coursFiltered);
                $messages[] = ['type' => $save['ok'] ? 'success' : 'danger', 'text' => $save['ok'] ? "Cours {$coursId} supprime." : $save['message']];
                
                if ($save['ok']) {
                    $cours = $coursFiltered;
                }
            }
        }
    } elseif ($action === 'update') {
        $coursId = sga_safe_id((string) ($_POST['cours_id'] ?? ''));
        $intitule = sga_safe_string($_POST['intitule'] ?? '');
        $volumeHoraire = max(1, sga_safe_int($_POST['volume_horaire'] ?? 1));
        $type = sga_safe_string($_POST['type'] ?? '');
        $cibleId = sga_safe_id((string) ($_POST['cible_id'] ?? ''));

        if ($coursId === '' || $intitule === '' || !in_array($type, ['tronc_commun', 'option'], true) || $cibleId === '') {
            $messages[] = ['type' => 'danger', 'text' => 'Champs cours invalides.'];
        } else {
            $found = false;
            $coursUpdated = [];
            
            foreach ($cours as $c) {
                if (($c['id'] ?? '') === $coursId) {
                    $c = [
                        'id' => $coursId,
                        'intitule' => $intitule,
                        'volume_horaire' => $volumeHoraire,
                        'type' => $type,
                        'cible_id' => $cibleId,
                    ];
                    $found = true;
                }
                $coursUpdated[] = $c;
            }
            
            if (!$found) {
                $messages[] = ['type' => 'danger', 'text' => "Le cours {$coursId} n'existe pas."];
            } else {
                $save = sga_save_json_file($base . 'cours.json', $coursUpdated);
                $messages[] = ['type' => $save['ok'] ? 'success' : 'danger', 'text' => $save['ok'] ? "Cours {$coursId} modifie." : $save['message']];
                
                if ($save['ok']) {
                    $cours = $coursUpdated;
                }
            }
        }
    }
}

render:
sga_render_header('Gestion des Cours - SGA', '..');
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">Gestion des Cours</h1>
</div>

<?php foreach ($messages as $m): ?>
    <div class="alert alert-<?= htmlspecialchars($m['type'], ENT_QUOTES, 'UTF-8'); ?> alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($m['text'], ENT_QUOTES, 'UTF-8'); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endforeach; ?>

<div class="card card-soft p-3 mb-4">
    <p class="mb-0">Tableau de gestion des cours. Modifier ou supprimer un cours existant.</p>
</div>

<?php if (empty($cours)): ?>
    <div class="alert alert-info">
        Aucun cours defini. Ajoutez des cours via la page <a href="config.php">Configuration</a>.
    </div>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-hover table-sm">
            <thead class="table-light">
                <tr>
                    <th>ID Cours</th>
                    <th>Intitule</th>
                    <th>Type</th>
                    <th>Volume (h)</th>
                    <th>Cible</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cours as $c):
                    $id = $c['id'] ?? '';
                    $intitule = $c['intitule'] ?? '';
                    $type = $c['type'] ?? '';
                    $volumeHoraire = $c['volume_horaire'] ?? 0;
                    $cibleId = $c['cible_id'] ?? '';
                    $badgeClass = ($type === 'option') ? 'bg-info' : 'bg-success';
                ?>
                    <tr>
                        <td><code><?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8'); ?></code></td>
                        <td><?= htmlspecialchars($intitule, ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><span class="badge <?= htmlspecialchars($badgeClass, ENT_QUOTES, 'UTF-8'); ?>"><?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8'); ?></span></td>
                        <td><?= htmlspecialchars((string) $volumeHoraire, ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?= htmlspecialchars($cibleId, ENT_QUOTES, 'UTF-8'); ?></td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-warning" type="button" data-bs-toggle="modal" data-bs-target="#editModal<?= htmlspecialchars(sga_safe_id($id), ENT_QUOTES, 'UTF-8'); ?>">
                                ✎ Modifier
                            </button>
                            <button class="btn btn-sm btn-danger" type="button" data-bs-toggle="modal" data-bs-target="#deleteModal<?= htmlspecialchars(sga_safe_id($id), ENT_QUOTES, 'UTF-8'); ?>">
                                🗑 Supprimer
                            </button>
                        </td>
                    </tr>

                    <!-- Modal Modification -->
                    <div class="modal fade" id="editModal<?= htmlspecialchars(sga_safe_id($id), ENT_QUOTES, 'UTF-8'); ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Modifier le cours: <?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8'); ?></h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <form method="post">
                                    <div class="modal-body">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(sga_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                                        <input type="hidden" name="action" value="update">
                                        <input type="hidden" name="cours_id" value="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8'); ?>">
                                        
                                        <div class="mb-3">
                                            <label class="form-label">ID Cours</label>
                                            <input class="form-control" type="text" value="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8'); ?>" disabled>
                                            <small class="text-muted">L'ID ne peut pas etre modifie.</small>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label" for="intitule_<?= htmlspecialchars(sga_safe_id($id), ENT_QUOTES, 'UTF-8'); ?>">Intitule</label>
                                            <input class="form-control" type="text" id="intitule_<?= htmlspecialchars(sga_safe_id($id), ENT_QUOTES, 'UTF-8'); ?>" name="intitule" value="<?= htmlspecialchars($intitule, ENT_QUOTES, 'UTF-8'); ?>" required>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label" for="type_<?= htmlspecialchars(sga_safe_id($id), ENT_QUOTES, 'UTF-8'); ?>">Type</label>
                                            <select class="form-select" id="type_<?= htmlspecialchars(sga_safe_id($id), ENT_QUOTES, 'UTF-8'); ?>" name="type" required>
                                                <option value="tronc_commun" <?= ($type === 'tronc_commun') ? 'selected' : ''; ?>>Tronc commun</option>
                                                <option value="option" <?= ($type === 'option') ? 'selected' : ''; ?>>Option</option>
                                            </select>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label" for="volume_<?= htmlspecialchars(sga_safe_id($id), ENT_QUOTES, 'UTF-8'); ?>">Volume horaire</label>
                                            <input class="form-control" type="number" id="volume_<?= htmlspecialchars(sga_safe_id($id), ENT_QUOTES, 'UTF-8'); ?>" name="volume_horaire" value="<?= htmlspecialchars((string) $volumeHoraire, ENT_QUOTES, 'UTF-8'); ?>" min="1" required>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label" for="cible_<?= htmlspecialchars(sga_safe_id($id), ENT_QUOTES, 'UTF-8'); ?>">Cible (groupe)</label>
                                            <input class="form-control" type="text" id="cible_<?= htmlspecialchars(sga_safe_id($id), ENT_QUOTES, 'UTF-8'); ?>" name="cible_id" value="<?= htmlspecialchars($cibleId, ENT_QUOTES, 'UTF-8'); ?>" required>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                                        <button type="submit" class="btn btn-warning">Enregistrer modifications</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Modal Suppression -->
                    <div class="modal fade" id="deleteModal<?= htmlspecialchars(sga_safe_id($id), ENT_QUOTES, 'UTF-8'); ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header bg-danger text-white">
                                    <h5 class="modal-title">Supprimer le cours</h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <p>Etes-vous sur de vouloir supprimer le cours <strong><?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8'); ?></strong> ?</p>
                                    <p class="mb-0"><em><?= htmlspecialchars($intitule, ENT_QUOTES, 'UTF-8'); ?></em></p>
                                </div>
                                <form method="post">
                                    <div class="modal-footer">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(sga_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="cours_id" value="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8'); ?>">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                                        <button type="submit" class="btn btn-danger">Supprimer definitivement</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<div class="card card-soft p-3 mt-4">
    <h2 class="h5 mb-3">Ajouter un nouveau cours</h2>
    <form method="post" action="config.php">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(sga_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="form_type" value="add_cours">
        
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="new_cours_id">ID Cours</label>
                <input class="form-control" type="text" id="new_cours_id" name="id" placeholder="C-L1-ALGO" required>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="new_intitule">Intitule</label>
                <input class="form-control" type="text" id="new_intitule" name="intitule" placeholder="Langage C" required>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="new_volume">Volume horaire</label>
                <input class="form-control" type="number" id="new_volume" name="volume_horaire" min="1" value="4" required>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="new_type">Type</label>
                <select class="form-select" id="new_type" name="type" required>
                    <option value="tronc_commun">Tronc commun</option>
                    <option value="option">Option</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="new_cible">Cible (groupe/promotion)</label>
                <input class="form-control" type="text" id="new_cible" name="cible_id" placeholder="L1 ou OPT-L3-SEC" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">&nbsp;</label>
                <button class="btn btn-success w-100" type="submit">+ Ajouter un cours</button>
            </div>
        </div>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<?php
sga_render_footer();
