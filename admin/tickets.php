<?php
require_once '../config.php';
require_once '../includes/languages.php';

// Dil ayarla
$current_lang = getCurrentLanguage();

if (!isLoggedIn()) {
    redirect('login.php');
}

$admin_id = $_SESSION['admin_id'];
$page_title = t('admin_tickets_title');

// Ticket ID varsa detay göster
$ticket_id = $_GET['id'] ?? 0;
$error = '';
$success = '';

if ($ticket_id > 0) {
    // Ticket detayı
    $stmt = $pdo->prepare("
        SELECT t.*, u.full_name, u.email, u.username 
        FROM tickets t 
        LEFT JOIN users u ON t.user_id = u.id 
        WHERE t.id = ?
    ");
    $stmt->execute([$ticket_id]);
    $ticket = $stmt->fetch();
    
    if (!$ticket) {
        redirect('tickets.php');
    }
    
    // Durum güncelleme
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
        $new_status = clean($_POST['status'] ?? '');
        if (in_array($new_status, ['open', 'in_progress', 'resolved', 'closed'])) {
            try {
                $stmt = $pdo->prepare("UPDATE tickets SET status = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$new_status, $ticket_id]);
                
                // Activity log
                if (function_exists('logActivity')) {
                    logActivity('ticket_status_changed', 'admin', $admin_id, "Ticket #{$ticket_id} status changed to {$new_status}");
                }
                
                // Notification
                if (function_exists('createNotification')) {
                    createNotification($ticket['user_id'], 'info', t('ticket_status_updated_title'), t('ticket_status_updated_message') . ': ' . t('ticket_status_' . $new_status));
                }
                
                $success = t('ticket_status_updated');
                redirect("tickets.php?id={$ticket_id}");
            } catch(PDOException $e) {
                $error = t('ticket_error_update');
            }
        }
    }
    
    // Yanıt gönderme
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply'])) {
        $reply_message = clean($_POST['reply_message'] ?? '');
        
        if (!empty($reply_message)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO ticket_replies (ticket_id, admin_id, message) VALUES (?, ?, ?)");
                $stmt->execute([$ticket_id, $admin_id, $reply_message]);
                
                // Ticket durumunu güncelle
                if ($ticket['status'] === 'open') {
                    $stmt = $pdo->prepare("UPDATE tickets SET status = 'in_progress', updated_at = NOW() WHERE id = ?");
                    $stmt->execute([$ticket_id]);
                } else {
                    $stmt = $pdo->prepare("UPDATE tickets SET updated_at = NOW() WHERE id = ?");
                    $stmt->execute([$ticket_id]);
                }
                
                // Activity log
                if (function_exists('logActivity')) {
                    logActivity('ticket_reply', 'admin', $admin_id, "Replied to ticket #{$ticket_id}");
                }
                
                // Notification
                if (function_exists('createNotification')) {
                    createNotification($ticket['user_id'], 'info', t('ticket_reply_received_title'), t('ticket_reply_received_message'));
                }
                
                $success = t('ticket_reply_sent');
                redirect("tickets.php?id={$ticket_id}");
            } catch(PDOException $e) {
                $error = t('ticket_error_reply');
            }
        }
    }
    
    // Yanıtları getir
    $stmt = $pdo->prepare("
        SELECT tr.*, 
               u.full_name as user_name, 
               a.username as admin_name
        FROM ticket_replies tr
        LEFT JOIN users u ON tr.user_id = u.id
        LEFT JOIN admins a ON tr.admin_id = a.id
        WHERE tr.ticket_id = ?
        ORDER BY tr.created_at ASC
    ");
    $stmt->execute([$ticket_id]);
    $replies = $stmt->fetchAll();
} else {
    // Ticket listesi
    $status_filter = $_GET['status'] ?? 'all';
    $priority_filter = $_GET['priority'] ?? 'all';
    $search = $_GET['search'] ?? '';
    $user_filter = $_GET['user_id'] ?? '';
    
    $where = "1=1";
    $params = [];
    
    if ($status_filter !== 'all') {
        $where .= " AND t.status = ?";
        $params[] = $status_filter;
    }
    
    if ($priority_filter !== 'all') {
        $where .= " AND t.priority = ?";
        $params[] = $priority_filter;
    }
    
    if (!empty($user_filter)) {
        $where .= " AND t.user_id = ?";
        $params[] = $user_filter;
    }
    
    if (!empty($search)) {
        $where .= " AND (t.subject LIKE ? OR t.message LIKE ? OR u.full_name LIKE ? OR u.email LIKE ?)";
        $search_param = "%{$search}%";
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
    }
    
    $stmt = $pdo->prepare("
        SELECT t.*, 
               u.full_name, 
               u.email,
               (SELECT COUNT(*) FROM ticket_replies WHERE ticket_id = t.id) as reply_count,
               (SELECT MAX(created_at) FROM ticket_replies WHERE ticket_id = t.id) as last_reply
        FROM tickets t
        LEFT JOIN users u ON t.user_id = u.id
        WHERE {$where}
        ORDER BY 
            CASE t.priority
                WHEN 'urgent' THEN 1
                WHEN 'high' THEN 2
                WHEN 'medium' THEN 3
                WHEN 'low' THEN 4
            END,
            t.created_at DESC
    ");
    $stmt->execute($params);
    $tickets = $stmt->fetchAll();
    
    // Kullanıcı listesi (filtre için)
    $stmt = $pdo->query("SELECT id, full_name, email, username FROM users ORDER BY full_name");
    $users = $stmt->fetchAll();
}

require_once 'includes/header.php';
?>

    <style>
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .page-title {
            font-size: 1.8em;
            color: #333;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .filters-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            margin-bottom: 25px;
        }
        
        .filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        
        .filter-group label {
            font-weight: 600;
            color: #333;
            font-size: 0.9em;
        }
        
        .filter-group input,
        .filter-group select {
            padding: 10px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1em;
        }
        
        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .tickets-table {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            overflow: hidden;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        thead {
            background: #f8f9fa;
        }
        
        th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #333;
            border-bottom: 2px solid #e2e8f0;
        }
        
        td {
            padding: 15px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        tr:hover {
            background: #f9fafb;
        }
        
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
            display: inline-block;
        }
        
        .status-badge.open { background: #dbeafe; color: #1e40af; }
        .status-badge.in_progress { background: #fef3c7; color: #92400e; }
        .status-badge.resolved { background: #d1fae5; color: #065f46; }
        .status-badge.closed { background: #e5e7eb; color: #374151; }
        
        .priority-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
            display: inline-block;
        }
        
        .priority-badge.low { background: #d1fae5; color: #065f46; }
        .priority-badge.medium { background: #dbeafe; color: #1e40af; }
        .priority-badge.high { background: #fef3c7; color: #92400e; }
        .priority-badge.urgent { background: #fee2e2; color: #991b1b; }
        
        .btn {
            padding: 8px 15px;
            border: none;
            border-radius: 6px;
            font-size: 0.9em;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        .btn-primary:hover {
            background: #5568d3;
        }
        
        .btn-sm {
            padding: 5px 10px;
            font-size: 0.85em;
        }
        
        /* Ticket Detail Styles */
        .ticket-detail-card {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            margin-bottom: 25px;
        }
        
        .ticket-detail-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f0f0f0;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .ticket-detail-title {
            font-size: 1.5em;
            font-weight: 600;
            color: #333;
        }
        
        .ticket-user-info {
            background: #f9fafb;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .ticket-user-info h4 {
            margin-bottom: 10px;
            color: #333;
        }
        
        .ticket-user-info p {
            margin: 5px 0;
            color: #666;
        }
        
        .ticket-detail-message {
            color: #333;
            line-height: 1.8;
            white-space: pre-wrap;
            margin-bottom: 25px;
        }
        
        .status-form {
            background: #f9fafb;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 25px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
        }
        
        .form-group select {
            width: 100%;
            max-width: 300px;
            padding: 10px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1em;
        }
        
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1em;
            font-family: inherit;
            min-height: 120px;
            resize: vertical;
        }
        
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .replies-section {
            margin-top: 30px;
        }
        
        .reply-item {
            background: #f9fafb;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 15px;
            border-left: 4px solid #667eea;
        }
        
        .reply-item.admin {
            background: #eff6ff;
            border-left-color: #3b82f6;
        }
        
        .reply-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .reply-author {
            font-weight: 600;
            color: #333;
        }
        
        .reply-date {
            font-size: 0.85em;
            color: #999;
        }
        
        .reply-message {
            color: #555;
            line-height: 1.7;
            white-space: pre-wrap;
        }
        
        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .success {
            background: #d1fae5;
            color: #065f46;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }
        
        .empty-state i {
            font-size: 4em;
            color: #ccc;
            margin-bottom: 20px;
        }
        
        @media (max-width: 768px) {
            .filters-grid {
                grid-template-columns: 1fr;
            }
            
            table {
                font-size: 0.9em;
            }
            
            th, td {
                padding: 10px 8px;
            }
        }
    </style>
    <div class="container">
        <?php if ($ticket_id > 0 && $ticket): ?>
            <!-- Ticket Detay -->
            <div class="page-header">
                <h1 class="page-title">
                    <i class="bi bi-ticket-perforated"></i>
                    <?php echo t('ticket_detail_title'); ?> #<?php echo $ticket_id; ?>
                </h1>
                <a href="tickets.php" class="btn btn-primary">
                    <i class="bi bi-arrow-left"></i> <?php echo t('tickets_back_to_list'); ?>
                </a>
            </div>
            
            <?php if ($error): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <div class="ticket-detail-card">
                <div class="ticket-detail-header">
                    <div>
                        <h2 class="ticket-detail-title"><?php echo htmlspecialchars($ticket['subject']); ?></h2>
                    </div>
                    <div style="display: flex; gap: 10px; align-items: center;">
                        <span class="status-badge <?php echo $ticket['status']; ?>">
                            <?php echo t('ticket_status_' . $ticket['status']); ?>
                        </span>
                        <span class="priority-badge <?php echo $ticket['priority']; ?>">
                            <?php echo t('ticket_priority_' . $ticket['priority']); ?>
                        </span>
                    </div>
                </div>
                
                <div class="ticket-user-info">
                    <h4><i class="bi bi-person"></i> <?php echo t('ticket_user_info'); ?></h4>
                    <p><strong><?php echo t('ticket_user_name'); ?>:</strong> <?php echo htmlspecialchars($ticket['full_name']); ?></p>
                    <p><strong><?php echo t('ticket_user_email'); ?>:</strong> <?php echo htmlspecialchars($ticket['email']); ?></p>
                    <p><strong><?php echo t('ticket_user_username'); ?>:</strong> <?php echo htmlspecialchars($ticket['username']); ?></p>
                </div>
                
                <div class="ticket-detail-message">
                    <?php echo nl2br(htmlspecialchars($ticket['message'])); ?>
                </div>
                
                <div style="font-size: 0.9em; color: #999;">
                    <i class="bi bi-calendar"></i> <?php echo t('ticket_created_at'); ?>: <?php echo date('d.m.Y H:i', strtotime($ticket['created_at'])); ?>
                </div>
            </div>
            
            <!-- Durum Güncelleme -->
            <div class="status-form">
                <h3 style="margin-bottom: 15px; color: #333;">
                    <i class="bi bi-gear"></i> <?php echo t('ticket_update_status'); ?>
                </h3>
                <form method="POST">
                    <div class="form-group">
                        <label for="status"><?php echo t('ticket_status'); ?></label>
                        <select id="status" name="status" required>
                            <option value="open" <?php echo $ticket['status'] === 'open' ? 'selected' : ''; ?>><?php echo t('ticket_status_open'); ?></option>
                            <option value="in_progress" <?php echo $ticket['status'] === 'in_progress' ? 'selected' : ''; ?>><?php echo t('ticket_status_in_progress'); ?></option>
                            <option value="resolved" <?php echo $ticket['status'] === 'resolved' ? 'selected' : ''; ?>><?php echo t('ticket_status_resolved'); ?></option>
                            <option value="closed" <?php echo $ticket['status'] === 'closed' ? 'selected' : ''; ?>><?php echo t('ticket_status_closed'); ?></option>
                        </select>
                    </div>
                    <button type="submit" name="update_status" class="btn btn-primary">
                        <i class="bi bi-check-circle"></i> <?php echo t('ticket_update'); ?>
                    </button>
                </form>
            </div>
            
            <!-- Yanıtlar -->
            <div class="replies-section">
                <h3 style="margin-bottom: 20px; color: #333;">
                    <i class="bi bi-chat-dots"></i> <?php echo t('ticket_replies'); ?> (<?php echo count($replies); ?>)
                </h3>
                
                <?php if (empty($replies)): ?>
                    <div class="empty-state">
                        <i class="bi bi-chat-left"></i>
                        <p><?php echo t('ticket_no_replies'); ?></p>
                    </div>
                <?php else: ?>
                    <?php foreach ($replies as $reply): ?>
                        <div class="reply-item <?php echo $reply['admin_name'] ? 'admin' : ''; ?>">
                            <div class="reply-header">
                                <div class="reply-author">
                                    <?php if ($reply['admin_name']): ?>
                                        <i class="bi bi-shield-check"></i> <?php echo htmlspecialchars($reply['admin_name']); ?> (<?php echo t('ticket_admin'); ?>)
                                    <?php else: ?>
                                        <i class="bi bi-person"></i> <?php echo htmlspecialchars($reply['user_name']); ?>
                                    <?php endif; ?>
                                </div>
                                <div class="reply-date">
                                    <?php echo date('d.m.Y H:i', strtotime($reply['created_at'])); ?>
                                </div>
                            </div>
                            <div class="reply-message">
                                <?php echo nl2br(htmlspecialchars($reply['message'])); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                
                <div class="status-form">
                    <h3 style="margin-bottom: 20px; color: #333;">
                        <i class="bi bi-reply"></i> <?php echo t('ticket_add_reply'); ?>
                    </h3>
                    <form method="POST">
                        <div class="form-group">
                            <label for="reply_message"><?php echo t('ticket_reply_message'); ?></label>
                            <textarea id="reply_message" name="reply_message" required placeholder="<?php echo t('ticket_reply_placeholder'); ?>"></textarea>
                        </div>
                        <button type="submit" name="reply" class="btn btn-primary">
                            <i class="bi bi-send"></i> <?php echo t('ticket_send_reply'); ?>
                        </button>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <!-- Ticket Listesi -->
            <div class="page-header">
                <h1 class="page-title">
                    <i class="bi bi-ticket-perforated"></i>
                    <?php echo t('admin_tickets_title'); ?>
                </h1>
            </div>
            
            <div class="filters-card">
                <form method="GET" class="filters-grid">
                    <div class="filter-group">
                        <label><?php echo t('ticket_filter_status'); ?></label>
                        <select name="status">
                            <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>><?php echo t('ticket_status_all'); ?></option>
                            <option value="open" <?php echo $status_filter === 'open' ? 'selected' : ''; ?>><?php echo t('ticket_status_open'); ?></option>
                            <option value="in_progress" <?php echo $status_filter === 'in_progress' ? 'selected' : ''; ?>><?php echo t('ticket_status_in_progress'); ?></option>
                            <option value="resolved" <?php echo $status_filter === 'resolved' ? 'selected' : ''; ?>><?php echo t('ticket_status_resolved'); ?></option>
                            <option value="closed" <?php echo $status_filter === 'closed' ? 'selected' : ''; ?>><?php echo t('ticket_status_closed'); ?></option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label><?php echo t('ticket_filter_priority'); ?></label>
                        <select name="priority">
                            <option value="all" <?php echo $priority_filter === 'all' ? 'selected' : ''; ?>><?php echo t('ticket_priority_all'); ?></option>
                            <option value="low" <?php echo $priority_filter === 'low' ? 'selected' : ''; ?>><?php echo t('ticket_priority_low'); ?></option>
                            <option value="medium" <?php echo $priority_filter === 'medium' ? 'selected' : ''; ?>><?php echo t('ticket_priority_medium'); ?></option>
                            <option value="high" <?php echo $priority_filter === 'high' ? 'selected' : ''; ?>><?php echo t('ticket_priority_high'); ?></option>
                            <option value="urgent" <?php echo $priority_filter === 'urgent' ? 'selected' : ''; ?>><?php echo t('ticket_priority_urgent'); ?></option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label><?php echo t('ticket_filter_user'); ?></label>
                        <select name="user_id">
                            <option value=""><?php echo t('ticket_user_all'); ?></option>
                            <?php foreach ($users as $user): ?>
                                <option value="<?php echo $user['id']; ?>" <?php echo $user_filter == $user['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($user['full_name'] . ' (' . $user['email'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label><?php echo t('ticket_search'); ?></label>
                        <input type="text" name="search" placeholder="<?php echo t('ticket_search_placeholder'); ?>" value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="filter-group" style="align-items: flex-end;">
                        <button type="submit" class="btn btn-primary" style="width: 100%;">
                            <i class="bi bi-funnel"></i> <?php echo t('common_filter'); ?>
                        </button>
                    </div>
                </form>
            </div>
            
            <?php if (empty($tickets)): ?>
                <div class="empty-state">
                    <i class="bi bi-inbox"></i>
                    <h3><?php echo t('tickets_empty'); ?></h3>
                    <p><?php echo t('tickets_empty_desc'); ?></p>
                </div>
            <?php else: ?>
                <div class="tickets-table">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th><?php echo t('ticket_subject'); ?></th>
                                <th><?php echo t('ticket_user'); ?></th>
                                <th><?php echo t('ticket_status'); ?></th>
                                <th><?php echo t('ticket_priority'); ?></th>
                                <th><?php echo t('ticket_replies'); ?></th>
                                <th><?php echo t('ticket_created_at'); ?></th>
                                <th><?php echo t('common_actions'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tickets as $t): ?>
                                <tr>
                                    <td>#<?php echo $t['id']; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($t['subject']); ?></strong>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars($t['full_name'] ?? 'N/A'); ?><br>
                                        <small style="color: #999;"><?php echo htmlspecialchars($t['email'] ?? ''); ?></small>
                                    </td>
                                    <td>
                                        <span class="status-badge <?php echo $t['status']; ?>">
                                            <?php echo t('ticket_status_' . $t['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="priority-badge <?php echo $t['priority']; ?>">
                                            <?php echo t('ticket_priority_' . $t['priority']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo $t['reply_count']; ?></td>
                                    <td><?php echo date('d.m.Y H:i', strtotime($t['created_at'])); ?></td>
                                    <td>
                                        <a href="tickets.php?id=<?php echo $t['id']; ?>" class="btn btn-primary btn-sm">
                                            <i class="bi bi-eye"></i> <?php echo t('common_view'); ?>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
<?php require_once 'includes/footer.php'; ?>

