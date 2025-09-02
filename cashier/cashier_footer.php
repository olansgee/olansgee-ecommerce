<?php
// cashier_footer.php
?>
            </div> <!-- Close container div -->
        </main>
    </div> <!-- Close cashier-container -->

    <footer class="cashier-footer">
        <div class="footer-content">
            <div class="footer-section">
                <div class="footer-logo">
                    <i class="fas fa-cash-register"></i>
                    <span><?php echo SITE_NAME; ?></span>
                </div>
                <p>Professional Point of Sale system for efficient sales management</p>
                <div class="social-links">
                    <a href="#" class="social-link" title="Facebook"><i class="fab fa-facebook"></i></a>
                    <a href="#" class="social-link" title="Twitter"><i class="fab fa-twitter"></i></a>
                    <a href="#" class="social-link" title="Instagram"><i class="fab fa-instagram"></i></a>
                </div>
            </div>
            
            <div class="footer-section">
                <h4>Quick Access</h4>
                <ul>
                    <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="pos.php"><i class="fas fa-shopping-cart"></i> POS System</a></li>
                    <li><a href="transactions.php"><i class="fas fa-receipt"></i> Transactions</a></li>
                    <li><a href="../index.php"><i class="fas fa-store"></i> Visit Store</a></li>
                </ul>
            </div>
            
            <div class="footer-section">
                <h4>Support</h4>
                <ul>
                    <li><a href="#"><i class="fas fa-question-circle"></i> Help Center</a></li>
                    <li><a href="#"><i class="fas fa-phone"></i> Contact Manager</a></li>
                    <li><a href="#"><i class="fas fa-bug"></i> Report Issue</a></li>
                </ul>
            </div>
            
            <div class="footer-section">
                <h4>Cashier Info</h4>
                <div class="system-info">
                    <div class="info-item">
                        <i class="fas fa-user-tie"></i>
                        <span>Cashier: <strong><?php echo $_SESSION['user_name']; ?></strong></span>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-clock"></i>
                        <span>Login: <?php echo date('H:i'); ?></span>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-shopping-bag"></i>
                        <span>Today's Sales: <?php echo $today_sales; ?></span>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-money-bill-wave"></i>
                        <span>Revenue: ₦<?php echo number_format($today_revenue, 2); ?></span>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="footer-bottom">
            <div class="footer-copyright">
                <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?> - Cashier Panel</p>
                <p class="session-time">Session started: <?php echo date('M j, H:i'); ?></p>
            </div>
            <div class="footer-actions">
                <button onclick="window.print()" class="footer-btn" title="Print">
                    <i class="fas fa-print"></i>
                </button>
                <button onclick="openQuickSale()" class="footer-btn" title="Quick Sale">
                    <i class="fas fa-bolt"></i>
                </button>
                <button onclick="refreshPage()" class="footer-btn" title="Refresh">
                    <i class="fas fa-sync-alt"></i>
                </button>
                <button onclick="scrollToTop()" class="footer-btn" title="Scroll to Top">
                    <i class="fas fa-arrow-up"></i>
                </button>
            </div>
        </div>
    </footer>

    <!-- Back to Top Button -->
    <button class="back-to-top" onclick="scrollToTop()">
        <i class="fas fa-arrow-up"></i>
    </button>

    <!-- Quick Sale Modal -->
    <div id="quickSaleModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>⚡ Quick Sale</h3>
                <button class="modal-close" onclick="closeModal('quickSaleModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <p>Redirecting to POS system for a new sale...</p>
            </div>
            <div class="modal-footer">
                <button onclick="closeModal('quickSaleModal')" class="btn-secondary">Cancel</button>
                <button onclick="location.href='pos.php'" class="btn-primary">Go to POS</button>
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
    function openQuickSale() {
        document.getElementById('quickSaleModal').style.display = 'block';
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
        // Ctrl + N for new sale
        if (e.ctrlKey && e.key === 'n') {
            e.preventDefault();
            openQuickSale();
        }
        // Ctrl + R for refresh
        if (e.ctrlKey && e.key === 'r') {
            e.preventDefault();
            refreshPage();
        }
        // Esc to close modals
        if (e.key === 'Escape') {
            closeModal('quickSaleModal');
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
                if (input) input.value = data[key];
            });
        }
    });
    </script>

    <style>
    /* Footer Styles */
    .cashier-footer {
        background: linear-gradient(135deg, var(--dark-color) 0%, #388E3C 100%);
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

    .session-time {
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

    .modal-footer {
        padding: 1rem 1.5rem;
        border-top: 1px solid #e9ecef;
        display: flex;
        justify-content: flex-end;
        gap: 1rem;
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

    /* Responsive Design */
    @media (max-width: 1024px) {
        .cashier-footer {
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
        .cashier-footer {
            display: none;
        }
        
        .back-to-top {
            display: none;
        }
    }
    </style>
</body>
</html>