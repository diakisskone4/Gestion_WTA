<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

require_once __DIR__ . '/app/config.php';

$error = '';
$success = '';

// Récupérer l'étudiant
$student_id = intval($_GET['student_id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
$stmt->execute([$student_id]);
$student = $stmt->fetch();

if (!$student) {
    die("Étudiant introuvable");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = floatval($_POST['amount'] ?? 0);
    if ($amount > 0) {
        // Ajouter paiement
        $stmt = $pdo->prepare("INSERT INTO payments (student_id, amount) VALUES (?, ?)");
        $stmt->execute([$student_id, $amount]);

        // Mettre à jour le montant payé
        $stmt = $pdo->prepare("UPDATE students SET paid = paid + ? WHERE id = ?");
        $stmt->execute([$amount, $student_id]);

        $success = "Paiement ajouté avec succès.";
        // Recharger l'étudiant
        $stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
        $stmt->execute([$student_id]);
        $student = $stmt->fetch();
    } else {
        $error = "Le montant doit être supérieur à zéro.";
    }
}
?>

<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ajouter Paiement - WHITE TECH</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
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
        
        /* Informations étudiant */
        .student-info {
            background: linear-gradient(45deg, #f8f9fa, #e9ecef);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            border-left: 4px solid var(--primary-color);
        }
        
        /* Statut de paiement */
        .payment-status {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .payment-stat {
            background: white;
            border-radius: 12px;
            padding: 15px;
            text-align: center;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
        }
        
        .payment-stat h5 {
            font-size: 0.9rem;
            color: #6c757d;
            margin-bottom: 8px;
        }
        
        .payment-stat p {
            font-size: 1.3rem;
            font-weight: 700;
            margin-bottom: 0;
        }
        
        /* Formulaire */
        .form-container {
            background-color: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
            margin-bottom: 20px;
        }
        
        .form-control {
            padding: 12px 15px;
            border-radius: 8px;
            border: 1px solid #ddd;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(58, 123, 213, 0.25);
        }
        
        /* Boutons */
        .btn-success {
            background: linear-gradient(45deg, #198754, #20c997);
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
        
        /* Alertes */
        .alert {
            border-radius: 8px;
            padding: 15px 20px;
            margin-bottom: 20px;
            border: none;
        }
        
        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .alert-success {
            background-color: #d4edda;
            color: #155724;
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
            font-size: 0.9rem;
        }
        
        .table th {
            background-color: #f8f9fa;
            border-top: 1px solid #dee2e6;
            font-weight: 600;
            padding: 12px 10px;
            white-space: nowrap;
        }
        
        .table td {
            padding: 12px 10px;
            vertical-align: middle;
            border-top: 1px solid #dee2e6;
        }
        
        .table tr:hover {
            background-color: rgba(58, 123, 213, 0.05);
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
            .payment-status {
                grid-template-columns: 1fr;
            }
            
            .student-info .row > div {
                margin-bottom: 10px;
            }
            
            .form-container {
                padding: 15px;
            }
            
            .btn-success, .btn-secondary {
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
            
            .student-info {
                padding: 15px;
            }
            
            .payment-stat {
                padding: 12px;
            }
            
            .payment-stat p {
                font-size: 1.1rem;
            }
            
            .table th, .table td {
                padding: 8px 6px;
                font-size: 0.8rem;
            }
            
            .table th:nth-child(1),
            .table td:nth-child(1) {
                display: none;
            }
        }
        
        /* État vide */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
        }
        
        .empty-state i {
            font-size: 3rem;
            color: #6c757d;
            margin-bottom: 15px;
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
        <h3 class="mb-0">Ajouter Paiement</h3>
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
            <a href="#" class="offcanvas-nav-item active">
                <i class="bi bi-cash-coin"></i> Paiement
            </a>
            <a href="trainers.php" class="offcanvas-nav-item">
                <i class="bi bi-person-badge"></i> Formateurs
            </a>
            <a href="finances.php" class="offcanvas-nav-item">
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
                <a class="nav-link active" href="#">
                    <i class="bi bi-cash-coin"></i> <span>Ajouter Paiement</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="trainers.php">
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
            <h3><i class="bi bi-cash-coin me-2"></i> Ajouter un Paiement</h3>
            <p class="text-muted">Enregistrez un nouveau paiement pour l'étudiant</p>
        </div>

        <!-- Informations étudiant -->
        <div class="student-info">
            <h5>Étudiant: <?php echo htmlspecialchars($student['full_name']); ?></h5>
            <div class="row mt-3">
                <div class="col-md-4 col-6">
                    <strong>Formation:</strong><br>
                    <?php echo htmlspecialchars($student['course']); ?>
                </div>
                <div class="col-md-4 col-6">
                    <strong>Téléphone:</strong><br>
                    <?php echo htmlspecialchars($student['phone']); ?>
                </div>
                <div class="col-md-4 col-12 mt-2 mt-md-0">
                    <strong>ID:</strong> #<?php echo htmlspecialchars($student['id']); ?>
                </div>
            </div>
        </div>

        <!-- Statut de paiement -->
        <div class="payment-status">
            <div class="payment-stat">
                <h5>Total attendu</h5>
                <p class="text-primary"><?php echo number_format($student['amount']); ?> FCFA</p>
            </div>
            <div class="payment-stat">
                <h5>Déjà payé</h5>
                <p class="text-success"><?php echo number_format($student['paid']); ?> FCFA</p>
            </div>
            <div class="payment-stat">
                <h5>Reste à payer</h5>
                <p class="text-warning"><?php echo number_format($student['amount'] - $student['paid']); ?> FCFA</p>
            </div>
        </div>

        <!-- Formulaire d'ajout de paiement -->
        <div class="form-container">
            <?php if($error): ?>
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-triangle me-2"></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if($success): ?>
                <div class="alert alert-success">
                    <i class="bi bi-check-circle me-2"></i> <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="mb-3">
                    <label for="amount" class="form-label">Montant (FCFA) <span class="text-danger">*</span></label>
                    <input type="number" class="form-control" id="amount" name="amount" min="0.01" step="0.01" required placeholder="0.00">
                    <div class="form-text">Entrez le montant du paiement en FCFA</div>
                </div>
                
                <div class="d-flex flex-column flex-md-row gap-2 mt-4">
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-cash-coin me-2"></i> Ajouter Paiement
                    </button>
                    <a href="students.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-left me-2"></i> Retour à la liste
                    </a>
                </div>
            </form>
        </div>

        <!-- Historique des paiements -->
        <div class="table-container">
            <h5 class="mb-4"><i class="bi bi-clock-history me-2"></i> Historique des paiements</h5>
            
            <?php
            $stmt = $pdo->prepare("SELECT * FROM payments WHERE student_id = ? ORDER BY payment_date DESC");
            $stmt->execute([$student_id]);
            $payments = $stmt->fetchAll();
            ?>
            
            <?php if(!empty($payments)): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Réf.</th>
                                <th>Montant</th>
                                <th>Date</th>
                                <th>Heure</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $p): ?>
                            <tr>
                                <td>#<?php echo htmlspecialchars($p['id']); ?></td>
                                <td class="fw-bold text-success"><?php echo number_format($p['amount'], 2); ?> FCFA</td>
                                <td><?php echo date('d/m/Y', strtotime($p['payment_date'])); ?></td>
                                <td><?php echo date('H:i', strtotime($p['payment_date'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="bi bi-receipt"></i>
                    <h5>Aucun paiement enregistré</h5>
                    <p class="text-muted">Aucun paiement n'a été enregistré pour cet étudiant</p>
                </div>
            <?php endif; ?>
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
        <a href="#" class="mobile-nav-item active">
            <i class="bi bi-cash-coin mobile-nav-icon"></i>
            <span>Paiement</span>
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

        // Focus sur le champ de montant
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('amount').focus();
        });
    </script>

    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>