<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'get_user_data':
        $stmt = $pdo->prepare("SELECT first_name, last_name, email, account_number, balance FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'user' => $user]);
        break;
        
    case 'get_transactions':
        $stmt = $pdo->prepare("SELECT type, amount, to_account, description, created_at FROM transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
        $stmt->execute([$user_id]);
        $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'transactions' => $transactions]);
        break;
        
    case 'make_transaction':
        $type = $_POST['type'];
        $amount = floatval($_POST['amount']);
        $to_account = $_POST['to_account'] ?? null;
        
        if ($amount <= 0) {
            echo json_encode(['success' => false, 'message' => 'Amount must be greater than 0']);
            break;
        }
        
        try {
            $pdo->beginTransaction();
            
            // Get current balance
            $stmt = $pdo->prepare("SELECT balance, account_number FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user_data = $stmt->fetch();
            $current_balance = $user_data['balance'];
            $user_account = $user_data['account_number'];
            
            switch ($type) {
                case 'deposit':
                    $new_balance = $current_balance + $amount;
                    $description = "Deposit";
                    break;
                    
                case 'withdrawal':
                    if ($current_balance < $amount) {
                        throw new Exception('Insufficient funds');
                    }
                    $new_balance = $current_balance - $amount;
                    $description = "Withdrawal";
                    break;
                    
                case 'transfer':
                    if ($current_balance < $amount) {
                        throw new Exception('Insufficient funds');
                    }
                    
                    // Check if recipient account exists
                    $stmt = $pdo->prepare("SELECT id FROM users WHERE account_number = ?");
                    $stmt->execute([$to_account]);
                    $recipient = $stmt->fetch();
                    
                    if (!$recipient) {
                        throw new Exception('Recipient account not found');
                    }
                    
                    if ($recipient['id'] == $user_id) {
                        throw new Exception('Cannot transfer to your own account');
                    }
                    
                    $new_balance = $current_balance - $amount;
                    $description = "Transfer to account " . $to_account;
                    
                    // Update recipient balance
                    $stmt = $pdo->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
                    $stmt->execute([$amount, $recipient['id']]);
                    
                    // Record recipient transaction
                    $stmt = $pdo->prepare("INSERT INTO transactions (user_id, type, amount, description) VALUES (?, 'deposit', ?, ?)");
                    $stmt->execute([$recipient['id'], $amount, "Transfer from account " . $user_account]);
                    
                    break;
                    
                default:
                    throw new Exception('Invalid transaction type');
            }
            
            // Update user balance
            $stmt = $pdo->prepare("UPDATE users SET balance = ? WHERE id = ?");
            $stmt->execute([$new_balance, $user_id]);
            
            // Record transaction
            $stmt = $pdo->prepare("INSERT INTO transactions (user_id, type, amount, to_account, description) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $type, $amount, $to_account, $description]);
            
            $pdo->commit();
            echo json_encode(['success' => true, 'message' => 'Transaction completed successfully']);
            
        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
?>