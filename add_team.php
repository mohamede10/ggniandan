<?php
include 'db/db.php';
session_start();

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nom = trim($_POST['nom']);
    $poste = trim($_POST['poste']);
    $photo = "";

    if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
        $targetDir = "img/team/";
        $fileName = basename($_FILES["photo"]["name"]);
        $targetFilePath = $targetDir . $fileName;
        $fileType = pathinfo($targetFilePath, PATHINFO_EXTENSION);

        $allowTypes = array('jpg', 'jpeg', 'png', 'gif');
        if (in_array(strtolower($fileType), $allowTypes)) {
            if (move_uploaded_file($_FILES["photo"]["tmp_name"], $targetFilePath)) {
                $photo = $targetFilePath;

                $stmt = $pdo->prepare("INSERT INTO team (nom, poste, photo) VALUES (?, ?, ?)");
                $stmt->execute([$nom, $poste, $photo]);

                // ✅ Message stocké temporairement
                $_SESSION['message'] = "<div class='alert alert-success text-center'>✅ Membre ajouté avec succès !</div>";

                // ✅ Redirection pour éviter la double soumission
                header("Location: " . $_SERVER['PHP_SELF']);
                exit;
            } else {
                $message = "<div class='alert alert-danger text-center'>❌ Erreur lors du téléchargement de l'image.</div>";
            }
        } else {
            $message = "<div class='alert alert-warning text-center'>⚠️ Format non autorisé. (jpg, jpeg, png, gif)</div>";
        }
    } else {
        $message = "<div class='alert alert-warning text-center'>⚠️ Veuillez sélectionner une image.</div>";
    }
}

// ✅ Affiche le message après redirection
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']);
}
?>


<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Ajouter un membre</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
    <div class="card shadow-lg">
        <div class="card-header bg-primary text-white text-center">
            <h4>Ajouter un membre de l'équipe GGNIANDAN-SARL</h4>
        </div>
        <div class="card-body">
            <?= $message ?>
            <form action="" method="POST" enctype="multipart/form-data">
                <div class="mb-3">
                    <label for="nom" class="form-label">Nom complet</label>
                    <input type="text" name="nom" id="nom" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="poste" class="form-label">Poste</label>
                    <input type="text" name="poste" id="poste" class="form-control" required>
                </div>
               
                <div class="mb-3">
                    <label for="photo" class="form-label">Photo</label>
                    <input type="file" name="photo" id="photo" class="form-control" accept="image/*" required>
                </div>
                <div class="text-center">
                    <button type="submit" class="btn btn-success px-4">Ajouter</button>
                    <a href="about.php" class="btn btn-secondary px-4">Retour à l’équipe</a>
                </div>
            </form>
        </div>
    </div>
</div>
</body>

<script>
document.querySelector("form").addEventListener("submit", function() {
  document.querySelector("button[type='submit']").disabled = true;
});
</script>

</html>
