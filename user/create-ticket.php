<?php
require_once '../config.php';
require_once '../includes/languages.php';

// Dil ayarla
$current_lang = getCurrentLanguage();

if (!isUserLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject = clean($_POST['subject'] ?? '');
    $message = clean($_POST['message'] ?? '');
    $priority = clean($_POST['priority'] ?? 'medium');
    
    if (empty($subject)) {
        $error = t('ticket_error_subject');
    } elseif (empty($message)) {
        $error = t('ticket_error_message');
    } elseif (!in_array($priority, ['low', 'medium', 'high', 'urgent'])) {
        $priority = 'medium';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO tickets (user_id, subject, message, priority, status) VALUES (?, ?, ?, ?, 'open')");
            $stmt->execute([$user_id, $subject, $message, $priority]);
            
            $ticket_id = $pdo->lastInsertId();
            
            // Activity log
            if (function_exists('logActivity')) {
                logActivity('ticket_created', 'user', $user_id, "Ticket created: #{$ticket_id}");
            }
            
            // Notification
            if (function_exists('createNotification')) {
                createNotification($user_id, 'success', t('ticket_created_title'), t('ticket_created_message'));
            }
            
            $success = t('ticket_created_success');
            
            // Redirect to ticket detail
            redirect("tickets.php?id={$ticket_id}");
        } catch(PDOException $e) {
            $error = t('ticket_error_create');
        }
    }
}

$page_title = t('ticket_create_title');
require_once 'includes/header.php';
?>
    <style>
        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        .form-card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .form-title {
            font-size: 1.8em;
            color: #333;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 1em;
            font-family: inherit;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .form-group textarea {
            min-height: 200px;
            resize: vertical;
        }
        
        .priority-badges {
            display: flex;
            gap: 10px;
            margin-top: 10px;
            flex-wrap: wrap;
        }
        
        .priority-badge {
            padding: 8px 15px;
            border-radius: 8px;
            font-size: 0.9em;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            border: 2px solid transparent;
        }
        
        .priority-badge.low {
            background: #d1fae5;
            color: #065f46;
        }
        
        .priority-badge.medium {
            background: #dbeafe;
            color: #1e40af;
        }
        
        .priority-badge.high {
            background: #fef3c7;
            color: #92400e;
        }
        
        .priority-badge.urgent {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .priority-badge.selected {
            border-color: #667eea;
            transform: scale(1.05);
        }
        
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 10px;
            font-size: 1em;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .success {
            background: #d1fae5;
            color: #065f46;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 25px;
        }
    </style>
    <div class="container">
        <div class="form-card">
            <h1 class="form-title">
                <i class="bi bi-ticket-perforated"></i>
                <?php echo t('ticket_create_title'); ?>
            </h1>
            
            <?php if ($error): ?>
                <div class="error">
                    <i class="bi bi-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success">
                    <i class="bi bi-check-circle"></i>
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" id="ticketForm">
                <div class="form-group">
                    <label for="subject">
                        <i class="bi bi-tag"></i> <?php echo t('ticket_subject'); ?>
                    </label>
                    <input type="text" id="subject" name="subject" required placeholder="<?php echo t('ticket_subject_placeholder'); ?>" value="<?php echo htmlspecialchars($_POST['subject'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="priority">
                        <i class="bi bi-flag"></i> <?php echo t('ticket_priority'); ?>
                    </label>
                    <select id="priority" name="priority" required>
                        <option value="low" <?php echo (($_POST['priority'] ?? 'medium') === 'low') ? 'selected' : ''; ?>><?php echo t('ticket_priority_low'); ?></option>
                        <option value="medium" <?php echo (($_POST['priority'] ?? 'medium') === 'medium') ? 'selected' : ''; ?>><?php echo t('ticket_priority_medium'); ?></option>
                        <option value="high" <?php echo (($_POST['priority'] ?? 'medium') === 'high') ? 'selected' : ''; ?>><?php echo t('ticket_priority_high'); ?></option>
                        <option value="urgent" <?php echo (($_POST['priority'] ?? 'medium') === 'urgent') ? 'selected' : ''; ?>><?php echo t('ticket_priority_urgent'); ?></option>
                    </select>
                    <div class="priority-badges">
                        <div class="priority-badge low" onclick="selectPriority('low')">
                            <i class="bi bi-circle-fill"></i> <?php echo t('ticket_priority_low'); ?>
                        </div>
                        <div class="priority-badge medium selected" onclick="selectPriority('medium')">
                            <i class="bi bi-circle-fill"></i> <?php echo t('ticket_priority_medium'); ?>
                        </div>
                        <div class="priority-badge high" onclick="selectPriority('high')">
                            <i class="bi bi-circle-fill"></i> <?php echo t('ticket_priority_high'); ?>
                        </div>
                        <div class="priority-badge urgent" onclick="selectPriority('urgent')">
                            <i class="bi bi-circle-fill"></i> <?php echo t('ticket_priority_urgent'); ?>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="message">
                        <i class="bi bi-chat-left-text"></i> <?php echo t('ticket_message'); ?>
                    </label>
                    <textarea id="message" name="message" required placeholder="<?php echo t('ticket_message_placeholder'); ?>"><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-send"></i> <?php echo t('ticket_submit'); ?>
                    </button>
                    <a href="tickets.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> <?php echo t('common_back'); ?>
                    </a>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function selectPriority(priority) {
            // Remove selected class from all badges
            document.querySelectorAll('.priority-badge').forEach(badge => {
                badge.classList.remove('selected');
            });
            
            // Add selected class to clicked badge
            event.target.closest('.priority-badge').classList.add('selected');
            
            // Update select
            document.getElementById('priority').value = priority;
        }
        
        // Update badge selection when select changes
        document.getElementById('priority').addEventListener('change', function() {
            document.querySelectorAll('.priority-badge').forEach(badge => {
                badge.classList.remove('selected');
            });
            const selectedBadge = document.querySelector(`.priority-badge.${this.value}`);
            if (selectedBadge) {
                selectedBadge.classList.add('selected');
            }
        });
    </script>
<?php require_once 'includes/footer.php'; ?>

