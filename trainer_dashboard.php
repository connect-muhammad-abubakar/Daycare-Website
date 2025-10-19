<?php
require_once 'config.php';
redirect_if_not_logged_in();

if (!check_role('trainer')) {
    header("Location: login.php");
    exit();
}

// Get assigned kids
$trainer_id = $_SESSION['user_id'];
$assigned_kids_query = "
    SELECT k.*, p.name as parent_name, p.phone as parent_phone, p.email as parent_email 
    FROM kids k 
    LEFT JOIN parents p ON k.guardian_id = p.id 
    WHERE k.assigned_trainer_id = ? AND k.status = 'active'
    ORDER BY k.name
";
$stmt = $conn->prepare($assigned_kids_query);
$stmt->bind_param("i", $trainer_id);
$stmt->execute();
$assigned_kids = $stmt->get_result();
$stmt->close();

// Get statistics
$stats = [];

// Total assigned kids
$result = $conn->query("SELECT COUNT(*) as total FROM kids WHERE assigned_trainer_id = $trainer_id AND status = 'active'");
$stats['total_kids'] = $result->fetch_assoc()['total'];

// Age groups breakdown
$age_groups = [
    'infants' => "SELECT COUNT(*) as total FROM kids WHERE assigned_trainer_id = $trainer_id AND status = 'active' AND TIMESTAMPDIFF(MONTH, dob, CURDATE()) BETWEEN 6 AND 18",
    'toddlers' => "SELECT COUNT(*) as total FROM kids WHERE assigned_trainer_id = $trainer_id AND status = 'active' AND TIMESTAMPDIFF(MONTH, dob, CURDATE()) BETWEEN 19 AND 36",
    'preschoolers' => "SELECT COUNT(*) as total FROM kids WHERE assigned_trainer_id = $trainer_id AND status = 'active' AND TIMESTAMPDIFF(MONTH, dob, CURDATE()) BETWEEN 37 AND 60"
];

foreach ($age_groups as $group => $query) {
    $result = $conn->query($query);
    $stats[$group] = $result->fetch_assoc()['total'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trainer Dashboard - Little Sprouts Daycare</title>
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
        .kids-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
        }
        .kid-card {
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 1.5rem;
            background: white;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .kid-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }
        .kid-name {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--color-primary);
            margin-bottom: 0.5rem;
        }
        .kid-info {
            margin-bottom: 1rem;
        }
        .kid-info div {
            margin-bottom: 0.25rem;
            font-size: 0.9rem;
        }
        .kid-info strong {
            color: var(--text-primary);
        }
        .parent-info {
            border-top: 1px solid var(--border);
            padding-top: 1rem;
            margin-top: 1rem;
        }
        .parent-info h4 {
            color: var(--muted);
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }
        .medical-alert {
            background: #FEF3C7;
            color: #92400E;
            padding: 0.5rem;
            border-radius: 4px;
            font-size: 0.85rem;
            margin-top: 0.5rem;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="sidebar">
            <div class="logo">
                <h2 style="color: var(--color-primary);">Little Sprouts</h2>
                <p style="font-size: 0.9rem;">Trainer Panel</p>
            </div>
            <nav>
                <ul>
                    <li><a href="#dashboard" class="nav-link active" data-section="dashboard">Dashboard</a></li>
                    <li><a href="#kids" class="nav-link" data-section="kids">My Kids</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
        
        <div class="main-content">
            <div class="top-bar">
                <h1>Trainer Dashboard</h1>
                <div class="user-info">
                    <div class="user-avatar"><?php echo strtoupper(substr($_SESSION['user_name'], 0, 2)); ?></div>
                    <div>
                        <div style="font-weight: 600;"><?php echo htmlspecialchars($_SESSION['user_name']); ?></div>
                        <div style="font-size: 0.8rem; color: var(--muted);"><?php echo htmlspecialchars($_SESSION['user_email']); ?></div>
                    </div>
                </div>
            </div>
            
            <div class="content-area">
                <!-- Dashboard Overview -->
                <div id="section-dashboard" class="content-section">
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-value"><?php echo $stats['total_kids']; ?></div>
                            <div class="stat-label">Total Assigned Kids</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-value"><?php echo $stats['infants']; ?></div>
                            <div class="stat-label">Infants (6-18 months)</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-value"><?php echo $stats['toddlers']; ?></div>
                            <div class="stat-label">Toddlers (18-36 months)</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-value"><?php echo $stats['preschoolers']; ?></div>
                            <div class="stat-label">Preschoolers (3-5 years)</div>
                        </div>
                    </div>
                    
                    <div class="section-card">
                        <div class="section-header">Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</div>
                        <div class="section-content">
                            <p>Here's an overview of your assigned children. Use the "My Kids" section to view detailed information about each child, including their medical conditions, emergency contacts, and parent information.</p>
                            <p><strong>Today's Focus:</strong> Ensure all children are engaged in age-appropriate activities and monitor any special medical needs.</p>
                        </div>
                    </div>
                </div>
                
                <!-- Kids Section -->
                <div id="section-kids" class="content-section" style="display: none;">
                    <div class="section-card">
                        <div class="section-header">My Assigned Children (<?php echo $stats['total_kids']; ?>)</div>
                        <div class="section-content">
                            <?php if ($assigned_kids->num_rows > 0): ?>
                                <div class="kids-grid">
                                    <?php while($kid = $assigned_kids->fetch_assoc()): ?>
                                        <div class="kid-card">
                                            <div class="kid-name"><?php echo htmlspecialchars($kid['name']); ?></div>
                                            <div class="kid-info">
                                                <div><strong>Age:</strong> 
                                                    <?php 
                                                    if ($kid['dob']) {
                                                        $dob = new DateTime($kid['dob']);
                                                        $now = new DateTime();
                                                        $age = $now->diff($dob);
                                                        if ($age->y > 0) {
                                                            echo $age->y . ' years, ' . $age->m . ' months';
                                                        } else {
                                                            echo $age->m . ' months';
                                                        }
                                                    } else {
                                                        echo 'Not specified';
                                                    }
                                                    ?>
                                                </div>
                                                <div><strong>Gender:</strong> <?php echo ucfirst($kid['gender'] ?? 'Not specified'); ?></div>
                                                <div><strong>Start Date:</strong> <?php echo $kid['start_date'] ? date('M j, Y', strtotime($kid['start_date'])) : 'Not specified'; ?></div>
                                                <div><strong>Emergency Contact:</strong> <?php echo htmlspecialchars($kid['emergency_contact'] ?? 'Not provided'); ?></div>
                                            </div>
                                            
                                            <?php if ($kid['medical_conditions']): ?>
                                                <div class="medical-alert">
                                                    <strong>Medical Notes:</strong> <?php echo htmlspecialchars($kid['medical_conditions']); ?>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <div class="parent-info">
                                                <h4>Parent/Guardian Information</h4>
                                                <div><strong>Name:</strong> <?php echo htmlspecialchars($kid['parent_name'] ?? 'Not available'); ?></div>
                                                <div><strong>Phone:</strong> <?php echo htmlspecialchars($kid['parent_phone'] ?? 'Not available'); ?></div>
                                                <div><strong>Email:</strong> <?php echo htmlspecialchars($kid['parent_email'] ?? 'Not available'); ?></div>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                </div>
                            <?php else: ?>
                                <p>No children are currently assigned to you. Contact the admin if you believe this is an error.</p>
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