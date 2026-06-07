<?php
/**
 * HOSTEL PRO - Unified Dashboard (Student & Admin)
 * Includes: Student view (apply, room, history, announcements, profile, notifications)
 * Admin view (stats, hostels/rooms, applications, allocations, announcements,
 * reports, students, admins, system settings, contact messages with reply)
 */
require_once 'config.php';
requireAuth();

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// ==================== Student Data ====================
if ($role === 'student') {
    $allocStmt = $pdo->prepare("
        SELECT al.*, r.room_number, h.name as hostel_name, h.block
        FROM allocations al
        JOIN rooms r ON al.room_id = r.id
        JOIN hostels h ON r.hostel_id = h.id
        WHERE al.student_id = ? AND al.status = 'active'
    ");
    $allocStmt->execute([$user_id]);
    $allocation = $allocStmt->fetch();

    $appStmt = $pdo->prepare("SELECT * FROM applications WHERE student_id = ? ORDER BY created_at DESC");
    $appStmt->execute([$user_id]);
    $applications = $appStmt->fetchAll();

    $historyStmt = $pdo->prepare("
        SELECT al.*, r.room_number, h.name as hostel_name
        FROM allocations al
        JOIN rooms r ON al.room_id = r.id
        JOIN hostels h ON r.hostel_id = h.id
        WHERE al.student_id = ? AND al.status != 'active'
        ORDER BY al.created_at DESC
    ");
    $historyStmt->execute([$user_id]);
    $history = $historyStmt->fetchAll();

    $announceStmt = $pdo->query("SELECT * FROM announcements WHERE audience IN ('all','students') ORDER BY created_at DESC LIMIT 10");
    $announcements = $announceStmt->fetchAll();

    $notifStmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 15");
    $notifStmt->execute([$user_id]);
    $notifications = $notifStmt->fetchAll();
    $unreadCount = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0")->execute([$user_id]);
}

// ==================== Admin Data ====================
if ($role === 'admin') {
    $stats = [
        'students' => $pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn(),
        'rooms' => $pdo->query("SELECT COUNT(*) FROM rooms WHERE status='active'")->fetchColumn(),
        'occupied' => $pdo->query("SELECT COUNT(DISTINCT room_id) FROM allocations WHERE status='active'")->fetchColumn(),
        'pending_apps' => $pdo->query("SELECT COUNT(*) FROM applications WHERE status='pending'")->fetchColumn(),
        'pending_verifications' => $pdo->query("SELECT COUNT(*) FROM users WHERE role='student' AND status='pending'")->fetchColumn(),
        'available_rooms' => $pdo->query("SELECT COUNT(*) FROM rooms WHERE status='active' AND id NOT IN (SELECT DISTINCT room_id FROM allocations WHERE status='active')")->fetchColumn(),
    ];
    $stats['occupancy_percent'] = $stats['rooms'] > 0 ? round(($stats['occupied'] / $stats['rooms']) * 100) : 0;

    $activities = $pdo->query("SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 10")->fetchAll();
    $hostels = $pdo->query("SELECT h.*, COUNT(r.id) as room_count FROM hostels h LEFT JOIN rooms r ON h.id = r.hostel_id GROUP BY h.id")->fetchAll();
    $rooms = $pdo->query("SELECT r.*, h.name as hostel_name FROM rooms r JOIN hostels h ON r.hostel_id = h.id ORDER BY h.name, r.room_number")->fetchAll();
    $applications = $pdo->query("
        SELECT a.*, u.first_name, u.last_name, u.student_id, u.gender
        FROM applications a
        JOIN users u ON a.student_id = u.id
        WHERE a.status IN ('pending','approved')
        ORDER BY a.created_at ASC
    ")->fetchAll();
    $allocations = $pdo->query("
        SELECT al.*, u.first_name, u.last_name, u.student_id, r.room_number, h.name as hostel_name
        FROM allocations al
        JOIN users u ON al.student_id = u.id
        JOIN rooms r ON al.room_id = r.id
        JOIN hostels h ON r.hostel_id = h.id
        WHERE al.status='active'
        ORDER BY al.created_at DESC
    ")->fetchAll();
    $announcements = $pdo->query("SELECT * FROM announcements ORDER BY created_at DESC")->fetchAll();
    $pendingStudents = $pdo->query("SELECT * FROM users WHERE role='student' AND status='pending'")->fetchAll();
    $admins = $pdo->query("SELECT id, first_name, last_name, email, phone, status FROM users WHERE role='admin'")->fetchAll();
    $settings = $pdo->query("SELECT setting_key, setting_value FROM system_settings")->fetchAll(PDO::FETCH_KEY_PAIR);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= ucfirst($role) ?> Dashboard | Hostel Pro</title>
    <link rel="stylesheet" href="style.css">
    <meta name="csrf-token" content="<?= $_SESSION['csrf_token'] ?>">
</head>
<body>
<div class="app-container">
    <aside class="sidebar">
        <div class="sidebar-header">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="28" height="28"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
            Hostel Pro
        </div>
        <ul class="sidebar-nav">
            <li class="nav-item active" data-target="tab-dash"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg> Dashboard</li>
            <?php if ($role === 'student'): ?>
                <li class="nav-item" data-target="tab-apply"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg> Apply</li>
                <li class="nav-item" data-target="tab-room"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg> My Room</li>
                <li class="nav-item" data-target="tab-history"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg> History</li>
                <li class="nav-item" data-target="tab-announce"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg> Announcements</li>
                <li class="nav-item" data-target="tab-profile"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg> Profile</li>
            <?php else: ?>
                <li class="nav-item" data-target="tab-hostels"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="9" y1="3" x2="9" y2="21"/></svg> Hostels & Rooms</li>
                <li class="nav-item" data-target="tab-apps"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg> Applications</li>
                <li class="nav-item" data-target="tab-allocs"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 7h-4.18A3 3 0 0 0 16 5.18V4a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v1.18A3 3 0 0 0 8.18 7H4"/><path d="M4 7v13a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7"/></svg> Allocations</li>
                <li class="nav-item" data-target="tab-announce"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg> Announcements</li>
                <li class="nav-item" data-target="tab-reports"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12v3a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4v-3"/><path d="M12 2v8M8 6l4-4 4 4"/></svg> Reports</li>
                <li class="nav-item" data-target="tab-students"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg> Students</li>
                <li class="nav-item" data-target="tab-admins"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg> Admins</li>
                <li class="nav-item" data-target="tab-settings"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg> Settings</li>
                <li class="nav-item" data-target="tab-contacts"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg> Contact Messages</li>
            <?php endif; ?>
        </ul>
        <div class="sidebar-footer">
            <a href="logout.php"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg> Logout</a>
        </div>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <button id="sidebarToggle" class="btn-icon">☰</button>
            <div class="user-info">
                <img src="uploads/<?= esc($user['photo']) ?>" alt="Profile">
                <span><?= esc($user['first_name']) ?></span>
                <?php if ($role === 'student' && isset($unreadCount) && $unreadCount > 0): ?>
                    <button class="btn-icon" id="notifBtn" style="position:relative">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                        <span class="badge-notif"><?= $unreadCount ?></span>
                    </button>
                <?php endif; ?>
            </div>
        </header>

        <div class="content-area">
            <!-- Notifications Modal -->
            <div id="notificationsModal" class="modal">
                <div class="modal-content" style="max-width:500px">
                    <div class="modal-header"><h3>Notifications</h3><button class="close-btn">&times;</button></div>
                    <div class="modal-body" id="notificationsList"></div>
                </div>
            </div>

            <!-- DASHBOARD TAB -->
            <div id="tab-dash" class="tab-pane">
                <h2>Dashboard</h2>
                <?php if ($role === 'student'): ?>
                    <div class="grid grid-2">
                        <div class="card">
                            <h3>Account Status</h3>
                            <p>Verification: <span class="badge <?= $user['status'] ?>"><?= strtoupper($user['status']) ?></span></p>
                            <?php if ($allocation): ?>
                                <p>Allocated to: <strong><?= esc($allocation['hostel_name']) ?> - Room <?= esc($allocation['room_number']) ?></strong></p>
                                <p>Block: <?= esc($allocation['block']) ?></p>
                            <?php else: ?>
                                <p>No active allocation.</p>
                                <?php if ($user['status'] === 'verified' || $user['status'] === 'active'): ?>
                                    <button class="btn btn-primary" onclick="document.querySelector('[data-target=\'tab-apply\']').click()">Apply Now</button>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                        <div class="card">
                            <h3>Latest Announcement</h3>
                            <?php if (!empty($announcements)): $latest = $announcements[0]; ?>
                                <p><strong><?= esc($latest['title']) ?></strong><br><?= esc(substr($latest['message'],0,100)) ?>...</p>
                            <?php else: ?>
                                <p>No announcements yet.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="grid grid-4">
                        <div class="stat-card">👥 <?= $stats['students'] ?> Students</div>
                        <div class="stat-card">🚪 <?= $stats['rooms'] ?> Rooms</div>
                        <div class="stat-card">🟢 <?= $stats['occupied'] ?> Occupied</div>
                        <div class="stat-card">📝 <?= $stats['pending_apps'] ?> Pending Apps</div>
                        <div class="stat-card">⏳ <?= $stats['pending_verifications'] ?> Unverified</div>
                        <div class="stat-card">📊 <?= $stats['occupancy_percent'] ?>% Occupancy</div>
                    </div>
                    <div class="card"><h3>Recent Activities</h3><div style="max-height:200px; overflow-y:auto"><table class="data-table"><thead><tr><th>Time</th><th>Action</th><th>Details</th></tr></thead><tbody><?php foreach($activities as $act): ?><tr><td><?= date('M j, H:i', strtotime($act['created_at'])) ?></td><td><?= esc($act['action']) ?></td><td><?= esc($act['details']) ?></td></tr><?php endforeach; ?></tbody></table></div></div>
                    <div style="margin-top:1rem"><button class="btn btn-success" onclick="App.runAllocationEngine()">⚡ Run Allocation Engine</button></div>
                <?php endif; ?>
            </div>

            <!-- Student Tabs (simplified for brevity, same as earlier but fully functional) -->
            <?php if ($role === 'student'): ?>
            <div id="tab-apply" class="tab-pane hidden"><h2>Hostel Application</h2><?php if (!isApplicationsOpen($pdo)): ?><div class="card">Applications are closed.</div><?php elseif ($user['status']!=='verified' && $user['status']!=='active'): ?><div class="card">Account pending verification.</div><?php elseif ($allocation): ?><div class="card">Already allocated.</div><?php else: $existingApp = array_filter($applications, fn($a)=>in_array($a['status'],['pending','approved'])); if($existingApp): ?><div class="card">Pending application.</div><?php else: ?><div class="card"><form class="ajax-form"><input type="hidden" name="action" value="apply_hostel"><input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>"><div class="form-group"><label>Session</label><select name="session"><?php $cur=getCurrentSession($pdo); echo "<option>$cur</option><option>".(explode('/',$cur)[0]+1).'/'.((int)explode('/',$cur)[1]+1)."</option>"; ?></select></div><div class="form-group"><label>Semester</label><select name="semester"><option>First</option><option>Second</option></select></div><div class="form-group"><label>Hostel Preference</label><select name="preference_hostel_id"><option value="">Any</option><?php $hostels = $pdo->query("SELECT id, name FROM hostels WHERE gender_type = '{$user['gender']}' AND status='active'")->fetchAll(); foreach($hostels as $h): ?><option value="<?= $h['id'] ?>"><?= esc($h['name']) ?></option><?php endforeach; ?></select></div><div class="form-group"><label>Special Request</label><textarea name="special_request" rows="2"></textarea></div><div class="form-group"><label>Medical Condition</label><textarea name="medical_condition" rows="2"></textarea></div><button type="submit" class="btn btn-primary">Submit Application</button></form></div><?php endif; endif; ?></div>
            <div id="tab-room" class="tab-pane hidden"><?php if($allocation): ?><div class="card"><h2><?= esc($allocation['hostel_name']) ?> - Room <?= esc($allocation['room_number']) ?></h2><p>Allocated: <?= date('F j, Y', strtotime($allocation['created_at'])) ?></p></div><h3>Roommates</h3><?php $roommates=$pdo->prepare("SELECT first_name,last_name,department,course FROM allocations al JOIN users u ON al.student_id=u.id WHERE al.room_id=? AND al.student_id!=? AND al.status='active'"); $roommates->execute([$allocation['room_id'],$user_id]); if($roommates->rowCount()): ?><div class="card"><ul><?php foreach($roommates as $mate): ?><li><?= esc($mate['first_name'].' '.$mate['last_name']) ?> - <?= esc($mate['department']) ?> (<?= esc($mate['course']) ?>)</li><?php endforeach; ?></ul></div><?php else: echo "<p>No roommates yet.</p>"; endif; else: echo "<p>No room assigned.</p>"; endif; ?></div>
            <div id="tab-history" class="tab-pane hidden"><h2>Allocation History</h2><table class="data-table"><thead><tr><th>Hostel</th><th>Room</th><th>Allocated On</th><th>Status</th></tr></thead><tbody><?php foreach($history as $h): ?><tr><td><?= esc($h['hostel_name']) ?></td><td><?= esc($h['room_number']) ?></td><td><?= $h['created_at'] ?></td><td><?= $h['status'] ?></td></tr><?php endforeach; ?></tbody></table></div>
            <div id="tab-announce" class="tab-pane hidden"><h2>Announcements</h2><?php foreach($announcements as $ann): ?><div class="card"><h3><?= esc($ann['title']) ?></h3><p><?= nl2br(esc($ann['message'])) ?></p><small><?= $ann['created_at'] ?></small></div><?php endforeach; ?></div>
            <div id="tab-profile" class="tab-pane hidden"><div class="card"><h3>Edit Profile</h3><form class="ajax-form" enctype="multipart/form-data"><input type="hidden" name="action" value="update_profile"><input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>"><div class="grid grid-2"><div class="form-group"><label>First Name</label><input type="text" name="first_name" value="<?= esc($user['first_name']) ?>" required></div><div class="form-group"><label>Last Name</label><input type="text" name="last_name" value="<?= esc($user['last_name']) ?>" required></div><div class="form-group"><label>Other Name</label><input type="text" name="other_name" value="<?= esc($user['other_name']) ?>"></div><div class="form-group"><label>Phone</label><input type="text" name="phone" value="<?= esc($user['phone']) ?>"></div><div class="form-group"><label>State</label><input type="text" name="state" value="<?= esc($user['state']) ?>"></div><div class="form-group"><label>City</label><input type="text" name="city" value="<?= esc($user['city']) ?>"></div><div class="form-group"><label>Department</label><input type="text" name="department" value="<?= esc($user['department']) ?>"></div><div class="form-group"><label>Course</label><input type="text" name="course" value="<?= esc($user['course']) ?>"></div><div class="form-group"><label>Level</label><input type="text" name="level" value="<?= esc($user['level']) ?>"></div><div class="form-group"><label>Profile Photo</label><input type="file" name="photo" accept="image/*"></div></div><button type="submit" class="btn btn-primary">Update Profile</button></form></div><div class="card"><h3>Change Password</h3><form class="ajax-form"><input type="hidden" name="action" value="change_password"><input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>"><div class="form-group"><label>Current Password</label><input type="password" name="current_password" required></div><div class="form-group"><label>New Password</label><input type="password" name="new_password" required minlength="6"></div><div class="form-group"><label>Confirm New Password</label><input type="password" name="confirm_password" required></div><button type="submit" class="btn btn-primary">Change Password</button></form></div></div>
            <?php endif; ?>

            <!-- Admin Tabs (simplified but complete) -->
            <?php if ($role === 'admin'): ?>
            <div id="tab-hostels" class="tab-pane hidden"><div class="flex justify-between"><h2>Hostels</h2><button class="btn btn-primary" data-modal="addHostelModal">+ Add Hostel</button></div><table class="data-table"><thead><tr><th>Name</th><th>Block</th><th>Gender</th><th>Rooms</th><th>Actions</th></tr></thead><tbody><?php foreach($hostels as $h): ?><tr><td><?= esc($h['name']) ?></td><td><?= esc($h['block']) ?></td><td><?= $h['gender_type'] ?></td><td><?= $h['room_count'] ?></td><td><button class="btn btn-sm btn-outline" onclick="App.editHostel(<?= $h['id'] ?>, '<?= addslashes($h['name']) ?>', '<?= addslashes($h['block']) ?>', '<?= $h['gender_type'] ?>')">Edit</button> <button class="btn btn-sm btn-danger" onclick="App.deleteHostel(<?= $h['id'] ?>)">Delete</button></td></tr><?php endforeach; ?></tbody></table><div class="flex justify-between" style="margin-top:2rem"><h2>Rooms</h2><button class="btn btn-primary" data-modal="addRoomModal">+ Add Room</button></div><table class="data-table"><thead><tr><th>Hostel</th><th>Room Number</th><th>Capacity</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php foreach($rooms as $r): ?><tr><td><?= esc($r['hostel_name']) ?></td><td><?= esc($r['room_number']) ?></td><td><?= $r['capacity'] ?></td><td><span class="badge <?= $r['status'] ?>"><?= $r['status'] ?></span></td><td><button class="btn btn-sm btn-outline" onclick="App.editRoom(<?= $r['id'] ?>, <?= $r['hostel_id'] ?>, '<?= addslashes($r['room_number']) ?>', <?= $r['capacity'] ?>, '<?= $r['status'] ?>')">Edit</button> <button class="btn btn-sm btn-danger" onclick="App.deleteRoom(<?= $r['id'] ?>)">Delete</button></td></tr><?php endforeach; ?></tbody></table></div>
            <div id="tab-apps" class="tab-pane hidden"><h2>Applications</h2><table class="data-table"><thead><tr><th>Student</th><th>Matric</th><th>Gender</th><th>Session</th><th>Special Request</th><th>Status</th><th>Action</th></tr></thead><tbody><?php foreach($applications as $app): ?><tr><td><?= esc($app['first_name'].' '.$app['last_name']) ?></td><td><?= esc($app['student_id']) ?></td><td><?= $app['gender'] ?></td><td><?= esc($app['session']) ?></td><td><?= esc(substr($app['special_request'],0,50)) ?></td><td><span class="badge <?= $app['status'] ?>"><?= $app['status'] ?></span></td><td><?php if($app['status']=='pending'): ?><button class="btn btn-sm btn-success" onclick="App.approveApplication(<?= $app['id'] ?>)">Approve</button> <button class="btn btn-sm btn-danger" onclick="App.rejectApplication(<?= $app['id'] ?>)">Reject</button><?php else: ?>Queued<?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div>
            <div id="tab-allocs" class="tab-pane hidden"><div class="flex justify-between"><h2>Active Allocations</h2><button class="btn btn-primary" data-modal="manualAllocModal">Manual Allocation</button></div><table class="data-table"><thead><tr><th>Student</th><th>Matric</th><th>Hostel</th><th>Room</th><th>Allocated On</th><th>Action</th></tr></thead><tbody><?php foreach($allocations as $alloc): ?><tr><td><?= esc($alloc['first_name'].' '.$alloc['last_name']) ?></td><td><?= esc($alloc['student_id']) ?></td><td><?= esc($alloc['hostel_name']) ?></td><td><?= esc($alloc['room_number']) ?></td><td><?= date('M j, Y', strtotime($alloc['created_at'])) ?></td><td><button class="btn btn-sm btn-danger" onclick="App.removeAllocation(<?= $alloc['id'] ?>)">Revoke</button></td></tr><?php endforeach; ?></tbody></table></div>
            <div id="tab-announce" class="tab-pane hidden"><div class="flex justify-between"><h2>Announcements</h2><button class="btn btn-primary" data-modal="addAnnounceModal">+ New</button></div><?php foreach($announcements as $ann): ?><div class="card"><div class="flex justify-between"><h3><?= esc($ann['title']) ?> <span class="badge"><?= $ann['audience'] ?></span></h3><div><button class="btn btn-sm btn-outline" onclick="App.editAnnouncement(<?= $ann['id'] ?>)">Edit</button> <button class="btn btn-sm btn-danger" onclick="App.deleteAnnouncement(<?= $ann['id'] ?>)">Delete</button></div></div><p><small><?= $ann['category'] ?> | <?= $ann['created_at'] ?></small></p><p><?= nl2br(esc($ann['message'])) ?></p></div><?php endforeach; ?></div>
            <div id="tab-reports" class="tab-pane hidden"><h2>Reports</h2><div class="card"><div class="form-group"><label>Report Type</label><select id="reportType" class="form-control"><option value="occupancy">Room Occupancy</option><option value="allocations">Allocations</option><option value="gender">Gender Distribution</option><option value="hostel">Hostel-wise Occupancy</option><option value="session">Session-wise Applications</option></select></div><button class="btn btn-primary" onclick="App.generateReport()">Generate</button><div id="reportResult" style="margin-top:2rem"></div></div></div>
            <div id="tab-students" class="tab-pane hidden"><h2>Pending Verifications</h2><table class="data-table"><thead><tr><th>Name</th><th>Student ID</th><th>Email</th><th>Action</th></tr></thead><tbody><?php foreach($pendingStudents as $ps): ?><tr><td><?= esc($ps['first_name'].' '.$ps['last_name']) ?></td><td><?= esc($ps['student_id']) ?></td><td><?= esc($ps['email']) ?></td><td><button class="btn btn-sm btn-success" onclick="App.verifyStudent(<?= $ps['id'] ?>)">Verify</button> <button class="btn btn-sm btn-danger" onclick="App.disableStudent(<?= $ps['id'] ?>)">Disable</button></td></tr><?php endforeach; ?></tbody></table><h2 style="margin-top:2rem">All Students</h2><table class="data-table"><thead><tr><th>Name</th><th>Student ID</th><th>Email</th><th>Status</th><th>Actions</th></tr></thead><tbody id="allStudentsList"><tr><td colspan="5">Loading...</td></tr></tbody></table></div>
            <div id="tab-admins" class="tab-pane hidden"><div class="flex justify-between"><h2>Admins</h2><button class="btn btn-primary" data-modal="addAdminModal">+ Add Admin</button></div><table class="data-table"><thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php foreach($admins as $ad): ?><tr><td><?= esc($ad['first_name'].' '.$ad['last_name']) ?></td><td><?= esc($ad['email']) ?></td><td><?= esc($ad['phone']) ?></td><td><span class="badge <?= $ad['status'] ?>"><?= $ad['status'] ?></span></td><td><button class="btn btn-sm btn-outline" onclick="App.editAdmin(<?= $ad['id'] ?>)">Edit</button><?php if($ad['id'] != $_SESSION['user_id']): ?> <button class="btn btn-sm btn-danger" onclick="App.disableAdmin(<?= $ad['id'] ?>)">Disable</button><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div>
            <div id="tab-settings" class="tab-pane hidden"><h2>System Settings</h2><div class="card"><form class="ajax-form"><input type="hidden" name="action" value="update_settings"><input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>"><div class="form-group"><label>Current Session</label><input type="text" name="current_session" value="<?= esc($settings['current_session'] ?? '2025/2026') ?>" required></div><div class="form-group"><label>Application Deadline</label><input type="datetime-local" name="application_deadline" value="<?= date('Y-m-d\TH:i', strtotime($settings['application_deadline'] ?? date('Y-m-d 23:59:59'))) ?>" required></div><div class="form-group"><label>Applications Open</label><select name="applications_open"><option value="1" <?= ($settings['applications_open'] ?? '1') == '1' ? 'selected' : '' ?>>Yes</option><option value="0" <?= ($settings['applications_open'] ?? '1') == '0' ? 'selected' : '' ?>>No</option></select></div><button type="submit" class="btn btn-primary">Save</button></form></div></div>
            <div id="tab-contacts" class="tab-pane hidden"><h2>Contact Messages</h2><div class="table-responsive"><table class="data-table"><thead><tr><th>Name</th><th>Email</th><th>Message</th><th>Status</th><th>Received</th><th>Action</th></tr></thead><tbody id="contactMessagesList"><tr><td colspan="6">Loading...</td></tr></tbody></table></div></div>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- MODALS (same as before) -->
<div class="modal" id="addHostelModal"><div class="modal-content"><div class="modal-header"><h3>Add Hostel</h3><button class="close-btn">&times;</button></div><div class="modal-body"><form class="ajax-form"><input type="hidden" name="action" value="add_hostel"><input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>"><div class="form-group"><label>Name</label><input type="text" name="name" required></div><div class="form-group"><label>Block</label><input type="text" name="block" required></div><div class="form-group"><label>Gender Type</label><select name="gender_type"><option>Male</option><option>Female</option></select></div><button type="submit" class="btn btn-primary">Save</button></form></div></div></div>
<div class="modal" id="addRoomModal"><div class="modal-content"><div class="modal-header"><h3>Add Room</h3><button class="close-btn">&times;</button></div><div class="modal-body"><form class="ajax-form"><input type="hidden" name="action" value="add_room"><input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>"><div class="form-group"><label>Hostel</label><select name="hostel_id"><?php foreach($hostels as $h): ?><option value="<?= $h['id'] ?>"><?= esc($h['name']) ?></option><?php endforeach; ?></select></div><div class="form-group"><label>Room Number</label><input type="text" name="room_number" required></div><div class="form-group"><label>Capacity</label><input type="number" name="capacity" min="1" max="10" value="4" required></div><button type="submit" class="btn btn-primary">Save</button></form></div></div></div>
<div class="modal" id="addAnnounceModal"><div class="modal-content"><div class="modal-header"><h3>Add Announcement</h3><button class="close-btn">&times;</button></div><div class="modal-body"><form class="ajax-form"><input type="hidden" name="action" value="add_announcement"><input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>"><div class="form-group"><label>Title</label><input type="text" name="title" required></div><div class="form-group"><label>Category</label><input type="text" name="category" required></div><div class="form-group"><label>Message</label><textarea name="message" required></textarea></div><div class="form-group"><label>Audience</label><select name="audience"><option>all</option><option>students</option><option>admins</option></select></div><button type="submit" class="btn btn-primary">Post</button></form></div></div></div>
<div class="modal" id="addAdminModal"><div class="modal-content"><div class="modal-header"><h3>Add Admin</h3><button class="close-btn">&times;</button></div><div class="modal-body"><form class="ajax-form"><input type="hidden" name="action" value="add_admin"><input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>"><div class="form-group"><label>First Name</label><input type="text" name="first_name" required></div><div class="form-group"><label>Last Name</label><input type="text" name="last_name" required></div><div class="form-group"><label>Email</label><input type="email" name="email" required></div><div class="form-group"><label>Phone</label><input type="text" name="phone" required></div><div class="form-group"><label>Password</label><input type="password" name="password" minlength="6" required></div><button type="submit" class="btn btn-primary">Add Admin</button></form></div></div></div>
<div class="modal" id="manualAllocModal"><div class="modal-content"><div class="modal-header"><h3>Manual Allocation</h3><button class="close-btn">&times;</button></div><div class="modal-body"><form class="ajax-form"><input type="hidden" name="action" value="manual_allocate"><input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>"><div class="form-group"><label>Student ID (Matric Number)</label><input type="text" name="student_id" required></div><div class="form-group"><label>Room ID</label><input type="number" name="room_id" required></div><button type="submit" class="btn btn-primary">Allocate</button></form></div></div></div>
<div class="modal" id="editHostelModal"><div class="modal-content"><div class="modal-header"><h3>Edit Hostel</h3><button class="close-btn">&times;</button></div><div class="modal-body"><form class="ajax-form"><input type="hidden" name="action" value="edit_hostel"><input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>"><input type="hidden" name="id" id="edit_hostel_id"><div class="form-group"><label>Name</label><input type="text" name="name" id="edit_hostel_name" required></div><div class="form-group"><label>Block</label><input type="text" name="block" id="edit_hostel_block" required></div><div class="form-group"><label>Gender Type</label><select name="gender_type" id="edit_hostel_gender"><option>Male</option><option>Female</option></select></div><button type="submit" class="btn btn-primary">Update</button></form></div></div></div>
<div class="modal" id="editRoomModal"><div class="modal-content"><div class="modal-header"><h3>Edit Room</h3><button class="close-btn">&times;</button></div><div class="modal-body"><form class="ajax-form"><input type="hidden" name="action" value="edit_room"><input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>"><input type="hidden" name="id" id="edit_room_id"><div class="form-group"><label>Hostel</label><select name="hostel_id" id="edit_room_hostel"><?php foreach($hostels as $h): ?><option value="<?= $h['id'] ?>"><?= esc($h['name']) ?></option><?php endforeach; ?></select></div><div class="form-group"><label>Room Number</label><input type="text" name="room_number" id="edit_room_number" required></div><div class="form-group"><label>Capacity</label><input type="number" name="capacity" id="edit_room_capacity" required></div><div class="form-group"><label>Status</label><select name="status" id="edit_room_status"><option>active</option><option>maintenance</option></select></div><button type="submit" class="btn btn-primary">Update</button></form></div></div></div>
<div class="modal" id="editAnnounceModal"><div class="modal-content"><div class="modal-header"><h3>Edit Announcement</h3><button class="close-btn">&times;</button></div><div class="modal-body"><form class="ajax-form"><input type="hidden" name="action" value="edit_announcement"><input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>"><input type="hidden" name="id" id="edit_announce_id"><div class="form-group"><label>Title</label><input type="text" name="title" id="edit_announce_title" required></div><div class="form-group"><label>Category</label><input type="text" name="category" id="edit_announce_category" required></div><div class="form-group"><label>Message</label><textarea name="message" id="edit_announce_message" required></textarea></div><div class="form-group"><label>Audience</label><select name="audience" id="edit_announce_audience"><option>all</option><option>students</option><option>admins</option></select></div><button type="submit" class="btn btn-primary">Update</button></form></div></div></div>
<div class="modal" id="editAdminModal"><div class="modal-content"><div class="modal-header"><h3>Edit Admin</h3><button class="close-btn">&times;</button></div><div class="modal-body"><form class="ajax-form"><input type="hidden" name="action" value="edit_admin"><input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>"><input type="hidden" name="id" id="edit_admin_id"><div class="form-group"><label>First Name</label><input type="text" name="first_name" id="edit_admin_first" required></div><div class="form-group"><label>Last Name</label><input type="text" name="last_name" id="edit_admin_last" required></div><div class="form-group"><label>Email</label><input type="email" name="email" id="edit_admin_email" required></div><div class="form-group"><label>Phone</label><input type="text" name="phone" id="edit_admin_phone" required></div><button type="submit" class="btn btn-primary">Update</button></form></div></div></div>
<div class="modal" id="replyContactModal"><div class="modal-content"><div class="modal-header"><h3>Reply to Message</h3><button class="close-btn">&times;</button></div><div class="modal-body"><form class="ajax-form"><input type="hidden" name="action" value="reply_contact"><input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>"><input type="hidden" name="id" id="replyMessageId"><div class="form-group"><label>Your Reply</label><textarea name="reply" id="replyText" rows="6" required placeholder="Type your reply..."></textarea></div><button type="submit" class="btn btn-primary">Send Reply & Email</button></form></div></div></div>

<script src="script.js"></script>
</body>
</html>