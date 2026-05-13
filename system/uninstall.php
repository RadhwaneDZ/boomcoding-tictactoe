<?php
// Tic-Tac-Toe Game Uninstaller
// This file is called during addon uninstallation to clean up

require("../../../system/database.php");

// Drop tables if they exist
$mysqli->query("DROP TABLE IF EXISTS boom_tictactoe_games");
$mysqli->query("DROP TABLE IF EXISTS boom_tictactoe_stats");

// You can optionally keep stats by commenting out the above

?>
