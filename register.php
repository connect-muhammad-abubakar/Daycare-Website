<?php
require_once 'config.php';

$success = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Personal Information
    $name = sanitize_input($_POST['name']);
    $dob = $_POST['dob'];
    $gender = $_POST['gender'];
    $address = sanitize_input($_POST['address']);
    $phone = sanitize_input($_POST['phone']);
    $email = sanitize_input($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Professional Information
    $role = $_POST['role'];
    $qualification = sanitize_input($_POST['qualification']);
    $experience = sanitize_input($_POST['experience']);
    $skills = sanitize_input($_POST['skills']);
    
    // Validation
    if (empty($name) || empty($email) || empty($password) || empty($role)) {
        $error = 'Please fill in all required fields';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long';
    } else {
        // Check if email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = 'Email already exists';
        } else {
            // Handle file uploads
            $resume_path = null;
            $id_proof_path = null;
            
            if (isset($_FILES['resume']) && $_FILES['resume']['error'] == 0) {
                $upload_result = upload_file($_FILES['resume'], ['pdf', 'doc', 'docx']);
                if ($upload_result['success']) {
                    $resume_path = $upload_result['path'];
                } else {
                    $error = 'Resume upload error: ' . $upload_result['message'];
                }
            }
            
            if (!$error && isset($_FILES['id_proof']) && $_FILES['id_proof']['error'] == 0) {
                $upload_result = upload_file($_FILES['id_proof'], ['pdf', 'jpg', 'png']);
                if ($upload_result['success']) {
                    $id_proof_path = $upload_result['path'];
                } else {
                    $error = 'ID proof upload error: ' . $upload_result['message'];
                }
            }
            
            if (!$error) {
                // Hash password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Insert user
                $stmt = $conn->prepare("INSERT INTO users (name, dob, gender, address, phone, email, password, role, qualification, experience, skills, resume_path, id_proof_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("sssssssssssss", $name, $dob, $gender, $address, $phone, $email, $hashed_password, $role, $qualification, $experience, $skills, $resume_path, $id_proof_path);
                
                if ($stmt->execute()) {
                    $success = true;
                } else {
                    $error = 'Registration failed. Please try again.';
                }
                $stmt->close();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Registration - Little Sprouts Daycare</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .register-container {
            min-height: 100vh;
            padding: 2rem;
            background: linear-gradient(135deg, #F0FDF4 0%, #DCFCE7 100%);
        }
        .register-card {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 3rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow-md);
        }
        .register-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        .register-header h1 {
            color: var(--color-primary);
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        .section-header {
            color: var(--color-primary);
            font-size: 1.3rem;
            margin: 2rem 0 1rem 0;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--color-primary);
        }
        .success-message {
            background: #DCFCE7;
            color: #166534;
            padding: 1.5rem;
            border-radius: 8px;
            text-align: center;
            margin-bottom: 1rem;
        }
        .error-message {
            background: #FEE2E2;
            color: #DC2626;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
        .back-link {
            text-align: center;
            margin-top: 2rem;
        }
        .back-link a {
            color: var(--color-primary);
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-card">
            <div class="register-header">
                <h1>Staff Registration</h1>
                <p>Join our caring team at Little Sprouts Daycare</p>
            </div>
            
            <?php if ($success): ?>
                <div class="success-message">
                    <h3>Registration Successful!</h3>
                    <p>Thank you for applying to join our team. Your application has been submitted and is pending admin approval. You will receive an email once your account has been reviewed.</p>
                    <div style="margin-top: 1rem;">
                        <a href="login.php" class="btn-primary">Go to Login</a>
                        <a href="index.php" class="btn-secondary" style="margin-left: 1rem;">Back to Home</a>
                    </div>
                </div>
            <?php else: ?>
                <?php if ($error): ?>
                    <div class="error-message"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST" enctype="multipart/form-data" class="form-grid">
                    <h3 class="section-header">Personal Information</h3>
                    
                    <div class="form-group">
                        <label for="name">Full Name *</label>
                        <input type="text" id="name" name="name" required value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email Address *</label>
                        <input type="email" id="email" name="email" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input type="tel" id="phone" name="phone" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="dob">Date of Birth</label>
                        <input type="date" id="dob" name="dob" value="<?php echo isset($_POST['dob']) ? $_POST['dob'] : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="gender">Gender</label>
                        <select id="gender" name="gender">
                            <option value="">Select...</option>
                            <option value="male" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'male') ? 'selected' : ''; ?>>Male</option>
                            <option value="female" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'female') ? 'selected' : ''; ?>>Female</option>
                            <option value="other" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'other') ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    
                    <div class="form-group full-width">
                        <label for="address">Address</label>
                        <textarea id="address" name="address" rows="3"><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?></textarea>
                    </div>
                    
                    <h3 class="section-header full-width">Account Security</h3>
                    
                    <div class="form-group">
                        <label for="password">Password *</label>
                        <input type="password" id="password" name="password" required minlength="6">
                        <small>At least 6 characters</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm Password *</label>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                    </div>
                    
                    <h3 class="section-header full-width">Professional Information</h3>
                    
                    <div class="form-group">
                        <label for="role">Applying for Position *</label>
                        <select id="role" name="role" required>
                            <option value="">Select Position...</option>
                            <option value="trainer" <?php echo (isset($_POST['role']) && $_POST['role'] == 'trainer') ? 'selected' : ''; ?>>Teacher/Trainer</option>
                            <option value="reception" <?php echo (isset($_POST['role']) && $_POST['role'] == 'reception') ? 'selected' : ''; ?>>Reception</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="qualification">Qualifications</label>
                        <input type="text" id="qualification" name="qualification" placeholder="e.g., Bachelor's in Early Childhood Education" value="<?php echo isset($_POST['qualification']) ? htmlspecialchars($_POST['qualification']) : ''; ?>">
                    </div>
                    
                    <div class="form-group full-width">
                        <label for="experience">Experience</label>
                        <textarea id="experience" name="experience" placeholder="Describe your relevant work experience..."><?php echo isset($_POST['experience']) ? htmlspecialchars($_POST['experience']) : ''; ?></textarea>
                    </div>
                    
                    <div class="form-group full-width">
                        <label for="skills">Skills & Certifications</label>
                        <textarea id="skills" name="skills" placeholder="List your skills, certifications, and special abilities..."><?php echo isset($_POST['skills']) ? htmlspecialchars($_POST['skills']) : ''; ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="resume">Resume/CV</label>
                        <input type="file" id="resume" name="resume" accept=".pdf,.doc,.docx">
                        <small>Upload your resume (PDF, DOC, DOCX)</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="id_proof">ID Proof</label>
                        <input type="file" id="id_proof" name="id_proof" accept=".pdf,.jpg,.png">
                        <small>Driver's license, passport, or other ID</small>
                    </div>
                    
                    <div class="form-group full-width">
                        <button type="submit" class="btn-primary" style="width: 100%;">Submit Registration</button>
                    </div>
                </form>
            <?php endif; ?>
            
            <div class="back-link">
                <a href="login.php">&larr; Back to Login</a> |
                <a href="index.php">Back to Home</a>
            </div>
        </div>
    </div>
</body>
</html>