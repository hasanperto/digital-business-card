<?php
require_once '../config.php';
require_once '../includes/languages.php';

$current_lang = getCurrentLanguage();

if (!isAdminLoggedIn()) {
    redirect('login.php');
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $to = $_POST['to'] ?? '';
    $subject = $_POST['subject'] ?? '';
    $message = $_POST['message'] ?? '';
    
    if (empty($to) || empty($subject) || empty($message)) {
        $error = t('admin_required_fields');
    } else {
        if (function_exists('sendEmail')) {
            $result = sendEmail($to, $subject, $message);
            if ($result) {
                $success = t('admin_email_sent');
                logActivity('email_sent', 'admin', $_SESSION['admin_id'], "Email sent to: $to");
            } else {
                $error = t('admin_email_error');
            }
        } else {
            $error = t('admin_email_error');
        }
    }
}

// Kullanıcı listesi
$users_stmt = $pdo->query("SELECT id, full_name, email FROM users ORDER BY full_name");
$users = $users_stmt->fetchAll();

require_once 'includes/header.php';
?>
<div class="content">
    <div class="page-header">
        <h1><i class="bi bi-envelope"></i> <?php echo t('admin_send_email'); ?></h1>
    </div>
    
    <?php if ($success): ?>
        <div class="alert alert-success" style="background: #10b981; color: white; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
            <?php echo $success; ?>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-danger" style="background: #ef4444; color: white; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
            <?php echo $error; ?>
        </div>
    <?php endif; ?>
    
    <div class="card">
        <form method="POST">
            <div style="margin-bottom: 20px;">
                <label><?php echo t('admin_email_to'); ?> *</label>
                <input type="email" name="to" required class="form-control" placeholder="user@example.com">
                <small style="color: #666; margin-top: 5px; display: block;">
                    <?php echo t('admin_or_select_user'); ?>:
                    <select onchange="if(this.value) document.querySelector('input[name=to]').value = this.value;" style="margin-left: 10px; padding: 5px; border-radius: 5px; border: 1px solid #ddd;">
                        <option value=""><?php echo t('admin_select_user'); ?></option>
                        <?php foreach ($users as $user): ?>
                            <option value="<?php echo htmlspecialchars($user['email']); ?>">
                                <?php echo htmlspecialchars($user['full_name']); ?> (<?php echo htmlspecialchars($user['email']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </small>
            </div>
            
            <div style="margin-bottom: 20px;">
                <label><?php echo t('admin_email_subject'); ?> *</label>
                <input type="text" name="subject" required class="form-control" placeholder="<?php echo t('admin_email_subject_placeholder'); ?>">
            </div>
            
            <div style="margin-bottom: 20px;">
                <label><?php echo t('admin_email_message'); ?> *</label>
                <textarea name="message" required rows="10" class="form-control" placeholder="<?php echo t('admin_email_message_placeholder'); ?>"></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-send"></i> <?php echo t('admin_send'); ?>
            </button>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

