<?php
$mysqli = new mysqli("localhost", "root", "", "kings_escape");
if ($mysqli->connect_error) {
    die("Connection failed: " . $mysqli->connect_error);
}

// Clear the table before simulating
$mysqli->query("TRUNCATE TABLE chessboard_positions");

// Initial positions
$kingX = 1; $kingY = 1; $exitX = 8; $exitY = 8;

// Enemy appearances by move number
$enemy_appearances = [
    1 => ['type'=>'Pawn','x'=>3,'y'=>3],
    2 => ['type'=>'Pawn','x'=>4,'y'=>4],
    3 => ['type'=>'Pawn','x'=>5,'y'=>5],
    4 => ['type'=>'Knight','x'=>6,'y'=>6],
    5 => ['type'=>'Pawn','x'=>2,'y'=>7]
];

// BFS to find shortest path
function findShortestPath($startX, $startY, $endX, $endY, $enemy_appearances) {
    global $mysqli;
    
    $queue = [];
    $visited = [];
    $parent = [];
    
    array_push($queue, ['x'=>$startX, 'y'=>$startY, 'move'=>0]);
    $visited["$startX,$startY,0"] = true;
    
    // Insert king's starting position
    $mysqli->query("INSERT INTO chessboard_positions (move_number, piece_type, position_x, position_y, is_enemy) 
                    VALUES (0, 'King', $startX, $startY, 0)");
    
    while (!empty($queue)) {
        $current = array_shift($queue);
        $x = $current['x'];
        $y = $current['y'];
        $move = $current['move'];
        
        // Check if we reached the exit
        if ($x == $endX && $y == $endY) {
            return $move;
        }
        
        $nextMove = $move + 1;
        
        // Add enemy for this move if scheduled
        if (isset($enemy_appearances[$nextMove])) {
            $enemy = $enemy_appearances[$nextMove];
            $mysqli->query("INSERT INTO chessboard_positions (move_number, piece_type, position_x, position_y, is_enemy) 
                            VALUES ($nextMove, '{$enemy['type']}', {$enemy['x']}, {$enemy['y']}, 1)");
        }
        
        // Get occupied positions at this move
        $occupied = [];
        $result = $mysqli->query("SELECT position_x, position_y FROM chessboard_positions 
                                  WHERE move_number <= $nextMove AND is_enemy = 1");
        while ($row = $result->fetch_assoc()) {
            $occupied["{$row['position_x']},{$row['position_y']}"] = true;
        }
        
        // Try all 8 possible king moves
        $moves = [[-1,-1], [-1,0], [-1,1], [0,-1], [0,1], [1,-1], [1,0], [1,1]];
        foreach ($moves as $dm) {
            $nx = $x + $dm[0];
            $ny = $y + $dm[1];
            
            // Check if move is valid
            if ($nx >= 1 && $nx <= 8 && $ny >= 1 && $ny <= 8 && 
                !isset($occupied["$nx,$ny"]) && 
                !isset($visited["$nx,$ny,$nextMove"])) {
                
                $visited["$nx,$ny,$nextMove"] = true;
                array_push($queue, ['x'=>$nx, 'y'=>$ny, 'move'=>$nextMove]);
                
                // Log king's movement
                $mysqli->query("INSERT INTO chessboard_positions (move_number, piece_type, position_x, position_y, is_enemy) 
                                VALUES ($nextMove, 'King', $nx, $ny, 0)");
            }
        }
    }
    
    return -1; // No path found
}

$escapeMove = findShortestPath($kingX, $kingY, $exitX, $exitY, $enemy_appearances);

// Get final board state
$finalPositions = [];
if ($escapeMove > 0) {
    $result = $mysqli->query("SELECT DISTINCT piece_type, position_x, position_y, is_enemy 
                               FROM chessboard_positions 
                               WHERE move_number <= $escapeMove 
                               ORDER BY move_number DESC");
    
    $seen = [];
    while ($row = $result->fetch_assoc()) {
        $key = "{$row['position_x']},{$row['position_y']}";
        if (!isset($seen[$key])) {
            $finalPositions[] = $row;
            $seen[$key] = true;
        }
    }
}

// Return JSON response
header("Content-Type: application/json");
echo json_encode([
    'escape_move' => $escapeMove,
    'final_positions' => $finalPositions,
    'king_coords' => ['x'=>$kingX,'y'=>$kingY],
    'exit_coords' => ['x'=>$exitX,'y'=>$exitY]
]);

$mysqli->close();
?>