<?php
require_once 'config.php';
redirect_if_not_logged_in();

if (!check_role('reception')) {
    header("Location: login.php");
    exit();
}

$success_message = '';
$error_message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_parent'])) {
        $name = sanitize_input($_POST['parent_name']);
        $relationship = sanitize_input($_POST['relationship']);
        $address = sanitize_input($_POST['address']);
        $phone = sanitize_input($_POST['phone']);
        $email = sanitize_input($_POST['email']);
        $occupation = sanitize_input($_POST['occupation']);
        $secondary_contact = sanitize_input($_POST['secondary_contact']);
        
        $stmt = $conn->prepare("INSERT INTO parents (name, relationship, address, phone, email, occupation, secondary_contact) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssss", $name, $relationship, $address, $phone, $email, $occupation, $secondary_contact);
        
        if ($stmt->execute()) {
            $parent_id = $conn->insert_id;
            
            // Now add the kid
            $kid_name = sanitize_input($_POST['kid_name']);
            $kid_dob = $_POST['kid_dob'];
            $kid_gender = $_POST['kid_gender'];
            $medical_conditions = sanitize_input($_POST['medical_conditions']);
            $emergency_contact = sanitize_input($_POST['emergency_contact']);
            $start_date = $_POST['start_date'];
            $assigned_trainer_id = !empty($_POST['assigned_trainer_id']) ? (int)$_POST['assigned_trainer_id'] : null;
            
            $stmt2 = $conn->prepare("INSERT INTO kids (name, dob, gender, medical_conditions, guardian_id, emergency_contact, start_date, assigned_trainer_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt2->bind_param("ssssissi", $kid_name, $kid_dob, $kid_gender, $medical_conditions, $parent_id, $emergency_contact, $start_date, $assigned_trainer_id);
            
            if ($stmt2->execute()) {
                log_activity('Added new kid and parent', ['parent_id' => $parent_id, 'kid_id' => $conn->insert_id]);
                $success_message = "Child and parent added successfully!";
            } else {
                $error_message = "Failed to add child.";
            }
            $stmt2->close();
        } else {
            $error_message = "Failed to add parent.";
        }
        $stmt->close();
    }
    
    if (isset($_POST['add_finance'])) {
        $type = $_POST['type'];
        $amount = (float)$_POST['amount'];
        $description = sanitize_input($_POST['description']);
        $date = $_POST['date'];
        
        $stmt = $conn->prepare("INSERT INTO finance (type, amount, description, date, entered_by) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sdssi", $type, $amount, $description, $date, $_SESSION['user_id']);
        
        if ($stmt->execute()) {
            log_activity('Added finance record', ['type' => $type, 'amount' => $amount]);
            $success_message = "Finance record added successfully!";
        } else {
            $error_message = "Failed to add finance record.";
        }
        $stmt->close();
    }
}

// Get available trainers for assignment
$trainers = $conn->query("SELECT id, name FROM users WHERE role = 'trainer' AND status = 'approved' ORDER BY name");

// Get recent kids and parents
$recent_kids_query = "
    SELECT k.*, p.name as parent_name, p.phone as parent_phone, u.name as trainer_name
    FROM kids k 
    LEFT JOIN parents p ON k.guardian_id = p.id 
    LEFT JOIN users u ON k.assigned_trainer_id = u.id
    ORDER BY k.created_at DESC 
    LIMIT 15
";
$recent_kids = $conn->query($recent_kids_query);

// Get statistics
$stats = [];

// Total active kids
$result = $conn->query("SELECT COUNT(*) as total FROM kids WHERE status = 'active'");
$stats['active_kids'] = $result->fetch_assoc()['total'];

// Total parents
$result = $conn->query("SELECT COUNT(*) as total FROM parents");
$stats['total_parents'] = $result->fetch_assoc()['total'];

// Today's finance
$result = $conn->query("SELECT SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as income, SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as expense FROM finance WHERE DATE(created_at) = CURDATE()");
$today_finance = $result->fetch_assoc();
$stats['today_income'] = $today_finance['income'] ?? 0;
$stats['today_expense'] = $today_finance['expense'] ?? 0;

// Recent finance records
$recent_finance = $conn->query("SELECT * FROM finance ORDER BY created_at DESC LIMIT 10");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reception Dashboard - Little Sprouts Daycare</title>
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
        .success-message {
            background: #D1FAE5;
            color: #065F46;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
        .error-message {
            background: #FEE2E2;
            color: #DC2626;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="sidebar">
            <div class="logo">
                <h2 style="color: var(--color-primary);">Little Sprouts</h2>
                <p style="font-size: 0.9rem;">Reception Panel</p>
            </div>
            <nav>
                <ul>
                    <li><a href="#dashboard" class="nav-link active" data-section="dashboard">Dashboard</a></li>
                    <li><a href="#add-kid" class="nav-link" data-section="add-kid">Add New Child</a></li>
                    <li><a href="#kids" class="nav-link" data-section="kids">View Children</a></li>
                    <li><a href="#finance" class="nav-link" data-section="finance">Finance</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
        
        <div class="main-content">
            <div class="top-bar">
                <h1>Reception Dashboard</h1>
                <div class="user-info">
                    <div class="user-avatar"><?php echo strtoupper(substr($_SESSION['user_name'], 0, 2)); ?></div>
                    <div>
                        <div style="font-weight: 600;"><?php echo htmlspecialchars($_SESSION['user_name']); ?></div>
                        <div style="font-size: 0.8rem; color: var(--muted);"><?php echo htmlspecialchars($_SESSION['user_email']); ?></div>
                    </div>
                </div>
            </div>
            
            <div class="content-area">
                <?php if ($success_message): ?>
                    <div class="success-message"><?php echo $success_message; ?></div>
                <?php endif; ?>
                
                <?php if ($error_message): ?>
                    <div class="error-message"><?php echo $error_message; ?></div>
                <?php endif; ?>
                
                <!-- Dashboard Overview -->
                <div id="section-dashboard" class="content-section">
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-value"><?php echo $stats['active_kids']; ?></div>
                            <div class="stat-label">Active Children</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-value"><?php echo $stats['total_parents']; ?></div>
                            <div class="stat-label">Total Parents</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-value">$<?php echo number_format($stats['today_income'], 2); ?></div>
                            <div class="stat-label">Today's Income</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-value">$<?php echo number_format($stats['today_expense'], 2); ?></div>
                            <div class="stat-label">Today's Expenses</div>
                        </div>
                    </div>
                </div>
                
                <!-- Add New Child -->
                <div id="section-add-kid" class="content-section" style="display: none;">
                    <div class="section-card">
                        <div class="section-header">Add New Child & Parent</div>
                        <div class="section-content">
                            <form method="POST" class="form-grid">
                                <h3 style="grid-column: 1 / -1; color: var(--color-primary); margin: 1rem 0;">Parent/Guardian Information</h3>
                                
                                <div class="form-group">
                                    <label for="parent_name">Parent/Guardian Name</label>
                                    <input type="text" id="parent_name" name="parent_name" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="relationship">Relationship to Child</label>
                                    <select id="relationship" name="relationship">
                                        <option value="Mother">Mother</option>
                                        <option value="Father">Father</option>
                                        <option value="Guardian">Guardian</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label for="phone">Phone Number</label>
                                    <input type="tel" id="phone" name="phone" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="email">Email</label>
                                    <input type="email" id="email" name="email">
                                </div>
                                
                                <div class="form-group">
                                    <label for="occupation">Occupation</label>
                                    <input type="text" id="occupation" name="occupation">
                                </div>
                                
                                <div class="form-group">
                                    <label for="secondary_contact">Secondary Contact</label>
                                    <input type="tel" id="secondary_contact" name="secondary_contact">
                                </div>
                                
                                <div class="form-group full-width">
                                    <label for="address">Address</label>
                                    <textarea id="address" name="address" rows="3"></textarea>
                                </div>
                                
                                <h3 style="grid-column: 1 / -1; color: var(--color-primary); margin: 1rem 0;">Child Information</h3>
                                
                                <div class="form-group">
                                    <label for="kid_name">Child's Name</label>
                                    <input type="text" id="kid_name" name="kid_name" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="kid_dob">Date of Birth</label>
                                    <input type="date" id="kid_dob" name="kid_dob" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="kid_gender">Gender</label>
                                    <select id="kid_gender" name="kid_gender">
                                        <option value="male">Male</option>
                                        <option value="female">Female</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label for="start_date">Start Date</label>
                                    <input type="date" id="start_date" name="start_date" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="emergency_contact">Emergency Contact</label>
                                    <input type="tel" id="emergency_contact" name="emergency_contact">
                                </div>
                                
                                <div class="form-group">
                                    <label for="assigned_trainer_id">Assign Trainer</label>
                                    <select id="assigned_trainer_id" name="assigned_trainer_id">
                                        <option value="">Select Trainer...</option>
                                        <?php if ($trainers): ?>
                                            <?php while($trainer = $trainers->fetch_assoc()): ?>
                                                <option value="<?php echo $trainer['id']; ?>"><?php echo htmlspecialchars($trainer['name']); ?></option>
                                            <?php endwhile; ?>
                                        <?php endif; ?>
                                    </select>
                                </div>
                                
                                <div class="form-group full-width">
                                    <label for="medical_conditions">Medical Conditions / Special Notes</label>
                                    <textarea id="medical_conditions" name="medical_conditions" rows="3" placeholder="Any allergies, medical conditions, or special care instructions..."></textarea>
                                </div>
                                
                                <div class="form-group full-width">
                                    <button type="submit" name="add_parent" class="btn-primary" style="width: 100%;">Add Child & Parent</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- View Children -->
                <div id="section-kids" class="content-section" style="display: none;">
                    <div class="section-card">
                        <div class="section-header">Recent Children</div>
                        <div class="section-content">
                            <?php if ($recent_kids->num_rows > 0): ?>
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Child Name</th>
                                            <th>Parent</th>
                                            <th>Contact</th>
                                            <th>Age</th>
                                            <th>Trainer</th>
                                            <th>Start Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($kid = $recent_kids->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($kid['name']); ?></td>
                                                <td><?php echo htmlspecialchars($kid['parent_name'] ?? 'N/A'); ?></td>
                                                <td><?php echo htmlspecialchars($kid['parent_phone'] ?? 'N/A'); ?></td>
                                                <td>
                                                    <?php 
                                                    if ($kid['dob']) {
                                                        $dob = new DateTime($kid['dob']);
                                                        $now = new DateTime();
                                                        $age = $now->diff($dob);
                                                        if ($age->y > 0) {
                                                            echo $age->y . 'y ' . $age->m . 'm';
                                                        } else {
                                                            echo $age->m . ' months';
                                                        }
                                                    } else {
                                                        echo 'N/A';
                                                    }
                                                    ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($kid['trainer_name'] ?? 'Unassigned'); ?></td>
                                                <td><?php echo $kid['start_date'] ? date('M j, Y', strtotime($kid['start_date'])) : 'N/A'; ?></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            <?php else: ?>
                                <p>No children records found.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Finance Section -->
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
                                    <input type="text" name="description" placeholder="e.g., Monthly tuition fee, Office supplies" required>
                                </div>
                                <div class="form-group full-width">
                                    <label for="date">Date</label>
                                    <input type="date" name="date" value="<?php echo date('Y-m-d'); ?>" required>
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
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($finance = $recent_finance->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo date('M j, Y', strtotime($finance['date'])); ?></td>
                                                <td>
                                                    <span style="color: <?php echo $finance['type'] == 'income' ? '#059669' : '#DC2626'; ?>">
                                                        <?php echo ucfirst($finance['type']); ?>
                                                    </span>
                                                </td>
                                                <td>$<?php echo number_format($finance['amount'], 2); ?></td>
                                                <td><?php echo htmlspecialchars($finance['description']); ?></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            <?php else: ?>
                                <p>No finance records found.</p>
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
</html>