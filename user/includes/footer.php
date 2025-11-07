    <?php if (!in_array(basename($_SERVER['PHP_SELF']), ['login.php', 'register.php', 'forgot-password.php', 'reset-password.php'])): ?>
    </div> <!-- Main Content End -->
    
    <script>
        // Sidebar Toggle (Mobile)
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('show');
        }
        
        // Dışarı tıklanınca sidebar'ı kapat (mobile)
        document.addEventListener('click', function(e) {
            const sidebar = document.getElementById('sidebar');
            const toggle = document.querySelector('.mobile-menu-toggle');
            if (window.innerWidth <= 768 && sidebar && toggle && !sidebar.contains(e.target) && !toggle.contains(e.target)) {
                sidebar.classList.remove('show');
            }
        });
        
        // Language Dropdown
        function toggleLangDropdown(event) {
            event.stopPropagation();
            const dropdown = document.getElementById('langDropdown');
            if (dropdown) {
                dropdown.classList.toggle('show');
            }
        }
        
        function toggleSidebarLangDropdown(event) {
            event.stopPropagation();
            const dropdown = document.getElementById('sidebarLangDropdown');
            if (dropdown) {
                dropdown.classList.toggle('show');
            }
        }
        
        // Dışarı tıklandığında dropdown'ları kapat
        document.addEventListener('click', function(event) {
            const dropdown = document.getElementById('langDropdown');
            const sidebarDropdown = document.getElementById('sidebarLangDropdown');
            const btn = event.target.closest('.lang-btn');
            const sidebarBtn = event.target.closest('.sidebar-lang-btn');
            
            if (dropdown && !btn && !dropdown.contains(event.target)) {
                dropdown.classList.remove('show');
            }
            
            if (sidebarDropdown && !sidebarBtn && !sidebarDropdown.contains(event.target)) {
                sidebarDropdown.classList.remove('show');
            }
        });
        
        // Bildirimler
        function toggleNotifications() {
            const menu = document.getElementById('notificationsMenu');
            menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
        }
        
        function markAsRead(id) {
            fetch('api/mark-notification-read.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'id=' + id
            }).then(() => {
                document.querySelector(`.notification-item[data-id="${id}"]`).remove();
                updateNotificationBadge();
            });
        }
        
        function markAllRead() {
            fetch('api/mark-all-notifications-read.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' }
            }).then(() => {
                location.reload();
            });
        }
        
        function updateNotificationBadge() {
            const count = document.querySelectorAll('.notification-item').length;
            const badge = document.querySelector('.notification-badge');
            if (count === 0) {
                if (badge) badge.remove();
            } else {
                if (badge) badge.textContent = count;
            }
        }
        
        // Dışarı tıklanınca bildirim menüsünü kapat
        document.addEventListener('click', function(e) {
            const menu = document.getElementById('notificationsMenu');
            const btn = document.querySelector('.notifications-dropdown button');
            if (menu && btn && !menu.contains(e.target) && !btn.contains(e.target)) {
                menu.style.display = 'none';
            }
        });
    </script>
    <?php endif; ?>
</body>
</html>

