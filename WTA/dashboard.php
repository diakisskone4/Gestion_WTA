<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

require_once __DIR__ . '/app/config.php';

// Récupération des statistiques
$studentsCount = $pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();
$totalExpected = $pdo->query('SELECT COALESCE(SUM(amount),0) FROM students')->fetchColumn();
$totalPaid = $pdo->query('SELECT COALESCE(SUM(paid),0) FROM students')->fetchColumn();
$totalExpenses = $pdo->query('SELECT COALESCE(SUM(amount),0) FROM expenses')->fetchColumn();

// Calcul du solde
$balance = $totalPaid - $totalExpenses;

// Récupération des étudiants récemment inscrits
$recentStudents = $pdo->query('SELECT * FROM students ORDER BY created_at DESC LIMIT 5')->fetchAll();

// Récupération des dépenses récentes
$recentExpenses = $pdo->query('SELECT * FROM expenses ORDER BY created_at DESC LIMIT 5')->fetchAll();

// Statistiques par formation
$courseStats = $pdo->query("SELECT course, COUNT(*) as count FROM students GROUP BY course")->fetchAll(PDO::FETCH_ASSOC);

// Pour le graphique : données pour paiement vs dépense
$chartData = [
    'Total Attendu' => $totalExpected,
    'Total Payé' => $totalPaid,
    'Dépenses' => $totalExpenses
];
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tableau de bord - WHITE TECH</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary-color: #3a7bd5;
            --secondary-color: #00d2ff;
            --accent-color: #6c757d;
            --light-bg: #f8f9fa;
        }
        
        * {
            box-sizing: border-box;
        }
        
        body {
            background-color: var(--light-bg);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding-top: 60px; /* Pour le header fixe */
            padding-bottom: 70px; /* Pour la navbar mobile */
        }
        
        /* Header fixe pour tous les appareils */
        .main-header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 15px;
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        
        /* Navigation Mobile */
        .mobile-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: white;
            box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.1);
            z-index: 1000;
            display: flex;
        }
        
        .mobile-nav-item {
            flex: 1;
            text-align: center;
            padding: 12px 5px;
            color: #6c757d;
            text-decoration: none;
            font-size: 0.75rem;
            transition: all 0.3s;
        }
        
        .mobile-nav-item.active {
            color: var(--primary-color);
            background-color: rgba(58, 123, 213, 0.1);
        }
        
        .mobile-nav-icon {
            font-size: 1.2rem;
            display: block;
            margin-bottom: 4px;
        }
        
        /* Menu latéral pour mobile */
        .offcanvas-menu {
            position: fixed;
            top: 0;
            left: -280px;
            width: 280px;
            height: 100%;
            background: linear-gradient(to bottom, var(--primary-color), var(--secondary-color));
            color: white;
            z-index: 1001;
            transition: left 0.3s ease;
            overflow-y: auto;
            padding: 20px 0;
        }
        
        .offcanvas-menu.active {
            left: 0;
        }
        
        .offcanvas-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
        }
        
        .offcanvas-overlay.active {
            display: block;
        }
        
        .offcanvas-header {
            padding: 0 20px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            text-align: center;
        }
        
        .offcanvas-user {
            padding: 15px 20px;
            background-color: rgba(0, 0, 0, 0.1);
            margin-bottom: 10px;
        }
        
        .offcanvas-nav-item {
            display: block;
            padding: 12px 20px;
            color: rgba(255, 255, 255, 0.9);
            text-decoration: none;
            transition: all 0.3s;
            margin: 5px 10px;
            border-radius: 8px;
        }
        
        .offcanvas-nav-item:hover, .offcanvas-nav-item.active {
            background-color: rgba(255, 255, 255, 0.15);
            color: white;
        }
        
        .offcanvas-nav-item i {
            width: 24px;
            margin-right: 10px;
            text-align: center;
        }
        
        /* Cartes de statistiques */
        .stat-card {
            border-radius: 12px;
            border: none;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
            transition: transform 0.3s, box-shadow 0.3s;
            height: 100%;
            margin-bottom: 15px;
            background: white;
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .stat-icon {
            font-size: 2rem;
            opacity: 0.8;
            margin-bottom: 10px;
        }
        
        .card-title {
            font-size: 0.8rem;
            color: #6c757d;
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        .card-value {
            font-size: 1.4rem;
            font-weight: 700;
            margin-bottom: 0;
        }
        
        /* Conteneurs */
        .chart-container, .quick-actions, .recent-container {
            background-color: white;
            border-radius: 12px;
            padding: 15px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
            margin-bottom: 15px;
        }
        
        /* Boutons d'action */
        .btn-action {
            padding: 10px 15px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.9rem;
            width: 100%;
            margin-bottom: 8px;
        }
        
        .btn-action i {
            margin-right: 6px;
            font-size: 1rem;
        }
        
        /* Éléments récents */
        .recent-item {
            padding: 10px 0;
            border-bottom: 1px solid #f1f1f1;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .recent-item:last-child {
            border-bottom: none;
        }
        
        .badge-course {
            background-color: #e9ecef;
            color: #495057;
            padding: 3px 6px;
            border-radius: 4px;
            font-size: 0.7rem;
        }
        
        .balance-positive {
            color: #198754;
        }
        
        .balance-negative {
            color: #dc3545;
        }
        
        .progress {
            height: 6px;
            margin-top: 4px;
        }
        
        /* Menu burger */
        .menu-toggle {
            position: fixed;
            top: 15px;
            left: 15px;
            z-index: 1002;
            background: rgba(255, 255, 255, 0.9);
            border: none;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }
        
        /* Media Queries pour le responsive */
        @media (min-width: 992px) {
            body {
                padding-top: 0;
                padding-bottom: 0;
            }
            
            .main-header, .mobile-nav {
                display: none;
            }
            
            /* Sidebar pour desktop */
            .sidebar {
                position: fixed;
                top: 0;
                left: 0;
                height: 100vh;
                width: 250px;
                background: linear-gradient(to bottom, var(--primary-color), var(--secondary-color));
                color: white;
                padding: 0;
                box-shadow: 3px 0 10px rgba(0, 0, 0, 0.1);
                z-index: 1000;
                overflow-y: auto;
            }
            
            .sidebar-brand {
                padding: 20px;
                text-align: center;
                border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            }
            
            .user-info {
                padding: 15px 20px;
                border-bottom: 1px solid rgba(255, 255, 255, 0.2);
                background-color: rgba(0, 0, 0, 0.1);
            }
            
            .nav-item {
                margin: 5px 10px;
                border-radius: 8px;
                overflow: hidden;
            }
            
            .nav-link {
                color: rgba(255, 255, 255, 0.9) !important;
                padding: 12px 15px;
                border-radius: 8px;
                transition: all 0.3s;
            }
            
            .nav-link:hover, .nav-link.active {
                background-color: rgba(255, 255, 255, 0.15);
                color: white !important;
            }
            
            .nav-link i {
                margin-right: 10px;
                width: 20px;
                text-align: center;
            }
            
            .main-content {
                margin-left: 250px;
                padding: 20px;
                width: calc(100% - 250px);
            }
            
            .dashboard-header {
                padding: 15px 0;
                margin-bottom: 20px;
                border-bottom: 1px solid #dee2e6;
            }
            
            .btn-action {
                width: auto;
                margin-bottom: 0;
            }
        }
        
        @media (max-width: 991px) {
            .sidebar {
                display: none;
            }
            
            .main-content {
                padding: 15px;
                margin-left: 0;
                width: 100%;
            }
        }
        
        @media (max-width: 768px) {
            .stat-card {
                margin-bottom: 10px;
            }
            
            .card-value {
                font-size: 1.3rem;
            }
            
            .stat-icon {
                font-size: 1.8rem;
            }
            
            .chart-container, .quick-actions, .recent-container {
                padding: 12px;
            }
            
            .recent-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 5px;
            }
        }
        
        @media (max-width: 576px) {
            .card-value {
                font-size: 1.2rem;
            }
            
            .stat-icon {
                font-size: 1.6rem;
            }
            
            .btn-action {
                padding: 8px 12px;
                font-size: 0.85rem;
            }
            
            .btn-action i {
                font-size: 0.9rem;
                margin-right: 4px;
            }
            
            .main-header h3 {
                font-size: 1.3rem;
                margin-bottom: 0;
            }
            
            .table-responsive {
                font-size: 0.8rem;
            }
        }
        
        /* Utilitaires */
        .text-ellipsis {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
    </style>
</head>
<body>
    <!-- Header pour mobile -->
    <header class="main-header d-lg-none">
        <h3>WHITE TECH</h3>
    </header>

    <!-- Bouton menu mobile -->
    <button class="menu-toggle d-lg-none" id="menuToggle">
        <i class="bi bi-list"></i>
    </button>

    <!-- Overlay pour menu mobile -->
    <div class="offcanvas-overlay" id="offcanvasOverlay"></div>

    <!-- Menu latéral mobile -->
    <div class="offcanvas-menu" id="offcanvasMenu">
        <div class="offcanvas-header">
            <h5>WHITE TECH</h5>
        </div>
        <div class="offcanvas-user">
            <i class="bi bi-person-circle"></i> Bonjour, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Utilisateur'); ?>
        </div>
        <nav class="offcanvas-nav">
            <a href="dashboard.php" class="offcanvas-nav-item active">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
            <a href="students.php" class="offcanvas-nav-item">
                <i class="bi bi-people"></i> Étudiants
            </a>
            <a href="trainers.php" class="offcanvas-nav-item">
                <i class="bi bi-person-badge"></i> Formateurs
            </a>
            <a href="finances.php" class="offcanvas-nav-item">
                <i class="bi bi-cash-coin"></i> Finances
            </a>
            <a href="logout.php" class="offcanvas-nav-item text-danger">
                <i class="bi bi-box-arrow-right"></i> Se déconnecter
            </a>
        </nav>
    </div>

    <!-- Sidebar pour desktop -->
    <div class="sidebar d-none d-lg-block">
        <div class="sidebar-brand">
            <h5>WHITE TECH</h5>
        </div>
        <div class="user-info">
            <span><i class="bi bi-person-circle"></i> Bonjour, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Utilisateur'); ?></span>
        </div>
        <ul class="nav flex-column sidebar-nav">
            <li class="nav-item">
                <a class="nav-link active" href="dashboard.php">
                    <i class="bi bi-speedometer2"></i> <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="students.php">
                    <i class="bi bi-people"></i> <span>Étudiants</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="trainers.php">
                    <i class="bi bi-person-badge"></i> <span>Formateurs</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="finances.php">
                    <i class="bi bi-cash-coin"></i> <span>Finances</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-danger" href="logout.php">
                    <i class="bi bi-box-arrow-right"></i> <span>Se déconnecter</span>
                </a>
            </li>
        </ul>
    </div>

    <!-- Contenu principal -->
    <div class="main-content">
        <div class="dashboard-header d-none d-lg-block">
            <h3>Tableau de bord</h3>
            <p class="text-muted">Aperçu des activités de votre centre de formation</p>
        </div>

        <!-- Statistiques -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-6 col-lg-3">
                <div class="card stat-card">
                    <div class="card-body text-center">
                        <div class="stat-icon text-primary">
                            <i class="bi bi-people-fill"></i>
                        </div>
                        <h6 class="card-title">Étudiants</h6>
                        <p class="card-value"><?php echo htmlspecialchars($studentsCount); ?></p>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-6 col-lg-3">
                <div class="card stat-card">
                    <div class="card-body text-center">
                        <div class="stat-icon text-success">
                            <i class="bi bi-currency-exchange"></i>
                        </div>
                        <h6 class="card-title">Attendu</h6>
                        <p class="card-value"><?php echo number_format($totalExpected); ?> FCFA</p>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-6 col-lg-3">
                <div class="card stat-card">
                    <div class="card-body text-center">
                        <div class="stat-icon text-info">
                            <i class="bi bi-cash-stack"></i>
                        </div>
                        <h6 class="card-title">Payé</h6>
                        <p class="card-value"><?php echo number_format($totalPaid); ?> FCFA</p>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-6 col-lg-3">
                <div class="card stat-card">
                    <div class="card-body text-center">
                        <div class="stat-icon <?php echo $balance >= 0 ? 'text-success' : 'text-danger'; ?>">
                            <i class="bi bi-graph-up"></i>
                        </div>
                        <h6 class="card-title">Solde</h6>
                        <p class="card-value <?php echo $balance >= 0 ? 'balance-positive' : 'balance-negative'; ?>">
                            <?php echo number_format($balance); ?> FCFA
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Graphique et Raccourcis -->
        <div class="row mb-4">
            <div class="col-lg-8 mb-4 mb-lg-0">
                <div class="chart-container">
                    <h5 class="mb-3">Visualisation financière</h5>
                    <div style="position: relative; height: 250px;">
                        <canvas id="financeChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="quick-actions">
                    <h5 class="mb-3">Actions rapides</h5>
                    <div class="d-grid gap-2">
                        <a class="btn btn-primary btn-action" href="add_student.php">
                            <i class="bi bi-person-plus"></i> Ajouter Étudiant
                        </a>
                        <a class="btn btn-success btn-action" href="students.php">
                            <i class="bi bi-credit-card"></i> Gérer Paiements
                        </a>
                        <a class="btn btn-warning btn-action" href="add_expense.php">
                            <i class="bi bi-wallet2"></i> Ajouter Dépense
                        </a>
                        <a class="btn btn-info btn-action" href="finances.php">
                            <i class="bi bi-bar-chart"></i> Voir Finances
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Répartition par formation et Activités récentes -->
        <div class="row mb-4">
            <div class="col-lg-6 mb-4 mb-lg-0">
                <div class="chart-container">
                    <h5 class="mb-3">Répartition par formation</h5>
                    <div style="position: relative; height: 250px;">
                        <canvas id="courseChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="recent-container">
                    <h5 class="mb-3">Dépenses récentes</h5>
                    <?php if (!empty($recentExpenses)): ?>
                        <?php foreach ($recentExpenses as $expense): ?>
                            <div class="recent-item">
                                <div class="flex-grow-1">
                                    <strong class="d-block text-ellipsis"><?php echo htmlspecialchars($expense['type']); ?></strong>
                                    <small class="text-muted text-ellipsis"><?php echo htmlspecialchars($expense['description']); ?></small>
                                </div>
                                <div class="text-danger fw-bold ms-2">
                                    -<?php echo number_format($expense['amount']); ?> FCFA
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted text-center py-3">Aucune dépense récente</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Étudiants récents -->
        <div class="row">
            <div class="col-12">
                <div class="recent-container">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5>Étudiants récemment inscrits</h5>
                        <a href="students.php" class="btn btn-sm btn-outline-primary">Voir tous</a>
                    </div>
                    <?php if (!empty($recentStudents)): ?>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover">
                                <thead>
                                    <tr>
                                        <th>Nom</th>
                                        <th>Formation</th>
                                        <th>Montant</th>
                                        <th>Statut</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentStudents as $student): 
                                        $remaining = $student['amount'] - $student['paid'];
                                        $status = $remaining <= 0 ? 'Payé' : 'En attente';
                                    ?>
                                        <tr>
                                            <td class="text-ellipsis"><?php echo htmlspecialchars($student['full_name']); ?></td>
                                            <td><span class="badge-course"><?php echo htmlspecialchars($student['course']); ?></span></td>
                                            <td><?php echo number_format($student['amount']); ?> FCFA</td>
                                            <td>
                                                <span class="badge bg-<?php echo $status === 'Payé' ? 'success' : 'warning'; ?>">
                                                    <?php echo $status; ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-muted text-center py-3">Aucun étudiant inscrit</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Navigation Mobile -->
    <nav class="mobile-nav d-lg-none">
        <a href="dashboard.php" class="mobile-nav-item active">
            <i class="bi bi-speedometer2 mobile-nav-icon"></i>
            <span>Dashboard</span>
        </a>
        <a href="students.php" class="mobile-nav-item">
            <i class="bi bi-people mobile-nav-icon"></i>
            <span>Étudiants</span>
        </a>
        <a href="trainers.php" class="mobile-nav-item">
            <i class="bi bi-person-badge mobile-nav-icon"></i>
            <span>Formateurs</span>
        </a>
        <a href="finances.php" class="mobile-nav-item">
            <i class="bi bi-cash-coin mobile-nav-icon"></i>
            <span>Finances</span>
        </a>
    </nav>

    <script>
        // Gestion du menu mobile
        const menuToggle = document.getElementById('menuToggle');
        const offcanvasMenu = document.getElementById('offcanvasMenu');
        const offcanvasOverlay = document.getElementById('offcanvasOverlay');
        
        menuToggle.addEventListener('click', () => {
            offcanvasMenu.classList.toggle('active');
            offcanvasOverlay.classList.toggle('active');
        });
        
        offcanvasOverlay.addEventListener('click', () => {
            offcanvasMenu.classList.remove('active');
            offcanvasOverlay.classList.remove('active');
        });

        // Graphique financier
        const financeChart = new Chart(document.getElementById('financeChart'), {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_keys($chartData)); ?>,
                datasets: [{
                    label: 'Montant (FCFA)',
                    data: <?php echo json_encode(array_values($chartData)); ?>,
                    backgroundColor: [
                        'rgba(58, 123, 213, 0.7)',
                        'rgba(25, 135, 84, 0.7)',
                        'rgba(255, 193, 7, 0.7)'
                    ],
                    borderColor: [
                        'rgba(58, 123, 213, 1)',
                        'rgba(25, 135, 84, 1)',
                        'rgba(255, 193, 7, 1)'
                    ],
                    borderWidth: 1,
                    borderRadius: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return value.toLocaleString() + ' FCFA';
                            }
                        }
                    }
                }
            }
        });

        // Graphique des formations
        const courseChart = new Chart(document.getElementById('courseChart'), {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode(array_column($courseStats, 'course')); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_column($courseStats, 'count')); ?>,
                    backgroundColor: [
                        'rgba(58, 123, 213, 0.7)',
                        'rgba(40, 167, 69, 0.7)',
                        'rgba(253, 126, 20, 0.7)',
                        'rgba(111, 66, 193, 0.7)',
                        'rgba(32, 201, 151, 0.7)'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            boxWidth: 12,
                            font: {
                                size: 10
                            }
                        }
                    }
                }
            }
        });

        // Redimensionnement des graphiques lors du changement d'orientation
        window.addEventListener('resize', function() {
            financeChart.resize();
            courseChart.resize();
        });
    </script>

    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>