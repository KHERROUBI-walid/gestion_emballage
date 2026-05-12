<?php
require_once 'config/database.php';

/*
|--------------------------------------------------------------------------
| LIGNES
|--------------------------------------------------------------------------
*/
$stmt = $pdo->query("
    SELECT DISTINCT ligne
    FROM gammes
    ORDER BY ligne ASC
");

$lignesBDD = $stmt->fetchAll(PDO::FETCH_COLUMN);

if (!isset($_GET['ligne'])) {
    header('Location: formulaire.php');
    exit;
}

$ligne = $_GET['ligne'];

/*
|--------------------------------------------------------------------------
| PROD EN COURS
|--------------------------------------------------------------------------
*/
$stmt = $pdo->prepare("
    SELECT *
    FROM production_en_cours
    WHERE ligne = ?
    LIMIT 1
");

$stmt->execute([$ligne]);

$current = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$current) {
    header('Location: formulaire.php?ligne='.$ligne);
    exit;
}

/*
|--------------------------------------------------------------------------
| CALCULS
|--------------------------------------------------------------------------
*/
$piecesInconnues = (int)$current['pieces_inconnues'];

$dejaFabrique = (int)$current['deja_fabrique'];

$quantiteRestante = max(
    0,
    (int)$current['quantite'] - $dejaFabrique
);

if ($piecesInconnues) {

    $setsRequis = 0;

} else {

    $setsRequis = ceil(
        $quantiteRestante / $current['capacite']
    );
}

/*
|--------------------------------------------------------------------------
| ZONES
|--------------------------------------------------------------------------
*/
function getZone($pdo, $code)
{
    if (!$code) {
        return null;
    }

    $stmt = $pdo->prepare("
        SELECT zone
        FROM localisation
        WHERE code_emballage = ?
        LIMIT 1
    ");

    $stmt->execute([$code]);

    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    return $row['zone'] ?? '-';
}

$zone1 = getZone($pdo, $current['emballage_1']);
$zone2 = getZone($pdo, $current['emballage_2']);

/*
|--------------------------------------------------------------------------
| AJOUT ENTRÉS
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajouter'])) {

    $ajout = (int) $_POST['ajout'];

    if ($ajout > 0) {

        $stmt = $pdo->prepare("
            UPDATE production_en_cours
            SET entres = entres + ?
            WHERE id = ?
        ");

        $stmt->execute([
            $ajout,
            $current['id']
        ]);
    }

    header('Location: production.php?ligne='.$ligne);
    exit;
}

/*
|--------------------------------------------------------------------------
| HISTORIQUE
|--------------------------------------------------------------------------
*/
function saveHistorique($pdo, $current, $setsRequis)
{
    $reste = max(
        0,
        $setsRequis - $current['entres']
    );

    $surplus = max(
        0,
        $current['entres'] - $setsRequis
    );

    $stmt = $pdo->prepare("
        INSERT INTO historique_fini
        (
            ligne,
            code_gamme,
            quantite,
            capacite,
            emballage_1,
            emballage_2,
            entres,
            surplus,
            pieces_inconnues,
            deja_fabrique,
            started_at,
            finished_at
        )
        VALUES
        (
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW()
        )
    ");

    $stmt->execute([
        $current['ligne'],
        $current['code_gamme'],
        $current['quantite'],
        $current['capacite'],
        $current['emballage_1'],
        $current['emballage_2'],
        $current['entres'],
        $surplus,
        $current['pieces_inconnues'],
        $current['deja_fabrique'],
        $current['started_at']
    ]);
}

/*
|--------------------------------------------------------------------------
| NEXT
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['next'])) {

    saveHistorique($pdo, $current, $setsRequis);

    $stmt = $pdo->prepare("
        SELECT *
        FROM file_attente
        WHERE ligne = ?
        ORDER BY ordre_affichage ASC
        LIMIT 1
    ");

    $stmt->execute([$ligne]);

    $nextQueue = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($nextQueue) {

        $stmt = $pdo->prepare("
            UPDATE production_en_cours
            SET
                code_gamme = ?,
                quantite = ?,
                capacite = ?,
                emballage_1 = ?,
                emballage_2 = ?,
                entres = 0,
                pieces_inconnues = ?,
                deja_fabrique = ?,
                started_at = NOW()
            WHERE id = ?
        ");

        $stmt->execute([
            $nextQueue['code_gamme'],
            $nextQueue['quantite'],
            $nextQueue['capacite'],
            $nextQueue['emballage_1'],
            $nextQueue['emballage_2'],
            $nextQueue['pieces_inconnues'],
            $nextQueue['deja_fabrique'],
            $current['id']
        ]);

        $stmt = $pdo->prepare("
            DELETE FROM file_attente
            WHERE id = ?
        ");

        $stmt->execute([
            $nextQueue['id']
        ]);

        header('Location: production.php?ligne='.$ligne);
        exit;

    } else {

        $stmt = $pdo->prepare("
            DELETE FROM production_en_cours
            WHERE id = ?
        ");

        $stmt->execute([
            $current['id']
        ]);

        header('Location: formulaire.php?ligne='.$ligne);
        exit;
    }
}

/*
|--------------------------------------------------------------------------
| FIN PROD
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['finish'])) {

    saveHistorique($pdo, $current, $setsRequis);

    $stmt = $pdo->prepare("
        DELETE FROM production_en_cours
        WHERE id = ?
    ");

    $stmt->execute([
        $current['id']
    ]);

    header('Location: formulaire.php?ligne='.$ligne);
    exit;
}

/*
|--------------------------------------------------------------------------
| ETAT
|--------------------------------------------------------------------------
*/
if ($piecesInconnues) {

    $etatLabel = 'SUIVI LIBRE';
    $etatValeur = '-';
    $etatClass = 'blue';

} else {

    $reste = max(
        0,
        $setsRequis - $current['entres']
    );

    $surplus = max(
        0,
        $current['entres'] - $setsRequis
    );

    $etatLabel = 'RESTE';
    $etatValeur = $reste;
    $etatClass = 'red';

    if ($reste === 0) {
        $etatClass = 'green';
    }

    if ($surplus > 0) {

        $etatLabel = 'SURPLUS';
        $etatValeur = $surplus;
        $etatClass = 'green';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">

<meta
name="viewport"
content="width=device-width,initial-scale=1"
>

<title>Production</title>

<link
rel="stylesheet"
href="css/style.css"
>

</head>
<body>

<div class="production-page">

<a
href="formulaire.php?ligne=<?= $ligne ?>"
class="back-btn"
>
← Retour
</a>

<!-- TABS -->
<div class="tabs">

<?php foreach($lignesBDD as $tabLigne): ?>

<a
href="production.php?ligne=<?= $tabLigne ?>"
class="tab <?= $ligne === $tabLigne ? 'active':'' ?>"
>
<?= htmlspecialchars($tabLigne) ?>
</a>

<?php endforeach; ?>

</div>

<h1>
📊 Production - <?= htmlspecialchars($ligne) ?>
</h1>

<div class="prod-card">

<div class="badge-green">

Gamme en cours :
<?= htmlspecialchars($current['code_gamme']) ?>

</div>

<div class="emb-block">

<small>📦 Emballages :</small>

<h2>
<?= htmlspecialchars($current['emballage_1']) ?>
</h2>

<?php if (!empty($current['emballage_2'])): ?>

<h2>
<?= htmlspecialchars($current['emballage_2']) ?>
</h2>

<?php endif; ?>

</div>

<div class="location-box">

📍 <?= $zone1 ?>

<?php if ($zone2): ?>
/ <?= $zone2 ?>
<?php endif; ?>

</div>

<?php if(!$piecesInconnues): ?>

<div class="prod-info">

<p>
🎯 Objectif :
<strong>
<?= $current['quantite'] ?> pièces
</strong>
</p>

<?php if($dejaFabrique > 0): ?>

<p>
⚙ Déjà fabriqué :
<strong>
<?= $dejaFabrique ?>
</strong>
</p>

<p>
📦 Pièces restantes :
<strong>
<?= $quantiteRestante ?>
</strong>
</p>

<?php endif; ?>

</div>

<?php endif; ?>

<div class="stats-grid">

<?php if(!$piecesInconnues): ?>

<div class="stat-box">

<small>REQUIS</small>

<h2>
<?= $setsRequis ?>
</h2>

</div>

<?php endif; ?>

<div class="stat-box">

<small>ENTRÉS</small>

<h2>
<?= $current['entres'] ?>
</h2>

</div>

<div class="stat-box <?= $etatClass ?>">

<small>
<?= $etatLabel ?>
</small>

<h2>
<?= $etatValeur ?>
</h2>

</div>

</div>

<form method="POST" class="add-form">

<input
type="number"
name="ajout"
placeholder="+ emballages ramenés"
required
>

<button
type="submit"
name="ajouter"
class="vertical-btn"
>
Ajouter
</button>

</form>

<form
method="POST"
onsubmit="return confirm('Passer à la gamme suivante ?')"
>

<button
type="submit"
name="next"
class="next-btn"
>
→ Gamme suivante
</button>

</form>

<form
method="POST"
onsubmit="return confirm('Confirmer fin de production ?')"
>

<button
type="submit"
name="finish"
class="finish-btn"
>
Production Gamme Finie
</button>

</form>

</div>

</div>

</body>
</html>