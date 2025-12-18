<html lang='fr'>

<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Jeu de Mémoire</title>
    <link rel='stylesheet' href='./style.css'>
</head>

<body>
    <header class="game-header">
        <?php
        require_once 'Card.php';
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

        if (!isset($_SESSION['score'])) {
            $_SESSION['score'] = 0;
        }
        ?>
        <div class="header-content">
            <span class="game-title">🧠 Memory</span>
            <span class="game-score">⭐ Score : <?php echo $_SESSION['score']; ?></span>
            <span class="home-link"><a href="index.php">🏠 Accueil</a></span>
        </div>
    </header>

    <form method="post" class='game-board'>
        <?php

        if (isset($_POST['difficulty'])) {
            if ($_POST['difficulty'] === 'easy') {
                unset($_SESSION['deck']);
                unset($_SESSION['turn']);
                unset($_SESSION['score']);
                if (!isset($_SESSION['deck'])) {
                    $deck = [];
                    $pairs = $_SESSION['pairs'] = 4;
                    for ($i = 1; $i <= $pairs; $i++) {
                        $imagePath = "./assets/card" . $i . ".png";
                        $deck[] = new Card($i * 2 - 1, $imagePath);
                        $deck[] = new Card($i * 2, $imagePath);
                    }
                    shuffle($deck);
                    $_SESSION['deck'] = $deck;
                    $_SESSION['turn'] = true;
                };
            } elseif ($_POST['difficulty'] === 'medium') {
                unset($_SESSION['deck']);
                unset($_SESSION['turn']);
                unset($_SESSION['score']);
                if (!isset($_SESSION['deck'])) {
                    $deck = [];
                    $pairs = $_SESSION['pairs'] = 8;
                    for ($i = 1; $i <= $pairs; $i++) {
                        $imagePath = "./assets/card" . $i . ".png";
                        $deck[] = new Card($i * 2 - 1, $imagePath);
                        $deck[] = new Card($i * 2, $imagePath);
                    }
                    shuffle($deck);
                    $_SESSION['deck'] = $deck;
                    $_SESSION['turn'] = true;
                };
            } elseif ($_POST['difficulty'] === 'hard') {
                unset($_SESSION['deck']);
                unset($_SESSION['turn']);
                unset($_SESSION['score']);
                if (!isset($_SESSION['deck'])) {
                    $deck = [];
                    $pairs = $_SESSION['pairs'] = 16;
                    for ($i = 1; $i <= $pairs; $i++) {
                        $imagePath = "./assets/card" . $i . ".png";
                        $deck[] = new Card($i * 2 - 1, $imagePath);
                        $deck[] = new Card($i * 2, $imagePath);
                    }
                    shuffle($deck);
                    $_SESSION['deck'] = $deck;
                    $_SESSION['turn'] = true;
                };
            }
        }

        if (!isset($_SESSION['score'])) {
            $_SESSION['score'] = 0;
        }
        $allMatched = true;
        $deck = ($_SESSION['deck']);
        foreach ($deck as $card) {
            if ($card->matched === false) {
                $allMatched = false;
            }
        }

        if (isset($_POST['cardId'])) {
            for ($i = 0; $i < count($deck); $i++) {
                if ($deck[$i]->getId() == $_POST['cardId']) {
                    $deck[$i]->flipped = true;
                    $flippedCard = $deck[$i]->getImage();
                    if ($_SESSION['turn'] === false) {
                        for ($j = 0; $j < count($deck); $j++) {
                            if (
                                $i !== $j &&
                                $deck[$j]->getImage() === $flippedCard &&
                                $deck[$j]->flipped === true &&
                                !$deck[$j]->matched &&
                                !$deck[$i]->matched
                            ) {
                                $deck[$j]->matched = true;
                                $deck[$i]->matched = true;
                                $_SESSION['score']++;
                            }
                        }
                    }
                } elseif ($_SESSION['turn']) {
                    $deck[$i]->flipped = false;
                }
            }
            $_SESSION['turn'] = !$_SESSION['turn'];
            $_SESSION['deck'] = $deck;
        }

        if ($allMatched) {
            echo "<div><h2>Félicitations ! Vous avez gagné !</h2><button type='submit' class='restart'>Recommencer</button></div>";
            if (isset($_SESSION['player_id'])) {
                $stmt = $pdo->prepare("UPDATE player SET player_score = ? WHERE id = ?");
                $stmt->execute([$_SESSION['score'], $_SESSION['player_id']]);
            }
            unset($_SESSION['deck']);
            unset($_SESSION['turn']);
            unset($_SESSION['score']);
            echo "";
        } else {
            foreach ($deck as $card) {
                if ($card->flipped || $card->matched) {
                    echo "<div class='card'>
                <img src='" . $card->getImage() . "' alt='Card Image'>
                </div>";
                } else {
                    echo "<button type='submit' class='card' name='cardId' value='" . $card->getId() . "'>
                <img src='./assets/backside.png' alt='Card Back'>
                </button>";
                }
            }
        }
        ?>
    </form>
</body>