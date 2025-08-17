function renderBoard(allPositions, kingCoords, exitCoords) {
    let b = '';
    
    for(let y=8; y>=1; y--) {
        for(let x=1; x<=8; x++) {
            let cellClass = "";
            let txt = "";
            
            // Check for exit/castle
            if(x === exitCoords.x && y === exitCoords.y) { 
                cellClass = "exit"; 
            }
            
            // Piece presence detection
            let hasKing = false;
            let hasEnemy = false;
            
            if(allPositions && allPositions.length > 0) {
                for(let p of allPositions) {
                    if(parseInt(p.position_x) === x && parseInt(p.position_y) === y) {
                        if(p.is_enemy === "1" || p.is_enemy === 1) {  // Sometimes may be integer!
                            hasEnemy = true;
                            txt = "♟";
                        } else if(p.piece_type === "King") {
                            hasKing = true;
                            txt = "♔";
                        }
                    }
                }
            } else {
                // Initial placement
                if(x === kingCoords.x && y === kingCoords.y) {
                    hasKing = true;
                    txt = "♔";
                }
            }
            
            // If this is the exit/castle AND it's not occupied by king or enemy pawn, show 🏰
            if(x === exitCoords.x && y === exitCoords.y && !hasKing && !hasEnemy) {
                txt = "🏰";
            }
            
            if(hasEnemy) cellClass += " enemy";
            if(hasKing) cellClass += " king";
            
            b += `<div class="cell ${cellClass}" data-x="${x}" data-y="${y}" title="${String.fromCharCode(64+x)}${y}">${txt}</div>`;
        }
    }
    document.getElementById('board').innerHTML = b;
    
    // Update enemy count
    let enemyCount = allPositions ? allPositions.filter(p => p.is_enemy === "1" || p.is_enemy === 1).length : 0;
    document.getElementById('enemy-count').innerText = enemyCount;
}

// Initial setup
let kingCoords = {x: 1, y: 1};
let exitCoords = {x: 8, y: 8};
let allPositions = [];

document.addEventListener('DOMContentLoaded', function() {
    renderBoard(allPositions, kingCoords, exitCoords);

    document.getElementById('simulate_button').onclick = function() {
        fetch('simulate.php')
          .then(resp => resp.json())
          .then(data => {
              if(data.escape_move === -1) {
                  document.getElementById('result').innerText = 'King cannot escape - blocked by enemies!';
                  document.getElementById('result').className = 'result-panel danger';
              } else {
                  document.getElementById('result').innerText = `King escapes at move ${data.escape_move}!`;
                  document.getElementById('result').className = 'result-panel success';
              }
              if(data.final_positions) {
                  renderBoard(data.final_positions, data.king_coords, data.exit_coords);
              }
          })
          .catch(error => {
              document.getElementById('result').innerText = 'Error: ' + error.message;
              document.getElementById('result').className = 'result-panel danger';
          });
    };
    
    document.getElementById('reset_button').onclick = function() {
        allPositions = [];
        renderBoard(allPositions, kingCoords, exitCoords);
        document.getElementById('result').innerText = '';
        document.getElementById('result').className = 'result-panel';
    };
});