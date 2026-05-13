// Tic-Tac-Toe Game JavaScript

let tttState = {
    gameId: null,
    board: ['', '', '', '', '', '', '', '', ''],
    isMyTurn: false,
    gameOver: false,
    pollInterval: null,
    currentOpponent: null
};

function showTicTacToeMenu(players) {
    let html = '<div class="tictactoe_container">';
    
    html += '<div class="tictactoe_header">';
    html += '<h3>Tic-Tac-Toe (XO)</h3>';
    html += '<button class="tictactoe_btn tictactoe_btn_secondary" onclick="closeTicTacToe()">✕</button>';
    html += '</div>';
    
    html += '<div class="tictactoe_section">';
    html += '<h4>Online Players</h4>';
    
    if(players.length > 0) {
        html += '<div class="tictactoe_players_list">';
        players.forEach(function(player) {
            html += '<div class="tictactoe_player_item">';
            html += '<div class="tictactoe_player_item_left">';
            html += '<img src="' + player.user_avatar + '" class="tictactoe_player_avatar_small" alt="' + player.user_name + '">';
            html += '<div class="tictactoe_player_details">';
            html += '<span class="tictactoe_player_name_small">' + player.user_name + '</span>';
            html += '<span class="tictactoe_player_status">Online</span>';
            html += '</div>';
            html += '</div>';
            html += '<button class="tictactoe_btn tictactoe_btn_primary" onclick="sendTttInvite(' + player.user_id + ', \'' + player.user_name + '\')">Play</button>';
            html += '</div>';
        });
        html += '</div>';
    } else {
        html += '<p>No players online</p>';
    }
    
    html += '</div>';
    
    html += '<div class="tictactoe_section" style="margin-top: 15px;">';
    html += '<h4>Your Statistics</h4>';
    html += '<div id="ttt_stats_container"><div class="tictactoe_loading"></div></div>';
    html += '</div>';
    
    html += '</div>';
    
    showLeftPanel(html, 400, 'Tic-Tac-Toe');
    loadTttStats();
}

function loadTttStats() {
    $.post('addons/tictactoe/system/action_game.php', {
        action: 'getStats'
    }, function(response) {
        if(response.code == 1) {
            let stats = response.data;
            let html = '<div class="tictactoe_stats">';
            html += '<div class="tictactoe_stat_item"><span class="tictactoe_stat_label">Total Games</span><span class="tictactoe_stat_value">' + stats.total_games + '</span></div>';
            html += '<div class="tictactoe_stat_item"><span class="tictactoe_stat_label">Wins</span><span class="tictactoe_stat_value wins">' + stats.wins + '</span></div>';
            html += '<div class="tictactoe_stat_item"><span class="tictactoe_stat_label">Losses</span><span class="tictactoe_stat_value losses">' + stats.losses + '</span></div>';
            html += '<div class="tictactoe_stat_item"><span class="tictactoe_stat_label">Draws</span><span class="tictactoe_stat_value draws">' + stats.draws + '</span></div>';
            html += '<div class="tictactoe_stat_item"><span class="tictactoe_stat_label">Rating</span><span class="tictactoe_stat_value">' + Math.round(stats.rating) + '</span></div>';
            html += '</div>';
            $('#ttt_stats_container').html(html);
        }
    }, 'json');
}

function sendTttInvite(opponentId, opponentName) {
    $.post('addons/tictactoe/system/action_game.php', {
        action: 'sendInvite',
        opponent_id: opponentId
    }, function(response) {
        if(response.code == 1) {
            startTttGame(response.data.game_id, opponentId, opponentName);
        } else {
            if(typeof boomAlert !== 'undefined') boomAlert(response.message || 'Failed to send invite', 'error');
        }
    }, 'json');
}

function startTttGame(gameId, opponentId, opponentName) {
    tttState.gameId = gameId;
    tttState.isMyTurn = false;
    tttState.gameOver = false;
    tttState.board = ['', '', '', '', '', '', '', '', ''];
    tttState.currentOpponent = opponentName;
    
    let html = '<div class="tictactoe_container">';
    html += '<div class="tictactoe_header">';
    html += '<div class="tictactoe_player_info">';
    html += '<span class="tictactoe_player_name">You (X)</span>';
    html += '</div>';
    html += '<div class="tictactoe_vs_text" style="font-weight: bold;">vs</div>';
    html += '<div class="tictactoe_player_info">';
    html += '<span class="tictactoe_player_name" id="ttt_opponent">' + opponentName + ' (O)</span>';
    html += '</div>';
    html += '</div>';
    
    html += '<div class="tictactoe_status" id="ttt_status">Loading...</div>';
    
    html += '<div class="tictactoe_board" id="ttt_board">';
    for(let i = 0; i < 9; i++) {
        html += '<button class="tictactoe_cell" id="ttt_cell_' + i + '" onclick="playTttMove(' + i + ')"></button>';
    }
    html += '</div>';
    
    html += '<div class="tictactoe_controls" style="margin-top: 10px;">';
    html += '<button class="tictactoe_btn tictactoe_btn_secondary" onclick="closeTicTacToe()">Back</button>';
    html += '</div>';
    
    html += '</div>';
    
    showLeftPanel(html, 400, 'Tic-Tac-Toe');
    
    loadTttGameState();
    
    tttState.pollInterval = setInterval(loadTttGameState, 2000);
}

function loadTttGameState() {
    if(!tttState.gameId) return;
    
    $.post('addons/tictactoe/system/action_game.php', {
        action: 'getGameState',
        game_id: tttState.gameId
    }, function(response) {
        if(response.code == 1) {
            tttState.board = response.data.board;
            tttState.isMyTurn = response.data.is_my_turn;
            tttState.gameOver = response.data.game_over;
            
            updateTttBoard();
            
            if(response.data.game_over) {
                clearInterval(tttState.pollInterval);
                handleTttGameEnd(response.data.result);
            }
        }
    }, 'json');
}

function updateTttBoard() {
    for(let i = 0; i < 9; i++) {
        let cell = $('#ttt_cell_' + i);
        let val = tttState.board[i];
        
        cell.text(val);
        cell.removeClass('x o');
        
        if(val === 'X') cell.addClass('x');
        else if(val === 'O') cell.addClass('o');
        
        cell.prop('disabled', val !== '' || !tttState.isMyTurn || tttState.gameOver);
    }
    
    let status = $('#ttt_status');
    if(tttState.gameOver) {
        status.text('Game Over');
    } else if(tttState.isMyTurn) {
        status.text('Your Turn').removeClass('o_turn').addClass('x_turn');
    } else {
        status.text('Opponent Turn').removeClass('x_turn').addClass('o_turn');
    }
}

function playTttMove(index) {
    if(!tttState.isMyTurn || tttState.gameOver || tttState.board[index] !== '') {
        return;
    }
    
    $.post('addons/tictactoe/system/action_game.php', {
        action: 'playMove',
        game_id: tttState.gameId,
        cell_index: index
    }, function(response) {
        if(response.code == 1) {
            tttState.board = response.data.board;
            tttState.isMyTurn = response.data.is_my_turn;
            updateTttBoard();
            
            if(response.data.game_over) {
                clearInterval(tttState.pollInterval);
                handleTttGameEnd(response.data.result);
            }
        }
    }, 'json');
}

function handleTttGameEnd(result) {
    let msg = '';
    if(result === 'win') msg = 'You Won!';
    else if(result === 'lose') msg = 'You Lost!';
    else if(result === 'draw') msg = 'Draw!';
    
    $('#ttt_status').text(msg).addClass('game_over');
    
    for(let i = 0; i < 9; i++) {
        $('#ttt_cell_' + i).prop('disabled', true);
    }
}

function closeTicTacToe() {
    if(tttState.pollInterval) {
        clearInterval(tttState.pollInterval);
    }
    tttState = {
        gameId: null,
        board: ['', '', '', '', '', '', '', '', ''],
        isMyTurn: false,
        gameOver: false,
        pollInterval: null,
        currentOpponent: null
    };
    $('.show_menu').removeClass('show_menu');
    $('.sysmenu').hide();
}