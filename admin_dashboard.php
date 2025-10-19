<?php
require_once 'config.php';
redirect_if_not_logged_in();

if (!check_role('admin')) {
    header("Location: login.php");
    exit();
}

// Handle various actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['approve_staff'])) {
        $user_id = (int)$_POST['user_id'];
        $stmt = $conn->prepare("UPDATE users SET status = 'approved' WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        log_activity('Approved staff member', ['user_id' => $user_id]);
        $success_message = "Staff member approved successfully";
        $stmt->close();
    }
    
    if (isset($_POST['reject_staff'])) {
        $user_id = (int)$_POST['user_id'];
        $stmt = $conn->prepare("UPDATE users SET status = 'rejected' WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        log_activity('Rejected staff member', ['user_id' => $user_id]);
        $success_message = "Staff member rejected";
        $stmt->close();
    }
    
    if (isset($_POST['update_meeting_status'])) {
        $meeting_id = (int)$_POST['meeting_id'];
        $status = $_POST['status'];
        $stmt = $conn->prepare("UPDATE meetings SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $status, $meeting_id);
        $stmt->execute();
        log_activity('Updated meeting status', ['meeting_id' => $meeting_id, 'status' => $status]);
        $success_message = "Meeting status updated";
        $stmt->close();
    }
    
    if (isset($_POST['update_job_status'])) {
        $app_id = (int)$_POST['application_id'];
        $status = $_POST['status'];
        $stmt = $conn->prepare("UPDATE job_applications SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $status, $app_id);
        $stmt->execute();
        log_activity('Updated job application status', ['application_id' => $app_id, 'status' => $status]);
        $success_message = "Job application status updated";
        $stmt->close();
    }
    
    if (isset($_POST['add_finance'])) {
        $type = $_POST['type'];
        $amount = (float)$_POST['amount'];
        $description = sanitize_input($_POST['description']);
        $date = $_POST['date'];
        
        $stmt = $conn->prepare("INSERT INTO finance (type, amount, description, date, entered_by) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sdssi", $type, $amount, $description, $date, $_SESSION['user_id']);
        $stmt->execute();
        log_activity('Added finance record', ['type' => $type, 'amount' => $amount]);
        $success_message = "Finance record added successfully";
        $stmt->close();
    }
}

// Get dashboard statistics
$stats = [];

// Total kids
$result = $conn->query("SELECT COUNT(*) as total FROM kids WHERE status = 'active'");
$stats['total_kids'] = $result->fetch_assoc()['total'];

// Total staff
$result = $conn->query("SELECT COUNT(*) as total FROM users WHERE status = 'approved' AND role != 'admin'");
$stats['total_staff'] = $result->fetch_assoc()['total'];

// Monthly income
$result = $conn->query("SELECT SUM(amount) as total FROM finance WHERE type = 'income' AND MONTH(date) = MONTH(CURRENT_DATE()) AND YEAR(date) = YEAR(CURRENT_DATE())");
$monthly_income = $result->fetch_assoc()['total'] ?? 0;

// Monthly expenses
$result = $conn->query("SELECT SUM(amount) as total FROM finance WHERE type = 'expense' AND MONTH(date) = MONTH(CURRENT_DATE()) AND YEAR(date) = YEAR(CURRENT_DATE())");
$monthly_expenses = $result->fetch_assoc()['total'] ?? 0;

$stats['monthly_income'] = $monthly_income;
$stats['monthly_expenses'] = $monthly_expenses;
$stats['monthly_profit'] = $monthly_income - $monthly_expenses;

// Get pending staff approvals
$pending_staff = $conn->query("SELECT * FROM users WHERE status = 'pending' ORDER BY created_at DESC");

// Get recent meetings
$recent_meetings = $conn->query("SELECT * FROM meetings ORDER BY created_at DESC LIMIT 10");

// Get recent job applications
$recent_jobs = $conn->query("SELECT * FROM job_applications ORDER BY created_at DESC LIMIT 10");

// Get recent finance records
$recent_finance = $conn->query("SELECT f.*, u.name as entered_by_name FROM finance f LEFT JOIN users u ON f.entered_by = u.id ORDER BY f.created_at DESC LIMIT 10");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Little Sprouts Daycare</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }
        .sidebar {
            width: 250px;
            background: var(--text-primary);
            color: white;
            padding: 2rem 0;
        }
        .sidebar .logo {
            text-align: center;
            padding: 0 1.5rem 2rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 2rem;
        }
        .sidebar nav ul {
            list-style: none;
            padding: 0;
        }
        .sidebar nav a {
            display: block;
            padding: 1rem 1.5rem;
            color: white;
            text-decoration: none;
            border-left: 3px solid transparent;
            transition: all 0.3s ease;
        }
        .sidebar nav a:hover, .sidebar nav a.active {
            background: rgba(255,255,255,0.1);
            border-left-color: var(--color-primary);
        }
        .main-content {
            flex: 1;
            background: var(--surface);
        }
        .top-bar {
            background: white;
            padding: 1rem 2rem;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .user-avatar {
            width: 40px;
            height: 40px;
            background: var(--color-primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
        }
        .content-area {
            padding: 2rem;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
        }
        .stat-value {
            font-size: 2rem;
            font-weight: bold;
            color: var(--color-primary);
        }
        .stat-label {
            color: var(--muted);
            font-size: 0.9rem;
            margin-top: 0.5rem;
        }
        .section-card {
            background: white;
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
            margin-bottom: 2rem;
            overflow: hidden;
        }
        .section-header {
            background: var(--surface);
            padding: 1rem 1.5rem;
            border-bottom: 1px solid var(--border);
            font-weight: 600;
        }
        .section-content {
            padding: 1.5rem;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        .table th, .table td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid var(--border);
        }
        .table th {
            background: var(--surface);
            font-weight: 600;
        }
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        .status-pending { background: #FEF3C7; color: #92400E; }
        .status-approved { background: #D1FAE5; color: #065F46; }
        .status-rejected { background: #FEE2E2; color: #991B1B; }
        .status-confirmed { background: #DBEAFE; color: #1E40AF; }
        .btn-small {
            padding: 0.25rem 0.75rem;
            font-size: 0.8rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin-right: 0.5rem;
        }
        .btn-approve { background: var(--color-primary); color: white; }
        .btn-reject { background: #EF4444; color: white; }
        .success-message {
            background: #D1FAE5;
            color: #065F46;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
        }
        .modal-content {
            background: white;
            margin: 5% auto;
            padding: 2rem;
            width: 90%;
            max-width: 500px;
            border-radius: var(--radius);
        }
        .close {
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="sidebar">
            <div class="logo">
                <h2 style="color: var(--color-primary);">Little Sprouts</h2>
                <p style="font-size: 0.9rem;">Admin Panel</p>
            </div>
            <nav>
                <ul>
                    <li><a href="#dashboard" class="nav-link active" data-section="dashboard">Dashboard</a></li>
                    <li><a href="#staff" class="nav-link" data-section="staff">Manage Staff</a></li>
                    <li><a href="#kids" class="nav-link" data-section="kids">Kids</a></li>
                    <li><a href="#meetings" class="nav-link" data-section="meetings">Meetings</a></li>
                    <li><a href="#jobs" class="nav-link" data-section="jobs">Job Applications</a></li>
                    <li><a href="#finance" class="nav-link" data-section="finance">Finance</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
        
        <div class="main-content">
            <div class="top-bar">
                <h1>Admin Dashboard</h1>
                <div class="user-info">
                    <div class="user-avatar"><?php echo strtoupper(substr($_SESSION['user_name'], 0, 2)); ?></div>
                    <div>
                        <div style="font-weight: 600;"><?php echo htmlspecialchars($_SESSION['user_name']); ?></div>
                        <div style="font-size: 0.8rem; color: var(--muted);"><?php echo htmlspecialchars($_SESSION['user_email']); ?></div>
                    </div>
                </div>
            </div>
            
            <div class="content-area">
                <?php if (isset($success_message)): ?>
                    <div class="success-message"><?php echo $success_message; ?></div>
                <?php endif; ?>
                
                <!-- Dashboard Overview -->
                <div id="section-dashboard" class="content-section">
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-value">$<?php echo number_format($stats['monthly_expenses'], 2); ?></div>
                            <div class="stat-label">Monthly Expenses</div>
                        </div>
                    </div>
                </div>
                
                <!-- Staff Management -->
                <div id="section-staff" class="content-section" style="display: none;">
                    <div class="section-card">
                        <div class="section-header">Pending Staff Approvals</div>
                        <div class="section-content">
                            <?php if ($pending_staff->num_rows > 0): ?>
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th>Email</th>
                                            <th>Role</th>
                                            <th>Applied</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($staff = $pending_staff->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($staff['name']); ?></td>
                                                <td><?php echo htmlspecialchars($staff['email']); ?></td>
                                                <td><?php echo ucfirst($staff['role']); ?></td>
                                                <td><?php echo date('M j, Y', strtotime($staff['created_at'])); ?></td>
                                                <td>
                                                    <form method="POST" style="display: inline;">
                                                        <input type="hidden" name="user_id" value="<?php echo $staff['id']; ?>">
                                                        <button type="submit" name="approve_staff" class="btn-small btn-approve" onclick="return confirm('Approve this staff member?')">Approve</button>
                                                        <button type="submit" name="reject_staff" class="btn-small btn-reject" onclick="return confirm('Reject this application?')">Reject</button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            <?php else: ?>
                                <p>No pending staff applications.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Kids Management -->
                <div id="section-kids" class="content-section" style="display: none;">
                    <div class="section-card">
                        <div class="section-header">Kids Overview</div>
                        <div class="section-content">
                            <p>Kids management features coming soon. You can add kids through the reception dashboard.</p>
                        </div>
                    </div>
                </div>
                
                <!-- Meetings -->
                <div id="section-meetings" class="content-section" style="display: none;">
                    <div class="section-card">
                        <div class="section-header">Meeting Requests</div>
                        <div class="section-content">
                            <?php if ($recent_meetings->num_rows > 0): ?>
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Parent</th>
                                            <th>Child</th>
                                            <th>Contact</th>
                                            <th>Preferred Date</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($meeting = $recent_meetings->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($meeting['parent_name']); ?></td>
                                                <td><?php echo htmlspecialchars($meeting['child_name']); ?> (<?php echo htmlspecialchars($meeting['age']); ?>)</td>
                                                <td><?php echo htmlspecialchars($meeting['contact']); ?></td>
                                                <td><?php echo $meeting['preferred_datetime'] ? date('M j, Y g:i A', strtotime($meeting['preferred_datetime'])) : 'N/A'; ?></td>
                                                <td><span class="status-badge status-<?php echo $meeting['status']; ?>"><?php echo ucfirst($meeting['status']); ?></span></td>
                                                <td>
                                                    <form method="POST" style="display: inline;">
                                                        <input type="hidden" name="meeting_id" value="<?php echo $meeting['id']; ?>">
                                                        <select name="status" onchange="this.form.submit()">
                                                            <option value="">Change Status</option>
                                                            <option value="confirmed">Confirm</option>
                                                            <option value="rejected">Reject</option>
                                                        </select>
                                                        <input type="hidden" name="update_meeting_status" value="1">
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            <?php else: ?>
                                <p>No meeting requests.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Job Applications -->
                <div id="section-jobs" class="content-section" style="display: none;">
                    <div class="section-card">
                        <div class="section-header">Job Applications</div>
                        <div class="section-content">
                            <?php if ($recent_jobs->num_rows > 0): ?>
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th>Email</th>
                                            <th>Role</th>
                                            <th>Applied</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($job = $recent_jobs->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($job['name']); ?></td>
                                                <td><?php echo htmlspecialchars($job['email']); ?></td>
                                                <td><?php echo htmlspecialchars($job['role_applied']); ?></td>
                                                <td><?php echo date('M j, Y', strtotime($job['created_at'])); ?></td>
                                                <td><span class="status-badge status-<?php echo $job['status']; ?>"><?php echo ucfirst($job['status']); ?></span></td>
                                                <td>
                                                    <form method="POST" style="display: inline;">
                                                        <input type="hidden" name="application_id" value="<?php echo $job['id']; ?>">
                                                        <select name="status" onchange="this.form.submit()">
                                                            <option value="">Change Status</option>
                                                            <option value="shortlisted">Shortlist</option>
                                                            <option value="rejected">Reject</option>
                                                            <option value="hired">Hire</option>
                                                        </select>
                                                        <input type="hidden" name="update_job_status" value="1">
                                                    </form>
                                                    <?php if ($job['resume_path']): ?>
                                                        <a href="<?php echo htmlspecialchars($job['resume_path']); ?>" target="_blank" class="btn-small" style="background: var(--color-accent-1); color: white;">View CV</a>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            <?php else: ?>
                                <p>No job applications.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Finance -->
                <div id="section-finance" class="content-section" style="display: none;">
                    <div class="section-card">
                        <div class="section-header">Add Finance Record</div>
                        <div class="section-content">
                            <form method="POST" class="form-grid" style="max-width: 500px;">
                                <div class="form-group">
                                    <label for="type">Type</label>
                                    <select name="type" required>
                                        <option value="income">Income</option>
                                        <option value="expense">Expense</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="amount">Amount</label>
                                    <input type="number" name="amount" step="0.01" required>
                                </div>
                                <div class="form-group full-width">
                                    <label for="description">Description</label>
                                    <input type="text" name="description" required>
                                </div>
                                <div class="form-group full-width">
                                    <label for="date">Date</label>
                                    <input type="date" name="date" required>
                                </div>
                                <div class="form-group full-width">
                                    <button type="submit" name="add_finance" class="btn-primary">Add Record</button>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <div class="section-card">
                        <div class="section-header">Recent Finance Records</div>
                        <div class="section-content">
                            <?php if ($recent_finance->num_rows > 0): ?>
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Type</th>
                                            <th>Amount</th>
                                            <th>Description</th>
                                            <th>Entered By</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($finance = $recent_finance->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo date('M j, Y', strtotime($finance['date'])); ?></td>
                                                <td><span class="status-badge <?php echo $finance['type'] == 'income' ? 'status-approved' : 'status-rejected'; ?>"><?php echo ucfirst($finance['type']); ?></span></td>
                                                <td>$<?php echo number_format($finance['amount'], 2); ?></td>
                                                <td><?php echo htmlspecialchars($finance['description']); ?></td>
                                                <td><?php echo htmlspecialchars($finance['entered_by_name'] ?? 'Unknown'); ?></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            <?php else: ?>
                                <p>No finance records.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Section navigation
        document.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const section = this.dataset.section;
                
                // Hide all sections
                document.querySelectorAll('.content-section').forEach(s => s.style.display = 'none');
                
                // Show selected section
                document.getElementById('section-' + section).style.display = 'block';
                
                // Update active nav
                document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active'));
                this.classList.add('active');
            });
        });
    </script>
</body>
</html><?php echo $stats['total_kids']; ?></div>
                            <div class="stat-label">Active Kids</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-value"><?php echo $stats['total_staff']; ?></div>
                            <div class="stat-label">Total Staff</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-value">$<?php echo number_format($stats['monthly_income'], 2); ?></div>
                            <div class="stat-label">Monthly Income</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-value