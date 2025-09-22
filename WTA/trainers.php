<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

require_once __DIR__ . '/app/config.php';

// Récupérer tous les formateurs
$trainers = $pdo->query("SELECT * FROM trainers ORDER BY full_name")->fetchAll();

// Paiements par formateur
$payments = $pdo->query("SELECT t.full_name, COALESCE(SUM(p.amount),0) as total_paid 
                         FROM trainers t 
                         LEFT JOIN trainer_payments p ON t.id = p.trainer_id 
                         GROUP BY t.id")->fetchAll(PDO::FETCH_ASSOC);

// Préparer le graphique
$trainerLabels = [];
$trainerTotals = [];
foreach($payments as $p){
    $trainerLabels[] = $p['full_name'];
    $trainerTotals[] = $p['total_paid'];
}
?>

<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Formateurs - WHITE TECH</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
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
        
        /* Tableau */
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
        
        /* Graphique */
        .chart-container {
            background-color: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
            margin-bottom: 20px;
        }
        
        /* Boutons */
        .btn-primary {
            background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
            color: white;
        }
        
        .btn-secondary {
            background: #6c757d;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
            color: white;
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
        }
        
        @media (max-width: 991px) {
            .sidebar {
                display: none;
            }
        }
        
        /* Adaptations pour tablettes */
        @media (max-width: 768px) {
            .table-container, .chart-container {
                padding: 15px;
            }
            
            .btn-primary, .btn-secondary {
                padding: 10px 20px;
                width: 100%;
                margin-bottom: 10px;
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
            
            .table th, .table td {
                padding: 8px 10px;
                font-size: 0.9rem;
            }
        }
        
        /* Utilitaires */
        .required-field::after {
            content: " *";
            color: #dc3545;
        }
        
        .info-card {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 20px;
            border-left: 4px solid var(--primary-color);
        }
    </style>
</head>
<body>
    <!-- Header pour mobile -->
    <header class="main-header d-lg-none">
        <h3 class="mb-0">Formateurs</h3>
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
            <a href="trainers.php" class="offcanvas-nav-item active">
                <i class="bi bi-person-badge"></i> Formateurs
            </a>
            <a href="finances.php" class="offcanvas-nav-item">
                <i class="bi bi-cash-stack"></i> Finances
            </a>
            <a href="add_trainer.php" class="offcanvas-nav-item">
                <i class="bi bi-person-plus"></i> Ajouter Formateur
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
                <a class="nav-link active" href="trainers.php">
                    <i class="bi bi-person-badge"></i> <span>Formateurs</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="finances.php">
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
            <h3><i class="bi bi-person-badge me-2"></i> Gestion des Formateurs</h3>
            <p class="text-muted">Liste des formateurs et leurs informations</p>
        </div>

        <!-- Bouton d'ajout -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <a href="add_trainer.php" class="btn btn-primary">
                <i class="bi bi-plus-circle me-2"></i> Ajouter un Formateur
            </a>
        </div>

        <!-- Tableau des formateurs -->
        <div class="table-container">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom complet</th>
                            <th>Email</th>
                            <th>Téléphone</th>
                            <th>Spécialité</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($trainers as $t): ?>
                            <tr>
                                <td><?= htmlspecialchars($t['id']) ?></td>
                                <td><?= htmlspecialchars($t['full_name']) ?></td>
                                <td><?= htmlspecialchars($t['email']) ?></td>
                                <td><?= htmlspecialchars($t['phone']) ?></td>
                                <td><?= htmlspecialchars($t['speciality'] ?? '') ?></td>
                                <td>
                                    <a href="edit_trainer.php?id=<?= urlencode($t['id']) ?>" class="btn btn-sm btn-secondary">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="delete_trainer.php?id=<?= urlencode($t['id']) ?>"
                                       onclick="return confirm('Voulez-vous vraiment supprimer ce formateur ?');"
                                       class="btn btn-sm btn-danger">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Graphique des paiements -->
        <div class="chart-container">
            <h5 class="mb-4"><i class="bi bi-bar-chart me-2"></i> Paiements totaux par formateur</h5>
            <canvas id="trainerChart" height="100"></canvas>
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
        <a href="trainers.php" class="mobile-nav-item active">
            <i class="bi bi-person-badge mobile-nav-icon"></i>
            <span>Formateurs</span>
        </a>
        <a href="finances.php" class="mobile-nav-item">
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

        // Configuration du graphique
        const ctx = document.getElementById('trainerChart').getContext('2d');
        const trainerChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($trainerLabels); ?>,
                datasets:[{
                    label:'Paiements (FCFA)',
                    data: <?php echo json_encode($trainerTotals); ?>,
                    backgroundColor:'#198754',
                    borderRadius:5
                }]
            },
            options: {
                responsive:true,
                plugins:{ 
                    legend:{display:false}, 
                    title:{display:true,text:'Paiements par formateur'} 
                },
                scales:{ 
                    y:{ 
                        beginAtZero:true,
                        ticks: {
                            callback: function(value) {
                                return value.toLocaleString() + ' FCFA';
                            }
                        }
                    } 
                }
            }
        });
    </script>

    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>