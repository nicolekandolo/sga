<?php

declare(strict_types=1);

function sga_safe_string(string $value): string
{
    $value = trim($value);
    $value = strip_tags($value);
    return preg_replace('/\s+/', ' ', $value) ?? '';
}

function sga_safe_id(string $value): string
{
    $value = sga_safe_string($value);
    $value = preg_replace('/\s+/', '', $value) ?? '';
    $value = strtoupper($value);
    // Autoriser lettres, chiffres, tiret, underscore, point
    return preg_replace('/[^A-Z0-9._-]/', '', $value) ?? '';
}

function sga_safe_int($value): int
{
    return filter_var($value, FILTER_VALIDATE_INT) === false ? 0 : (int) $value;
}

function sga_read_json_file(string $path, string $entityName): array
{
    if (!file_exists($path)) {
        return ['ok' => false, 'message' => "Fichier introuvable: {$entityName} ({$path})", 'data' => []];
    }

    $content = file_get_contents($path);
    if ($content === false) {
        return ['ok' => false, 'message' => "Impossible de lire {$entityName}.", 'data' => []];
    }

    $decoded = json_decode($content, true);
    if (!is_array($decoded)) {
        return ['ok' => false, 'message' => "Fichier {$entityName} corrompu ou JSON invalide.", 'data' => []];
    }

    return ['ok' => true, 'message' => "{$entityName} charge avec succes.", 'data' => $decoded];
}

function sga_save_json_file(string $path, array $data): array
{
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($json === false) {
        return ['ok' => false, 'message' => "Erreur de conversion JSON pour {$path}."];
    }

    $dir = dirname($path);
    $tmp = $dir . '/.' . basename($path) . '.tmp';

    $written = file_put_contents($tmp, $json, LOCK_EX);
    if ($written === false) {
        return ['ok' => false, 'message' => "Impossible d'ecrire dans {$path} (tmp)."];
    }
    if (!@rename($tmp, $path)) {
        @unlink($tmp);
        return ['ok' => false, 'message' => "Impossible d'ecrire dans {$path}."];
    }

    return ['ok' => true, 'message' => "Enregistrement termine: {$path}."];
}

function sga_csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_token'];
}

function sga_csrf_validate(string $token): bool
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $expected = $_SESSION['csrf_token'] ?? '';
    return is_string($expected) && hash_equals($expected, $token);
}

function charger_salles(string $chemin_fichier): array
{
    $result = sga_read_json_file($chemin_fichier, 'salles');
    if (!$result['ok']) {
        return $result;
    }

    return charger_salles_from_array($result['data']);
}

function charger_salles_from_array(array $rows): array
{
    $clean = [];
    $seen = [];
    foreach ($rows as $row) {
        if (!isset($row['id'], $row['designation'], $row['capacite'])) {
            continue;
        }
        $id = sga_safe_id((string) $row['id']);
        if ($id === '' || isset($seen[$id])) {
            continue;
        }
        $seen[$id] = true;
        $clean[] = [
            'id' => $id,
            'designation' => sga_safe_string((string) $row['designation']),
            'capacite' => max(0, sga_safe_int($row['capacite'])),
        ];
    }

    return ['ok' => true, 'message' => 'Salles chargees.', 'data' => $clean];
}

function charger_promotions(string $chemin_fichier): array
{
    $result = sga_read_json_file($chemin_fichier, 'promotions');
    if (!$result['ok']) {
        return $result;
    }

    return charger_promotions_from_array($result['data']);
}

function charger_promotions_from_array(array $rows): array
{
    $clean = [];
    $seen = [];
    foreach ($rows as $row) {
        if (!isset($row['id'], $row['libelle'], $row['effectif'])) {
            continue;
        }
        $id = sga_safe_id((string) $row['id']);
        if ($id === '' || isset($seen[$id])) {
            continue;
        }
        $seen[$id] = true;
        $clean[] = [
            'id' => $id,
            'libelle' => sga_safe_string((string) $row['libelle']),
            'effectif' => max(0, sga_safe_int($row['effectif'])),
        ];
    }

    return ['ok' => true, 'message' => 'Promotions chargees.', 'data' => $clean];
}

function charger_cours(string $chemin_fichier): array
{
    $result = sga_read_json_file($chemin_fichier, 'cours');
    if (!$result['ok']) {
        return $result;
    }

    return charger_cours_from_array($result['data']);
}

function charger_cours_from_array(array $rows): array
{
    $clean = [];
    $seen = [];
    foreach ($rows as $row) {
        if (!isset($row['id'], $row['intitule'], $row['volume_horaire'], $row['type'], $row['cible_id'])) {
            continue;
        }
        $id = sga_safe_id((string) $row['id']);
        if ($id === '' || isset($seen[$id])) {
            continue;
        }
        $seen[$id] = true;
        $type = sga_safe_string((string) $row['type']);
        if (!in_array($type, ['tronc_commun', 'option'], true)) {
            continue;
        }
        $cible = sga_safe_id((string) $row['cible_id']);
        if ($cible === '') {
            continue;
        }
        $clean[] = [
            'id' => $id,
            'intitule' => sga_safe_string((string) $row['intitule']),
            'volume_horaire' => max(0, sga_safe_int($row['volume_horaire'])),
            'type' => $type,
            'cible_id' => $cible,
        ];
    }

    return ['ok' => true, 'message' => 'Cours charges.', 'data' => $clean];
}

function charger_options(string $chemin_fichier): array
{
    $result = sga_read_json_file($chemin_fichier, 'options');
    if (!$result['ok']) {
        return $result;
    }

    return charger_options_from_array($result['data']);
}

function charger_options_from_array(array $rows): array
{
    $clean = [];
    $seen = [];
    foreach ($rows as $row) {
        if (!isset($row['id'], $row['libelle'], $row['promotion'], $row['effectif'])) {
            continue;
        }
        $id = sga_safe_id((string) $row['id']);
        if ($id === '' || isset($seen[$id])) {
            continue;
        }
        $seen[$id] = true;
        $clean[] = [
            'id' => $id,
            'libelle' => sga_safe_string((string) $row['libelle']),
            'promotion' => sga_safe_id((string) $row['promotion']),
            'effectif' => max(0, sga_safe_int($row['effectif'])),
        ];
    }

    return ['ok' => true, 'message' => 'Options chargees.', 'data' => $clean];
}

function charger_planning(string $chemin_fichier): array
{
    $result = sga_read_json_file($chemin_fichier, 'planning');
    if (!$result['ok']) {
        return ['ok' => true, 'message' => 'Aucun planning existant, fichier initialise.', 'data' => []];
    }

    return ['ok' => true, 'message' => 'Planning charge.', 'data' => $result['data']];
}

function salle_disponible(array $planning, string $id_salle, string $creneau): bool
{
    foreach ($planning as $item) {
        if (($item['id_salle'] ?? '') === $id_salle && ($item['creneau'] ?? '') === $creneau) {
            return false;
        }
    }
    return true;
}

function capacite_suffisante(array $salles, string $id_salle, int $effectif): bool
{
    foreach ($salles as $salle) {
        if (($salle['id'] ?? '') === $id_salle) {
            return $effectif <= (int) ($salle['capacite'] ?? 0);
        }
    }
    return false;
}

function creneau_libre_groupe(array $planning, string $id_groupe, string $creneau): bool
{
    foreach ($planning as $item) {
        if (($item['id_groupe'] ?? '') === $id_groupe && ($item['creneau'] ?? '') === $creneau) {
            return false;
        }
    }
    return true;
}

function sga_default_creneaux(): array
{
    $jours = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi'];
    $heures = ['08:00-12:00', '13:00-17:00'];
    $slots = [];
    foreach ($jours as $jour) {
        foreach ($heures as $heure) {
            $slots[] = "{$jour} {$heure}";
        }
    }
    return $slots;
}

function sga_index_by_id(array $rows): array
{
    $index = [];
    foreach ($rows as $row) {
        if (isset($row['id'])) {
            $index[$row['id']] = $row;
        }
    }
    return $index;
}

function sga_validate_coherence(array $salles, array $promotions, array $cours, array $options): array
{
    $errors = [];
    $promotionsById = sga_index_by_id($promotions);
    $optionsById = sga_index_by_id($options);

    foreach ($options as $opt) {
        $promo = (string) ($opt['promotion'] ?? '');
        if ($promo === '' || !isset($promotionsById[$promo])) {
            $errors[] = "Option " . (($opt['id'] ?? '') ?: '(sans id)') . " reference une promotion inconnue: {$promo}.";
        }
    }

    foreach ($cours as $c) {
        $type = (string) ($c['type'] ?? '');
        $cible = (string) ($c['cible_id'] ?? '');
        $id = (string) ($c['id'] ?? '');
        $vh = (int) ($c['volume_horaire'] ?? 0);

        if ($vh <= 0) {
            $errors[] = "Cours {$id}: volume_horaire invalide.";
        }
        if ($type === 'tronc_commun') {
            if (!isset($promotionsById[$cible])) {
                $errors[] = "Cours {$id}: cible_id (promotion) inconnue: {$cible}.";
            }
        } elseif ($type === 'option') {
            if (!isset($optionsById[$cible])) {
                $errors[] = "Cours {$id}: cible_id (option) inconnue: {$cible}.";
            }
        } else {
            $errors[] = "Cours {$id}: type invalide: {$type}.";
        }
    }

    if (empty($salles)) {
        $errors[] = 'Aucune salle chargee.';
    }

    return ['ok' => empty($errors), 'errors' => $errors];
}

function sga_effectif_groupe(string $groupeId, array $promotionsById, array $optionsById): int
{
    if (isset($promotionsById[$groupeId])) {
        return (int) $promotionsById[$groupeId]['effectif'];
    }
    if (isset($optionsById[$groupeId])) {
        return (int) $optionsById[$groupeId]['effectif'];
    }
    return 0;
}

function sga_libelle_groupe(string $groupeId, array $promotionsById, array $optionsById): string
{
    if (isset($promotionsById[$groupeId]['libelle'])) {
        return (string) $promotionsById[$groupeId]['libelle'];
    }
    if (isset($optionsById[$groupeId]['libelle'])) {
        return (string) $optionsById[$groupeId]['libelle'];
    }
    return $groupeId;
}

function generer_planning(array $salles, array $promotions, array $cours, array $options, array $creneaux_disponibles): array
{
    $planning = [];
    $rejets = [];

    $promotionsById = sga_index_by_id($promotions);
    $optionsById = sga_index_by_id($options);

    usort($salles, static function ($a, $b) {
        return (int) $a['capacite'] <=> (int) $b['capacite'];
    });

    $slotHours = 4;
    $expanded = [];
    foreach ($cours as $coursItem) {
        $id = (string) ($coursItem['id'] ?? '');
        $vh = (int) ($coursItem['volume_horaire'] ?? 0);
        if ($vh <= 0) {
            $rejets[] = "Cours {$id}: volume_horaire invalide.";
            continue;
        }
        if ($vh % $slotHours !== 0) {
            $rejets[] = "Cours {$id}: volume_horaire ({$vh}h) doit etre un multiple de {$slotHours}h.";
            continue;
        }
        $sessions = (int) ($vh / $slotHours);
        for ($i = 1; $i <= $sessions; $i++) {
            $copy = $coursItem;
            $copy['session_index'] = $i;
            $copy['session_total'] = $sessions;
            $expanded[] = $copy;
        }
    }

    // Trier les cours "les plus contraints" d'abord: gros effectif, peu de salles possibles.
    usort($expanded, static function (array $a, array $b) use ($promotionsById, $optionsById, $salles) {
        $gidA = (string) ($a['cible_id'] ?? '');
        $gidB = (string) ($b['cible_id'] ?? '');
        $effA = sga_effectif_groupe($gidA, $promotionsById, $optionsById);
        $effB = sga_effectif_groupe($gidB, $promotionsById, $optionsById);

        $possibleA = 0;
        $possibleB = 0;
        foreach ($salles as $s) {
            $cap = (int) ($s['capacite'] ?? 0);
            if ($cap >= $effA) {
                $possibleA++;
            }
            if ($cap >= $effB) {
                $possibleB++;
            }
        }

        // Moins de salles possibles = plus contraint
        if ($possibleA !== $possibleB) {
            return $possibleA <=> $possibleB;
        }
        // Plus grand effectif = plus contraint
        if ($effA !== $effB) {
            return $effB <=> $effA;
        }
        return strcmp((string) ($a['id'] ?? ''), (string) ($b['id'] ?? ''));
    });

    foreach ($expanded as $coursItem) {
        $groupeId = (string) ($coursItem['cible_id'] ?? '');
        $effectif = sga_effectif_groupe($groupeId, $promotionsById, $optionsById);
        if ($effectif <= 0) {
            $rejets[] = "Effectif introuvable pour le groupe {$groupeId}.";
            continue;
        }

        $slotFound = false;
        foreach ($creneaux_disponibles as $creneau) {
            if (!creneau_libre_groupe($planning, $groupeId, $creneau)) {
                continue;
            }

            foreach ($salles as $salle) {
                $idSalle = $salle['id'];
                if (!capacite_suffisante($salles, $idSalle, $effectif)) {
                    continue;
                }
                if (!salle_disponible($planning, $idSalle, $creneau)) {
                    continue;
                }

                $planning[] = [
                    'creneau' => $creneau,
                    'id_salle' => $idSalle,
                    'id_cours' => (string) ($coursItem['id'] ?? ''),
                    'intitule_cours' => (string) ($coursItem['intitule'] ?? ''),
                    'session_index' => (int) ($coursItem['session_index'] ?? 1),
                    'session_total' => (int) ($coursItem['session_total'] ?? 1),
                    'id_groupe' => $groupeId,
                    'nom_groupe' => sga_libelle_groupe($groupeId, $promotionsById, $optionsById),
                    'effectif' => $effectif,
                ];
                $slotFound = true;
                break;
            }

            if ($slotFound) {
                break;
            }
        }

        if (!$slotFound) {
            $suffix = '';
            $si = (int) ($coursItem['session_index'] ?? 1);
            $st = (int) ($coursItem['session_total'] ?? 1);
            if ($st > 1) {
                $suffix = " (seance {$si}/{$st})";
            }
            $rejets[] = "Impossible de placer le cours " . ((string) ($coursItem['id'] ?? '')) . "{$suffix} pour {$groupeId}.";
        }
    }

    return ['planning' => $planning, 'rejets' => $rejets];
}

function sauvegarder_planning(array $planning, string $chemin_fichier): array
{
    return sga_save_json_file($chemin_fichier, $planning);
}

function detecter_conflits(array $planning): array
{
    $conflicts = [];
    $seenSalle = [];
    $seenGroupe = [];

    foreach ($planning as $item) {
        $slot = (string) ($item['creneau'] ?? '');
        $salle = (string) ($item['id_salle'] ?? '');
        $groupe = (string) ($item['id_groupe'] ?? '');

        $keySalle = $slot . '|' . $salle;
        if (isset($seenSalle[$keySalle])) {
            $conflicts[] = "Collision salle: {$salle} deja occupee au creneau {$slot}.";
        } else {
            $seenSalle[$keySalle] = true;
        }

        $keyGroupe = $slot . '|' . $groupe;
        if (isset($seenGroupe[$keyGroupe])) {
            $conflicts[] = "Collision groupe: {$groupe} a deux cours au creneau {$slot}.";
        } else {
            $seenGroupe[$keyGroupe] = true;
        }
    }

    return $conflicts;
}

function generer_rapport(array $planning, array $salles, array $creneaux): string
{
    $lines = [];
    $lines[] = "Rapport d'occupation des salles";
    $lines[] = "================================";

    $total = count($creneaux);
    foreach ($salles as $salle) {
        $occupe = 0;
        foreach ($planning as $item) {
            if (($item['id_salle'] ?? '') === ($salle['id'] ?? '')) {
                $occupe++;
            }
        }
        $libre = max(0, $total - $occupe);
        $taux = $total > 0 ? round(($occupe / $total) * 100, 2) : 0;
        $lines[] = "{$salle['id']} | Occupes: {$occupe} | Libres: {$libre} | Taux: {$taux}%";
    }

    return implode(PHP_EOL, $lines) . PHP_EOL;
}

function generer_rapport_occupation(array $planning, array $salles, array $creneaux): string
{
    return generer_rapport($planning, $salles, $creneaux);
}

function sga_save_rapport(string $path, string $content): array
{
    $dir = dirname($path);
    $tmp = $dir . '/.' . basename($path) . '.tmp';
    $ok = file_put_contents($tmp, $content, LOCK_EX);
    if ($ok === false) {
        return ['ok' => false, 'message' => "Impossible d'ecrire le rapport dans {$path}."];
    }
    if (!@rename($tmp, $path)) {
        @unlink($tmp);
        return ['ok' => false, 'message' => "Impossible d'ecrire le rapport dans {$path}."];
    }
    return ['ok' => true, 'message' => 'Rapport d occupation genere.'];
}

function modifier_affectation(array $planning, int $index, string $nouveauCreneau, string $nouvelleSalle, array $salles): array
{
    if (!isset($planning[$index])) {
        return ['ok' => false, 'message' => "Affectation #{$index} introuvable.", 'data' => $planning];
    }

    $current = $planning[$index];
    $groupe = (string) ($current['id_groupe'] ?? '');
    $effectif = (int) ($current['effectif'] ?? 0);

    $testPlanning = $planning;
    unset($testPlanning[$index]);
    $testPlanning = array_values($testPlanning);

    if (!capacite_suffisante($salles, $nouvelleSalle, $effectif)) {
        return ['ok' => false, 'message' => 'Capacite insuffisante pour la salle choisie.', 'data' => $planning];
    }
    if (!salle_disponible($testPlanning, $nouvelleSalle, $nouveauCreneau)) {
        return ['ok' => false, 'message' => 'La salle est deja occupee sur ce creneau.', 'data' => $planning];
    }
    if (!creneau_libre_groupe($testPlanning, $groupe, $nouveauCreneau)) {
        return ['ok' => false, 'message' => 'Le groupe est deja occupe sur ce creneau.', 'data' => $planning];
    }

    $planning[$index]['creneau'] = $nouveauCreneau;
    $planning[$index]['id_salle'] = $nouvelleSalle;

    return ['ok' => true, 'message' => 'Affectation modifiee avec succes.', 'data' => $planning];
}

function afficher_planning_html(array $planning): string
{
    $jours = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi'];
    $plages = ['08:00-12:00', '13:00-17:00'];
    $grid = [];

    foreach ($planning as $item) {
        $parts = explode(' ', (string) ($item['creneau'] ?? ''), 2);
        if (count($parts) < 2) {
            continue;
        }
        $jour = $parts[0];
        $plage = $parts[1];
        $grid[$plage][$jour][] = $item;
    }

    ob_start();
    ?>
    <div class="table-responsive">
        <table class="table table-bordered align-middle planning-table">
            <thead class="table-light">
                <tr>
                    <th>Creneau</th>
                    <?php foreach ($jours as $jour): ?>
                        <th><?= htmlspecialchars($jour, ENT_QUOTES, 'UTF-8'); ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($plages as $plage): ?>
                    <tr>
                        <th class="bg-light"><?= htmlspecialchars($plage, ENT_QUOTES, 'UTF-8'); ?></th>
                        <?php foreach ($jours as $jour): ?>
                            <td>
                                <?php if (!empty($grid[$plage][$jour])): ?>
                                    <?php foreach ($grid[$plage][$jour] as $entry): ?>
                                        <div class="slot-card mb-2">
                                            <div><strong>Salle: <?= htmlspecialchars($entry['id_salle'] ?? '', ENT_QUOTES, 'UTF-8'); ?></strong></div>
                                            <div><?= htmlspecialchars($entry['intitule_cours'] ?? '', ENT_QUOTES, 'UTF-8'); ?></div>
                                            <div class="small text-muted">
                                                Groupe: <?= htmlspecialchars($entry['nom_groupe'] ?? ($entry['id_groupe'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <span class="text-muted">Libre</span>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
    return (string) ob_get_clean();
}
