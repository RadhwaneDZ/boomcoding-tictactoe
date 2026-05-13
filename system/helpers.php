<?php
function getTicTacToeLeaderboard($limit = 10) {
    global $mysqli;
    
    $query = $mysqli->query("
        SELECT 
            s.user_id,
            u.user_name,
            u.user_avatar,
            s.rating,
            s.total_games,
            s.wins,
            s.losses,
            s.draws
        FROM boom_tictactoe_stats s
        JOIN boom_user u ON s.user_id = u.user_id
        ORDER BY s.rating DESC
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

function getTicTacToeGameHistory($user_id, $limit = 20) {
    global $mysqli;
    
    $query = $mysqli->query("
        SELECT 
            g.*,
            u1.user_name as player1_name,
            u1.user_avatar as player1_avatar,
            u2.user_name as player2_name,
            u2.user_avatar as player2_avatar
        FROM boom_tictactoe_games g
        JOIN boom_user u1 ON g.game_player1 = u1.user_id
        JOIN boom_user u2 ON g.game_player2 = u2.user_id
        WHERE g.game_player1 = '$user_id' OR g.game_player2 = '$user_id'
        ORDER BY g.game_date DESC
        LIMIT $limit
    ");
    
    $history = [];
    while($row = $query->fetch_assoc()) {
        $history[] = $row;
    }
    
    return $history;
}

function calculateTttWinRate($user_id) {
    global $mysqli;
    
    $stats = $mysqli->query("SELECT * FROM boom_tictactoe_stats WHERE user_id = '$user_id'")->fetch_assoc();
    
    if($stats['total_games'] == 0) {
        return 0;
    }
    
    return round(($stats['wins'] / $stats['total_games']) * 100, 2);
}