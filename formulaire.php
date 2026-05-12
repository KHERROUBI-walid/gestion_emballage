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

$ligneActive = $_GET['ligne'] ?? $lignesBDD[0] ?? null;

if (!in_array($ligneActive, $lignesBDD)) {
    $ligneActive = $lignesBDD[0] ?? null;
}

/*
|--------------------------------------------------------------------------
| EMBALLAGES LIST (AUTO COMPLETE)
|--------------------------------------------------------------------------
*/
$stmt = $pdo->query("
    SELECT nom
    FROM emballages
    ORDER BY nom ASC
");

$emballagesList = $stmt->fetchAll(PDO::FETCH_COLUMN);

// 🔒 FAST LOOKUP (IMPORTANT)
$emballagesValides = array_flip($emballagesList);

/*
|--------------------------------------------------------------------------
| UPDATE ORDRE DRAG DROP
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order'])) {

    if (!empty($_POST['order'])) {

        foreach ($_POST['order'] as $position => $id) {

            $stmt = $pdo->prepare("
                UPDATE file_attente
                SET ordre_affichage = ?
                WHERE id = ?
            ");

            $stmt->execute([$position, $id]);
        }
    }

    exit;
}

/*
|--------------------------------------------------------------------------
| UPDATE FILE ITEM
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_queue'])) {

    $id = (int) $_POST['id'];
    $quantite = !empty($_POST['quantite']) ? (int) $_POST['quantite'] : null;
    $piecesInconnues = isset($_POST['pieces_inconnues']) ? 1 : 0;
    $dejaFabrique = !empty($_POST['deja_fabrique']) ? (int) $_POST['deja_fabrique'] : 0;

    $stmt = $pdo->prepare("
        UPDATE file_attente
        SET quantite = ?, deja_fabrique = ?, pieces_inconnues = ?
        WHERE id = ?
    ");

    $stmt->execute([$quantite, $dejaFabrique, $piecesInconnues, $id]);

    header("Location: formulaire.php?ligne=".$ligneActive);
    exit;
}

/*
|--------------------------------------------------------------------------
| AJOUT FILE
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_queue'])) {

    $code = strtoupper(trim($_POST['code_gamme']));
    $quantite = !empty($_POST['quantite']) ? (int) $_POST['quantite'] : null;
    $piecesInconnues = isset($_POST['pieces_inconnues']) ? 1 : 0;
    $dejaFabrique = !empty($_POST['deja_fabrique']) ? (int) $_POST['deja_fabrique'] : 0;

    $emballageManuel = isset($_POST['emballage_manuel']);

    /*
    |--------------------------------------------------------------------------
    | MODE EMBALLAGE DIRECT (MANUEL)
    |--------------------------------------------------------------------------
    */
    if ($emballageManuel) {

        $emb1 = strtoupper(trim($_POST['emballage_1'] ?? ''));
        $emb2 = strtoupper(trim($_POST['emballage_2'] ?? ''));

        // 🔒 VALIDATION SERVEUR OBLIGATOIRE
        if (!isset($emballagesValides[$emb1])) {
            die("❌ Emballage 1 invalide : " . htmlspecialchars($emb1));
        }

        if ($emb2 !== '' && !isset($emballagesValides[$emb2])) {
            die("❌ Emballage 2 invalide : " . htmlspecialchars($emb2));
        }

        if ($emb2 === '') {
            $emb2 = null;
        }

        $stmt = $pdo->prepare("
            INSERT INTO file_attente
            (ligne, code_gamme, quantite, capacite, emballage_1, emballage_2, pieces_inconnues, deja_fabrique, ordre_affichage)
            VALUES
            (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $ligneActive,
            'MANUEL',
            $quantite,
            1,
            $emb1,
            $emb2,
            $piecesInconnues,
            $dejaFabrique,
            time()
        ]);

    } else {

        /*
        |--------------------------------------------------------------------------
        | GAMME CLASSIQUE
        |--------------------------------------------------------------------------
        */
        $stmt = $pdo->prepare("
            SELECT *
            FROM gammes
            WHERE code_gamme = ?
            AND ligne = ?
            LIMIT 1
        ");

        $stmt->execute([$code, $ligneActive]);

        $gamme = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($gamme) {

            $stmt = $pdo->prepare("
                INSERT INTO file_attente
                (ligne, code_gamme, quantite, capacite, emballage_1, emballage_2, pieces_inconnues, deja_fabrique, ordre_affichage)
                VALUES
                (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $ligneActive,
                $gamme['code_gamme'],
                $quantite,
                $gamme['capacite'],
                $gamme['emballage_1'],
                $gamme['emballage_2'],
                $piecesInconnues,
                $dejaFabrique,
                time()
            ]);
        }
    }

    header("Location: formulaire.php?ligne=".$ligneActive);
    exit;
}

/*
|--------------------------------------------------------------------------
| DELETE
|--------------------------------------------------------------------------
*/
if (isset($_GET['delete'])) {

    $stmt = $pdo->prepare("
        DELETE FROM file_attente
        WHERE id = ?
    ");

    $stmt->execute([
        (int) $_GET['delete']
    ]);

    header("Location: formulaire.php?ligne=".$ligneActive);
    exit;
}

/*
|--------------------------------------------------------------------------
| START PROD
|--------------------------------------------------------------------------
*/
if (isset($_GET['start'])) {

    $stmt = $pdo->prepare("
        SELECT *
        FROM production_en_cours
        WHERE ligne = ?
        LIMIT 1
    ");

    $stmt->execute([$ligneActive]);

    $alreadyRunning = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$alreadyRunning) {

        $stmt = $pdo->prepare("
            SELECT *
            FROM file_attente
            WHERE ligne = ?
            ORDER BY ordre_affichage ASC
            LIMIT 1
        ");

        $stmt->execute([$ligneActive]);

        $item = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($item) {

            $stmt = $pdo->prepare("
                INSERT INTO production_en_cours
                (
                    ligne,
                    code_gamme,
                    quantite,
                    capacite,
                    emballage_1,
                    emballage_2,
                    entres,
                    pieces_inconnues,
                    deja_fabrique,
                    started_at
                )
                VALUES
                (
                    ?, ?, ?, ?, ?, ?, 0, ?, ?, NOW()
                )
            ");

            $stmt->execute([
                $ligneActive,
                $item['code_gamme'],
                $item['quantite'],
                $item['capacite'],
                $item['emballage_1'],
                $item['emballage_2'],
                $item['pieces_inconnues'],
                $item['deja_fabrique']
            ]);

            $stmt = $pdo->prepare("
                DELETE FROM file_attente
                WHERE id = ?
            ");

            $stmt->execute([$item['id']]);
        }
    }

    header("Location: production.php?ligne=".$ligneActive);
    exit;
}


/*
|--------------------------------------------------------------------------
| EMBALLAGES LIST (AUTO COMPLETE)
|--------------------------------------------------------------------------
*/
$stmt = $pdo->query("
    SELECT nom
    FROM emballages
    ORDER BY nom ASC
");

$emballagesList = $stmt->fetchAll(PDO::FETCH_COLUMN);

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

$stmt->execute([$ligneActive]);

$prodEnCours = $stmt->fetch(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| FILE ATTENTE
|--------------------------------------------------------------------------
*/
$stmt = $pdo->prepare("
    SELECT *
    FROM file_attente
    WHERE ligne = ?
    ORDER BY ordre_affichage ASC, id ASC
");

$stmt->execute([$ligneActive]);

$queue = $stmt->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| HISTORIQUE
|--------------------------------------------------------------------------
*/
$stmt = $pdo->prepare("
    SELECT *
    FROM historique_fini
    WHERE ligne = ?
    ORDER BY finished_at DESC
    LIMIT 15
");

$stmt->execute([$ligneActive]);

$historique = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Gestion Emballage</title>

<link rel="stylesheet" href="css/style.css">

<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>

</head>
<body>

<div class="app">

<a href="index.php" class="back-btn">
← Dashboard
</a>

<div class="tabs">

<?php foreach($lignesBDD as $ligne): ?>

<a
href="?ligne=<?= $ligne ?>"
class="tab <?= $ligneActive === $ligne ? 'active':'' ?>"
>
<?= htmlspecialchars($ligne) ?>
</a>

<?php endforeach; ?>

</div>

<!-- AJOUT -->
<div class="card">

<h2>➕ Ajouter une gamme</h2>

<form method="POST">

<input
type="text"
name="code_gamme"
placeholder="Code gamme"
>

<div class="mini-link">
<label>
<input type="checkbox" id="manuelToggle" name="emballage_manuel">
Je connais l'emballage
</label>
</div>

<div id="manuelZone" style="display:none;">

<div class="autocomplete">

<input
type="text"
name="emballage_1"
id="emb1"
placeholder="Emballage 1"
autocomplete="off"
>

<div id="suggestions1" class="suggestions"></div>

</div>

<div class="autocomplete">

<input
type="text"
name="emballage_2"
id="emb2"
placeholder="Emballage 2 (optionnel)"
autocomplete="off"
>

<div id="suggestions2" class="suggestions"></div>

</div>

</div>

<input
type="number"
name="quantite"
placeholder="Quantité pièces"
>

<div class="mini-link">
<label>
<input type="checkbox" id="piecesToggle" name="pieces_inconnues">
Nombre de pièces inconnu
</label>
</div>

<div class="mini-link">

<label>
<input type="checkbox" id="startedToggle">
Gamme déjà commencée
</label>

</div>

<div id="startedZone" style="display:none;">

<input
type="number"
name="deja_fabrique"
placeholder="Pièces déjà fabriquées"
>

</div>

<button
class="blue-btn"
type="submit"
name="add_queue"
>
Ajouter à la file
</button>

</form>

</div>

<!-- PROD EN COURS -->
<?php if ($prodEnCours): ?>

<div class="card resume-card">

<h2>🔄 Production en cours</h2>

<div class="resume-box">

<div>

<strong>
<?= htmlspecialchars($prodEnCours['code_gamme']) ?>
</strong>

<p>
<?= htmlspecialchars($prodEnCours['ligne']) ?>
</p>

</div>

<a
href="production.php?ligne=<?= $prodEnCours['ligne'] ?>"
class="resume-arrow"
>
Reprendre →
</a>

</div>

</div>

<?php endif; ?>

<!-- FILE -->
<div class="card">

<h2>📋 File d'attente</h2>

<?php if(empty($queue)): ?>

<div class="empty">
Aucune gamme ajoutée
</div>

<?php else: ?>

<div id="queueContainer">

<?php foreach($queue as $item): ?>

<div
class="queue-item draggable-item"
data-id="<?= $item['id'] ?>"
>

<div>

<h3>
<?= htmlspecialchars($item['code_gamme']) ?>
</h3>

<p>

<?php if($item['quantite']): ?>

<?= $item['quantite'] ?> pièces

<?php else: ?>

Nombre de pièces inconnues

<?php endif; ?>

</p>

<?php if($item['deja_fabrique'] > 0): ?>

<small>
Déjà fabriqué :
<?= $item['deja_fabrique'] ?>
</small>

<?php endif; ?>

</div>

<div class="queue-actions">

<button
class="edit-btn"
onclick="openEdit(
<?= $item['id'] ?>,
'<?= htmlspecialchars($item['quantite']) ?>',
<?= $item['pieces_inconnues'] ?>
)"
>
✏️
</button>

<a
class="delete-btn"
href="?ligne=<?= $ligneActive ?>&delete=<?= $item['id'] ?>"
>
🗑
</a>

</div>

</div>

<?php endforeach; ?>

</div>

<a
class="green-btn"
href="?ligne=<?= $ligneActive ?>&start=1"
>
🚀 Démarrer
</a>

<?php endif; ?>

</div>

<!-- HISTORIQUE -->
<div class="card">

<h2>✅ Historique</h2>

<?php if(empty($historique)): ?>

<div class="empty">
Aucun historique
</div>

<?php else: ?>

<?php foreach($historique as $item): ?>

<div class="queue-item history-done">

<div>

<h3>
<?= htmlspecialchars($item['code_gamme']) ?>
✔
</h3>

<p>
📅
<?= date('d/m/Y', strtotime($item['finished_at'])) ?>
</p>

<p>
🕒
<?= date('H:i', strtotime($item['finished_at'])) ?>
</p>

</div>

</div>

<?php endforeach; ?>

<?php endif; ?>

</div>

</div>

<!-- MODAL EDIT -->
<div id="editModal" class="modal">

<div class="modal-content">

<form method="POST">

<input type="hidden" name="id" id="editId">

<input
type="number"
name="quantite"
id="editQuantite"
placeholder="Quantité"
>

<label>
<input
type="checkbox"
name="pieces_inconnues"
id="editPiecesInconnues"
>
Pièces inconnues
</label>

<button
type="submit"
name="edit_queue"
class="blue-btn"
>
Enregistrer
</button>

</form>

</div>

</div>

<script>

document.getElementById('manuelToggle')
.addEventListener('change', function(){

document.getElementById('manuelZone').style.display =
this.checked ? 'block' : 'none';

});

document.getElementById('startedToggle')
.addEventListener('change', function(){

document.getElementById('startedZone').style.display =
this.checked ? 'block' : 'none';

});

function openEdit(id, quantite, piecesInconnues){

document.getElementById('editModal').style.display = 'flex';

document.getElementById('editId').value = id;

document.getElementById('editQuantite').value = quantite;

document.getElementById('editPiecesInconnues').checked =
piecesInconnues == 1;

}

window.onclick = function(e){

const modal = document.getElementById('editModal');

if(e.target == modal){
modal.style.display = 'none';
}

}

new Sortable(queueContainer, {

animation: 150,

onEnd: function () {

let order = [];

document.querySelectorAll('.draggable-item')
.forEach(item => {

order.push(item.dataset.id);

});

fetch('formulaire.php?ligne=<?= $ligneActive ?>', {

method: 'POST',

headers: {
'Content-Type': 'application/x-www-form-urlencoded'
},

body:
'update_order=1&' +
order.map(id => 'order[]=' + id).join('&')

});

}

});

/****** Auto complete ******/
const emballages = <?= json_encode($emballagesList) ?>;

function setupAutocomplete(inputId, boxId){

    const input = document.getElementById(inputId);
    const box = document.getElementById(boxId);

    input.addEventListener('input', function(){

        const val = this.value.toLowerCase();

        box.innerHTML = '';

        if(val.length < 1){
            return;
        }

        const filtered = emballages.filter(e =>
            e.toLowerCase().includes(val)
        );

        filtered.slice(0,8).forEach(item => {

            const div = document.createElement('div');
            div.textContent = item;

            div.onclick = function(){
                input.value = item;
                box.innerHTML = '';
            };

            box.appendChild(div);

        });

    });

    document.addEventListener('click', function(e){
        if(!box.contains(e.target) && e.target !== input){
            box.innerHTML = '';
        }
    });

}

setupAutocomplete('emb1','suggestions1');
setupAutocomplete('emb2','suggestions2');


</script>

</body>
</html>