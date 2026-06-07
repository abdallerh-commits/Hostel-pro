<?php
/**
 * HOSTEL PRO - AJAX Request Handler (All Backend Logic)
 * Includes: Login, Register, Forgot/Reset, Contact (with reply),
 * Student actions, Admin actions, Allocation engine with city diversity,
 * Notifications, Activity logs, Reports, Settings.
 */
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, "Invalid request method.");
}

$action = $_POST['action'] ?? '';
if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    jsonResponse(false, "CSRF validation failed.");
}

// ==================== PUBLIC ACTIONS ====================
switch ($action) {
    case 'login':
        $email = $_POST['email'];
        $password = $_POST['password'];
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] === 'disabled') jsonResponse(false, "Account disabled.");
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['name'] = $user['first_name'];
            logActivity($pdo, $user['id'], "login", "User logged in successfully");
            jsonResponse(true, "Login successful", ['redirect' => 'dashboard.php']);
        }
        jsonResponse(false, "Invalid credentials.");
        break;

    case 'register':
        $data = $_POST;
        if ($data['password'] !== $data['confirm_password']) jsonResponse(false, "Passwords do not match.");
        if (strlen($data['password']) < 6) jsonResponse(false, "Password min 6 chars.");
        
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? OR student_id = ?");
        $stmt->execute([$data['email'], $data['student_id']]);
        if ($stmt->rowCount()) jsonResponse(false, "Email or Student ID already exists.");
        
        $photo = 'default.png';
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
            $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg','jpeg','png'])) jsonResponse(false, "Invalid image.");
            $photo = uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['photo']['tmp_name'], UPLOAD_DIR . '/' . $photo);
        }
        
        $status = (strpos($data['student_id'], 'STD') === 0) ? 'verified' : 'pending';
        $hash = password_hash($data['password'], PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("INSERT INTO users (role, student_id, first_name, last_name, other_name, email, phone, gender, dob, state, city, department, course, level, password, photo, status) VALUES ('student',?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$data['student_id'], $data['first_name'], $data['last_name'], $data['other_name'], $data['email'], $data['phone'], $data['gender'], $data['dob'], $data['state'], $data['city'], $data['department'], $data['course'], $data['level'], $hash, $photo, $status]);
        
        $newUserId = $pdo->lastInsertId();
        if ($status == 'pending') {
            sendNotification($pdo, $newUserId, "Account Pending Verification", "Your account requires admin verification. You will be notified once verified.");
        } else {
            sendNotification($pdo, $newUserId, "Welcome to Hostel Pro", "Your account has been auto-verified. You can now apply for hostel accommodation.");
        }
        logActivity($pdo, $newUserId, "register", "New student registration");
        jsonResponse(true, "Registration successful! " . ($status=='pending' ? "Awaiting admin verification." : "You can now login."));
        break;

    case 'forgot_password':
        $email = $_POST['email'];
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->rowCount()) {
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            $pdo->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)")->execute([$email, $token, $expires]);
            $reset_link = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']) . "/index.php?token=$token";
            sendMail($email, "Password Reset - Hostel Pro", "Click here to reset your password: <a href='$reset_link'>$reset_link</a><br>This link expires in 1 hour.");
            jsonResponse(true, "Reset link sent to your email.");
        } else {
            jsonResponse(false, "Email not found.");
        }
        break;

    case 'reset_password':
        $token = $_POST['token'];
        $new_password = $_POST['password'];
        $confirm = $_POST['confirm_password'];
        if ($new_password !== $confirm) jsonResponse(false, "Passwords do not match.");
        if (strlen($new_password) < 6) jsonResponse(false, "Password must be at least 6 characters.");
        
        $stmt = $pdo->prepare("SELECT * FROM password_resets WHERE token = ? AND expires_at > NOW()");
        $stmt->execute([$token]);
        $reset = $stmt->fetch();
        if (!$reset) jsonResponse(false, "Invalid or expired token.");
        
        $hash = password_hash($new_password, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password = ? WHERE email = ?")->execute([$hash, $reset['email']]);
        $pdo->prepare("DELETE FROM password_resets WHERE token = ?")->execute([$token]);
        jsonResponse(true, "Password reset successful. Login now.");
        break;

    case 'contact':
        $name = $_POST['name'] ?? '';
        $email = $_POST['email'] ?? '';
        $message = $_POST['message'] ?? '';
        if (empty($name) || empty($email) || empty($message)) {
            jsonResponse(false, "All fields are required.");
        }
        $stmt = $pdo->prepare("INSERT INTO contact_messages (name, email, message) VALUES (?, ?, ?)");
        $stmt->execute([$name, $email, $message]);
        jsonResponse(true, "Thank you for contacting us. We'll reply within 24 hours.");
        break;

    // ==================== STUDENT ACTIONS ====================
    case 'apply_hostel':
        requireAuth('student');
        if (!isApplicationsOpen($pdo)) {
            jsonResponse(false, "Applications are currently closed. Please check the deadline or contact admin.");
        }
        $stmt = $pdo->prepare("SELECT id FROM applications WHERE student_id = ? AND session = ? AND semester = ?");
        $stmt->execute([$_SESSION['user_id'], $_POST['session'], $_POST['semester']]);
        if ($stmt->rowCount()) jsonResponse(false, "You have already applied for this session.");
        
        $stmt = $pdo->prepare("INSERT INTO applications (student_id, session, semester, preference_hostel_id, special_request, medical_condition, status) VALUES (?,?,?,?,?,?,'pending')");
        $stmt->execute([$_SESSION['user_id'], $_POST['session'], $_POST['semester'], $_POST['preference_hostel_id'] ?? null, $_POST['special_request'], $_POST['medical_condition']]);
        
        sendNotification($pdo, $_SESSION['user_id'], "Application Submitted", "Your hostel application has been submitted and is pending admin approval.");
        logActivity($pdo, $_SESSION['user_id'], "apply_hostel", "Submitted hostel application for " . $_POST['session'] . " " . $_POST['semester']);
        jsonResponse(true, "Application submitted.", ['reload' => true]);
        break;

    case 'update_profile':
        requireAuth();
        $updates = [];
        $params = [];
        $allowed = ['first_name','last_name','other_name','phone','state','city','department','course','level'];
        foreach ($allowed as $field) {
            if (isset($_POST[$field])) {
                $updates[] = "$field = ?";
                $params[] = $_POST[$field];
            }
        }
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
            $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png'])) {
                $photo = uniqid() . '.' . $ext;
                move_uploaded_file($_FILES['photo']['tmp_name'], UPLOAD_DIR . '/' . $photo);
                $updates[] = "photo = ?";
                $params[] = $photo;
            }
        }
        if (!empty($updates)) {
            $params[] = $_SESSION['user_id'];
            $pdo->prepare("UPDATE users SET " . implode(',', $updates) . " WHERE id = ?")->execute($params);
            logActivity($pdo, $_SESSION['user_id'], "update_profile", "Updated profile information");
        }
        jsonResponse(true, "Profile updated.", ['reload' => true]);
        break;

    case 'change_password':
        requireAuth();
        $current = $_POST['current_password'];
        $new = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];
        if ($new !== $confirm) jsonResponse(false, "New passwords do not match.");
        if (strlen($new) < 6) jsonResponse(false, "Password must be at least 6 characters.");
        
        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        if (!password_verify($current, $user['password'])) jsonResponse(false, "Current password is incorrect.");
        
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hash, $_SESSION['user_id']]);
        logActivity($pdo, $_SESSION['user_id'], "change_password", "Changed password");
        jsonResponse(true, "Password changed successfully.");
        break;

    case 'get_notifications':
        requireAuth();
        $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 20");
        $stmt->execute([$_SESSION['user_id']]);
        $notifications = $stmt->fetchAll();
        $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0")->execute([$_SESSION['user_id']]);
        jsonResponse(true, "", ['notifications' => $notifications]);
        break;

    // ==================== ADMIN ACTIONS ====================
    case 'add_hostel':
        requireAuth('admin');
        $pdo->prepare("INSERT INTO hostels (name, block, gender_type) VALUES (?,?,?)")->execute([$_POST['name'], $_POST['block'], $_POST['gender_type']]);
        logActivity($pdo, null, "add_hostel", "Added hostel: " . $_POST['name'], $_SESSION['user_id']);
        jsonResponse(true, "Hostel added.", ['reload' => true]);
        break;

    case 'edit_hostel':
        requireAuth('admin');
        $pdo->prepare("UPDATE hostels SET name=?, block=?, gender_type=? WHERE id=?")->execute([$_POST['name'], $_POST['block'], $_POST['gender_type'], $_POST['id']]);
        logActivity($pdo, null, "edit_hostel", "Edited hostel ID: " . $_POST['id'], $_SESSION['user_id']);
        jsonResponse(true, "Hostel updated.", ['reload' => true]);
        break;

    case 'delete_hostel':
        requireAuth('admin');
        $pdo->prepare("DELETE FROM hostels WHERE id=?")->execute([$_POST['id']]);
        logActivity($pdo, null, "delete_hostel", "Deleted hostel ID: " . $_POST['id'], $_SESSION['user_id']);
        jsonResponse(true, "Hostel deleted.", ['reload' => true]);
        break;

    case 'add_room':
        requireAuth('admin');
        $pdo->prepare("INSERT INTO rooms (hostel_id, room_number, capacity) VALUES (?,?,?)")->execute([$_POST['hostel_id'], $_POST['room_number'], $_POST['capacity']]);
        logActivity($pdo, null, "add_room", "Added room: " . $_POST['room_number'], $_SESSION['user_id']);
        jsonResponse(true, "Room added.", ['reload' => true]);
        break;

    case 'edit_room':
        requireAuth('admin');
        $pdo->prepare("UPDATE rooms SET hostel_id=?, room_number=?, capacity=?, status=? WHERE id=?")->execute([$_POST['hostel_id'], $_POST['room_number'], $_POST['capacity'], $_POST['status'], $_POST['id']]);
        logActivity($pdo, null, "edit_room", "Edited room ID: " . $_POST['id'], $_SESSION['user_id']);
        jsonResponse(true, "Room updated.", ['reload' => true]);
        break;

    case 'delete_room':
        requireAuth('admin');
        $pdo->prepare("DELETE FROM rooms WHERE id=?")->execute([$_POST['id']]);
        logActivity($pdo, null, "delete_room", "Deleted room ID: " . $_POST['id'], $_SESSION['user_id']);
        jsonResponse(true, "Room deleted.", ['reload' => true]);
        break;

    case 'approve_application':
        requireAuth('admin');
        $stmt = $pdo->prepare("SELECT student_id FROM applications WHERE id = ?");
        $stmt->execute([$_POST['id']]);
        $app = $stmt->fetch();
        if ($app) {
            sendNotification($pdo, $app['student_id'], "Application Approved", "Your hostel application has been approved and is now in queue for allocation.");
        }
        $pdo->prepare("UPDATE applications SET status = 'approved' WHERE id = ?")->execute([$_POST['id']]);
        logActivity($pdo, null, "approve_application", "Approved application ID: " . $_POST['id'], $_SESSION['user_id']);
        jsonResponse(true, "Application approved.", ['reload' => true]);
        break;

    case 'reject_application':
        requireAuth('admin');
        $stmt = $pdo->prepare("SELECT student_id FROM applications WHERE id = ?");
        $stmt->execute([$_POST['id']]);
        $app = $stmt->fetch();
        if ($app) {
            sendNotification($pdo, $app['student_id'], "Application Rejected", "Your hostel application has been rejected. Please contact admin for more information.");
        }
        $pdo->prepare("UPDATE applications SET status = 'rejected' WHERE id = ?")->execute([$_POST['id']]);
        logActivity($pdo, null, "reject_application", "Rejected application ID: " . $_POST['id'], $_SESSION['user_id']);
        jsonResponse(true, "Application rejected.", ['reload' => true]);
        break;

    case 'manual_allocate':
        requireAuth('admin');
        $student_matric = $_POST['student_id'];
        $room_id = $_POST['room_id'];
        
        $stmt = $pdo->prepare("SELECT id FROM users WHERE student_id = ? AND role='student'");
        $stmt->execute([$student_matric]);
        $student = $stmt->fetch();
        if (!$student) jsonResponse(false, "Student not found.");
        
        $stmt = $pdo->prepare("SELECT id FROM allocations WHERE student_id = ? AND status='active'");
        $stmt->execute([$student['id']]);
        if ($stmt->rowCount()) jsonResponse(false, "Student already has an active allocation.");
        
        $stmt = $pdo->prepare("SELECT capacity, (SELECT COUNT(*) FROM allocations WHERE room_id = ? AND status='active') as occ FROM rooms WHERE id=?");
        $stmt->execute([$room_id, $room_id]);
        $room = $stmt->fetch();
        if ($room['occ'] >= $room['capacity']) jsonResponse(false, "Room is full.");
        
        $pdo->prepare("INSERT INTO allocations (application_id, student_id, room_id, status) VALUES (NULL, ?, ?, 'active')")->execute([$student['id'], $room_id]);
        sendNotification($pdo, $student['id'], "Room Allocated", "You have been manually allocated a room. Check your dashboard for details.");
        logActivity($pdo, $student['id'], "manual_allocate", "Manually allocated to room ID: " . $room_id, $_SESSION['user_id']);
        jsonResponse(true, "Manual allocation done.", ['reload' => true]);
        break;

    case 'remove_allocation':
        requireAuth('admin');
        $stmt = $pdo->prepare("SELECT student_id FROM allocations WHERE id=?");
        $stmt->execute([$_POST['id']]);
        $alloc = $stmt->fetch();
        if ($alloc) {
            sendNotification($pdo, $alloc['student_id'], "Allocation Revoked", "Your room allocation has been revoked by admin.");
        }
        $pdo->prepare("UPDATE allocations SET status='revoked' WHERE id=?")->execute([$_POST['id']]);
        logActivity($pdo, null, "remove_allocation", "Revoked allocation ID: " . $_POST['id'], $_SESSION['user_id']);
        jsonResponse(true, "Allocation revoked.", ['reload' => true]);
        break;

    case 'run_allocation':
        requireAuth('admin');
        
        $stmt = $pdo->query("
            SELECT a.id as app_id, a.student_id, a.preference_hostel_id, u.gender, u.state, u.city, u.course
            FROM applications a
            JOIN users u ON a.student_id = u.id
            WHERE a.status = 'approved'
            ORDER BY a.created_at ASC
        ");
        $apps = $stmt->fetchAll();
        $allocated = 0;
        
        foreach ($apps as $app) {
            $check = $pdo->prepare("SELECT id FROM allocations WHERE student_id = ? AND status='active'");
            $check->execute([$app['student_id']]);
            if ($check->rowCount()) continue;
            
            $roomsStmt = $pdo->prepare("
                SELECT r.id, r.capacity, h.id as hostel_id, h.name as hostel_name,
                (SELECT COUNT(*) FROM allocations WHERE room_id = r.id AND status='active') as occ
                FROM rooms r
                JOIN hostels h ON r.hostel_id = h.id
                WHERE h.gender_type = ? AND r.status = 'active' AND r.capacity > (SELECT COUNT(*) FROM allocations WHERE room_id = r.id AND status='active')
            ");
            $roomsStmt->execute([$app['gender']]);
            $rooms = $roomsStmt->fetchAll();
            
            if (empty($rooms)) continue;
            
            $scoredRooms = [];
            foreach ($rooms as $room) {
                $score = 0;
                if ($app['preference_hostel_id'] && $room['hostel_id'] == $app['preference_hostel_id']) {
                    $score += 30;
                }
                if ($room['occ'] == 0) {
                    $score += 15;
                }
                $occStmt = $pdo->prepare("SELECT u.state, u.city, u.course FROM allocations al JOIN users u ON al.student_id = u.id WHERE al.room_id = ? AND al.status='active'");
                $occStmt->execute([$room['id']]);
                $occupants = $occStmt->fetchAll();
                foreach ($occupants as $occ) {
                    if ($occ['state'] === $app['state']) $score -= 25;
                    if ($occ['city'] === $app['city']) $score -= 15;   // City diversity
                    if ($occ['course'] === $app['course']) $score -= 15;
                }
                $scoredRooms[] = ['id' => $room['id'], 'score' => $score];
            }
            
            usort($scoredRooms, fn($a, $b) => $b['score'] - $a['score']);
            
            if (!empty($scoredRooms)) {
                $bestRoom = $scoredRooms[0]['id'];
                $pdo->prepare("INSERT INTO allocations (application_id, student_id, room_id, status) VALUES (?,?,?,'active')")->execute([$app['app_id'], $app['student_id'], $bestRoom]);
                $pdo->prepare("UPDATE applications SET status='allocated' WHERE id=?")->execute([$app['app_id']]);
                sendNotification($pdo, $app['student_id'], "Room Allocated!", "You have been allocated a room. Login to your dashboard to view details.");
                $allocated++;
            }
        }
        
        logActivity($pdo, null, "run_allocation", "Allocated $allocated students", $_SESSION['user_id']);
        jsonResponse(true, "Allocation engine completed. $allocated students allocated.", ['reload' => true]);
        break;

    case 'add_announcement':
        requireAuth('admin');
        $pdo->prepare("INSERT INTO announcements (title, category, message, audience) VALUES (?,?,?,?)")->execute([$_POST['title'], $_POST['category'], $_POST['message'], $_POST['audience']]);
        logActivity($pdo, null, "add_announcement", "Added announcement: " . $_POST['title'], $_SESSION['user_id']);
        jsonResponse(true, "Announcement posted.", ['reload' => true]);
        break;

    case 'edit_announcement':
        requireAuth('admin');
        $pdo->prepare("UPDATE announcements SET title=?, category=?, message=?, audience=? WHERE id=?")->execute([$_POST['title'], $_POST['category'], $_POST['message'], $_POST['audience'], $_POST['id']]);
        logActivity($pdo, null, "edit_announcement", "Edited announcement ID: " . $_POST['id'], $_SESSION['user_id']);
        jsonResponse(true, "Announcement updated.", ['reload' => true]);
        break;

    case 'delete_announcement':
        requireAuth('admin');
        $pdo->prepare("DELETE FROM announcements WHERE id=?")->execute([$_POST['id']]);
        logActivity($pdo, null, "delete_announcement", "Deleted announcement ID: " . $_POST['id'], $_SESSION['user_id']);
        jsonResponse(true, "Announcement deleted.", ['reload' => true]);
        break;

    case 'get_announcement':
        requireAuth('admin');
        $stmt = $pdo->prepare("SELECT * FROM announcements WHERE id=?");
        $stmt->execute([$_POST['id']]);
        $ann = $stmt->fetch();
        jsonResponse(true, "", ['id'=>$ann['id'], 'title'=>$ann['title'], 'category'=>$ann['category'], 'message'=>$ann['message'], 'audience'=>$ann['audience']]);
        break;

    case 'get_report':
        requireAuth('admin');
        $type = $_POST['report_type'];
        $html = '';
        if ($type == 'occupancy') {
            $rooms = $pdo->query("SELECT r.room_number, h.name as hostel, r.capacity, (SELECT COUNT(*) FROM allocations WHERE room_id=r.id AND status='active') as occ FROM rooms r JOIN hostels h ON r.hostel_id=h.id ORDER BY h.name");
            $html = '<table class="data-table"><thead><tr><th>Hostel</th><th>Room</th><th>Capacity</th><th>Occupancy</th><th>Free</th></tr></thead><tbody>';
            while($r = $rooms->fetch()) $html .= "<tr><td>{$r['hostel']}</td><td>{$r['room_number']}</td><td>{$r['capacity']}</td><td>{$r['occ']}</td><td>" . ($r['capacity']-$r['occ']) . "</td></tr>";
            $html .= '</tbody></table>';
        } elseif ($type == 'allocations') {
            $allocs = $pdo->query("SELECT u.first_name, u.last_name, u.student_id, h.name as hostel, r.room_number, al.created_at FROM allocations al JOIN users u ON al.student_id=u.id JOIN rooms r ON al.room_id=r.id JOIN hostels h ON r.hostel_id=h.id WHERE al.status='active'");
            $html = '<table class="data-table"><thead><tr><th>Student</th><th>Matric</th><th>Hostel</th><th>Room</th><th>Date</th></tr></thead><tbody>';
            while($a = $allocs->fetch()) $html .= "<tr><td>{$a['first_name']} {$a['last_name']}</td><td>{$a['student_id']}</td><td>{$a['hostel']}</td><td>{$a['room_number']}</td><td>{$a['created_at']}</td></tr>";
            $html .= '</tbody></table>';
        } elseif ($type == 'gender') {
            $male = $pdo->query("SELECT COUNT(*) FROM users WHERE role='student' AND gender='Male'")->fetchColumn();
            $female = $pdo->query("SELECT COUNT(*) FROM users WHERE role='student' AND gender='Female'")->fetchColumn();
            $total = $male + $female;
            $html = "<p>Male: $male (" . round($male/$total*100) . "%)</p><p>Female: $female (" . round($female/$total*100) . "%)</p><p>Total: $total</p>";
        } elseif ($type == 'hostel') {
            $hostels = $pdo->query("SELECT h.name, COUNT(DISTINCT al.student_id) as students FROM hostels h LEFT JOIN rooms r ON h.id=r.hostel_id LEFT JOIN allocations al ON r.id=al.room_id AND al.status='active' GROUP BY h.id");
            $html = '<table class="data-table"><thead><tr><th>Hostel</th><th>Allocated Students</th></tr></thead><tbody>';
            while($h = $hostels->fetch()) $html .= "<tr><td>{$h['name']}</td><td>{$h['students']}</td></tr>";
            $html .= '</tbody></table>';
        } elseif ($type == 'session') {
            $sessions = $pdo->query("SELECT session, COUNT(*) as apps, SUM(CASE WHEN status='allocated' THEN 1 ELSE 0 END) as allocated FROM applications GROUP BY session");
            $html = '<table class="data-table"><thead><tr><th>Session</th><th>Applications</th><th>Allocated</th><th>Pending/Approved</th></tr></thead><tbody>';
            while($s = $sessions->fetch()) $html .= "<tr><td>{$s['session']}</td><td>{$s['apps']}</td><td>{$s['allocated']}</td><td>" . ($s['apps'] - $s['allocated']) . "</td></tr>";
            $html .= '</tbody></table>';
        }
        jsonResponse(true, "", ['html' => $html]);
        break;

    case 'verify_student':
        requireAuth('admin');
        $stmt = $pdo->prepare("SELECT id FROM users WHERE id=? AND role='student'");
        $stmt->execute([$_POST['id']]);
        $student = $stmt->fetch();
        if ($student) {
            sendNotification($pdo, $_POST['id'], "Account Verified", "Your student account has been verified. You can now apply for hostel accommodation.");
        }
        $pdo->prepare("UPDATE users SET status='verified' WHERE id=? AND role='student'")->execute([$_POST['id']]);
        logActivity($pdo, $_POST['id'], "verify_student", "Student verified", $_SESSION['user_id']);
        jsonResponse(true, "Student verified.", ['reload' => true]);
        break;

    case 'disable_student':
        requireAuth('admin');
        $pdo->prepare("UPDATE users SET status='disabled' WHERE id=? AND role='student'")->execute([$_POST['id']]);
        sendNotification($pdo, $_POST['id'], "Account Disabled", "Your student account has been disabled. Please contact admin.");
        logActivity($pdo, $_POST['id'], "disable_student", "Student disabled", $_SESSION['user_id']);
        jsonResponse(true, "Student disabled.", ['reload' => true]);
        break;

    case 'reset_student_password':
        requireAuth('admin');
        $new = $_POST['new_password'];
        if (strlen($new) < 6) jsonResponse(false, "Password too short.");
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password=? WHERE id=? AND role='student'")->execute([$hash, $_POST['id']]);
        sendNotification($pdo, $_POST['id'], "Password Reset", "Your password has been reset by admin. New password: $new (Please change after login)");
        logActivity($pdo, $_POST['id'], "reset_student_password", "Password reset by admin", $_SESSION['user_id']);
        jsonResponse(true, "Password reset. New password: $new");
        break;

    case 'add_admin':
        requireAuth('admin');
        $hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $pdo->prepare("INSERT INTO users (role, first_name, last_name, email, phone, gender, password, status) VALUES ('admin',?,?,?,?,'Male',?,'active')")->execute([$_POST['first_name'], $_POST['last_name'], $_POST['email'], $_POST['phone'], $hash]);
        logActivity($pdo, null, "add_admin", "Added admin: " . $_POST['email'], $_SESSION['user_id']);
        jsonResponse(true, "Admin added.", ['reload' => true]);
        break;

    case 'edit_admin':
        requireAuth('admin');
        $pdo->prepare("UPDATE users SET first_name=?, last_name=?, email=?, phone=? WHERE id=? AND role='admin'")->execute([$_POST['first_name'], $_POST['last_name'], $_POST['email'], $_POST['phone'], $_POST['id']]);
        logActivity($pdo, null, "edit_admin", "Edited admin ID: " . $_POST['id'], $_SESSION['user_id']);
        jsonResponse(true, "Admin updated.", ['reload' => true]);
        break;

    case 'disable_admin':
        requireAuth('admin');
        $pdo->prepare("UPDATE users SET status='disabled' WHERE id=? AND role='admin' AND id != ?")->execute([$_POST['id'], $_SESSION['user_id']]);
        logActivity($pdo, null, "disable_admin", "Disabled admin ID: " . $_POST['id'], $_SESSION['user_id']);
        jsonResponse(true, "Admin disabled.", ['reload' => true]);
        break;

    case 'get_admin':
        requireAuth('admin');
        $stmt = $pdo->prepare("SELECT id, first_name, last_name, email, phone FROM users WHERE id=? AND role='admin'");
        $stmt->execute([$_POST['id']]);
        $admin = $stmt->fetch();
        jsonResponse(true, "", $admin);
        break;

    case 'get_all_students':
        requireAuth('admin');
        $students = $pdo->query("SELECT id, first_name, last_name, student_id, email, status FROM users WHERE role='student' ORDER BY created_at DESC")->fetchAll();
        jsonResponse(true, "", ['students' => $students]);
        break;

    case 'get_recent_activities':
        requireAuth('admin');
        $activities = $pdo->query("SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 20")->fetchAll();
        jsonResponse(true, "", ['activities' => $activities]);
        break;

    case 'update_settings':
        requireAuth('admin');
        $pdo->prepare("UPDATE system_settings SET setting_value = ? WHERE setting_key = 'applications_open'")->execute([$_POST['applications_open']]);
        $pdo->prepare("UPDATE system_settings SET setting_value = ? WHERE setting_key = 'application_deadline'")->execute([$_POST['application_deadline']]);
        $pdo->prepare("UPDATE system_settings SET setting_value = ? WHERE setting_key = 'current_session'")->execute([$_POST['current_session']]);
        logActivity($pdo, null, "update_settings", "Updated system settings", $_SESSION['user_id']);
        jsonResponse(true, "Settings updated.", ['reload' => true]);
        break;

    case 'get_settings':
        requireAuth('admin');
        $settings = $pdo->query("SELECT setting_key, setting_value FROM system_settings")->fetchAll(PDO::FETCH_KEY_PAIR);
        jsonResponse(true, "", ['settings' => $settings]);
        break;

    case 'get_contact_messages':
        requireAuth('admin');
        $stmt = $pdo->query("SELECT * FROM contact_messages ORDER BY is_replied ASC, created_at DESC");
        $messages = $stmt->fetchAll();
        jsonResponse(true, "", ['messages' => $messages]);
        break;

    case 'reply_contact':
        requireAuth('admin');
        $message_id = $_POST['id'];
        $reply_text = trim($_POST['reply']);
        if (empty($reply_text)) {
            jsonResponse(false, "Reply cannot be empty.");
        }
        
        $stmt = $pdo->prepare("SELECT name, email, message FROM contact_messages WHERE id = ?");
        $stmt->execute([$message_id]);
        $msg = $stmt->fetch();
        if (!$msg) {
            jsonResponse(false, "Message not found.");
        }
        
        $stmt = $pdo->prepare("UPDATE contact_messages SET admin_reply = ?, replied_at = NOW(), replied_by = ?, is_replied = 1 WHERE id = ?");
        $stmt->execute([$reply_text, $_SESSION['user_id'], $message_id]);
        
        $subject = "Re: Your message to Hostel Pro Support";
        $emailBody = "
            <html>
            <body>
                <h3>Hello {$msg['name']},</h3>
                <p><strong>Your original message:</strong></p>
                <p style='background:#f4f4f4; padding:10px;'>{$msg['message']}</p>
                <p><strong>Admin Reply:</strong></p>
                <p style='background:#e8f4fd; padding:10px;'>{$reply_text}</p>
                <p>Thank you for contacting Hostel Pro.</p>
                <hr>
                <small>This is an automated reply from the system. Do not reply directly.</small>
            </body>
            </html>
        ";
        sendMail($msg['email'], $subject, $emailBody);
        
        logActivity($pdo, null, "reply_contact", "Replied to message ID: $message_id", $_SESSION['user_id']);
        
        jsonResponse(true, "Reply sent to {$msg['email']}.", ['reload' => true]);
        break;

    default:
        jsonResponse(false, "Invalid action.");
}
?>