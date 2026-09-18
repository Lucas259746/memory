<?php

function getDatabaseConnection()
{
    static $pdo = null;

    if ($pdo === null) {
        try {
            $pdo = new PDO(
                "mysql:host=localhost;dbname=lucas-rozotte_memory-php;charset=utf8",
                "rooting",
                "Rce7u477!",
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );
        } catch (PDOException $e) {
            die("Erreur de connexion : " . $e->getMessage());
        }
    }

    return $pdo;
}

function createPlayer($playerName)
{
    $statement = getDatabaseConnection()->prepare(
        "INSERT INTO player (player_name) VALUES (?)"
    );
    $statement->execute([$playerName]);

    return getDatabaseConnection()->lastInsertId();
}

function saveScore($playerId, $playerName, $score)
{
    $statement = getDatabaseConnection()->prepare(
        "UPDATE player SET player_score = ? WHERE id = ? AND player_score IS NULL"
    );
    $statement->execute([$score, $playerId]);

    if ($statement->rowCount() === 0) {
        $statement = getDatabaseConnection()->prepare(
            "UPDATE player SET player_score = ?
             WHERE player_name = ? AND player_score IS NULL
             ORDER BY id DESC LIMIT 1"
        );
        $statement->execute([$score, $playerName]);
    }
}

function getScores()
{
    $statement = getDatabaseConnection()->query(
        "SELECT player_name, player_score, player_time
         FROM player
         WHERE player_score IS NOT NULL
         ORDER BY player_score DESC, player_time DESC"
    );

    return $statement->fetchAll(PDO::FETCH_ASSOC);
}
