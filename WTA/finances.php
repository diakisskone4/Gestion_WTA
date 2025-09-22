<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

require_once __DIR__ . '/app/config.php';

// Suppression si action=delete&id=...
if (isset($_GET['action'], $_GET['id'], $_GET['type'])) {
    $id = intval($_GET['id']);
    if ($_GET['type'] === 'expense') {
        $stmt = $pdo->prepare("DELETE FROM expenses WHERE id = ?");
        $stmt->execute([$id]);
    } elseif ($_GET['type'] === 'payment') {
        $stmt = $pdo->prepare("DELETE FROM trainer_payments WHERE id = ?");
        $stmt->execute([$id]);
    }
    header('Location: finances.php');
    exit();
}

// Récupérer toutes les dépenses
$expenses = $pdo->query("SELECT * FROM expenses ORDER BY created_at DESC")->fetchAll();

// Récupérer tous les paiements versés aux formateurs
$trainer_payments = $pdo->query("
    SELECT p.id, t.full_name, p.amount, p.payment_date
    FROM trainer_payments p
    JOIN trainers t ON p.trainer_id = t.id
    ORDER BY p.payment_date DESC
")->fetchAll();

// Calculer les totaux
$total_expenses = $pdo->query("SELECT COALESCE(SUM(amount), 0) as total FROM expenses")->fetchColumn();
$total_trainer_payments = $pdo->query("SELECT COALESCE(SUM(amount), 0) as total FROM trainer_payments")->fetchColumn();
$total_outflows = $total_expenses + $total_trainer_payments;
?>

<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Finances - WHITE TECH</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #3a7bd5;
            --secondary-color: #00d2ff;
            --success-color: #198754;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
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
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.2);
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
            border-radius: 8px;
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
        
        /* Conteneur principal */
        .main-content {
            padding: 15px;
            width: 100%;
        }
        
        /* En-tête de page */
        .page-header {
            padding: 15px 0;
            margin-bottom: 20px;
        }
        
        /* Tableaux */
        .table-container {
            background-color: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
            margin-bottom: 20px;
            overflow-x: auto;
        }
        
        .table {
            border-collapse: separate;
            border-spacing: 0;
            width: 100%;
        }
        
        .table th {
            background-color: #f8f9fa;
            border-top: 1px solid #dee2e6;
            font-weight: 600;
            padding: 12px 15px;
        }
        
        .table td {
            padding: 12px 15px;
            vertical-align: middle;
            border-top: 1px solid #dee2e6;
        }
        
        .table tr:hover {
            background-color: rgba(58, 123, 213, 0.05);
        }
        
        /* Boutons */
        .btn-warning {
            background: linear-gradient(45deg, var(--warning-color), #fd7e14);
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
            color: white;
        }
        
        .btn-warning:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
            color: white;
        }
        
        .btn-success {
            background: linear-gradient(45deg, var(--success-color), #20c997);
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
            color: white;
        }
        
        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
            color: white;
        }
        
        .btn-danger {
            background: linear-gradient(45deg, var(--danger-color), #fd7e14);
            border: none;
            padding: 8px 15px;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.3s;
            color: white;
        }
        
        .btn-danger:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            color: white;
        }
        
        /* Statistiques financières */
        .financial-stats {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 25px;
        }
        
        .financial-stat {
            flex: 1;
            min-width: 200px;
            text-align: center;
            padding: 15px;
            border-radius: 12px;
            background-color: white;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
        }
        
        .financial-stat h5 {
            font-size: 1rem;
            margin-bottom: 10px;
            color: #6c757d;
        }
        
        .financial-stat p {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 0;
        }
        
        .stat-expenses p {
            color: var(--danger-color);
        }
        
        .stat-payments p {
            color: var(--warning-color);
        }
        
        .stat-total p {
            color: var(--accent-color);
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
        
        /* Sidebar pour desktop */
        @media (min-width: 992px) {
            body {
                padding-top: 0;
                padding-bottom: 0;
            }
            
            .main-header, .mobile-nav {
                display: none;
            }
            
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
            
            .financial-stats {
                flex-wrap: nowrap;
            }
        }
        
        @media (max-width: 991px) {
            .sidebar {
                display: none;
            }
        }
        
        /* Adaptations pour tablettes */
        @media (max-width: 768px) {
            .table-container {
                padding: 15px;
            }
            
            .btn-warning, .btn-success {
                padding: 10px 20px;
                width: 100%;
                margin-bottom: 10px;
            }
            
            .financial-stat {
                min-width: calc(50% - 15px);
            }
        }
        
        /* Adaptations pour mobiles */
        @media (max-width: 576px) {
            .main-header h3 {
                font-size: 1.3rem;
            }
            
            .page-header h3 {
                font-size: 1.4rem;
            }
            
            .financial-stat {
                min-width: 100%;
            }
            
            .table th, .table td {
                padding: 8px 10px;
                font-size: 0.9rem;
            }
            
            .btn-danger {
                padding: 6px 10px;
                font-size: 0.8rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header pour mobile -->
    <header class="main-header d-lg-none">
        <h3 class="mb-0">Gestion des Finances</h3>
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
            <a href="dashboard.php" class="offcanvas-nav-item">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
            <a href="students.php" class="offcanvas-nav-item">
                <i class="bi bi-people"></i> Étudiants
            </a>
            <a href="trainers.php" class="offcanvas-nav-item">
                <i class="bi bi-person-badge"></i> Formateurs
            </a>
            <a href="finances.php" class="offcanvas-nav-item active">
                <i class="bi bi-cash-stack"></i> Finances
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
                <a class="nav-link" href="dashboard.php">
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
                <a class="nav-link active" href="finances.php">
                    <i class="bi bi-cash-stack"></i> <span>Finances</span>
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
        <div class="page-header">
            <h3><i class="bi bi-cash-stack me-2"></i> Gestion des Finances</h3>
            <p class="text-muted">Suivi des dépenses et paiements aux formateurs</p>
        </div>

        <!-- Statistiques financières -->
        <div class="financial-stats">
            <div class="financial-stat stat-expenses">
                <h5><i class="bi bi-arrow-up-circle me-2"></i> Total Dépenses</h5>
                <p><?php echo number_format($total_expenses); ?> FCFA</p>
            </div>
            <div class="financial-stat stat-payments">
                <h5><i class="bi bi-people-fill me-2"></i> Paiements Formateurs</h5>
                <p><?php echo number_format($total_trainer_payments); ?> FCFA</p>
            </div>
            <div class="financial-stat stat-total">
                <h5><i class="bi bi-currency-exchange me-2"></i> Total Sorties</h5>
                <p><?php echo number_format($total_outflows); ?> FCFA</p>
            </div>
        </div>

        <!-- Boutons d'action -->
        <div class="d-flex flex-column flex-md-row gap-2 mb-4">
            <a href="add_expense.php" class="btn btn-warning">
                <i class="bi bi-plus-circle me-2"></i> Ajouter Dépense
            </a>
            <a href="add_trainer_payment.php" class="btn btn-success">
                <i class="bi bi-person-plus me-2"></i> Ajouter Paiement Formateur
            </a>
        </div>

        <!-- Tableau des dépenses -->
        <div class="table-container">
            <h5 class="mb-4"><i class="bi bi-arrow-up-circle me-2"></i> Dépenses</h5>
            
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Type</th>
                            <th>Description</th>
                            <th>Montant (FCFA)</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($expenses as $e): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($e['id']); ?></td>
                                <td><?php echo htmlspecialchars($e['type']); ?></td>
                                <td><?php echo htmlspecialchars($e['description']); ?></td>
                                <td class="fw-bold text-danger"><?php echo number_format($e['amount']); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($e['created_at'])); ?></td>
                                <td>
                                    <a href="finances.php?action=delete&type=expense&id=<?php echo $e['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Supprimer cette dépense ?')">
                                        <i class="bi bi-trash me-1"></i> Supprimer
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if(empty($expenses)) : ?>
                            <tr>
                                <td colspan="6" class="text-center py-4">
                                    <i class="bi bi-receipt display-4 d-block text-muted mb-2"></i>
                                    <p class="text-muted">Aucune dépense trouvée</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tableau des paiements aux formateurs -->
        <div class="table-container">
            <h5 class="mb-4"><i class="bi bi-people-fill me-2"></i> Paiements aux Formateurs</h5>
            
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Formateur</th>
                            <th>Montant (FCFA)</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($trainer_payments as $p): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($p['id']); ?></td>
                                <td><?php echo htmlspecialchars($p['full_name']); ?></td>
                                <td class="fw-bold text-warning"><?php echo number_format($p['amount']); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($p['payment_date'])); ?></td>
                                <td>
                                    <a href="finances.php?action=delete&type=payment&id=<?php echo $p['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Supprimer ce paiement ?')">
                                        <i class="bi bi-trash me-1"></i> Supprimer
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if(empty($trainer_payments)) : ?>
                            <tr>
                                <td colspan="5" class="text-center py-4">
                                    <i class="bi bi-person-x display-4 d-block text-muted mb-2"></i>
                                    <p class="text-muted">Aucun paiement trouvé</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Navigation Mobile -->
    <nav class="mobile-nav d-lg-none">
        <a href="dashboard.php" class="mobile-nav-item">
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
        <a href="finances.php" class="mobile-nav-item active">
            <i class="bi bi-cash-stack mobile-nav-icon"></i>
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
            document.body.style.overflow = offcanvasMenu.classList.contains('active') ? 'hidden' : '';
        });
        
        offcanvasOverlay.addEventListener('click', () => {
            offcanvasMenu.classList.remove('active');
            offcanvasOverlay.classList.remove('active');
            document.body.style.overflow = '';
        });
    </script>

    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>