<?php
header('Content-Type: application/json');
session_start();

$conn = new mysqli("localhost", "root", "", "rusagraphy_db");
if ($conn->connect_error) {
    echo json_encode(["status" => "error", "message" => "Database connection failed"]);
    exit;
}

$action = $_POST['action'] ?? '';

// ══════════════════════════════════════════════════════════
//  REGISTER  (public — creates CLIENT)
//  is_admin = 1, role = 'client'
// ══════════════════════════════════════════════════════════
if ($action === 'register') {
    $fullname = trim($_POST['fullname'] ?? '');
    $email    = trim($_POST['email']    ?? '');
    $password =      $_POST['password'] ?? '';

    if (empty($fullname) || empty($email) || empty($password)) {
        echo json_encode(["status" => "error", "message" => "All fields are required"]);
        exit;
    }

    $check = $conn->prepare("SELECT id FROM message WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $check->store_result();
    if ($check->num_rows > 0) {
        echo json_encode(["status" => "error", "message" => "This email is already registered"]);
        exit;
    }
    $check->close();

    $hashed   = password_hash($password, PASSWORD_BCRYPT);
    $is_admin = 1;       // 1 = client (0 = admin/staff)
    $role     = 'client';
    $stmt     = $conn->prepare("INSERT INTO message (fullname, email, password, is_admin, role) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssis", $fullname, $email, $hashed, $is_admin, $role);
    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "Account created! You can now log in."]);
    } else {
        echo json_encode(["status" => "error", "message" => "Registration failed. Please try again."]);
    }
    $stmt->close();

// ══════════════════════════════════════════════════════════
//  REGISTER EMPLOYEE  (owner only)
//  is_admin = 0, role = 'employee'
//  Only a logged-in user with role = 'owner' may do this.
// ══════════════════════════════════════════════════════════
} elseif ($action === 'register_employee') {

    // Must be logged in AND be the owner
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'owner') {
        echo json_encode(["status" => "error", "message" => "Unauthorized. Owner access required."]);
        exit;
    }

    $fullname  = trim($_POST['fullname'] ?? '');
    $email     = trim($_POST['email']    ?? '');
    $password  =      $_POST['password'] ?? '';
    $job_title = trim($_POST['role']     ?? 'Employee'); // the select field is named "role"

    if (empty($fullname) || empty($email) || empty($password)) {
        echo json_encode(["status" => "error", "message" => "All fields are required"]);
        exit;
    }

    $check = $conn->prepare("SELECT id FROM message WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $check->store_result();
    if ($check->num_rows > 0) {
        echo json_encode(["status" => "error", "message" => "This email is already registered"]);
        exit;
    }
    $check->close();

    $hashed   = password_hash($password, PASSWORD_BCRYPT);
    $is_admin = 0;          // 0 = admin/staff (1 = client)
    $role     = 'employee'; // always 'employee' — only one owner
    $stmt     = $conn->prepare("INSERT INTO message (fullname, email, password, is_admin, role) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssis", $fullname, $email, $hashed, $is_admin, $role);
    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "Employee \"" . htmlspecialchars($fullname) . "\" registered successfully!"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Registration failed. Please try again."]);
    }
    $stmt->close();

// ══════════════════════════════════════════════════════════
//  DELETE EMPLOYEE  (owner only — cannot delete owner rows)
// ══════════════════════════════════════════════════════════
} elseif ($action === 'delete_employee') {

    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'owner') {
        echo json_encode(["status" => "error", "message" => "Unauthorized."]);
        exit;
    }

    $emp_id = (int)($_POST['emp_id'] ?? 0);
    if ($emp_id <= 0 || $emp_id === (int)$_SESSION['user_id']) {
        echo json_encode(["status" => "error", "message" => "Invalid request."]);
        exit;
    }

    // Only delete rows that are employees (role = 'employee'), never the owner
    $stmt = $conn->prepare("DELETE FROM message WHERE id = ? AND role = 'employee'");
    $stmt->bind_param("i", $emp_id);
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        echo json_encode(["status" => "success", "message" => "Employee removed."]);
    } else {
        echo json_encode(["status" => "error", "message" => "Could not delete employee."]);
    }
    $stmt->close();

// ══════════════════════════════════════════════════════════
//  REGISTER ADMIN  (owner only)
//  is_admin = 0, role = 'owner'
//  Only a logged-in user with role = 'owner' may do this.
// ══════════════════════════════════════════════════════════
} elseif ($action === 'register_admin') {

    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'owner') {
        echo json_encode(["status" => "error", "message" => "Unauthorized. Owner access required."]);
        exit;
    }

    $fullname = trim($_POST['fullname'] ?? '');
    $email    = trim($_POST['email']    ?? '');
    $password =      $_POST['password'] ?? '';

    if (empty($fullname) || empty($email) || empty($password)) {
        echo json_encode(["status" => "error", "message" => "All fields are required"]);
        exit;
    }

    $check = $conn->prepare("SELECT id FROM message WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $check->store_result();
    if ($check->num_rows > 0) {
        echo json_encode(["status" => "error", "message" => "This email is already registered"]);
        exit;
    }
    $check->close();

    $hashed   = password_hash($password, PASSWORD_BCRYPT);
    $is_admin = 0;       // 0 = admin/staff
    $role     = 'owner'; // full admin access
    $stmt     = $conn->prepare("INSERT INTO message (fullname, email, password, is_admin, role) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssis", $fullname, $email, $hashed, $is_admin, $role);
    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "Admin \"" . htmlspecialchars($fullname) . "\" registered successfully!"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Registration failed. Please try again."]);
    }
    $stmt->close();

// ══════════════════════════════════════════════════════════
//  DELETE ADMIN  (owner only — cannot delete yourself)
// ══════════════════════════════════════════════════════════
} elseif ($action === 'delete_admin') {

    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'owner') {
        echo json_encode(["status" => "error", "message" => "Unauthorized."]);
        exit;
    }

    $admin_id = (int)($_POST['admin_id'] ?? 0);
    if ($admin_id <= 0 || $admin_id === (int)$_SESSION['user_id']) {
        echo json_encode(["status" => "error", "message" => "Invalid request. You cannot delete yourself."]);
        exit;
    }

    $stmt = $conn->prepare("DELETE FROM message WHERE id = ? AND role = 'owner'");
    $stmt->bind_param("i", $admin_id);
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        echo json_encode(["status" => "success", "message" => "Admin removed."]);
    } else {
        echo json_encode(["status" => "error", "message" => "Could not delete admin."]);
    }
    $stmt->close();

// ══════════════════════════════════════════════════════════
//  SAVE ORDER  (client submits cart enquiry)
// ══════════════════════════════════════════════════════════
} elseif ($action === 'save_order') {

    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'client') {
        echo json_encode(["status" => "error", "message" => "Unauthorized."]);
        exit;
    }

    $client_id = (int)$_SESSION['user_id'];
    $items_json = $_POST['items'] ?? '';
    $total      = (int)($_POST['total'] ?? 0);

    if (empty($items_json) || $total <= 0) {
        echo json_encode(["status" => "error", "message" => "Invalid order data."]);
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO orders (client_id, items_json, total_rwf) VALUES (?, ?, ?)");
    $stmt->bind_param("isi", $client_id, $items_json, $total);
    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "Order saved!"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Failed to save order."]);
    }
    $stmt->close();

// ══════════════════════════════════════════════════════════
//  LOGIN
//  Reads role from DB and stores it in the session.
//  Routing:
//    role = 'client'            → client.php
//    role = 'owner' | 'employee'→ ubutumwa.php
// ══════════════════════════════════════════════════════════
} elseif ($action === 'login') {
    $email    = trim($_POST['email']    ?? '');
    $password =      $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        echo json_encode(["status" => "error", "message" => "Email and password are required"]);
        exit;
    }

    $stmt = $conn->prepare("SELECT id, fullname, password, is_admin, role FROM message WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows === 0) {
        echo json_encode(["status" => "error", "message" => "No account found with that email"]);
        exit;
    }

    $stmt->bind_result($id, $fullname, $hashed, $is_admin, $role);
    $stmt->fetch();

    if (!password_verify($password, $hashed)) {
        echo json_encode(["status" => "error", "message" => "Incorrect password"]);
        exit;
    }

    // Populate session
    $_SESSION['user_id']   = (int)$id;
    $_SESSION['user_name'] = $fullname;
    $_SESSION['is_admin']  = (int)$is_admin;
    $_SESSION['role']      = $role; // 'client' | 'employee' | 'owner'

    // Route by role
    if ($role === 'client') {
        $redirect = 'client.php';
    } else {
        // 'owner' or 'employee' both go to the staff dashboard
        $redirect = 'ubutumwa.php';
    }

    echo json_encode([
        "status"   => "success",
        "message"  => "Welcome back, " . $fullname . "!",
        "redirect" => $redirect
    ]);
    $stmt->close();

// ══════════════════════════════════════════════════════════
//  CONTACT
// ══════════════════════════════════════════════════════════
} elseif ($action === 'contact') {
    $fullname = trim($_POST['fullname'] ?? '');
    $email    = trim($_POST['email']    ?? '');
    $message  = trim($_POST['message']  ?? '');

    if (empty($fullname) || empty($email) || empty($message)) {
        echo json_encode(["status" => "error", "message" => "All fields are required"]);
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO contacts (fullname, email, message) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $fullname, $email, $message);
    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "Message sent successfully!"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Failed to send message. Try again."]);
    }
    $stmt->close();

} else {
    echo json_encode(["status" => "error", "message" => "Invalid action"]);
}

$conn->close();