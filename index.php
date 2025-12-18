<?php
session_start();

/* Connexion à la base de données */
try {
    $pdo = new PDO(
        "mysql:host=localhost;dbname=memory;charset=utf8",
        "root",
        ""
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

/* Traitement du formulaire */
if (isset($_POST['player_name'])) {
    $player_name = trim($_POST['player_name']);

    if (!empty($player_name)) {
        // Enregistrement du joueur
        $stmt = $pdo->prepare("INSERT INTO player (player_name) VALUES (?)");
        $stmt->execute([$player_name]);

        // Stockage en session
        $_SESSION['player_name'] = $player_name;
        $_SESSION['player_id'] = $pdo->lastInsertId();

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