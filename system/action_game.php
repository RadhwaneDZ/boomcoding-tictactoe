<?php
require("../../../system/config_addons.php");

if(!validAjax() || !checkToken()){
    echo json_encode(['code' => 0, 'message' => 'Invalid request']);
    exit;
}

$action = escape($_POST['action']);
$game_id = isset($_POST['game_id']) ? escape($_POST['game_id']) : null;
$opponent_id = isset($_POST['opponent_id']) ? escape($_POST['opponent_id']) : null;
$cell_index = isset($_POST['cell_index']) ? (int)$_POST['cell_index'] : null;

switch($action) {
    case 'getPlayers':
        getOnlinePlayers();
        break;
    
    case 'getStats':
        getPlayerStats();
        break;
    
    case 'sendInvite':
        sendGameInvite($opponent_id);
        break;
    
    case 'getGameState':
        getGameState($game_id);
        break;
    
    case 'playMove':
        playGameMove($game_id, $cell_index);
        break;
    
    default:
        echo json_encode(['code' => 0, 'message' => 'Unknown action']);
}

function getOnlinePlayers() {
    global $mysqli, $data;
    
    $current_user = $data['user_id'];
    $query = $mysqli->query("
        SELECT user_id, user_name, user_avatar 
        FROM boom_user
        WHERE user_id != '$current_user' 
        AND user_status = 'online'
        LIMIT 50
    ");
    
    $players = [];
    while($row = $query->fetch_assoc()) {
        $players[] = $row;
    }
    
    echo json_encode(['code' => 1, 'data' => $players]);
}

function getPlayerStats() {
    global $mysqli, $data;
    
    $user_id = $data['user_id'];
    $query = $mysqli->query("SELECT * FROM boom_tictactoe_stats WHERE user_id = '$user_id'");
    
    if($query->num_rows > 0) {
        $stats = $query->fetch_assoc();
    } else {
        $mysqli->query("
            INSERT INTO boom_tictactoe_stats (user_id, total_games, wins, losses, draws, rating, created_date)
            VALUES ('$user_id', 0, 0, 0, 0, 1000, NOW())
        ");
        
        $stats = [
            'user_id' => $user_id,
            'total_games' => 0,
            'wins' => 0,
            'losses' => 0,
            'draws' => 0,
            'rating' => 1000
        ];
    }
    
    echo json_encode(['code' => 1, 'data' => $stats]);
}

function sendGameInvite($opponent_id) {
    global $mysqli, $data;
    
    $player1 = $data['user_id'];
    $player2 = $opponent_id;
    
    $game_id = uniqid('ttt_');
    $board = json_encode(['', '', '', '', '', '', '', '', '']);
    
    $stmt = $mysqli->prepare("
        INSERT INTO boom_tictactoe_games 
        (game_id, game_player1, game_player2, game_board, game_status, game_turn, game_date)
        VALUES (?, ?, ?, ?, 'active', ?, NOW())
    ");
    
    $turn = $player1;
    
    $stmt->bind_param('sssss', $game_id, $player1, $player2, $board, $turn);
    $stmt->execute();
    
    sendGameNotification($player2, $player1, $game_id);
    
    echo json_encode(['code' => 1, 'data' => ['game_id' => $game_id], 'message' => 'Game started']);
}

function getGameState($game_id) {
    global $mysqli, $data;
    
    $query = $mysqli->query("SELECT * FROM boom_tictactoe_games WHERE game_id = '$game_id'");
    
    if($query->num_rows == 0) {
        echo json_encode(['code' => 0, 'message' => 'Game not found']);
        return;
    }
    
    $game = $query->fetch_assoc();
    $board = json_decode($game['game_board'], true);
    $current_user = $data['user_id'];
    $is_my_turn = ($game['game_turn'] == $current_user);
    
    $opponent_id = ($game['game_player1'] == $current_user) ? $game['game_player2'] : $game['game_player1'];
    $opponent_query = $mysqli->query("SELECT user_name, user_avatar FROM boom_user WHERE user_id = '$opponent_id'");
    $opponent = $opponent_query->fetch_assoc();
    
    $game_over = false;
    $result = null;
    
    if($game['game_status'] == 'completed') {
        $game_over = true;
        
        $winner = $game['game_winner'];
        if($winner == $current_user) {
            $result = 'win';
        } elseif($winner == 0) {
            $result = 'draw';
        } else {
            $result = 'lose';
        }
    }
    
    echo json_encode([
        'code' => 1,
        'data' => [
            'game_id' => $game_id,
            'board' => $board,
            'is_my_turn' => $is_my_turn,
            'opponent_name' => $opponent['user_name'],
            'opponent_avatar' => $opponent['user_avatar'],
            'game_over' => $game_over,
            'result' => $result,
            'game_status' => $game['game_status']
        ]
    ]);
}

function playGameMove($game_id, $cell_index) {
    global $mysqli, $data;
    
    $current_user = $data['user_id'];
    
    $query = $mysqli->query("SELECT * FROM boom_tictactoe_games WHERE game_id = '$game_id'");
    if($query->num_rows == 0) {
        echo json_encode(['code' => 0, 'message' => 'Game not found']);
        return;
    }
    
    $game = $query->fetch_assoc();
    
    if($game['game_turn'] != $current_user) {
        echo json_encode(['code' => 0, 'message' => 'Not your turn']);
        return;
    }
    
    $board = json_decode($game['game_board'], true);
    
    if($board[$cell_index] !== '') {
        echo json_encode(['code' => 0, 'message' => 'Cell not empty']);
        return;
    }
    
    $symbol = ($game['game_player1'] == $current_user) ? 'X' : 'O';
    $board[$cell_index] = $symbol;
    
    $winner = checkWinner($board);
    
    if($winner !== null) {
        $game_status = 'completed';
        $game_winner = ($winner === 'draw') ? 0 : $current_user;
        
        $update_query = "
            UPDATE boom_tictactoe_games 
            SET game_board = '" . json_encode($board) . "',
                game_status = 'completed',
                game_winner = '$game_winner',
                game_turn = NULL
            WHERE game_id = '$game_id'
        ";
        $mysqli->query($update_query);
        
        updateGameStats($game, $winner, $current_user);
    } else {
        $next_turn = ($game['game_player1'] == $current_user) ? $game['game_player2'] : $game['game_player1'];
        $game_status = 'active';
        
        $update_query = "
            UPDATE boom_tictactoe_games 
            SET game_board = '" . json_encode($board) . "',
                game_status = '$game_status',
                game_turn = '$next_turn'
            WHERE game_id = '$game_id'
        ";
        $mysqli->query($update_query);
    }
    
    getGameState($game_id);
}

function checkWinner($board) {
    $winning_combinations = [
        [0, 1, 2], [3, 4, 5], [6, 7, 8],
        [0, 3, 6], [1, 4, 7], [2, 5, 8],
        [0, 4, 8], [2, 4, 6]
    ];
    
    foreach($winning_combinations as $combo) {
        if($board[$combo[0]] !== '' && 
           $board[$combo[0]] === $board[$combo[1]] && 
           $board[$combo[1]] === $board[$combo[2]]) {
            return $board[$combo[0]];
        }
    }
    
    if(!in_array('', $board)) {
        return 'draw';
    }
    
    return null;
}

function updateGameStats($game, $winner, $current_user) {
    global $mysqli;
    
    if($winner === 'draw') {
        $mysqli->query("
            UPDATE boom_tictactoe_stats 
            SET draws = draws + 1, total_games = total_games + 1
            WHERE user_id = '$current_user'
        ");
    } elseif($winner === 'X' || $winner === 'O') {
        $is_winner = ($winner === 'X' && $game['game_player1'] == $current_user) || 
                     ($winner === 'O' && $game['game_player2'] == $current_user);
        
        if($is_winner) {
            $mysqli->query("
                UPDATE boom_tictactoe_stats 
                SET wins = wins + 1, total_games = total_games + 1, rating = rating + 10
                WHERE user_id = '$current_user'
            ");
        } else {
            $mysqli->query("
                UPDATE boom_tictactoe_stats 
                SET losses = losses + 1, total_games = total_games + 1, rating = GREATEST(rating - 5, 0)
                WHERE user_id = '$current_user'
            ");
        }
    }
    
    $opponent_id = ($game['game_player1'] == $current_user) ? $game['game_player2'] : $game['game_player1'];
    
    if($winner === 'draw') {
        $mysqli->query("
            UPDATE boom_tictactoe_stats 
            SET draws = draws + 1, total_games = total_games + 1
            WHERE user_id = '$opponent_id'
        ");
    } elseif($winner === 'X' || $winner === 'O') {
        $is_winner = ($winner === 'X' && $game['game_player1'] == $opponent_id) || 
                     ($winner === 'O' && $game['game_player2'] == $opponent_id);
        
        if($is_winner) {
            $mysqli->query("
                UPDATE boom_tictactoe_stats 
                SET wins = wins + 1, total_games = total_games + 1, rating = rating + 10
                WHERE user_id = '$opponent_id'
            ");
        } else {
            $mysqli->query("
                UPDATE boom_tictactoe_stats 
                SET losses = losses + 1, total_games = total_games + 1, rating = GREATEST(rating - 5, 0)
                WHERE user_id = '$opponent_id'
            ");
        }
    }
}

function sendGameNotification($recipient_id, $sender_id, $game_id) {
    global $mysqli;
    
    $notification = "Tic-Tac-Toe game invitation";
    $type = "game";
    
    $mysqli->query("
        INSERT INTO boom_notification (notif_user, notif_type, notif_text, notif_link, notif_date)
        VALUES ('$recipient_id', '$type', '$notification', 'game:$game_id', NOW())
    ");
}
?>