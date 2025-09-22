<?php
session_start();
if (isset($_SESSION['user_id'])) {
header('Location: dashboard.php');
exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Accueil - Centre de Formation</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
<div class="text-center mb-5">
<h1>Bienvenue au Centre de Formation</h1>
<p>Gérez vos étudiants, formateurs et finances facilement</p>
</div>
<div class="d-flex justify-content-center gap-3">
<a href="register.php" class="btn btn-primary btn-lg">Inscription</a>
<a href="login.php" class="btn btn-success btn-lg">Connexion</a>
</div>
</div>
</body>
</html>