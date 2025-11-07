<?php
require_once '../config.php';
require_once '../includes/languages.php';

// Dil ayarla
$current_lang = getCurrentLanguage();

if (!isUserLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];
$page_title = t('tickets_title');

// Ticket ID varsa detay göster
$ticket_id = $_GET['id'] ?? 0;
$reply_message = '';

if ($ticket_id > 0) {
    // Ticket detayı
    $stmt = $pdo->prepare("SELECT t.*, u.full_name, u.email FROM tickets t LEFT JOIN users u ON t.user_id = u.id WHERE t.id = ? AND t.user_id = ?");
    $stmt->execute([$ticket_id, $user_id]);
    $ticket = $stmt->fetch();
    
    if (!$ticket) {
        redirect('tickets.php');
    }
    
    // Yanıt gönderme
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply'])) {
        $reply_message = clean($_POST['reply_message'] ?? '');
        
        if (!empty($reply_message)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO ticket_replies (ticket_id, user_id, message) VALUES (?, ?, ?)");
                $stmt->execute([$ticket_id, $user_id, $reply_message]);
                
                // Ticket durumunu güncelle
                if ($ticket['status'] === 'resolved' || $ticket['status'] === 'closed') {
                    $stmt = $pdo->prepare("UPDATE tickets SET status = 'open', updated_at = NOW() WHERE id = ?");
                    $stmt->execute([$ticket_id]);
                } else {
                    $stmt = $pdo->prepare("UPDATE tickets SET updated_at = NOW() WHERE id = ?");
                    $stmt->execute([$ticket_id]);
                }
                
                // Activity log
                if (function_exists('logActivity')) {
                    logActivity('ticket_reply', 'user', $user_id, "Replied to ticket #{$ticket_id}");
                }
                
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
    $search = $_GET['search'] ?? '';
    
    $where = "t.user_id = ?";
    $params = [$user_id];
    
    if ($status_filter !== 'all') {
        $where .= " AND t.status = ?";
        $params[] = $status_filter;
    }
    
    if (!empty($search)) {
        $where .= " AND (t.subject LIKE ? OR t.message LIKE ?)";
        $search_param = "%{$search}%";
        $params[] = $search_param;
        $params[] = $search_param;
    }
    
    $stmt = $pdo->prepare("
        SELECT t.*, 
               (SELECT COUNT(*) FROM ticket_replies WHERE ticket_id = t.id) as reply_count,
               (SELECT MAX(created_at) FROM ticket_replies WHERE ticket_id = t.id) as last_reply
        FROM tickets t
        WHERE {$where}
        ORDER BY t.created_at DESC
    ");
    $stmt->execute($params);
    $tickets = $stmt->fetchAll();
}

require_once 'includes/header.php';
?>

    <style>
        .container {
            max-width: 1200px;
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
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-size: 0.95em;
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
        
        .filters-card {
            background: white;
            padding: 20px;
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
        
        .tickets-grid {
            display: grid;
            gap: 20px;
        }
        
        .ticket-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            transition: transform 0.2s, box-shadow 0.2s;
            cursor: pointer;
        }
        
        .ticket-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.12);
        }
        
        .ticket-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
            gap: 15px;
        }
        
        .ticket-title {
            font-size: 1.2em;
            font-weight: 600;
            color: #333;
            flex: 1;
        }
        
        .ticket-meta {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            font-size: 0.9em;
            color: #666;
        }
        
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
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
        }
        
        .priority-badge.low { background: #d1fae5; color: #065f46; }
        .priority-badge.medium { background: #dbeafe; color: #1e40af; }
        .priority-badge.high { background: #fef3c7; color: #92400e; }
        .priority-badge.urgent { background: #fee2e2; color: #991b1b; }
        
        .ticket-preview {
            color: #666;
            margin-bottom: 15px;
            line-height: 1.6;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .ticket-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.85em;
            color: #999;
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
        
        .ticket-detail-info {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }
        
        .ticket-detail-message {
            color: #333;
            line-height: 1.8;
            white-space: pre-wrap;
            margin-bottom: 25px;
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
        
        .reply-form {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            margin-top: 25px;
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
        
        .empty-state h3 {
            color: #333;
            font-size: 1.5em;
            margin-bottom: 10px;
        }
        
        .empty-state p {
            color: #666;
            margin-bottom: 20px;
        }
        
        @media (max-width: 768px) {
            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .filters-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
    <div class="container">
        <?php if ($ticket_id > 0 && $ticket): ?>
            <!-- Ticket Detay -->
            <div class="page-header">
                <h1 class="page-title">
                    <i class="bi bi-ticket-perforated"></i>
                    <?php echo t('ticket_detail_title'); ?>
                </h1>
                <a href="tickets.php" class="btn btn-primary">
                    <i class="bi bi-arrow-left"></i> <?php echo t('tickets_back_to_list'); ?>
                </a>
            </div>
            
            <div class="ticket-detail-card">
                <div class="ticket-detail-header">
                    <div>
                        <h2 class="ticket-detail-title"><?php echo htmlspecialchars($ticket['subject']); ?></h2>
                    </div>
                    <div class="ticket-detail-info">
                        <span class="status-badge <?php echo $ticket['status']; ?>">
                            <?php echo t('ticket_status_' . $ticket['status']); ?>
                        </span>
                        <span class="priority-badge <?php echo $ticket['priority']; ?>">
                            <?php echo t('ticket_priority_' . $ticket['priority']); ?>
                        </span>
                    </div>
                </div>
                
                <div class="ticket-detail-message">
                    <?php echo nl2br(htmlspecialchars($ticket['message'])); ?>
                </div>
                
                <div style="font-size: 0.9em; color: #999;">
                    <i class="bi bi-calendar"></i> <?php echo t('ticket_created_at'); ?>: <?php echo date('d.m.Y H:i', strtotime($ticket['created_at'])); ?>
                </div>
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
                
                <?php if ($ticket['status'] !== 'closed'): ?>
                <div class="reply-form">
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
                <?php endif; ?>
            </div>
        <?php else: ?>
            <!-- Ticket Listesi -->
            <div class="page-header">
                <h1 class="page-title">
                    <i class="bi bi-ticket-perforated"></i>
                    <?php echo t('tickets_title'); ?>
                </h1>
                <a href="create-ticket.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> <?php echo t('ticket_create_new'); ?>
                </a>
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
                    <a href="create-ticket.php" class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> <?php echo t('ticket_create_new'); ?>
                    </a>
                </div>
            <?php else: ?>
                <div class="tickets-grid">
                    <?php foreach ($tickets as $ticket): ?>
                        <div class="ticket-card" onclick="window.location.href='tickets.php?id=<?php echo $ticket['id']; ?>'">
                            <div class="ticket-header">
                                <div class="ticket-title"><?php echo htmlspecialchars($ticket['subject']); ?></div>
                                <div class="ticket-meta">
                                    <span class="status-badge <?php echo $ticket['status']; ?>">
                                        <?php echo t('ticket_status_' . $ticket['status']); ?>
                                    </span>
                                    <span class="priority-badge <?php echo $ticket['priority']; ?>">
                                        <?php echo t('ticket_priority_' . $ticket['priority']); ?>
                                    </span>
                                </div>
                            </div>
                            <div class="ticket-preview">
                                <?php echo htmlspecialchars(substr($ticket['message'], 0, 150)); ?><?php echo strlen($ticket['message']) > 150 ? '...' : ''; ?>
                            </div>
                            <div class="ticket-footer">
                                <span>
                                    <i class="bi bi-calendar"></i> <?php echo date('d.m.Y H:i', strtotime($ticket['created_at'])); ?>
                                </span>
                                <span>
                                    <i class="bi bi-chat"></i> <?php echo $ticket['reply_count']; ?> <?php echo t('ticket_replies'); ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
<?php require_once 'includes/footer.php'; ?>

