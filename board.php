<?php
error_reporting(E_ALL);
ini_set('display_errors', '0'); // n'affiche jamais les erreurs brutes dans la sortie (casserait le JSON)
session_start();

$pairsByDifficulty = [
    'easy' => 4,
    'medium' => 8,
    'hard' => 16,
];

/**
 * On stocke le deck sous forme de simples tableaux associatifs (et non d'objets Card).
 * Raison : certains hébergeurs (dont Plesk, ici) démarrent la session automatiquement
 * avant même la première ligne du script (session.auto_start=1 côté serveur), ce qui
 * empêche PHP de charger la classe Card à temps pour désérialiser des objets Card
 * depuis la session ("incomplete object" fatal error). Des tableaux n'ont pas ce problème.
 *
 * Structure d'une carte : ['id' => int, 'image' => string, 'matched' => bool, 'flipped' => bool]
 */

/* ---------- Endpoint AJAX : gestion d'un clic sur une carte ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'flip') {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: application/json');

    // TEMPORAIRE : renvoie l'erreur PHP réelle en JSON au lieu d'une page 500 vide, le temps de diagnostiquer.
    register_shutdown_function(function () {
        $err = error_get_last();
        if ($err !== null && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            http_response_code(200);
            header('Content-Type: application/json');
            echo json_encode([
                'error' => 'fatal',
                'message' => $err['message'],
                'file' => $err['file'],
                'line' => $err['line'],
            ]);
        }
    });

    if (!isset($_SESSION['deck'])) {
        echo json_encode(['error' => 'no_game']);
        exit;
    }

    $deck = $_SESSION['deck'];
    $cardId = filter_input(INPUT_POST, 'cardId', FILTER_VALIDATE_INT);
    $matchResult = null; // null | 'match' | 'mismatch'

    if ($cardId !== false && $cardId !== null) {
        $selectedIndex = null;
        foreach ($deck as $index => $card) {
            if ($card['id'] === $cardId) {
                $selectedIndex = $index;
                break;
            }
        }

        if ($selectedIndex !== null && !$deck[$selectedIndex]['matched'] && !$deck[$selectedIndex]['flipped']) {
            $openCards = $_SESSION['open_cards'];

            // Si deux cartes étaient déjà ouvertes (non matchées), on les referme d'abord
            if (count($openCards) === 2) {
                foreach ($deck as $index => $card) {
                    if (!$card['matched']) {
                        $deck[$index]['flipped'] = false;
                    }
                }
                $openCards = [];
            }

            $deck[$selectedIndex]['flipped'] = true;
            $openCards[] = $cardId;

            if (count($openCards) === 2) {
                $firstIndex = null;
                $secondIndex = null;
                foreach ($deck as $index => $card) {
                    if ($card['id'] === $openCards[0]) {
                        $firstIndex = $index;
                    } elseif ($card['id'] === $openCards[1]) {
                        $secondIndex = $index;
                    }
                }

                if ($firstIndex !== null && $secondIndex !== null &&
                    $deck[$firstIndex]['image'] === $deck[$secondIndex]['image']) {
                    $deck[$firstIndex]['matched'] = true;
                    $deck[$secondIndex]['matched'] = true;
                    $_SESSION['score']++;
                    $openCards = [];
                    $matchResult = 'match';
                } else {
                    $matchResult = 'mismatch';
                }
            }

            $_SESSION['open_cards'] = $openCards;
            $_SESSION['deck'] = $deck;
        }
    }

    $allMatched = true;
    foreach ($deck as $card) {
        if (!$card['matched']) {
            $allMatched = false;
            break;
        }
    }

    // Sauvegarde automatique du score dès que la partie est gagnée
    if ($allMatched && empty($_SESSION['score_saved'])) {
        require_once 'database.php';
        $playerName = $_SESSION['player_name'] ?? '';
        $playerId = $_SESSION['player_id'] ?? null;
        if ($playerName !== '') {
            saveScore($playerId, $playerName, $_SESSION['score']);
            $_SESSION['score_saved'] = true;
        }
    }

    $state = [];
    foreach ($deck as $card) {
        $state[] = [
            'id' => $card['id'],
            'image' => $card['matched'] || $card['flipped'] ? $card['image'] : null,
            'matched' => $card['matched'],
            'flipped' => $card['flipped'],
        ];
    }

    echo json_encode([
        'cards' => $state,
        'score' => $_SESSION['score'],
        'matchResult' => $matchResult,
        'won' => $allMatched,
    ]);
    exit;
}

/* ---------- Chargement / (re)démarrage de la partie ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'GET' &&
    isset($_GET['difficulty']) &&
    isset($pairsByDifficulty[$_GET['difficulty']])) {
    $_SESSION['difficulty'] = $_GET['difficulty'];
    $_SESSION['pairs'] = $pairsByDifficulty[$_GET['difficulty']];
    unset($_SESSION['deck'], $_SESSION['open_cards'], $_SESSION['score_saved']);
    $_SESSION['score'] = 0;
}

if (!isset($_SESSION['score'])) {
    $_SESSION['score'] = 0;
}

if (!isset($_SESSION['pairs'])) {
    $_SESSION['pairs'] = $pairsByDifficulty[$_SESSION['difficulty'] ?? 'easy'] ?? 4;
}

if (isset($_POST['restart'])) {
    unset($_SESSION['deck'], $_SESSION['open_cards'], $_SESSION['score_saved']);
    $_SESSION['score'] = 0;
}

if (!isset($_SESSION['deck'])) {
    $deck = [];
    $pairs = $_SESSION['pairs'];

    for ($i = 1; $i <= $pairs; $i++) {
        $imagePath = "./assets/card" . $i . ".png";
        $deck[] = ['id' => $i * 2 - 1, 'image' => $imagePath, 'matched' => false, 'flipped' => false];
        $deck[] = ['id' => $i * 2, 'image' => $imagePath, 'matched' => false, 'flipped' => false];
    }
    shuffle($deck);
    $_SESSION['deck'] = $deck;
    $_SESSION['open_cards'] = [];
    $_SESSION['score_saved'] = false;
}

$deck = $_SESSION['deck'];

$allMatched = true;
foreach ($deck as $card) {
    if (!$card['matched']) {
        $allMatched = false;
        break;
    }
}
?>
<html lang='fr'>

<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Jeu de Mémoire</title>
    <link rel='stylesheet' href='./style.css'>
</head>

<body>
    <header class="game-header">
        <div class="header-content">
            <span class="game-title">🧠 Memory</span>
            <span id="game-score" class="game-score">⭐ Score : <?php echo (int) $_SESSION['score']; ?></span>
            <span class="home-link"><a href="index.php">🏠 Accueil</a></span>
        </div>
    </header>

    <form method="post" id="game-form" class='game-board'>
        <?php
        if ($allMatched) {
            echo "<div class='victory-message'><h2>Félicitations ! Vous avez gagné !</h2>"
                . "<p>Score : " . (int) $_SESSION['score'] . "</p>"
                . "<button type='submit' name='restart' value='1' class='restart'>Recommencer</button></div>";
        } else {
            foreach ($deck as $card) {
                $cardId = htmlspecialchars((string) $card['id'], ENT_QUOTES, 'UTF-8');
                if ($card['matched']) {
                    $image = htmlspecialchars($card['image'], ENT_QUOTES, 'UTF-8');
                    echo "<div class='card'><img src='" . $image . "' alt='Card Image'></div>";
                } else {
                    $imageAttr = htmlspecialchars($card['image'], ENT_QUOTES, 'UTF-8');
                    $backImg = $card['flipped'] ? $imageAttr : './assets/backside.png';
                    $openClass = $card['flipped'] ? ' is-open' : '';
                    echo "<button type='button' class='card memory-card{$openClass}' data-card-id='{$cardId}' data-image='{$imageAttr}'>"
                        . "<img src='{$backImg}' alt='Card'></button>";
                }
            }
        }
        ?>
    </form>

    <script>
        const gameForm = document.querySelector('#game-form');
        const scoreEl = document.querySelector('#game-score');

        function bindCards() {
            document.querySelectorAll('.memory-card').forEach((card) => {
                card.addEventListener('click', onCardClick);
            });
        }

        function onCardClick(e) {
            const card = e.currentTarget;
            if (card.classList.contains('is-open') || card.classList.contains('locked')) {
                return;
            }
            document.querySelectorAll('.memory-card').forEach(c => c.classList.add('locked'));

            const body = new URLSearchParams();
            body.set('action', 'flip');
            body.set('cardId', card.dataset.cardId);

            fetch('board.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: body.toString(),
            })
                .then(r => r.text())
                .then(text => {
                    try {
                        return JSON.parse(text);
                    } catch (err) {
                        console.error('Réponse serveur invalide (pas du JSON) :', text);
                        throw err;
                    }
                })
                .then(renderState)
                .catch(() => {
                    document.querySelectorAll('.memory-card').forEach(c => c.classList.remove('locked'));
                });
        }

        function renderState(data) {
            if (data.error === 'fatal') {
                console.error('Erreur PHP fatale :', data.message, `(${data.file}:${data.line})`);
                document.querySelectorAll('.memory-card').forEach(c => c.classList.remove('locked'));
                return;
            }
            if (data.error) {
                window.location.reload();
                return;
            }

            scoreEl.textContent = `⭐ Score : ${data.score}`;

            data.cards.forEach((cardData) => {
                const el = document.querySelector(`.memory-card[data-card-id='${cardData.id}']`);
                if (!el) return; // déjà matchée / retirée du DOM

                const img = el.querySelector('img');
                if (cardData.image) {
                    img.src = cardData.image;
                    el.classList.add('is-open');
                } else {
                    img.src = './assets/backside.png';
                    el.classList.remove('is-open');
                }

                if (cardData.matched) {
                    el.classList.add('is-matched');
                }
            });

            document.querySelectorAll('.memory-card').forEach(c => c.classList.remove('locked'));

            if (data.won) {
                gameForm.innerHTML = `
                    <div class="victory-message">
                        <h2>Félicitations ! Vous avez gagné !</h2>
                        <p>Score : ${data.score}</p>
                        <button type="submit" name="restart" value="1" class="restart">Recommencer</button>
                    </div>
                `;
            }
        }

        bindCards();
    </script>
</body>

</html>
