<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    session_destroy();
    header('Location:index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Fin production</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="finish-page">

    <div class="finish-card">

        <div class="finish-icon">✅</div>

        <h1>Production terminée</h1>

        <p>
            Toutes les données de session ont été clôturées.
        </p>

        <form method="POST">
            <button class="blue-btn" type="submit">
                Retour accueil
            </button>
        </form>

    </div>

</div>

</body>
</html>