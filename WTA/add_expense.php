<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

require_once __DIR__ . '/app/config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = trim($_POST['type'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $amount = floatval($_POST['amount'] ?? 0);

    if ($type && $amount > 0) {
        $stmt = $pdo->prepare("INSERT INTO expenses (type, description, amount) VALUES (?, ?, ?)");
        $stmt->execute([$type, $description, $amount]);
        $success = "Dépense ajoutée avec succès.";
    } else {
        $error = "Veuillez remplir les champs obligatoires et indiquer un montant valide.";
    }
}
?>

<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ajouter Dépense - WHITE TECH</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #3a7bd5;
            --secondary-color: #00d2ff;
            --warning-color: #fd7e14;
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
            color: var(--warning-color);
            background-color: rgba(253, 126, 20, 0.1);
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
        
        /* Types de dépenses */
        .expense-types {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .expense-type-btn {
            background-color: #f8f9fa;
            border: 2px solid #e9ecef;
            border-radius: 12px;
            padding: 15px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .expense-type-btn:hover {
            background-color: #fff3cd;
            border-color: var(--warning-color);
            transform: translateY(-2px);
        }
        
        .expense-type-btn.active {
            background-color: #fff3cd;
            border-color: var(--warning-color);
            font-weight: bold;
        }
        
        .expense-type-btn i {
            font-size: 1.8rem;
            margin-bottom: 10px;
            display: block;
            color: var(--warning-color);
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
            border-color: var(--warning-color);
            box-shadow: 0 0 0 0.25rem rgba(253, 126, 20, 0.25);
        }
        
        /* Boutons */
        .btn-warning {
            background: linear-gradient(45deg, var(--warning-color), #ffc107);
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
            
            .expense-types {
                grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            }
        }
        
        @media (max-width: 991px) {
            .sidebar {
                display: none;
            }
        }
        
        /* Adaptations pour tablettes */
        @media (max-width: 768px) {
            .expense-types {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .form-container {
                padding: 15px;
            }
            
            .btn-warning, .btn-secondary {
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
            
            .expense-types {
                grid-template-columns: 1fr;
            }
            
            .expense-type-btn {
                padding: 12px;
            }
            
            .expense-type-btn i {
                font-size: 1.5rem;
            }
            
            .form-control {
                padding: 10px 12px;
            }
            
            .alert {
                padding: 12px 15px;
            }
        }
        
        /* Utilitaires */
        .required-field::after {
            content: " *";
            color: #dc3545;
        }
        
        /* Animation pour les boutons de type */
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        
        .expense-type-btn.active {
            animation: pulse 0.5s ease;
        }
    </style>
</head>
<body>
    <!-- Header pour mobile -->
    <header class="main-header d-lg-none">
        <h3 class="mb-0">Ajouter Dépense</h3>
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
            <a href="finances.php" class="offcanvas-nav-item">
                <i class="bi bi-cash-stack"></i> Finances
            </a>
            <a href="#" class="offcanvas-nav-item active">
                <i class="bi bi-wallet2"></i> Ajouter Dépense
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
                <a class="nav-link" href="finances.php">
                    <i class="bi bi-cash-stack"></i> <span>Finances</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="#">
                    <i class="bi bi-wallet2"></i> <span>Ajouter Dépense</span>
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
            <h3><i class="bi bi-wallet2 me-2"></i> Ajouter une Dépense</h3>
            <p class="text-muted">Enregistrez une nouvelle dépense pour le centre de formation</p>
        </div>

        <!-- Types de dépenses courantes -->
        <div class="mb-4">
            <h5 class="mb-3">Types de dépenses courantes</h5>
            <div class="expense-types">
                <div class="expense-type-btn" onclick="selectExpenseType('Salaire Formateur')">
                    <i class="bi bi-person-check"></i>
                    <div>Salaire Formateur</div>
                </div>
                <div class="expense-type-btn" onclick="selectExpenseType('Loyer')">
                    <i class="bi bi-building"></i>
                    <div>Loyer</div>
                </div>
                <div class="expense-type-btn" onclick="selectExpenseType('Matériel Pédagogique')">
                    <i class="bi bi-book"></i>
                    <div>Matériel Pédagogique</div>
                </div>
                <div class="expense-type-btn" onclick="selectExpenseType('Électricité')">
                    <i class="bi bi-lightning"></i>
                    <div>Électricité</div>
                </div>
                <div class="expense-type-btn" onclick="selectExpenseType('Internet')">
                    <i class="bi bi-wifi"></i>
                    <div>Internet</div>
                </div>
                <div class="expense-type-btn" onclick="selectExpenseType('Autre')">
                    <i class="bi bi-three-dots"></i>
                    <div>Autre</div>
                </div>
            </div>
        </div>

        <!-- Formulaire d'ajout de dépense -->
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
                    <label for="type" class="form-label required-field">Type de dépense</label>
                    <input type="text" class="form-control" id="type" name="type" required 
                           placeholder="Ex: Salaire Formateur, Loyer, etc.">
                </div>
                
                <div class="mb-3">
                    <label for="description" class="form-label">Description</label>
                    <textarea class="form-control" id="description" name="description" rows="3" 
                              placeholder="Détails supplémentaires sur cette dépense..."></textarea>
                </div>
                
                <div class="mb-4">
                    <label for="amount" class="form-label required-field">Montant (FCFA)</label>
                    <input type="number" class="form-control" id="amount" name="amount" min="0.01" step="0.01" required 
                           placeholder="0.00">
                    <div class="form-text">Entrez le montant de la dépense en FCFA</div>
                </div>
                
                <div class="d-flex flex-column flex-md-row gap-2">
                    <button type="submit" class="btn btn-warning">
                        <i class="bi bi-wallet2 me-2"></i> Ajouter Dépense
                    </button>
                    <a href="finances.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-left me-2"></i> Retour aux finances
                    </a>
                </div>
            </form>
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
        <a href="finances.php" class="mobile-nav-item">
            <i class="bi bi-cash-stack mobile-nav-icon"></i>
            <span>Finances</span>
        </a>
        <a href="#" class="mobile-nav-item active">
            <i class="bi bi-wallet2 mobile-nav-icon"></i>
            <span>Dépenses</span>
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

        // Fonction pour sélectionner un type de dépense
        function selectExpenseType(type) {
            document.getElementById('type').value = type;
            highlightSelectedType(type);
            document.getElementById('amount').focus();
        }
        
        // Mettre en surbrillance le type sélectionné
        function highlightSelectedType(type) {
            const expenseButtons = document.querySelectorAll('.expense-type-btn');
            expenseButtons.forEach(btn => {
                if (btn.textContent.includes(type)) {
                    btn.classList.add('active');
                } else {
                    btn.classList.remove('active');
                }
            });
        }
        
        // Ajuster la hauteur du textarea automatiquement
        const textarea = document.getElementById('description');
        if (textarea) {
            textarea.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = (this.scrollHeight) + 'px';
            });
        }
        
        // Formater le montant automatiquement
        const amountInput = document.getElementById('amount');
        if (amountInput) {
            amountInput.addEventListener('blur', function() {
                if (this.value) {
                    this.value = parseFloat(this.value).toFixed(2);
                }
            });
        }
        
        // Focus sur le champ de type au chargement
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('type').focus();
        });
    </script>

    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>