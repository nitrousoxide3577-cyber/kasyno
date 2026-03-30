<?php
require 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Get current jackpot
    $jackpotResult = $conn->query('SELECT * FROM jackpot WHERE id = 1 LIMIT 1');
    $jackpot = $jackpotResult ? $jackpotResult->fetch_assoc() : null;
    
    sendResponse(true, [
        'amount' => (float)($jackpot['amount'] ?? 100),
        'last_winner' => $jackpot['last_winner_name'],
        'last_win_amount' => (float)($jackpot['last_win_amount'] ?? 0),
        'last_win_date' => $jackpot['last_win_date']
    ]);
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isAuthenticated()) {
        sendResponse(false, null, 'Unauthorized', 401);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    $action = $data['action'] ?? '';
    $userId = getCurrentUserId();
    
    if ($action === 'contribute') {
        // Add 1% of bet to jackpot
        $betAmount = (float)($data['bet_amount'] ?? 0);
        if ($betAmount <= 0) {
            sendResponse(false, null, 'Invalid bet amount');
        }
        
        $contribution = round($betAmount * 0.01, 2);
        
        $stmt = $conn->prepare('UPDATE jackpot SET amount = amount + ? WHERE id = 1');
        $stmt->bind_param('d', $contribution);
        $stmt->execute();
        $stmt->close();
        
        // Also update total_wagered for VIP
        $stmt = $conn->prepare('UPDATE users SET total_wagered = total_wagered + ? WHERE id = ?');
        $stmt->bind_param('di', $betAmount, $userId);
        $stmt->execute();
        $stmt->close();
        
        // Check if player wins jackpot (0.01% chance per dollar bet, min bet $10)
        $won = false;
        $winAmount = 0;
        
        if ($betAmount >= 10) {
            $chance = $betAmount * 0.0001; // 0.01% per dollar
            $chance = min($chance, 0.01); // Cap at 1%
            
            if (mt_rand(1, 10000) <= ($chance * 10000)) {
                // JACKPOT WIN!
                $jpResult = $conn->query('SELECT amount FROM jackpot WHERE id = 1 LIMIT 1');
                $jp = $jpResult ? $jpResult->fetch_assoc() : null;
                $winAmount = (float)($jp['amount'] ?? 0);
                
                // Get username
                $safeUserId = (int)$userId;
                $uResult = $conn->query("SELECT username FROM users WHERE id = {$safeUserId} LIMIT 1");
                $uRow = $uResult ? $uResult->fetch_assoc() : null;
                
                // Reset jackpot and record winner
                $stmt = $conn->prepare('UPDATE jackpot SET amount = 100.00, last_winner_id = ?, last_winner_name = ?, last_win_amount = ?, last_win_date = NOW() WHERE id = 1');
                $winnerName = $uRow['username'] ?? 'unknown';
                $stmt->bind_param('isd', $userId, $winnerName, $winAmount);
                $stmt->execute();
                $stmt->close();
                
                // Add winnings to user
                $stmt = $conn->prepare('UPDATE users SET balance = balance + ? WHERE id = ?');
                $stmt->bind_param('di', $winAmount, $userId);
                $stmt->execute();
                $stmt->close();
                
                $won = true;
            }
        }
        
        // Get updated jackpot
        $newJpResult = $conn->query('SELECT amount FROM jackpot WHERE id = 1 LIMIT 1');
        $newJp = $newJpResult ? $newJpResult->fetch_assoc() : null;
        
        sendResponse(true, [
            'jackpot_amount' => (float)$newJp['amount'],
            'contribution' => $contribution,
            'won' => $won,
            'win_amount' => $winAmount
        ]);
    }
}
?>
