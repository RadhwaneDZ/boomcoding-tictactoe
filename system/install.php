<?php
// Tic-Tac-Toe Game Installer
// This file is called during addon installation to set up the necessary database tables

require("../../../system/database.php");

// Create games table
$games_table = "CREATE TABLE IF NOT EXISTS boom_tictactoe_games (
    id INT AUTO_INCREMENT PRIMARY KEY,
    game_id VARCHAR(50) UNIQUE NOT NULL,
    game_player1 INT NOT NULL,
    game_player2 INT NOT NULL,
    game_board LONGTEXT NOT NULL,
    game_status VARCHAR(20) NOT NULL DEFAULT 'pending',
    game_turn INT,
    game_winner INT,
    game_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX (game_player1),
    INDEX (game_player2),
    INDEX (game_status)
)";

// Create statistics table
$stats_table = "CREATE TABLE IF NOT EXISTS boom_tictactoe_stats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    total_games INT DEFAULT 0,
    wins INT DEFAULT 0,
    losses INT DEFAULT 0,
    draws INT DEFAULT 0,
    rating DECIMAL(10, 2) DEFAULT 1000,
    created_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_date DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX (user_id),
    INDEX (rating)
)";

$mysqli->query($games_table);
$mysqli->query($stats_table);

?>
