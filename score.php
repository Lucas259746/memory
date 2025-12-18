<?php
session_start();

/* Connexion à la base de données */
try {
    $pdo = new PDO(
        "mysql:host=localhost;dbname=lucas-rozotte_mediatheque;charset=utf8",
        "lucas_rozotte",
        "2!g8XkvkwPmZc*f0"
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

/* Récupération des scores */
$stmt = $pdo->prepare("SELECT player_name, player_score, player_time FROM player WHERE player_score IS NOT NULL ORDER BY player_score DESC");
$stmt->execute();
$scores = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scoreboard - Memory Game</title>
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
        <h1>🏆 Tableau des Scores</h1>
        <?php if (count($scores) > 0): ?>
            <table class="scoreboard">
                <thead>
                    <tr>
                        <th>Rang</th>
                        <th>Nom du Joueur</th>
                        <th>Score</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $rank = 1; ?>
                    <?php foreach ($scores as $score): ?>
                        <tr>
                            <td><?php echo $rank++; ?></td>
                            <td><?php echo htmlspecialchars($score['player_name']); ?></td>
                            <td><?php echo $score['player_score']; ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($score['player_time'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Aucun score enregistré pour le moment.</p>
        <?php endif; ?>
    </div>

</body>

</html>