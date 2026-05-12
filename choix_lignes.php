<?php
session_start();

$lignes = [
    'L62',
    'L31',
    'L21',
    'L24',
    'A12',

];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!empty($_POST['lignes'])) {
        $_SESSION['lignes'] = $_POST['lignes'];
        header('Location: formulaire.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion Emballage</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="home-page">

<div class="container">

    <header class="topbar">
        <div class="logo-box">📦</div>
        <h1>Gestion Emballage</h1>
    </header>

    <section class="hero">
        <h2>Sur quelle(s) ligne(s) travailles-tu aujourd'hui ?</h2>

        <form method="POST" id="ligneForm">

            <div class="ligne-grid">
                <?php foreach ($lignes as $ligne): ?>
                    <label class="ligne-card">
                        <input
                            type="checkbox"
                            name="lignes[]"
                            value="<?= $ligne ?>"
                            hidden
                        >
                        <span><?= $ligne ?></span>
                    </label>
                <?php endforeach; ?>
            </div>

            <button
                type="submit"
                class="start-btn"
                id="startBtn"
                disabled
            >
                Commencer
            </button>

        </form>
    </section>

</div>

<script>
const cards = document.querySelectorAll('.ligne-card');
const startBtn = document.getElementById('startBtn');

cards.forEach(card => {
    card.addEventListener('click', () => {
        const input = card.querySelector('input');
        input.checked = !input.checked;

        card.classList.toggle('active', input.checked);

        const selected = document.querySelectorAll(
            '.ligne-card input:checked'
        ).length;

        startBtn.disabled = selected === 0;
    });
});
</script>

</body>
</html>