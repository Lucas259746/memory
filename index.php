<?php
session_start();
require_once 'database.php';

/* Traitement de l'enregistrement du score */
if (isset($_POST['saveScore'], $_POST['score'])) {
    $score = filter_var($_POST['score'], FILTER_VALIDATE_INT);
    $player_name = trim($_POST['playerName'] ?? ($_SESSION['player_name'] ?? ''));
    $player_id = $_SESSION['player_id'] ?? null;

    if ($score !== false && $score >= 0 && $player_name !== '') {
        saveScore($player_id, $player_name, $score);
        header("Location: score.php");
        exit;
    }
}

if (isset($_POST['player_name'])) {
    $player_name = trim($_POST['player_name']);

    if (!empty($player_name)) {
        $_SESSION['player_name'] = $player_name;
        $_SESSION['player_id'] = createPlayer($player_name);

        // Redirection vers la page de sélection de la difficulté
        header("Location: difficulty.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Memory Game</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <header class="game-header">
        <div class="header-content">
            <span class="home-link"><a href="index.php">🏠 Accueil</a></span>
            <span class="game-title">🧠 Memory</span>
            <span class="home-link"><a href="score.php">Scoreboard</a></span>
        </div>
    </header>

    <div class="home">
        <h1>🧠 Jeu de Memory</h1>
        <p>Entrez votre nom de joueur</p>

        <form method="post" class="difficulty-menu">
            <input
                type="text"
                name="player_name"
                placeholder="Votre pseudo"
                required
                autofocus
                style="padding:12px;border-radius:20px;border:none;font-size:16px;text-align:center;">

            <button type="submit" class="play-button">
                Continuer
            </button>
        </form>
    </div>

</body>

</html>