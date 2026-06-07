<?php
require_once 'config.php';

if (isLoggedIn()) {
    header("Location: dashboard.php");
    exit;
}

$active_section = $_GET['section'] ?? 'home';

$totalStudents    = $pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
$totalHostels     = $pdo->query("SELECT COUNT(*) FROM hostels")->fetchColumn();
$totalRooms       = $pdo->query("SELECT COUNT(*) FROM rooms")->fetchColumn();
$allocatedStudents = $pdo->query("SELECT COUNT(DISTINCT student_id) FROM allocations WHERE status='active'")->fetchColumn();
$hostelsList      = $pdo->query("SELECT name, block, gender_type FROM hostels LIMIT 4")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hostel Pro | Smart Hostel Management</title>
    <link rel="stylesheet" href="style.css">
    <meta name="csrf-token" content="<?= $_SESSION['csrf_token'] ?>">

    <!-- Favicon using the same logo SVG from the navigation bar -->
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2'%3E%3Cpath d='M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z'/%3E%3Cpolyline points='9 22 9 12 15 12 15 22'/%3E%3C/svg%3E">
</head>
<body>

<!-- ========================== NAVIGATION BAR ========================== -->
<nav class="navbar">
    <div class="container flex justify-between items-center">
        <div class="nav-brand">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="28" height="28">
                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                <polyline points="9 22 9 12 15 12 15 22"/>
            </svg>
            Hostel Pro
        </div>
        <div class="nav-links">
            <a href="?section=home" class="<?= $active_section == 'home' ? 'active' : '' ?>">Home</a>
            <a href="?section=about" class="<?= $active_section == 'about' ? 'active' : '' ?>">About</a>
            <a href="?section=contact" class="<?= $active_section == 'contact' ? 'active' : '' ?>">Contact</a>
            <a href="?section=faq" class="<?= $active_section == 'faq' ? 'active' : '' ?>">FAQ</a>
            <button class="btn btn-outline" data-modal="loginModal">Login</button>
            <button class="btn btn-primary" data-modal="registerModal">Register</button>
        </div>
        <button class="mobile-menu-btn" id="mobileMenuBtn">☰</button>
    </div>
    <div class="mobile-menu" id="mobileMenu">
        <a href="?section=home">Home</a>
        <a href="?section=about">About</a>
        <a href="?section=contact">Contact</a>
        <a href="?section=faq">FAQ</a>
        <button class="btn btn-outline" data-modal="loginModal">Login</button>
        <button class="btn btn-primary" data-modal="registerModal">Register</button>
    </div>
</nav>

<!-- ========================== HERO SECTION ========================== -->
<section id="home" class="hero-section" style="display: <?= $active_section == 'home' ? 'block' : 'none' ?>;">
    <div class="hero-overlay"></div>
    <div class="hero-content container">
        <div class="hero-text">
            <h1>Smart, Automated & Secure Hostel Allocation</h1>
            <p>Experience the next generation of institutional accommodation management. Fair, diverse, and seamless room allocation powered by intelligent algorithms.</p>
            <div class="hero-buttons">
                <button class="btn btn-primary btn-large" data-modal="registerModal">Apply Now</button>
                <a href="?section=about" class="btn btn-outline-light btn-large">Learn More</a>
            </div>
        </div>
        <div class="hero-image">
            <svg viewBox="0 0 400 300" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="50" y="80" width="300" height="200" fill="rgba(255,255,255,0.15)" stroke="white" stroke-width="2" rx="8"/>
                <rect x="80" y="120" width="60" height="80" fill="rgba(255,255,255,0.2)" rx="4"/>
                <rect x="160" y="120" width="60" height="80" fill="rgba(255,255,255,0.2)" rx="4"/>
                <rect x="240" y="120" width="60" height="80" fill="rgba(255,255,255,0.2)" rx="4"/>
                <rect x="85" y="130" width="20" height="20" fill="rgba(255,255,255,0.5)" rx="2"/>
                <rect x="165" y="130" width="20" height="20" fill="rgba(255,255,255,0.5)" rx="2"/>
                <rect x="245" y="130" width="20" height="20" fill="rgba(255,255,255,0.5)" rx="2"/>
                <rect x="85" y="160" width="20" height="20" fill="rgba(255,255,255,0.5)" rx="2"/>
                <rect x="165" y="160" width="20" height="20" fill="rgba(255,255,255,0.5)" rx="2"/>
                <rect x="245" y="160" width="20" height="20" fill="rgba(255,255,255,0.5)" rx="2"/>
                <rect x="85" y="190" width="20" height="20" fill="rgba(255,255,255,0.5)" rx="2"/>
                <rect x="165" y="190" width="20" height="20" fill="rgba(255,255,255,0.5)" rx="2"/>
                <rect x="245" y="190" width="20" height="20" fill="rgba(255,255,255,0.5)" rx="2"/>
                <path d="M190 260 L210 260 L210 280 L190 280 Z" fill="rgba(255,255,255,0.3)" stroke="white" stroke-width="1"/>
                <circle cx="200" cy="270" r="5" fill="#3b82f6"/>
                <line x1="50" y1="280" x2="350" y2="280" stroke="white" stroke-width="2" stroke-dasharray="4"/>
            </svg>
        </div>
    </div>
</section>

<!-- ========================== STATS BAR ========================== -->
<div class="stats-bar container">
    <div class="stat-item">
        <span class="stat-number"><?= $totalStudents ?></span>
        <span class="stat-label">Students</span>
    </div>
    <div class="stat-item">
        <span class="stat-number"><?= $totalHostels ?></span>
        <span class="stat-label">Hostels</span>
    </div>
    <div class="stat-item">
        <span class="stat-number"><?= $totalRooms ?></span>
        <span class="stat-label">Rooms</span>
    </div>
    <div class="stat-item">
        <span class="stat-number"><?= $allocatedStudents ?></span>
        <span class="stat-label">Allocated</span>
    </div>
</div>

<!-- ========================== ABOUT SECTION (6 FEATURE CARDS) ========================== -->
<section id="about" class="section about-section" style="display: <?= $active_section == 'about' ? 'block' : 'none' ?>;">
    <div class="container">
        <h2 class="section-title">Why Hostel Pro?</h2>
        <p class="section-subtitle">Designed for modern institutions, students, and administrators</p>
        <div class="cards-grid">
            <div class="feature-card">
                <div class="card-icon">🔒</div>
                <h3>Dual Verification</h3>
                <p>Auto-verify with STD ID or admin approval. No fake accounts.</p>
            </div>
            <div class="feature-card">
                <div class="card-icon">🧠</div>
                <h3>Intelligent Allocation</h3>
                <p>Gender, capacity, state/city/course diversity for fair room distribution.</p>
            </div>
            <div class="feature-card">
                <div class="card-icon">📊</div>
                <h3>Real-time Reports</h3>
                <p>Occupancy, allocation, gender, session reports at your fingertips.</p>
            </div>
            <div class="feature-card">
                <div class="card-icon">📢</div>
                <h3>Announcements</h3>
                <p>Broadcast to all, students only, or admins only.</p>
            </div>
            <div class="feature-card">
                <div class="card-icon">👥</div>
                <h3>Multi-Admin Management</h3>
                <p>Add, edit, disable admins with role-based permissions.</p>
            </div>
            <div class="feature-card">
                <div class="card-icon">📱</div>
                <h3>Fully Responsive</h3>
                <p>Works perfectly on mobile, tablet, laptop, and desktop.</p>
            </div>
        </div>
    </div>
</section>

<!-- ========================== HOSTEL SHOWCASE (only visible on home) ========================== -->
<?php if ($active_section == 'home'): ?>
    <section class="hostel-showcase container">
        <h2 class="section-title">Our Hostel Blocks</h2>
        <div class="hostel-grid">
            <?php foreach ($hostelsList as $hostel): ?>
                <div class="hostel-card">
                    <h3><?= esc($hostel['name']) ?> - <?= esc($hostel['block']) ?></h3>
                    <p><span class="badge"><?= $hostel['gender_type'] ?></span></p>
                    <p>Modern facilities, 24/7 security, high-speed Wi-Fi.</p>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<!-- ========================== CONTACT SECTION ========================== -->
<section id="contact" class="section contact-section" style="display: <?= $active_section == 'contact' ? 'block' : 'none' ?>;">
    <div class="container">
        <h2 class="section-title">Contact Us</h2>
        <div class="contact-wrapper">
            <div class="contact-info">
                <div class="info-item">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                        <circle cx="12" cy="10" r="3"/>
                    </svg>
                    <span>123 University Avenue, Knowledge City</span>
                </div>
                <div class="info-item">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="2" y="4" width="20" height="16" rx="2"/>
                        <path d="m22 7-10 7L2 7"/>
                    </svg>
                    <span>support@hostelpro.com</span>
                </div>
                <div class="info-item">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.362 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.338 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/>
                    </svg>
                    <span>+234 800 000 0000</span>
                </div>
                <div class="info-item">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"/>
                        <polyline points="12 6 12 12 16 14"/>
                    </svg>
                    <span>Mon-Fri, 9am - 5pm</span>
                </div>
            </div>
            <div class="contact-form-container">
                <form class="ajax-form" data-noredirect="1">
                    <input type="hidden" name="action" value="contact">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <div class="form-group">
                        <input type="text" name="name" placeholder="Your Name" required>
                    </div>
                    <div class="form-group">
                        <input type="email" name="email" placeholder="Your Email" required>
                    </div>
                    <div class="form-group">
                        <textarea name="message" placeholder="Your Message" rows="5" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Send Message →</button>
                </form>
            </div>
        </div>
    </div>
</section>

<!-- ========================== FAQ SECTION ========================== -->
<section id="faq" class="section faq-section" style="display: <?= $active_section == 'faq' ? 'block' : 'none' ?>;">
    <div class="container">
        <h2 class="section-title">Frequently Asked Questions</h2>
        <div class="faq-grid">
            <div class="faq-item">
                <h3>How do I apply?</h3>
                <p>Register, complete profile, submit application during open session.</p>
            </div>
            <div class="faq-item">
                <h3>What is the allocation engine?</h3>
                <p>Intelligent algorithm based on gender, capacity, state/city/course diversity.</p>
            </div>
            <div class="faq-item">
                <h3>Can I change my room?</h3>
                <p>Room changes require admin approval via dashboard request.</p>
            </div>
            <div class="faq-item">
                <h3>Medical conditions?</h3>
                <p>Specify in application; engine will prioritize accessible rooms.</p>
            </div>
            <div class="faq-item">
                <h3>Verification time?</h3>
                <p>Auto if ID starts with STD, else 24-48 hours for admin approval.</p>
            </div>
        </div>
    </div>
</section>

<!-- ========================== FOOTER ========================== -->
<footer class="footer">
    <div class="container">
        <p>&copy; <?= date('Y') ?> Hostel Pro. All rights reserved. | Secure. Smart. Simple.</p>
    </div>
</footer>

<!-- ========================== MODALS ========================== -->
<!-- Login Modal -->
<div class="modal" id="loginModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Login</h3>
            <button class="close-btn">&times;</button>
        </div>
        <div class="modal-body">
            <form class="ajax-form">
                <input type="hidden" name="action" value="login">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required>
                </div>
                <div class="flex justify-between">
                    <a href="#" data-modal="forgotModal">Forgot Password?</a>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%">Login</button>
            </form>
        </div>
    </div>
</div>

<!-- Register Modal -->
<div class="modal" id="registerModal">
    <div class="modal-content" style="max-width:700px">
        <div class="modal-header">
            <h3>Student Registration</h3>
            <button class="close-btn">&times;</button>
        </div>
        <div class="modal-body">
            <form class="ajax-form" enctype="multipart/form-data">
                <input type="hidden" name="action" value="register">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <div class="grid grid-2">
                    <div class="form-group"><label>Student ID *</label><input type="text" name="student_id" required></div>
                    <div class="form-group"><label>Gender *</label><select name="gender" required><option>Male</option><option>Female</option></select></div>
                    <div class="form-group"><label>First Name *</label><input type="text" name="first_name" required></div>
                    <div class="form-group"><label>Last Name *</label><input type="text" name="last_name" required></div>
                    <div class="form-group"><label>Other Name</label><input type="text" name="other_name"></div>
                    <div class="form-group"><label>Email *</label><input type="email" name="email" required></div>
                    <div class="form-group"><label>Phone *</label><input type="text" name="phone" required></div>
                    <div class="form-group"><label>Date of Birth</label><input type="date" name="dob"></div>
                    <div class="form-group"><label>State</label><input type="text" name="state"></div>
                    <div class="form-group"><label>City</label><input type="text" name="city"></div>
                    <div class="form-group"><label>Department</label><input type="text" name="department"></div>
                    <div class="form-group"><label>Course</label><input type="text" name="course"></div>
                    <div class="form-group"><label>Level</label><input type="text" name="level"></div>
                    <div class="form-group"><label>Password *</label><input type="password" name="password" minlength="6" required></div>
                    <div class="form-group"><label>Confirm Password *</label><input type="password" name="confirm_password" required></div>
                    <div class="form-group"><label>Profile Photo</label><input type="file" name="photo" accept="image/jpeg,image/png"></div>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%">Register</button>
            </form>
        </div>
    </div>
</div>

<!-- Forgot Password Modal -->
<div class="modal" id="forgotModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Reset Password</h3>
            <button class="close-btn">&times;</button>
        </div>
        <div class="modal-body">
            <form class="ajax-form">
                <input type="hidden" name="action" value="forgot_password">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" required>
                </div>
                <button type="submit" class="btn btn-primary">Send Reset Link</button>
            </form>
        </div>
    </div>
</div>

<!-- Reset Password Modal -->
<div class="modal" id="resetModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Set New Password</h3>
            <button class="close-btn">&times;</button>
        </div>
        <div class="modal-body">
            <form class="ajax-form">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <input type="hidden" name="token" id="resetToken">
                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="password" minlength="6" required>
                </div>
                <div class="form-group">
                    <label>Confirm Password</label>
                    <input type="password" name="confirm_password" required>
                </div>
                <button type="submit" class="btn btn-primary">Reset Password</button>
            </form>
        </div>
    </div>
</div>

<script src="script.js"></script>
<script>
    const urlParams = new URLSearchParams(window.location.search);
    const token = urlParams.get('token');
    if (token) {
        document.getElementById('resetToken').value = token;
        App.openModal('resetModal');
        window.history.replaceState({}, document.title, window.location.pathname);
    }
</script>
</body>
</html>