-- Tic-Tac-Toe Game Addon Database Setup
-- Run this SQL if automatic installation fails

-- Create games table
CREATE TABLE IF NOT EXISTS `boom_tictactoe_games` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `game_id` varchar(50) NOT NULL UNIQUE,
  `game_player1` int(11) NOT NULL,
  `game_player2` int(11) NOT NULL,
  `game_board` longtext NOT NULL,
  `game_status` varchar(20) NOT NULL DEFAULT 'pending',
  `game_turn` int(11),
  `game_winner` int(11),
  `game_date` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `game_player1` (`game_player1`),
  KEY `game_player2` (`game_player2`),
  KEY `game_status` (`game_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create statistics table
CREATE TABLE IF NOT EXISTS `boom_tictactoe_stats` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL UNIQUE,
  `total_games` int(11) DEFAULT 0,
  `wins` int(11) DEFAULT 0,
  `losses` int(11) DEFAULT 0,
  `draws` int(11) DEFAULT 0,
  `rating` decimal(10,2) DEFAULT 1000.00,
  `created_date` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_date` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `rating` (`rating`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Register addon in system
INSERT INTO `boom_addons` (`addons`, `addons_status`, `addons_type`) 
VALUES ('tictactoe', 1, 'game') ON DUPLICATE KEY UPDATE addons_status=1;

