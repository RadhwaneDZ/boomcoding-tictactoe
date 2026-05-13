<?php
function getTicTacToeOnlinePlayers() {
    global $mysqli, $data;
    $current_user = $data['user_id'];
    $query = $mysqli->query("
        SELECT u.user_id, u.user_name, u.user_avatar, u.user_status 
        FROM boom_user u
        WHERE u.user_id != '$current_user' AND u.user_status = 'online'
        LIMIT 50
    ");
    $players = [];
    while($row = $query->fetch_assoc()) {
        $players[] = $row;
    }
    return $players;
}

function getTicTacToeStats($user_id) {
    global $mysqli;
    $query = $mysqli->query("SELECT * FROM boom_tictactoe_stats WHERE user_id = '$user_id'");
    if($query->num_rows > 0) {
        return $query->fetch_assoc();
    }
    return [
        'user_id' => $user_id,
        'total_games' => 0,
        'wins' => 0,
        'losses' => 0,
        'draws' => 0,
        'rating' => 1000
    ];
}

function initTicTacToeStats($user_id) {
    global $mysqli;
    $check = $mysqli->query("SELECT * FROM boom_tictactoe_stats WHERE user_id = '$user_id'");
    if($check->num_rows == 0) {
        $mysqli->query("
            INSERT INTO boom_tictactoe_stats (user_id, total_games, wins, losses, draws, rating, created_date)
            VALUES ('$user_id', 0, 0, 0, 0, 1000, NOW())
        ");
    }
}

function getTicTacToeLeaderboard($limit = 10) {
    global $mysqli;
    $query = $mysqli->query("
        SELECT s.user_id, u.user_name, u.user_avatar, s.rating, s.total_games, s.wins, s.losses, s.draws,
               ROUND((s.wins / CASE WHEN s.total_games = 0 THEN 1 ELSE s.total_games END) * 100, 2) as win_rate
        FROM boom_tictactoe_stats s
        LEFT JOIN boom_user u ON s.user_id = u.user_id
        WHERE u.user_id IS NOT NULL
        ORDER BY s.rating DESC, s.total_games DESC
        LIMIT $limit
    ");
    $leaderboard = [];
    $rank = 1;
    while($row = $query->fetch_assoc()) {
        $row['rank'] = $rank++;
        $leaderboard[] = $row;
    }
    return $leaderboard;
}