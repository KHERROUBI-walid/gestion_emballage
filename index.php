<?php
require_once 'config/database.php';

/*
|--------------------------------------------------------------------------
| PRODUCTION EN COURS
|--------------------------------------------------------------------------
*/
$stmt = $pdo->query("
    SELECT *
    FROM production_en_cours
    ORDER BY ligne ASC
");
$production = $stmt->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| DERNIERS HISTORIQUES
|--------------------------------------------------------------------------
*/
$stmt = $pdo->query("
    SELECT *
    FROM historique_fini
    ORDER BY finished_at DESC
    LIMIT 10
");
$historique = $stmt->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| DASHBOARD JOUR
|--------------------------------------------------------------------------
*/
$stmt = $pdo->prepare("
    SELECT 
        ligne,
        COUNT(*) as gammes_faites,
        SUM(entres) as total_entres,
        SUM(surplus) as total_surplus
    FROM historique_fini
    WHERE DATE(finished_at) = CURDATE()
    GROUP BY ligne
");
$stmt->execute();
$statsJour = $stmt->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| LIGNES DISPONIBLES
|--------------------------------------------------------------------------
*/
$stmt = $pdo->query("
    SELECT DISTINCT ligne
    FROM gammes
    ORDER BY ligne ASC
");
$lignes = $stmt->fetchAll(PDO::FETCH_COLUMN);

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Dashboard Emballage</title>
    <link rel="stylesheet" href="css/dashboard.css">
</head>
<body>

<div class="app">

    <h1>📊 Dashboard Production</h1>

    <!-- =======================================
         BOUTON ACCÈS LIGNES
    ======================================== -->
    <div class="card">

        <h2>🚀 Accès lignes</h2>

        <div class="grid-lines">
            <?php foreach($lignes as $ligne): ?>
                <a class="line-btn"
                   href="formulaire.php?ligne=<?= $ligne ?>">
                    <?= $ligne ?>
                </a>
            <?php endforeach; ?>
        </div>

    </div>

    <!-- =======================================
         PRODUCTION EN COURS
    ======================================== -->
    <div class="card">

        <h2>📦 Production en cours</h2>

        <?php if(empty($production)): ?>

            <div class="empty">Aucune production active</div>

        <?php else: ?>

            <?php foreach($production as $p): ?>

                <?php
                    $sets = ceil($p['quantite'] / $p['capacite']);
                    $reste = max(0, $sets - $p['entres']);
                ?>

                <div class="queue-item">

                    <div>
                        <h3><?= htmlspecialchars($p['ligne']) ?> - <?= htmlspecialchars($p['code_gamme']) ?></h3>
                        <p>Entrés : <?= $p['entres'] ?> / <?= $sets ?></p>
                        <small>Reste : <?= $reste ?></small>
                    </div>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </div>

    <!-- =======================================
         DASHBOARD JOUR
    ======================================== -->
    <div class="card">

        <h2>📊 Production du jour</h2>

        <?php if(empty($statsJour)): ?>

            <div class="empty">Aucune donnée aujourd'hui</div>

        <?php else: ?>

            <?php foreach($statsJour as $s): ?>

                <div class="queue-item">

                    <div>
                        <h3>Ligne <?= htmlspecialchars($s['ligne']) ?></h3>
                        <p>Gammes : <?= $s['gammes_faites'] ?></p>
                        <p>Entrés : <?= $s['total_entres'] ?? 0 ?></p>
                        <p>Surplus : <?= $s['total_surplus'] ?? 0 ?></p>
                    </div>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </div>

    <!-- =======================================
         HISTORIQUE
    ======================================== -->
    <div class="card">

        <h2>✅ Historique terminé</h2>

        <?php if(empty($historique)): ?>

            <div class="empty">Aucun historique</div>

        <?php else: ?>

            <?php foreach($historique as $h): ?>

                <div class="queue-item">

                    <div>
                        <h3><?= htmlspecialchars($h['ligne']) ?> - <?= htmlspecialchars($h['code_gamme']) ?></h3>
                        <p>Quantité : <?= $h['quantite'] ?></p>
                        <p>Entrés : <?= $h['entres'] ?></p>
                        <small><?= $h['finished_at'] ?></small>
                    </div>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </div>

</div>

</body>
</html>