<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/auth.php';

sga_admin_require_login();

$base = __DIR__ . '/../data/';
$messages = [];
$salles = charger_salles($base . 'salles.json')['data'] ?? [];
$promotions = charger_promotions($base . 'promotions.json')['data'] ?? [];
$cours = charger_cours($base . 'cours.json')['data'] ?? [];
$options = charger_options($base . 'options.json')['data'] ?? [];
$coh = sga_validate_coherence($salles, $promotions, $cours, $options);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = (string) ($_POST['csrf_token'] ?? '');
    if (!sga_csrf_validate($csrf)) {
        $messages[] = ['type' => 'danger', 'text' => 'Session invalide (CSRF). Recharge la page.'];
        goto render;
    }
    $formType = sga_safe_string($_POST['form_type'] ?? '');

    if ($formType === 'add_salle') {
        $id = sga_safe_id((string) ($_POST['id'] ?? ''));
        $designation = sga_safe_string($_POST['designation'] ?? '');
        $capacite = max(0, sga_safe_int($_POST['capacite'] ?? 0));

        if ($id === '' || $designation === '' || $capacite <= 0) {
            $messages[] = ['type' => 'danger', 'text' => 'Champs salle invalides.'];
        } else {
            $exists = false;
            foreach ($salles as $salle) {
                if (($salle['id'] ?? '') === $id) {
                    $exists = true;
                    break;
                }
            }

            if ($exists) {
                $messages[] = ['type' => 'danger', 'text' => "La salle {$id} existe deja."];
            } else {
                $salles[] = ['id' => $id, 'designation' => $designation, 'capacite' => $capacite];
                $save = sga_save_json_file($base . 'salles.json', $salles);
                $messages[] = ['type' => $save['ok'] ? 'success' : 'danger', 'text' => $save['message']];
            }
        }
    } elseif ($formType === 'add_cours') {
        $id = sga_safe_id((string) ($_POST['id'] ?? ''));
        $intitule = sga_safe_string($_POST['intitule'] ?? '');
        $volumeHoraire = max(0, sga_safe_int($_POST['volume_horaire'] ?? 0));
        $type = sga_safe_string($_POST['type'] ?? '');
        $cibleId = sga_safe_id((string) ($_POST['cible_id'] ?? ''));

        if ($id === '' || $intitule === '' || $volumeHoraire <= 0 || !in_array($type, ['tronc_commun', 'option'], true) || $cibleId === '') {
            $messages[] = ['type' => 'danger', 'text' => 'Champs cours invalides.'];
        } else {
            $exists = false;
            foreach ($cours as $coursItem) {
                if (($coursItem['id'] ?? '') === $id) {
                    $exists = true;
                    break;
                }
            }

            if ($exists) {
                $messages[] = ['type' => 'danger', 'text' => "Le cours {$id} existe deja."];
            } else {
                $cours[] = [
                    'id' => $id,
                    'intitule' => $intitule,
                    'volume_horaire' => $volumeHoraire,
                    'type' => $type,
                    'cible_id' => $cibleId,
                ];
                $save = sga_save_json_file($base . 'cours.json', $cours);
                $messages[] = ['type' => $save['ok'] ? 'success' : 'danger', 'text' => $save['message']];
            }
        }
    } elseif ($formType === 'add_promotion') {
        $id = sga_safe_id((string) ($_POST['id'] ?? ''));
        $libelle = sga_safe_string($_POST['libelle'] ?? '');
        $effectif = max(0, sga_safe_int($_POST['effectif'] ?? 0));

        if ($id === '' || $libelle === '' || $effectif <= 0) {
            $messages[] = ['type' => 'danger', 'text' => 'Champs promotion invalides.'];
        } else {
            $exists = false;
            foreach ($promotions as $p) {
                if (($p['id'] ?? '') === $id) {
                    $exists = true;
                    break;
                }
            }
            if ($exists) {
                $messages[] = ['type' => 'danger', 'text' => "La promotion {$id} existe deja."];
            } else {
                $promotions[] = ['id' => $id, 'libelle' => $libelle, 'effectif' => $effectif];
                $save = sga_save_json_file($base . 'promotions.json', $promotions);
                $messages[] = ['type' => $save['ok'] ? 'success' : 'danger', 'text' => $save['message']];
            }
        }
    } elseif ($formType === 'add_option') {
        $id = sga_safe_id((string) ($_POST['id'] ?? ''));
        $libelle = sga_safe_string($_POST['libelle'] ?? '');
        $promotion = sga_safe_id((string) ($_POST['promotion'] ?? ''));
        $effectif = max(0, sga_safe_int($_POST['effectif'] ?? 0));

        if ($id === '' || $libelle === '' || $promotion === '' || $effectif <= 0) {
            $messages[] = ['type' => 'danger', 'text' => 'Champs option invalides.'];
        } else {
            $promoExists = false;
            foreach ($promotions as $p) {
                if (($p['id'] ?? '') === $promotion) {
                    $promoExists = true;
                    break;
                }
            }
            if (!$promoExists) {
                $messages[] = ['type' => 'danger', 'text' => "Promotion inconnue: {$promotion}."];
            } else {
                $exists = false;
                foreach ($options as $o) {
                    if (($o['id'] ?? '') === $id) {
                        $exists = true;
                        break;
                    }
                }
                if ($exists) {
                    $messages[] = ['type' => 'danger', 'text' => "L'option {$id} existe deja."];
                } else {
                    $options[] = ['id' => $id, 'libelle' => $libelle, 'promotion' => $promotion, 'effectif' => $effectif];
                    $save = sga_save_json_file($base . 'options.json', $options);
                    $messages[] = ['type' => $save['ok'] ? 'success' : 'danger', 'text' => $save['message']];
                }
            }
        }
    } elseif ($formType === 'replace_json') {
        $entity = sga_safe_string($_POST['entity'] ?? '');
        $raw = (string) ($_POST['json'] ?? '');
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            $messages[] = ['type' => 'danger', 'text' => 'JSON invalide.'];
        } else {
            $target = '';
            $cleaned = [];
            if ($entity === 'salles') {
                $target = $base . 'salles.json';
                $cleaned = charger_salles_from_array($decoded)['data'];
            } elseif ($entity === 'promotions') {
                $target = $base . 'promotions.json';
                $cleaned = charger_promotions_from_array($decoded)['data'];
            } elseif ($entity === 'cours') {
                $target = $base . 'cours.json';
                $cleaned = charger_cours_from_array($decoded)['data'];
            } elseif ($entity === 'options') {
                $target = $base . 'options.json';
                $cleaned = charger_options_from_array($decoded)['data'];
            } else {
                $messages[] = ['type' => 'danger', 'text' => 'Entite inconnue.'];
            }

            if ($target !== '') {
                $save = sga_save_json_file($target, $cleaned);
                $messages[] = ['type' => $save['ok'] ? 'success' : 'danger', 'text' => $save['message']];
            }
        }
    } else {
        $messages[] = ['type' => 'danger', 'text' => 'Formulaire non reconnu.'];
    }

    if (!empty($messages)) {
        $salles = charger_salles($base . 'salles.json')['data'] ?? [];
        $promotions = charger_promotions($base . 'promotions.json')['data'] ?? [];
        $cours = charger_cours($base . 'cours.json')['data'] ?? [];
        $options = charger_options($base . 'options.json')['data'] ?? [];
        $coh = sga_validate_coherence($salles, $promotions, $cours, $options);
    }
}

render:
sga_render_header('Administration - SGA', '..');
?>

<h1 class="h3 mb-4">Administration des donnees</h1>

<?php foreach ($messages as $m): ?>
    <div class="alert alert-<?= htmlspecialchars($m['type'], ENT_QUOTES, 'UTF-8'); ?>">
        <?= htmlspecialchars($m['text'], ENT_QUOTES, 'UTF-8'); ?>
    </div>
<?php endforeach; ?>

<?php if (!$coh['ok']): ?>
    <div class="alert alert-warning">
        <div class="fw-bold mb-2">Attention: incoherences detectees</div>
        <?php foreach ($coh['errors'] as $e): ?>
            <div><?= htmlspecialchars($e, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endforeach; ?>
        <div class="mt-2 small">Voir aussi la page <a href="diagnostic.php">Diagnostic</a>.</div>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card card-soft p-3 mb-3">
            <h2 class="h5">Ajouter une salle</h2>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(sga_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="form_type" value="add_salle">
                <div class="mb-3">
                    <label class="form-label" for="salle_id">ID salle</label>
                    <input class="form-control" type="text" id="salle_id" name="id" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="designation">Designation</label>
                    <input class="form-control" type="text" id="designation" name="designation" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="capacite">Capacite</label>
                    <input class="form-control" type="number" id="capacite" name="capacite" min="1" required>
                </div>
                <button class="btn btn-primary" type="submit">Ajouter salle</button>
            </form>
        </div>

        <div class="card card-soft p-3">
            <h2 class="h5">Ajouter un cours</h2>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(sga_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="form_type" value="add_cours">
                <div class="mb-3">
                    <label class="form-label" for="cours_id">ID cours</label>
                    <input class="form-control" type="text" id="cours_id" name="id" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="intitule">Intitule</label>
                    <input class="form-control" type="text" id="intitule" name="intitule" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="volume_horaire">Volume horaire</label>
                    <input class="form-control" type="number" id="volume_horaire" name="volume_horaire" min="1" value="4" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="type">Type</label>
                    <select class="form-select" id="type" name="type" required>
                        <option value="tronc_commun">Tronc commun</option>
                        <option value="option">Option</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="cible_id">Cible (groupe)</label>
                    <input class="form-control" type="text" id="cible_id" name="cible_id" required>
                </div>
                <button class="btn btn-primary" type="submit">Ajouter cours</button>
            </form>
        </div>

        <div class="card card-soft p-3 mt-3">
            <h2 class="h5">Ajouter une promotion</h2>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(sga_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="form_type" value="add_promotion">
                <div class="mb-3">
                    <label class="form-label" for="promo_id">ID promotion</label>
                    <input class="form-control" type="text" id="promo_id" name="id" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="promo_libelle">Libelle</label>
                    <input class="form-control" type="text" id="promo_libelle" name="libelle" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="promo_effectif">Effectif</label>
                    <input class="form-control" type="number" id="promo_effectif" name="effectif" min="1" required>
                </div>
                <button class="btn btn-primary" type="submit">Ajouter promotion</button>
            </form>
        </div>

        <div class="card card-soft p-3 mt-3">
            <h2 class="h5">Ajouter une option</h2>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(sga_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="form_type" value="add_option">
                <div class="mb-3">
                    <label class="form-label" for="opt_id">ID option</label>
                    <input class="form-control" type="text" id="opt_id" name="id" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="opt_libelle">Libelle</label>
                    <input class="form-control" type="text" id="opt_libelle" name="libelle" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="opt_promo">Promotion</label>
                    <select class="form-select" id="opt_promo" name="promotion" required>
                        <?php foreach ($promotions as $p): ?>
                            <option value="<?= htmlspecialchars($p['id'], ENT_QUOTES, 'UTF-8'); ?>"><?= htmlspecialchars($p['id'], ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="opt_effectif">Effectif</label>
                    <input class="form-control" type="number" id="opt_effectif" name="effectif" min="1" required>
                </div>
                <button class="btn btn-primary" type="submit">Ajouter option</button>
            </form>
        </div>

        <div class="card card-soft p-3 mt-3">
            <h2 class="h5">Remplacer un fichier JSON (avance)</h2>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(sga_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="form_type" value="replace_json">
                <div class="mb-3">
                    <label class="form-label" for="entity">Fichier</label>
                    <select class="form-select" id="entity" name="entity" required>
                        <option value="salles">salles.json</option>
                        <option value="promotions">promotions.json</option>
                        <option value="cours">cours.json</option>
                        <option value="options">options.json</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="json">JSON (tableau)</label>
                    <textarea class="form-control font-monospace" id="json" name="json" rows="10" placeholder='[{"id":"..."}]' required></textarea>
                    <div class="form-text">Le contenu est nettoye/normalise avant sauvegarde.</div>
                </div>
                <button class="btn btn-outline-primary" type="submit">Remplacer</button>
            </form>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card card-soft p-3 mb-3">
            <h2 class="h6">Apercu salles</h2>
            <pre class="mb-0 small"><?= htmlspecialchars(json_encode($salles, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?></pre>
        </div>
        <div class="card card-soft p-3 mb-3">
            <h2 class="h6">Apercu promotions</h2>
            <pre class="mb-0 small"><?= htmlspecialchars(json_encode($promotions, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?></pre>
        </div>
        <div class="card card-soft p-3 mb-3">
            <h2 class="h6">Apercu cours</h2>
            <pre class="mb-0 small"><?= htmlspecialchars(json_encode($cours, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?></pre>
        </div>
        <div class="card card-soft p-3">
            <h2 class="h6">Apercu options</h2>
            <pre class="mb-0 small"><?= htmlspecialchars(json_encode($options, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?></pre>
        </div>
    </div>
</div>

<?php
sga_render_footer();
