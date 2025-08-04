<?php
require_once 'config.php';
// ... [keep your existing PHP code] ...
// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($page === 'settings') {
        // Update user settings
        $email = $_POST['email'] ?? $current_user['email'];
        $notification_prefs = $_POST['notifications'] ?? $current_user['notification_prefs'];
        
        // If password change is requested
        if (!empty($_POST['currentPassword']) && !empty($_POST['newPassword'])) {
            if (password_verify($_POST['currentPassword'], $current_user['password'])) {
                if ($_POST['newPassword'] === $_POST['confirmPassword']) {
                    $newPassword = password_hash($_POST['newPassword'], PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE users SET email = ?, password = ?, notification_prefs = ? WHERE id = ?");
                    $stmt->execute([$email, $newPassword, $notification_prefs, $_SESSION['user_id']]);
                    $_SESSION['success'] = "Your settings and password have been updated!";
                } else {
                    $_SESSION['error'] = "New passwords don't match!";
                }
            } else {
                $_SESSION['error'] = "Current password is incorrect!";
            }
        } else {
            // Update without password change
            $stmt = $pdo->prepare("UPDATE users SET email = ?, notification_prefs = ? WHERE id = ?");
            $stmt->execute([$email, $notification_prefs, $_SESSION['user_id']]);
            $_SESSION['success'] = "Your settings have been updated!";
        }
        
        // Refresh user data
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $current_user = $stmt->fetch(PDO::FETCH_ASSOC);
    } elseif ($page === 'apply_service' && isset($_POST['service_id'])) {
        // Apply for a service
        $service_id = (int)$_POST['service_id'];
        
        // Check if application already exists
        $stmt = $pdo->prepare("SELECT id FROM applications WHERE user_id = ? AND service_id = ? AND status != 'cancelled'");
        $stmt->execute([$_SESSION['user_id'], $service_id]);
        
        if ($stmt->rowCount() === 0) {
            $stmt = $pdo->prepare("INSERT INTO applications (user_id, service_id) VALUES (?, ?)");
            $stmt->execute([$_SESSION['user_id'], $service_id]);
            $_SESSION['success'] = "Your application has been submitted successfully!";
        } else {
            $_SESSION['error'] = "You've already applied for this service!";
        }
    } elseif ($page === 'update_application' && isset($_POST['action'])) {
        // Update application status
        $application_id = (int)$_POST['application_id'];
        $action = $_POST['action'];
        
        $valid_status = ['cancelled', 'reapply'];
        
        if (in_array($action, $valid_status)) {
            if ($action === 'reapply') {
                $stmt = $pdo->prepare("UPDATE applications SET status = 'pending', application_date = NOW() WHERE id = ? AND user_id = ?");
            } else {
                $stmt = $pdo->prepare("UPDATE applications SET status = ? WHERE id = ? AND user_id = ?");
            }
            $stmt->execute([$action === 'reapply' ? 'pending' : $action, $application_id, $_SESSION['user_id']]);
            
            if ($stmt->rowCount() > 0) {
                $_SESSION['success'] = "Application updated successfully!";
            } else {
                $_SESSION['error'] = "Failed to update application!";
            }
        }
    }
    
    // Redirect to prevent form resubmission
    header("Location: dashboard.php?page=$page");
    exit;
}

// Get all services
$services = $pdo->query("SELECT * FROM services")->fetchAll(PDO::FETCH_ASSOC);

// Get user applications
$applications = $pdo->prepare("
    SELECT a.*, s.title as service_title, s.description as service_description 
    FROM applications a
    JOIN services s ON a.service_id = s.id
    WHERE a.user_id = ?
    ORDER BY a.application_date DESC
");
$applications->execute([$_SESSION['user_id']]);
$applications = $applications->fetchAll(PDO::FETCH_ASSOC);

// Get FAQs
$faqs = $pdo->query("SELECT * FROM faqs ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo ucfirst($page); ?> | Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    
</head>
<body>
    <button class="mobile-menu-toggle" id="mobileMenuToggle">
        <i class="fas fa-bars"></i>
    </button>
    
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h2><?php echo htmlspecialchars($current_user['username']); ?></h2>
                <p><?php echo htmlspecialchars($current_user['email']); ?></p>
            </div>
            
            <div class="sidebar-menu">
                <a href="?page=dashboard" class="menu-item <?php echo $page === 'dashboard' ? 'active' : ''; ?>">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
                <a href="?page=history" class="menu-item <?php echo $page === 'history' ? 'active' : ''; ?>">
                    <i class="fas fa-history"></i>
                    <span>History</span>
                </a>
                <a href="?page=settings" class="menu-item <?php echo $page === 'settings' ? 'active' : ''; ?>">
                    <i class="fas fa-cog"></i>
                    <span>Settings</span>
                </a>
                <a href="?page=help" class="menu-item <?php echo $page === 'help' ? 'active' : ''; ?>">
                    <i class="fas fa-question-circle"></i>
                    <span>Help</span>
                </a>
                <a href="logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <!-- ... [rest of your existing content] ... -->
              <div class="main-content">
            <div class="header">
                <h1><?php echo ucfirst($page); ?></h1>
                <div class="user-profile">
                    <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($current_user['username']); ?>&background=random" alt="User">
                    <span><?php echo htmlspecialchars($current_user['username']); ?></span>
                </div>
            </div>
            
            <!-- Display messages -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="card" style="background-color: var(--success-color); color: white; margin-bottom: 20px; animation: fadeIn 0.5s ease;">
                    <p><?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></p>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="card" style="background-color: var(--danger-color); color: white; margin-bottom: 20px; animation: fadeIn 0.5s ease;">
                    <p><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></p>
                </div>
            <?php endif; ?>
            
            <?php if ($page === 'dashboard'): ?>
                <!-- Dashboard Content -->
                <div class="cards-container">
                    <div class="card" style="animation: fadeIn 0.5s ease;">
                        <div class="card-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <h3>Welcome Back</h3>
                        <p>You have successfully logged in to our system.</p>
                    </div>
                    
                    <div class="card" style="animation: fadeIn 0.7s ease;">
                        <div class="card-icon">
                            <i class="fas fa-bell"></i>
                        </div>
                        <h3>Notifications</h3>
                        <p>You have <?php echo count(array_filter($applications, fn($app) => $app['status'] === 'pending')); ?> pending applications</p>
                    </div>
                    
                    <div class="card" style="animation: fadeIn 0.9s ease;">
                        <div class="card-icon">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                        <h3>Upcoming</h3>
                        <p>No upcoming events scheduled</p>
                    </div>
                </div>
                
                <!-- Services Section -->
                <div class="services-section">
                    <h2><i class="fas fa-concierge-bell"></i> Our Services</h2>
                    
                    <div class="services-grid">
                        <?php foreach ($services as $service): ?>
                            <div class="service-card" style="animation: fadeInUp 0.5s ease;">
                                <div class="service-image" style="background-image: url('<?php echo htmlspecialchars($service['image_url']); ?>');"></div>
                                <div class="service-content">
                                    <h3><?php echo htmlspecialchars($service['title']); ?></h3>
                                    <p><?php echo htmlspecialchars($service['description']); ?></p>
                                    <form method="POST" action="?page=apply_service">
                                        <input type="hidden" name="service_id" value="<?php echo $service['id']; ?>">
                                        <button type="submit" class="btn apply-btn">Apply Now</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            
            <?php elseif ($page === 'settings'): ?>
                <!-- Settings Content -->
                <div class="settings-form">
                    <h2><i class="fas fa-cog"></i> Account Settings</h2>
                    <form method="POST">
                        <div class="form-group">
                            <label for="username">Username</label>
                            <input type="text" id="username" class="form-control" value="<?php echo htmlspecialchars($current_user['username']); ?>" readonly>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($current_user['email']); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="currentPassword">Current Password (leave blank to keep unchanged)</label>
                            <input type="password" id="currentPassword" name="currentPassword" class="form-control" placeholder="Enter current password">
                        </div>
                        
                        <div class="form-group">
                            <label for="newPassword">New Password</label>
                            <input type="password" id="newPassword" name="newPassword" class="form-control" placeholder="Enter new password">
                        </div>
                        
                        <div class="form-group">
                            <label for="confirmPassword">Confirm New Password</label>
                            <input type="password" id="confirmPassword" name="confirmPassword" class="form-control" placeholder="Confirm new password">
                        </div>
                        
                        <div class="form-group">
                            <label for="notifications">Notification Preferences</label>
                            <select id="notifications" name="notifications" class="form-control">
                                <option value="all" <?php echo $current_user['notification_prefs'] === 'all' ? 'selected' : ''; ?>>All Notifications</option>
                                <option value="important" <?php echo $current_user['notification_prefs'] === 'important' ? 'selected' : ''; ?>>Important Only</option>
                                <option value="none" <?php echo $current_user['notification_prefs'] === 'none' ? 'selected' : ''; ?>>No Notifications</option>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn save-btn">
                            <i class="fas fa-save"></i> Save Changes
                        </button>
                    </form>
                </div>
            
            <?php elseif ($page === 'history'): ?>
                <!-- History Content -->
                <div class="history-section">
                    <h2><i class="fas fa-history"></i> Application History</h2>
                    
                    <?php if (empty($applications)): ?>
                        <div class="card" style="animation: fadeIn 0.5s ease;">
                            <p>You haven't applied for any services yet.</p>
                        </div>
                    <?php else: ?>
                        <table class="history-table" style="animation: fadeIn 0.5s ease;">
                            <thead>
                                <tr>
                                    <th>Service</th>
                                    <th>Date Applied</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($applications as $app): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($app['service_title']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($app['application_date'])); ?></td>
                                        <td>
                                            <span class="status status-<?php echo $app['status']; ?>">
                                                <?php echo ucfirst($app['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($app['status'] === 'pending'): ?>
                                                <form method="POST" action="?page=update_application" style="display: inline;">
                                                    <input type="hidden" name="application_id" value="<?php echo $app['id']; ?>">
                                                    <input type="hidden" name="action" value="cancelled">
                                                    <button type="submit" class="btn" style="background-color: var(--danger-color); color: white;">Cancel</button>
                                                </form>
                                            <?php elseif ($app['status'] === 'cancelled'): ?>
                                                <form method="POST" action="?page=update_application" style="display: inline;">
                                                    <input type="hidden" name="application_id" value="<?php echo $app['id']; ?>">
                                                    <input type="hidden" name="action" value="reapply">
                                                    <button type="submit" class="btn" style="background-color: var(--primary-color); color: white;">Reapply</button>
                                                </form>
                                            <?php else: ?>
                                                <a href="#" class="btn" style="background-color: var(--primary-color); color: white;">View Details</a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            
            <?php elseif ($page === 'help'): ?>
                <!-- Help Content -->
                <div class="card" style="max-width: 800px; margin: 0 auto; animation: fadeIn 0.5s ease;">
                    <h2><i class="fas fa-question-circle"></i> Help Center</h2>
                    <div class="faq-section">
                        <h3>Frequently Asked Questions</h3>
                        
                        <?php foreach ($faqs as $faq): ?>
                            <div class="faq-item" style="margin-bottom: 20px; padding-bottom: 20px; border-bottom: 1px solid #eee;">
                                <h4><?php echo htmlspecialchars($faq['question']); ?></h4>
                                <p><?php echo htmlspecialchars($faq['answer']); ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="contact-support" style="margin-top: 30px;">
                        <h3>Contact Support</h3>
                        <p>If you need further assistance, please contact our support team:</p>
                        <ul style="margin-top: 10px; margin-left: 20px;">
                            <li>Email: support@yourcompany.com</li>
                            <li>Phone: (123) 456-7890</li>
                            <li>Live Chat: Available during business hours</li>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

        </div>
    </div>

    <script>
        // Mobile Menu Toggle
        document.getElementById('mobileMenuToggle').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('active');
        });

        // Close menu when clicking outside
        document.addEventListener('click', function(event) {
            const sidebar = document.getElementById('sidebar');
            const toggleBtn = document.getElementById('mobileMenuToggle');
            
            if (!sidebar.contains(event.target) && event.target !== toggleBtn) {
                sidebar.classList.remove('active');
            }
        });

        // Apply button animations
        document.querySelectorAll('.apply-btn').forEach(button => {
            button.addEventListener('click', function(e) {
                if (this.closest('form')) return;
                
                const serviceName = this.parentElement.querySelector('h3').textContent;
                alert(`Thank you for your interest in our ${serviceName} service!`);
                
                this.style.backgroundColor = 'var(--success-color)';
                this.innerHTML = '<i class="fas fa-check"></i> Applied';
                
                setTimeout(() => {
                    this.style.transform = 'scale(1.05)';
                    setTimeout(() => {
                        this.style.transform = 'scale(1)';
                    }, 200);
                }, 100);
            });
        });
    </script>
</body>
</html>