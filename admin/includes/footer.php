        </div>
    </div>
    
    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
        }
        
        function toggleLangDropdown(event) {
            event.stopPropagation();
            const dropdown = document.getElementById('langDropdown');
            dropdown.classList.toggle('show');
        }
        
        // Dışarı tıklandığında dropdown'ı kapat
        document.addEventListener('click', function(event) {
            const dropdown = document.getElementById('langDropdown');
            const btn = event.target.closest('.lang-btn');
            if (!btn && !dropdown.contains(event.target)) {
                dropdown.classList.remove('show');
            }
        });
        
        // Sayfa yüklendiğinde sidebar'ı kapat (mobile)
        if (window.innerWidth <= 768) {
            document.getElementById('sidebar').classList.remove('show');
        }
        
        // Ekran boyutu değiştiğinde
        window.addEventListener('resize', function() {
            if (window.innerWidth > 768) {
                document.getElementById('sidebar').classList.remove('show');
                document.getElementById('sidebarOverlay').classList.remove('show');
            }
        });
    </script>
</body>
</html>

