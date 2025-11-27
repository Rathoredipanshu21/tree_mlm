<?php
require 'config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$sponsor_id = $_SESSION['user_id'];
$new_username = $_POST['username'] ?? '';
$new_password = $_POST['password'] ?? '';

// 1. Basic Validation
if (empty($new_username) || empty($new_password)) {
    echo json_encode(['success' => false, 'message' => 'All fields are required.']);
    exit;
}

// 2. Get Sponsor Details
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$sponsor_id]);
$sponsor = $stmt->fetch();

// 3. Check Depth Limit (Max 5 Levels down from SM)
// Note: Master is Level 0. SM is Level 1. Max allowed is Level 6 (SM + 5 levels).
// Or based on prompt: "added 5 members... then after level 5 it will show graph completed"
// We interpret this as: A user at Level 5 cannot add members.
if ($sponsor['level'] >= 6) { 
    echo json_encode(['success' => false, 'message' => 'Organizational Matrix Completed. Maximum depth reached.']);
    exit;
}

// 4. Check Width Limit (Max 5 Direct Recruits)
$stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE sponsor_id = ?");
$stmt->execute([$sponsor_id]);
$direct_recruits = $stmt->fetchColumn();

if ($direct_recruits >= 5) {
    echo json_encode(['success' => false, 'message' => 'You have reached your limit of 5 direct members.']);
    exit;
}

// 5. Check Username Availability
$stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
$stmt->execute([$new_username]);
if ($stmt->fetchColumn() > 0) {
    echo json_encode(['success' => false, 'message' => 'Username already taken.']);
    exit;
}

// 6. Get Financial Settings
$stmt = $pdo->query("SELECT * FROM settings");
$settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
$reg_fee = floatval($settings['reg_fee']);
$master_share = floatval($settings['master_share']);
$distributable = $reg_fee - $master_share;

try {
    $pdo->beginTransaction();

    // Determine Root ID (Sales Manager Logic)
    // If Sponsor is Master (ID 1), New User is a new "SM", so they are their own Root.
    // Otherwise, inherit Root ID from Sponsor.
    if ($sponsor['id'] == 1) {
        // This is a new Sales Manager line
        // We will update root_id to be their OWN id after insert
        $root_id = null; 
        $level = 1;
    } else {
        $root_id = $sponsor['root_id'];
        $level = $sponsor['level'] + 1;
    }

    // A. Insert New User
    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (username, password, sponsor_id, root_id, level) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$new_username, $hashed_password, $sponsor_id, $root_id, $level]);
    $new_user_id = $pdo->lastInsertId();

    // Fix Root ID if this user is a direct recruit of Master
    if ($sponsor['id'] == 1) {
        $stmt = $pdo->prepare("UPDATE users SET root_id = ? WHERE id = ?");
        $stmt->execute([$new_user_id, $new_user_id]);
        $root_id = $new_user_id; // Set for calculation logic below
    }

    // --- COMMISSION LOGIC ---

    // B. Pay Master Admin Fixed Share (2000)
    $stmt = $pdo->prepare("UPDATE users SET wallet = wallet + ? WHERE id = 1");
    $stmt->execute([$master_share]);
    
    $stmt = $pdo->prepare("INSERT INTO transactions (user_id, amount, description) VALUES (1, ?, ?)");
    $stmt->execute([$master_share, "Master Fee from user $new_username"]);


    // C. Distribute Remaining (500)
    
    // Scenario 1: Sponsor is Master (Level 0 adds Level 1)
    // There is no upline to share with. Master gets everything? 
    // Usually in this MLM model, the Admin takes the commission too if they are the direct sponsor.
    if ($sponsor['id'] == 1) {
        // Master gets the rest too
        $stmt = $pdo->prepare("UPDATE users SET wallet = wallet + ? WHERE id = 1");
        $stmt->execute([$distributable]);
    } else {
        // Scenario 2: Normal Tree Logic
        $remaining_commission = $distributable;
        $current_upline_id = $sponsor_id;

        // Loop up the chain until we hit the Root (Sales Manager)
        while (true) {
            // Get Upline details
            $stmt = $pdo->prepare("SELECT id, root_id, sponsor_id FROM users WHERE id = ?");
            $stmt->execute([$current_upline_id]);
            $upline = $stmt->fetch();

            if (!$upline) break;

            // If this upline is the ROOT (The Sales Manager at the top of this leg)
            if ($upline['id'] == $root_id) {
                // They get ALL remaining commission
                $stmt = $pdo->prepare("UPDATE users SET wallet = wallet + ? WHERE id = ?");
                $stmt->execute([$remaining_commission, $upline['id']]);

                $stmt = $pdo->prepare("INSERT INTO transactions (user_id, amount, description) VALUES (?, ?, ?)");
                $stmt->execute([$upline['id'], $remaining_commission, "Commission remainder from $new_username"]);
                
                break; // Stop loop
            } else {
                // This is an intermediate parent (SM1, SM1A, etc.)
                // They get 18% of the Distributable amount (18% of 500 = 90)
                $share = $distributable * 0.18;
                
                // Update Wallet
                $stmt = $pdo->prepare("UPDATE users SET wallet = wallet + ? WHERE id = ?");
                $stmt->execute([$share, $upline['id']]);

                // Log Transaction
                $stmt = $pdo->prepare("INSERT INTO transactions (user_id, amount, description) VALUES (?, ?, ?)");
                $stmt->execute([$upline['id'], $share, "18% Commission from $new_username"]);

                // Subtract from remaining
                $remaining_commission -= $share;

                // Move up to next parent
                $current_upline_id = $upline['sponsor_id'];
            }
        }
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Member added successfully! Commission distributed.']);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>