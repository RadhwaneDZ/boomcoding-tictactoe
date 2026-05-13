<?php
if(boomAllow($addons['addons_access'])){
?>
<script>
var tttVersion = <?php echo $setting['version']; ?>;

$(document).ready(function(){
	boomAddCss('addons/tictactoe/files/tictactoe.css');
	
	if(tttVersion > 6){
		appGameMenu('fa-gamepad', 'Tic-Tac-Toe', 'openTicTacToe();');
	}
	else {
		appLeftMenu('gamepad', 'Tic-Tac-Toe', 'openTicTacToe();', 'tictactoe_game_menu');
	}
});
</script>

<script src="addons/tictactoe/files/tictactoe.js"></script>
<link rel="stylesheet" href="addons/tictactoe/files/tictactoe.css?v=<?php echo $bbfv; ?>">
<?php } ?>