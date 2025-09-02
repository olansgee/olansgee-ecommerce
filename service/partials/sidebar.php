<?php
// This file should be included in other service pages
// Make sure $user_data and $provider_data are available in the including file
?>
<nav id="sidebar" class="col-md-3 col-lg-2 d-md-block bg-dark sidebar">
    <div class="position-sticky">
        <div class="text-center p-4">
            <h5 class="text-white"><?php echo htmlspecialchars($user_data['name'] ); ?></h5>
            <p class="text-muted"><?php echo ucfirst($_SESSION['role']); ?> Mode</p>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link text-white" href="dashboard.php">
                    Dashboard
                </a>
            </li>
            <?php if ($_SESSION['role'] === 'provider'): ?>
            <li class="nav-item">
                <a class="nav-link text-white" href="services.php">
                    My Services
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white" href="orders.php">
                    Orders
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white" href="earnings.php">
                    Earnings
                </a>
            </li>
            <?php endif; ?>
            <li class="nav-item">
                <a class="nav-link text-white" href="profile.php">
                    Profile
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white" href="../auth/logout.php">
                    Logout
                </a>
            </li>
        </ul>
        
        <!-- Role Switch -->
        <div class="mt-4 p-3">
            <?php if ($provider_data): ?>
            <div class="d-grid gap-2">
                <?php if ($_SESSION['role'] === 'provider'): ?>
                    <a href="?switch_role=user" class="btn btn-outline-light btn-sm">
                        Switch to User Mode
                    </a>
                <?php else: ?>
                    <a href="?switch_role=provider" class="btn btn-outline-primary btn-sm">
                        Switch to Provider Mode
                    </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</nav>