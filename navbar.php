<nav class="site-nav">
    <div class="nav-left">
        <a class="nav-brand" href="dashboard.php">EventPro</a>
        <a class="nav-item" href="dashboard.php">Dashboard</a>
        <a class="nav-item" href="create_event.php">Create Event</a>
        <a class="nav-item" href="search_events.php">Search</a>
        <a class="nav-item" href="messages.php">Messages</a>
    </div>
    <div class="nav-right">
        <span class="nav-user"><?= htmlspecialchars($_SESSION['name'] ?? 'User') ?></span>
        <a class="nav-btn nav-btn-logout" href="logout.php">Logout</a>
    </div>
</nav>