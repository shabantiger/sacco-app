<?php
/**
 * MESUBRA SACCO Management System
 * API Endpoints
 * 
 * RESTful API for all SACCO operations
 */

define('SACCO_SYSTEM', true);
require_once 'config.php';

// Set headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Get request data
$method = $_SERVER['REQUEST_METHOD'];
$request = $_SERVER['REQUEST_URI'];
$input = json_decode(file_get_contents('php://input'), true) ?? [];

// Parse endpoint
$parts = explode('/', trim(parse_url($request, PHP_URL_PATH), '/'));
$endpoint = $parts[count($parts) - 1] ?? '';

try {
    $db = Database::getInstance()->getConnection();
    
    // Route requests
    switch($endpoint) {
        // Authentication
        case 'login':
            handleLogin($db, $input);
            break;
            
        case 'logout':
            handleLogout();
            break;
            
        case 'change-password':
            handleChangePassword($db, $input);
            break;
            
        // Members
        case 'members':
            if ($method === 'GET') getMembers($db, $_GET);
            elseif ($method === 'POST') createMember($db, $input);
            break;
            
        case 'member':
            if ($method === 'GET') getMember($db, $_GET['id'] ?? null);
            elseif ($method === 'PUT') updateMember($db, $_GET['id'] ?? null, $input);
            elseif ($method === 'DELETE') deleteMember($db, $_GET['id'] ?? null);
            break;
            
        case 'member-search':
            searchMembers($db, $_GET);
            break;
            
        // Loans
        case 'loans':
            if ($method === 'GET') getLoans($db, $_GET);
            elseif ($method === 'POST') createLoan($db, $input);
            break;
            
        case 'loan':
            if ($method === 'GET') getLoan($db, $_GET['id'] ?? null);
            elseif ($method === 'PUT') updateLoan($db, $_GET['id'] ?? null, $input);
            break;
            
        case 'loan-eligibility':
            checkLoanEligibilityAPI($db, $_GET['member_id'] ?? null);
            break;
            
        case 'loan-calculator':
            calculateLoan($input);
            break;
            
        // Repayments
        case 'repayments':
            if ($method === 'GET') getRepayments($db, $_GET);
            elseif ($method === 'POST') recordRepayment($db, $input);
            break;
            
        // Savings
        case 'savings':
            if ($method === 'GET') getSavings($db, $_GET);
            elseif ($method === 'POST') recordSavings($db, $input);
            break;
            
        case 'savings-summary':
            getSavingsSummary($db, $_GET['member_id'] ?? null);
            break;
            
        // Welfare
        case 'welfare':
            if ($method === 'GET') getWelfare($db, $_GET);
            elseif ($method === 'POST') recordWelfare($db, $input);
            break;
            
        case 'welfare-summary':
            getWelfareSummary($db, $_GET);
            break;
            
        // Net Outflows
        case 'outflows':
            if ($method === 'GET') getOutflows($db, $_GET);
            elseif ($method === 'POST') recordOutflow($db, $input);
            break;
            
        // Balance
        case 'balance':
            getBalance($db);
            break;
            
        case 'balance-history':
            getBalanceHistory($db, $_GET);
            break;
            
        case 'balance-snapshot':
            recordBalanceSnapshot($db);
            break;
            
        // Reports
        case 'reports-member-statement':
            generateMemberStatement($db, $_GET);
            break;
            
        case 'reports-loan-portfolio':
            generateLoanPortfolio($db);
            break;
            
        case 'reports-overdue-loans':
            generateOverdueReport($db);
            break;
            
        // Dashboard
        case 'dashboard':
            getDashboardData($db);
            break;
            
        // CSV Import
        case 'import-csv':
            handleCSVImport($db, $_FILES);
            break;
            
        // System
        case 'settings':
            if ($method === 'GET') getSettings($db);
            elseif ($method === 'PUT') updateSettings($db, $input);
            break;
            
        default:
            sendJsonResponse(['success' => false, 'message' => 'Endpoint not found'], 404);
    }
    
} catch(Exception $e) {
    logMessage("API Error: " . $e->getMessage(), 'ERROR');
    sendJsonResponse([
        'success' => false,
        'message' => 'An error occurred: ' . $e->getMessage()
    ], 500);
}

// ============================================================================
// AUTHENTICATION FUNCTIONS
// ============================================================================

function handleLogin($db, $input) {
    $username = $input['username'] ?? '';
    $password = $input['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        sendJsonResponse(['success' => false, 'message' => 'Username and password required'], 400);
    }
    
    $stmt = $db->prepare("SELECT id, username, password, full_name FROM admin_users WHERE username = ? AND status = 'Active'");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        session_start();
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['last_activity'] = time();
        
        // Update last login
        $stmt = $db->prepare("UPDATE admin_users SET last_login = NOW() WHERE id = ?");
        $stmt->execute([$user['id']]);
        
        logMessage("User logged in: " . $username, 'INFO');
        
        sendJsonResponse([
            'success' => true,
            'message' => 'Login successful',
            'user' => [
                'id' => $user['id'],
                'username' => $user['username'],
                'full_name' => $user['full_name']
            ]
        ]);
    } else {
        sendJsonResponse(['success' => false, 'message' => 'Invalid credentials'], 401);
    }
}

function handleLogout() {
    session_start();
    session_destroy();
    sendJsonResponse(['success' => true, 'message' => 'Logged out successfully']);
}

function handleChangePassword($db, $input) {
    if (!isAuthenticated()) {
        sendJsonResponse(['success' => false, 'message' => 'Not authenticated'], 401);
    }
    
    $currentPassword = $input['current_password'] ?? '';
    $newPassword = $input['new_password'] ?? '';
    $userId = $_SESSION['user_id'];
    
    if (strlen($newPassword) < 6) {
        sendJsonResponse(['success' => false, 'message' => 'New password must be at least 6 characters'], 400);
    }
    
    // Verify current password
    $stmt = $db->prepare("SELECT password FROM admin_users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!password_verify($currentPassword, $user['password'])) {
        sendJsonResponse(['success' => false, 'message' => 'Current password is incorrect'], 400);
    }
    
    // Update password
    $hashedPassword = password_hash($newPassword, HASH_ALGORITHM, ['cost' => HASH_COST]);
    $stmt = $db->prepare("UPDATE admin_users SET password = ? WHERE id = ?");
    $stmt->execute([$hashedPassword, $userId]);
    
    sendJsonResponse(['success' => true, 'message' => 'Password changed successfully']);
}

// ============================================================================
// MEMBER FUNCTIONS
// ============================================================================

function getMembers($db, $params) {
    $page = intval($params['page'] ?? 1);
    $limit = intval($params['limit'] ?? RECORDS_PER_PAGE);
    $offset = ($page - 1) * $limit;
    
    $query = "SELECT * FROM vw_member_summary ORDER BY name LIMIT ? OFFSET ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$limit, $offset]);
    $members = $stmt->fetchAll();
    
    // Get total count
    $stmt = $db->query("SELECT COUNT(*) FROM members");
    $total = $stmt->fetchColumn();
    
    sendJsonResponse([
        'success' => true,
        'data' => $members,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'pages' => ceil($total / $limit)
        ]
    ]);
}

function getMember($db, $id) {
    if (!$id) {
        sendJsonResponse(['success' => false, 'message' => 'Member ID required'], 400);
    }
    
    $stmt = $db->prepare("SELECT * FROM vw_member_summary WHERE member_id = ?");
    $stmt->execute([$id]);
    $member = $stmt->fetch();
    
    if ($member) {
        sendJsonResponse(['success' => true, 'data' => $member]);
    } else {
        sendJsonResponse(['success' => false, 'message' => 'Member not found'], 404);
    }
}

function searchMembers($db, $params) {
    $search = $params['q'] ?? '';
    
    if (empty($search)) {
        sendJsonResponse(['success' => false, 'message' => 'Search query required'], 400);
    }
    
    $stmt = $db->prepare("
        SELECT * FROM vw_member_summary 
        WHERE name LIKE ? OR stage_name LIKE ? OR national_id LIKE ?
        ORDER BY name
        LIMIT 50
    ");
    
    $searchTerm = "%$search%";
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
    $members = $stmt->fetchAll();
    
    sendJsonResponse(['success' => true, 'data' => $members]);
}

function createMember($db, $input) {
    $name = sanitizeInput($input['name'] ?? '');
    $stageName = sanitizeInput($input['stage_name'] ?? '');
    $nationalId = sanitizeInput($input['national_id'] ?? '');
    $joinDate = $input['join_date'] ?? date('Y-m-d');
    $phone = sanitizeInput($input['phone'] ?? '');
    $email = sanitizeInput($input['email'] ?? '');
    $address = sanitizeInput($input['address'] ?? '');
    
    if (empty($name)) {
        sendJsonResponse(['success' => false, 'message' => 'Name is required'], 400);
    }
    
    try {
        $stmt = $db->prepare("
            INSERT INTO members (name, stage_name, national_id, join_date, phone, email, address)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([$name, $stageName, $nationalId, $joinDate, $phone, $email, $address]);
        
        $memberId = $db->lastInsertId();
        
        logMessage("Member created: ID $memberId, Name: $name", 'INFO');
        
        sendJsonResponse([
            'success' => true,
            'message' => 'Member created successfully',
            'member_id' => $memberId
        ], 201);
        
    } catch(PDOException $e) {
        if ($e->getCode() == 23000) {
            sendJsonResponse(['success' => false, 'message' => 'National ID already exists'], 400);
        }
        throw $e;
    }
}

function updateMember($db, $id, $input) {
    if (!$id) {
        sendJsonResponse(['success' => false, 'message' => 'Member ID required'], 400);
    }
    
    $fields = [];
    $values = [];
    
    $allowedFields = ['name', 'stage_name', 'national_id', 'phone', 'email', 'address', 'status'];
    
    foreach ($allowedFields as $field) {
        if (isset($input[$field])) {
            $fields[] = "$field = ?";
            $values[] = sanitizeInput($input[$field]);
        }
    }
    
    if (empty($fields)) {
        sendJsonResponse(['success' => false, 'message' => 'No fields to update'], 400);
    }
    
    $values[] = $id;
    
    $query = "UPDATE members SET " . implode(', ', $fields) . " WHERE member_id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute($values);
    
    logMessage("Member updated: ID $id", 'INFO');
    
    sendJsonResponse(['success' => true, 'message' => 'Member updated successfully']);
}

function deleteMember($db, $id) {
    if (!$id) {
        sendJsonResponse(['success' => false, 'message' => 'Member ID required'], 400);
    }
    
    // Check for active loans
    $stmt = $db->prepare("SELECT COUNT(*) FROM loans WHERE member_id = ? AND status = 'Active'");
    $stmt->execute([$id]);
    $loanCount = $stmt->fetchColumn();
    
    if ($loanCount > 0) {
        sendJsonResponse(['success' => false, 'message' => 'Cannot delete member with active loans'], 400);
    }
    
    // Soft delete - set status to Inactive
    $stmt = $db->prepare("UPDATE members SET status = 'Inactive' WHERE member_id = ?");
    $stmt->execute([$id]);
    
    sendJsonResponse(['success' => true, 'message' => 'Member deactivated successfully']);
}

// ============================================================================
// LOAN FUNCTIONS
// ============================================================================

function getLoans($db, $params) {
    $memberId = $params['member_id'] ?? null;
    $status = $params['status'] ?? 'Active';
    
    $query = "SELECT * FROM vw_active_loans WHERE 1=1";
    $values = [];
    
    if ($memberId) {
        $query .= " AND member_id = ?";
        $values[] = $memberId;
    }
    
    if ($status && $status !== 'all') {
        // Note: vw_active_loans only shows active loans, adjust as needed
        // For all statuses, query loans table directly
    }
    
    $query .= " ORDER BY start_date DESC";
    
    $stmt = $db->prepare($query);
    $stmt->execute($values);
    $loans = $stmt->fetchAll();
    
    sendJsonResponse(['success' => true, 'data' => $loans]);
}

function getLoan($db, $id) {
    if (!$id) {
        sendJsonResponse(['success' => false, 'message' => 'Loan ID required'], 400);
    }
    
    $stmt = $db->prepare("SELECT * FROM vw_active_loans WHERE loan_id = ?");
    $stmt->execute([$id]);
    $loan = $stmt->fetch();
    
    if ($loan) {
        // Get repayments
        $stmt = $db->prepare("SELECT * FROM repayments WHERE loan_id = ? ORDER BY payment_date DESC");
        $stmt->execute([$id]);
        $loan['repayments'] = $stmt->fetchAll();
        
        sendJsonResponse(['success' => true, 'data' => $loan]);
    } else {
        sendJsonResponse(['success' => false, 'message' => 'Loan not found'], 404);
    }
}

function createLoan($db, $input) {
    $memberId = intval($input['member_id'] ?? 0);
    $principal = floatval($input['principal'] ?? 0);
    $interestRate = floatval($input['interest_rate'] ?? DEFAULT_INTEREST_RATE);
    $termMonths = intval($input['term_months'] ?? 12);
    $startDate = $input['start_date'] ?? date('Y-m-d');
    
    if (!$memberId || $principal <= 0 || $termMonths <= 0) {
        sendJsonResponse(['success' => false, 'message' => 'Invalid loan parameters'], 400);
    }
    
    if ($termMonths > MAX_LOAN_TERM_MONTHS) {
        sendJsonResponse(['success' => false, 'message' => 'Term exceeds maximum of ' . MAX_LOAN_TERM_MONTHS . ' months'], 400);
    }
    
    // Check eligibility
    $eligibility = checkLoanEligibility($memberId);
    
    if (!$eligibility['eligible']) {
        sendJsonResponse(['success' => false, 'message' => $eligibility['reason']], 400);
    }
    
    if ($principal > $eligibility['max_loan_amount']) {
        sendJsonResponse([
            'success' => false,
            'message' => 'Loan amount exceeds maximum of ' . formatCurrency($eligibility['max_loan_amount'])
        ], 400);
    }
    
    // Calculate loan details
    $monthlyPayment = calculateLoanPayment($principal, $interestRate, $termMonths);
    $totalPayable = calculateTotalPayable($principal, $interestRate, $termMonths);
    
    try {
        $stmt = $db->prepare("
            INSERT INTO loans (member_id, principal, interest_rate, term_months, start_date, monthly_payment, total_payable)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([$memberId, $principal, $interestRate, $termMonths, $startDate, $monthlyPayment, $totalPayable]);
        
        $loanId = $db->lastInsertId();
        
        logMessage("Loan created: ID $loanId, Member: $memberId, Amount: $principal", 'INFO');
        
        sendJsonResponse([
            'success' => true,
            'message' => 'Loan created successfully',
            'loan_id' => $loanId,
            'monthly_payment' => $monthlyPayment,
            'total_payable' => $totalPayable
        ], 201);
        
    } catch(Exception $e) {
        throw $e;
    }
}

function checkLoanEligibilityAPI($db, $memberId) {
    if (!$memberId) {
        sendJsonResponse(['success' => false, 'message' => 'Member ID required'], 400);
    }
    
    $eligibility = checkLoanEligibility($memberId);
    sendJsonResponse(['success' => true, 'data' => $eligibility]);
}

function calculateLoan($input) {
    $principal = floatval($input['principal'] ?? 0);
    $interestRate = floatval($input['interest_rate'] ?? DEFAULT_INTEREST_RATE);
    $termMonths = intval($input['term_months'] ?? 12);
    
    if ($principal <= 0 || $termMonths <= 0) {
        sendJsonResponse(['success' => false, 'message' => 'Invalid parameters'], 400);
    }
    
    $monthlyPayment = calculateLoanPayment($principal, $interestRate, $termMonths);
    $totalPayable = calculateTotalPayable($principal, $interestRate, $termMonths);
    $totalInterest = $totalPayable - $principal;
    
    sendJsonResponse([
        'success' => true,
        'data' => [
            'principal' => $principal,
            'interest_rate' => $interestRate,
            'term_months' => $termMonths,
            'monthly_payment' => $monthlyPayment,
            'total_payable' => $totalPayable,
            'total_interest' => $totalInterest
        ]
    ]);
}

// ============================================================================
// SAVINGS FUNCTIONS
// ============================================================================

function recordSavings($db, $input) {
    $memberId = intval($input['member_id'] ?? 0);
    $amount = floatval($input['amount'] ?? 0);
    $transactionDate = $input['transaction_date'] ?? date('Y-m-d');
    $description = sanitizeInput($input['description'] ?? '');
    $transactionType = $input['transaction_type'] ?? 'Deposit';
    
    if (!$memberId || $amount <= 0) {
        sendJsonResponse(['success' => false, 'message' => 'Invalid parameters'], 400);
    }
    
    try {
        $stmt = $db->prepare("
            INSERT INTO savings (member_id, amount, transaction_date, description, transaction_type, recorded_by)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        $userId = $_SESSION['user_id'] ?? null;
        $stmt->execute([$memberId, $amount, $transactionDate, $description, $transactionType, $userId]);
        
        logMessage("Savings recorded: Member $memberId, Amount: $amount", 'INFO');
        
        sendJsonResponse(['success' => true, 'message' => 'Savings recorded successfully'], 201);
        
    } catch(Exception $e) {
        throw $e;
    }
}

function getSavings($db, $params) {
    $memberId = $params['member_id'] ?? null;
    
    if (!$memberId) {
        sendJsonResponse(['success' => false, 'message' => 'Member ID required'], 400);
    }
    
    $stmt = $db->prepare("
        SELECT * FROM savings 
        WHERE member_id = ? 
        ORDER BY transaction_date DESC
    ");
    $stmt->execute([$memberId]);
    $savings = $stmt->fetchAll();
    
    sendJsonResponse(['success' => true, 'data' => $savings]);
}

// ============================================================================
// DASHBOARD FUNCTIONS
// ============================================================================

function getDashboardData($db) {
    $stmt = $db->query("SELECT * FROM vw_financial_summary");
    $summary = $stmt->fetch();
    
    // Get recent transactions
    $stmt = $db->query("
        SELECT 'Loan' as type, member_id, principal as amount, start_date as date 
        FROM loans 
        ORDER BY start_date DESC 
        LIMIT 10
    ");
    $recentTransactions = $stmt->fetchAll();
    
    // Get overdue loans
    $stmt = $db->query("
        SELECT * FROM vw_active_loans 
        WHERE days_overdue > 0 
        ORDER BY days_overdue DESC 
        LIMIT 10
    ");
    $overdueLoans = $stmt->fetchAll();
    
    sendJsonResponse([
        'success' => true,
        'data' => [
            'summary' => $summary,
            'recent_transactions' => $recentTransactions,
            'overdue_loans' => $overdueLoans
        ]
    ]);
}

// Add more functions for welfare, outflows, balance, reports...
// (Continuing in similar pattern)

?>