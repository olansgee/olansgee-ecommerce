<?php
// user_footer.php
?>
            </div> <!-- Close container div -->
        </main>
    </div> <!-- Close user-container -->

    <footer class="user-footer">
        <div class="footer-content">
            <div class="footer-section">
                <div class="footer-logo">
                    <i class="fas fa-store"></i>
                    <span><?php echo SITE_NAME; ?></span>
                </div>
                <p>Your trusted platform for shopping and services</p>
                <div class="social-links">
                    <a href="#" class="social-link" title="Facebook"><i class="fab fa-facebook"></i></a>
                    <a href="#" class="social-link" title="Twitter"><i class="fab fa-twitter"></i></a>
                    <a href="#" class="social-link" title="Instagram"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="social-link" title="WhatsApp"><i class="fab fa-whatsapp"></i></a>
                </div>
            </div>
            
            <div class="footer-section">
                <h4>Quick Links</h4>
                <ul>
                    <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="orders.php"><i class="fas fa-shopping-bag"></i> My Orders</a></li>
                    <li><a href="profile.php"><i class="fas fa-user-edit"></i> My Profile</a></li>
                    <li><a href="../products.php"><i class="fas fa-box"></i> Shop Products</a></li>
                    <li><a href="../services.php"><i class="fas fa-concierge-bell"></i> Browse Services</a></li>
                </ul>
            </div>
            
            <div class="footer-section">
                <h4>Customer Support</h4>
                <ul>
                    <li><a href="#"><i class="fas fa-question-circle"></i> Help Center</a></li>
                    <li><a href="#"><i class="fas fa-shipping-fast"></i> Track Order</a></li>
                    <li><a href="#"><i class="fas fa-undo"></i> Returns & Refunds</a></li>
                    <li><a href="#"><i class="fas fa-phone"></i> Contact Support</a></li>
                    <li><a href="#"><i class="fas fa-comments"></i> Live Chat</a></li>
                </ul>
            </div>
            
            <div class="footer-section">
                <h4>Account Info</h4>
                <div class="system-info">
                    <div class="info-item">
                        <i class="fas fa-user"></i>
                        <span>User: <strong><?php echo $_SESSION['user_name']; ?></strong></span>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-envelope"></i>
                        <span>Email: <?php echo $_SESSION['user_email']; ?></span>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-shopping-bag"></i>
                        <span>Orders: <?php echo $order_count; ?> placed</span>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-money-bill-wave"></i>
                        <span>Total spent: ₦<?php echo number_format($total_spent, 2); ?></span>
                    </div>
                    <?php if ($is_provider): ?>
                    <div class="info-item">
                        <i class="fas fa-briefcase"></i>
                        <span>Status: Service Provider</span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="footer-bottom">
            <div class="footer-copyright">
                <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?> - User Panel</p>
                <p class="member-since">Member since: <?php echo date('M Y', strtotime($_SESSION['user_created_at'] ?? 'now')); ?></p>
            </div>
            <div class="footer-actions">
                <button onclick="window.print()" class="footer-btn" title="Print Page">
                    <i class="fas fa-print"></i>
                </button>
                <button onclick="toggleDarkMode()" class="footer-btn" title="Toggle Dark Mode">
                    <i class="fas fa-moon"></i>
                </button>
                <button onclick="scrollToTop()" class="footer-btn" title="Scroll to Top">
                    <i class="fas fa-arrow-up"></i>
                </button>
                <button onclick="refreshPage()" class="footer-btn" title="Refresh Page">
                    <i class="fas fa-sync-alt"></i>
                </button>
                <a href="../index.php" class="footer-btn" title="Visit Store">
                    <i class="fas fa-store"></i>
                </a>
            </div>
        </div>
    </footer>

    <!-- Back to Top Button -->
    <button class="back-to-top" onclick="scrollToTop()">
        <i class="fas fa-arrow-up"></i>
    </button>

    <!-- Quick Support Modal -->
    <div id="supportModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>💬 Quick Support</h3>
                <button class="modal-close" onclick="closeModal('supportModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <p>How can we help you today?</p>
                <div class="support-options">
                    <button onclick="openChatSupport()" class="support-option">
                        <i class="fas fa-comments"></i>
                        <span>Live Chat</span>
                    </button>
                    <button onclick="openEmailSupport()" class="support-option">
                        <i class="fas fa-envelope"></i>
                        <span>Email Support</span>
                    </button>
                    <button onclick="openPhoneSupport()" class="support-option">
                        <i class="fas fa-phone"></i>
                        <span>Call Support</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
    // Toggle sidebar on mobile
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        sidebar.classList.toggle('open');
    }

    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', function(event) {
        const sidebar = document.getElementById('sidebar');
        const toggleBtn = document.querySelector('.menu-toggle');
        
        if (window.innerWidth <= 1024 && 
            !sidebar.contains(event.target) && 
            !toggleBtn.contains(event.target) &&
            sidebar.classList.contains('open')) {
            sidebar.classList.remove('open');
        }
    });

    // Dark mode toggle
    function toggleDarkMode() {
        document.body.classList.toggle('dark-mode');
        localStorage.setItem('darkMode', document.body.classList.contains('dark-mode'));
        showNotification('Dark mode ' + (document.body.classList.contains('dark-mode') ? 'enabled' : 'disabled'));
    }

    // Check for saved dark mode preference
    if (localStorage.getItem('darkMode') === 'true') {
        document.body.classList.add('dark-mode');
    }

    // Scroll to top function
    function scrollToTop() {
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    }

    // Refresh page
    function refreshPage() {
        window.location.reload();
    }

    // Show/hide back to top button
    window.addEventListener('scroll', function() {
        const backToTop = document.querySelector('.back-to-top');
        if (window.scrollY > 300) {
            backToTop.style.display = 'block';
        } else {
            backToTop.style.display = 'none';
        }
    });

    // Modal functions
    function openSupportModal() {
        document.getElementById('supportModal').style.display = 'block';
    }

    function closeModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
    }

    // Close modal when clicking outside
    window.addEventListener('click', function(event) {
        const modals = document.querySelectorAll('.modal');
        modals.forEach(modal => {
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        });
    });

    // Support functions
    function openChatSupport() {
        alert('Live chat support would open here. This feature requires integration with a chat service.');
    }

    function openEmailSupport() {
        window.location.href = 'mailto:support@olansgee.com?subject=Support%20Request&body=Hello%20Support%20Team,';
    }

    function openPhoneSupport() {
        alert('Please call: +234 812 345 6789\nAvailable 24/7 for customer support');
    }

    // Auto-hide alerts
    document.addEventListener('DOMContentLoaded', function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            setTimeout(() => {
                alert.style.opacity = '0';
                alert.style.transition = 'opacity 0.5s ease-in-out';
                setTimeout(() => alert.remove(), 500);
            }, 5000);
        });

        // Initialize tooltips
        const tooltips = document.querySelectorAll('[title]');
        tooltips.forEach(element => {
            element.addEventListener('mouseenter', showTooltip);
            element.addEventListener('mouseleave', hideTooltip);
        });

        // Start session timer
        startSessionTimer();
    });

    // Session timer
    function startSessionTimer() {
        const startTime = new Date();
        setInterval(() => {
            const now = new Date();
            const diff = now - startTime;
            const hours = Math.floor(diff / 3600000);
            const minutes = Math.floor((diff % 3600000) / 60000);
            document.querySelector('.session-time').textContent = 
                `Session: ${hours}h ${minutes}m`;
        }, 60000);
    }

    // Tooltip functionality
    function showTooltip(e) {
        const tooltipText = this.getAttribute('title');
        const tooltip = document.createElement('div');
        tooltip.className = 'custom-tooltip';
        tooltip.textContent = tooltipText;
        
        document.body.appendChild(tooltip);
        
        const rect = this.getBoundingClientRect();
        tooltip.style.left = (rect.left + rect.width / 2 - tooltip.offsetWidth / 2) + 'px';
        tooltip.style.top = (rect.top - tooltip.offsetHeight - 10) + 'px';
        
        this._tooltip = tooltip;
    }

    function hideTooltip() {
        if (this._tooltip) {
            this._tooltip.remove();
            this._tooltip = null;
        }
    }

    // Notification system
    function showNotification(message, type = 'success') {
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <i class="fas fa-${type === 'success' ? 'check' : 'exclamation'}-circle"></i>
            <span>${message}</span>
            <button onclick="this.parentElement.remove()">&times;</button>
        `;
        
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.style.opacity = '0';
            notification.style.transition = 'opacity 0.5s';
            setTimeout(() => notification.remove(), 500);
        }, 3000);
    }

    // Quick keyboard shortcuts
    document.addEventListener('keydown', function(e) {
        // Ctrl + H for home
        if (e.ctrlKey && e.key === 'h') {
            e.preventDefault();
            window.location.href = 'dashboard.php';
        }
        // Ctrl + P for profile
        if (e.ctrlKey && e.key === 'p') {
            e.preventDefault();
            window.location.href = 'profile.php';
        }
        // Esc to close modals
        if (e.key === 'Escape') {
            closeModal('supportModal');
        }
    });

    // Auto-save form data
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('input', function() {
            const formData = new FormData(this);
            localStorage.setItem('formBackup', JSON.stringify(Object.fromEntries(formData)));
        });
        
        // Restore form data on page load
        const savedData = localStorage.getItem('formBackup');
        if (savedData) {
            const data = JSON.parse(savedData);
            Object.keys(data).forEach(key => {
                const input = form.querySelector(`[name="${key}"]`);
                if (input && input.type !== 'file') {
                    input.value = data[key];
                }
            });
        }
    });
    </script>

    <style>
    /* Footer Styles */
    .user-footer {
        background: linear-gradient(135deg, var(--dark-color) 0%, #1976D2 100%);
        color: white;
        padding: 2rem;
        margin-left: var(--sidebar-width);
        transition: margin-left 0.3s ease;
        position: relative;
        z-index: 100;
    }

    .footer-content {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 2rem;
        margin-bottom: 2rem;
        max-width: 1200px;
        margin: 0 auto 2rem;
    }

    .footer-logo {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 1.5rem;
        font-weight: 700;
        margin-bottom: 1rem;
    }

    .footer-logo i {
        color: var(--accent-color);
        font-size: 2rem;
    }

    .footer-section p {
        color: rgba(255,255,255,0.8);
        line-height: 1.6;
        margin-bottom: 1.5rem;
    }

    .social-links {
        display: flex;
        gap: 0.75rem;
    }

    .social-link {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        background: rgba(255,255,255,0.1);
        color: white;
        border-radius: 50%;
        text-decoration: none;
        transition: all 0.3s ease;
    }

    .social-link:hover {
        background: var(--accent-color);
        transform: translateY(-2px);
    }

    .footer-section h4 {
        color: var(--accent-color);
        margin-bottom: 1rem;
        font-size: 1.1rem;
        font-weight: 600;
    }

    .footer-section ul {
        list-style: none;
    }

    .footer-section ul li {
        margin-bottom: 0.75rem;
    }

    .footer-section ul a {
        color: rgba(255,255,255,0.8);
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 0.75rem;
        transition: all 0.3s ease;
        padding: 0.5rem 0;
    }

    .footer-section ul a:hover {
        color: var(--accent-color);
        transform: translateX(5px);
    }

    .system-info {
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
    }

    .info-item {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        color: rgba(255,255,255,0.8);
        padding: 0.5rem 0;
    }

    .info-item i {
        width: 16px;
        color: var(--accent-color);
        font-size: 0.9rem;
    }

    .footer-bottom {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding-top: 1.5rem;
        border-top: 1px solid rgba(255,255,255,0.1);
        flex-wrap: wrap;
        gap: 1rem;
        max-width: 1200px;
        margin: 0 auto;
    }

    .footer-copyright {
        display: flex;
        align-items: center;
        gap: 1rem;
        flex-wrap: wrap;
    }

    .member-since {
        background: rgba(255,255,255,0.1);
        padding: 0.25rem 0.75rem;
        border-radius: 15px;
        font-size: 0.8rem;
    }

    .footer-actions {
        display: flex;
        gap: 0.5rem;
    }

    .footer-btn {
        background: rgba(255,255,255,0.1);
        color: white;
        border: 1px solid rgba(255,255,255,0.2);
        padding: 0.75rem;
        border-radius: 8px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.3s ease;
        width: 45px;
        height: 45px;
        text-decoration: none;
    }

    .footer-btn:hover {
        background: rgba(255,255,255,0.2);
        transform: translateY(-2px);
    }

    /* Modal Styles */
    .modal {
        display: none;
        position: fixed;
        z-index: 10000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.5);
        backdrop-filter: blur(5px);
    }

    .modal-content {
        background-color: white;
        margin: 15% auto;
        padding: 0;
        border-radius: 12px;
        width: 90%;
        max-width: 400px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.3);
        animation: modalSlideIn 0.3s ease;
    }

    .modal-header {
        padding: 1.5rem;
        border-bottom: 1px solid #e9ecef;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .modal-header h3 {
        margin: 0;
        color: var(--dark-color);
    }

    .modal-close {
        background: none;
        border: none;
        font-size: 1.2rem;
        cursor: pointer;
        color: #6c757d;
        transition: color 0.3s ease;
    }

    .modal-close:hover {
        color: var(--danger-color);
    }

    .modal-body {
        padding: 1.5rem;
    }

    .support-options {
        display: grid;
        gap: 1rem;
        margin-top: 1rem;
    }

    .support-option {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 1rem;
        background: #f8f9fa;
        border: 2px solid #e9ecef;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.3s ease;
        text-align: left;
    }

    .support-option:hover {
        background: var(--primary-color);
        color: white;
        transform: translateY(-2px);
    }

    .support-option i {
        font-size: 1.5rem;
    }

    /* Back to Top Button */
    .back-to-top {
        position: fixed;
        bottom: 30px;
        right: 30px;
        width: 50px;
        height: 50px;
        background: var(--primary-color);
        color: white;
        border: none;
        border-radius: 50%;
        cursor: pointer;
        display: none;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        transition: all 0.3s ease;
        z-index: 1000;
    }

    .back-to-top:hover {
        background: var(--secondary-color);
        transform: translateY(-3px);
    }

    /* Dark Mode */
    .dark-mode .user-footer {
        background: linear-gradient(135deg, #1a1a1a 0%, #2d3748 100%);
    }

    /* Responsive Design */
    @media (max-width: 1024px) {
        .user-footer {
            margin-left: 0;
        }
        
        .footer-content {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 768px) {
        .footer-content {
            grid-template-columns: 1fr;
            text-align: center;
        }
        
        .footer-logo {
            justify-content: center;
        }
        
        .social-links {
            justify-content: center;
        }
        
        .footer-bottom {
            flex-direction: column;
            text-align: center;
            gap: 1.5rem;
        }
        
        .footer-actions {
            justify-content: center;
        }
        
        .footer-section ul a {
            justify-content: center;
        }
        
        .info-item {
            justify-content: center;
        }
        
        .back-to-top {
            bottom: 20px;
            right: 20px;
            width: 45px;
            height: 45px;
        }
    }

    /* Animation Keyframes */
    @keyframes modalSlideIn {
        from {
            transform: translateY(-50px);
            opacity: 0;
        }
        to {
            transform: translateY(0);
            opacity: 1;
        }
    }

    @keyframes slideIn {
        from { 
            transform: translateX(100%); 
            opacity: 0; 
        }
        to { 
            transform: translateX(0); 
            opacity: 1; 
        }
    }

    /* Print Styles */
    @media print {
        .user-footer {
            display: none;
        }
        
        .back-to-top {
            display: none;
        }
    }
    </style>
</body>
</html>