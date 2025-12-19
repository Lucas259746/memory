<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Memory Game</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <?php

    session_start();
    unset($_SESSION['deck']);
    unset($_SESSION['turn']);
    unset($_SESSION['score']);

    if (isset($_POST['difficulty'])) {
        $_SESSION['difficulty'] = $_POST['difficulty'];
        header('Location: board.php');
        exit;
    }


    ?>
    <header class="game-header">
        <div class="header-content">
            <span class="home-link"><a href="index.php">🏠 Accueil</a></span>
            <span class="game-title">🧠 Memory</span>
            <span class="home-link"><a href="score.php">Scoreboard</a></span>
        </div>
    </header>

    <div class="home">
        <h1>🧠 Jeu de Memory</h1>
        <p>Choisissez une difficulté</p>

        <form method="post" class="difficulty-menu">
            <button type="submit" name="difficulty" value="easy" class="play-button">
                Facile (4 paires)
            </button>

            <button type="submit" name="difficulty" value="medium" class="play-button">
                Moyen (8 paires)
            </button>

            <button type="submit" name="difficulty" value="hard" class="play-button">
                Difficile (16 paires)
            </button>
        </form>

    </div>

</body>

</html>