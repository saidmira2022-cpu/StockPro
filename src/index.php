<?php
// Connexion MySQL
try {
    $pdo = new PDO(
        "mysql:host=" . getenv('DB_HOST') . ";dbname=" . getenv('DB_NAME') . ";charset=utf8mb4",
        getenv('DB_USER'),
        getenv('DB_PASS'),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    die("Erreur de connexion à la base : " . htmlspecialchars($e->getMessage()));
}

// Fonction de sécurité HTML
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Compteur Redis
$visites = "indisponible";
try {
    $redis = new Redis();
    $redis->connect(getenv('REDIS_HOST'), 6379, 2);
    $visites = $redis->incr('visites');
} catch (Exception $e) {}

// Ajouter un produit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajouter'])) {
    $nom = trim($_POST['nom'] ?? '');
    $categorie = trim($_POST['categorie'] ?? 'Autre');
    $prix = (float)($_POST['prix'] ?? 0);
    $quantite = (int)($_POST['quantite'] ?? 0);

    if ($nom !== '' && $prix >= 0 && $quantite >= 0) {
        $stmt = $pdo->prepare(
            "INSERT INTO produits (nom, categorie, prix, quantite) VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([$nom, $categorie, $prix, $quantite]);
    }
    header("Location: index.php");
    exit;
}

// Modifier un produit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['modifier'])) {
    $id = (int)($_POST['id'] ?? 0);
    $nom = trim($_POST['nom'] ?? '');
    $categorie = trim($_POST['categorie'] ?? 'Autre');
    $prix = (float)($_POST['prix'] ?? 0);
    $quantite = (int)($_POST['quantite'] ?? 0);

    if ($id > 0 && $nom !== '' && $prix >= 0 && $quantite >= 0) {
        $stmt = $pdo->prepare(
            "UPDATE produits SET nom=?, categorie=?, prix=?, quantite=? WHERE id=?"
        );
        $stmt->execute([$nom, $categorie, $prix, $quantite, $id]);
    }
    header("Location: index.php");
    exit;
}

// Supprimer un produit
if (isset($_GET['supprimer'])) {
    $pdo->prepare("DELETE FROM produits WHERE id = ?")
        ->execute([(int)$_GET['supprimer']]);
    header("Location: index.php");
    exit;
}

// Produit à modifier
$edition = null;
if (isset($_GET['modifier'])) {
    $stmt = $pdo->prepare("SELECT * FROM produits WHERE id = ?");
    $stmt->execute([(int)$_GET['modifier']]);
    $edition = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Recherche
$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $stmt = $pdo->prepare(
        "SELECT * FROM produits WHERE nom LIKE ? OR categorie LIKE ? ORDER BY id DESC"
    );
    $stmt->execute(["%$q%", "%$q%"]);
} else {
    $stmt = $pdo->query("SELECT * FROM produits ORDER BY id DESC");
}
$produits = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistiques
$stats = $pdo->query("
    SELECT
        COUNT(*) AS nb,
        COALESCE(SUM(prix * quantite), 0) AS valeur,
        COALESCE(SUM(CASE WHEN quantite < 5 THEN 1 ELSE 0 END), 0) AS faible,
        COALESCE(SUM(quantite), 0) AS total_quantite
    FROM produits
")->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StockPro - Gestion de stock</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="layout">
    <aside class="sidebar">
        <div class="brand">
            <div class="brand-icon">S</div>
            <span>StockPro</span>
        </div>

        <p class="menu-title">MENU PRINCIPAL</p>
        <a class="menu-link active" href="index.php">▦ &nbsp; Dashboard</a>
        <a class="menu-link" href="#produits">▤ &nbsp; Produits</a>
        <a class="menu-link" href="#ajouter">＋ &nbsp; Ajouter un produit</a>

        <div class="sidebar-bottom">
            <div class="status-dot"></div>
            Système opérationnel
            <small>Docker · MySQL · Redis</small>
        </div>
    </aside>

    <main class="main">
        <header class="topbar">
            <div>
                <h1>Tableau de bord</h1>
                <p>Bienvenue dans votre espace de gestion de stock.</p>
            </div>
            <div class="profile">
                <div class="avatar">A</div>
                <div><strong>Administrateur</strong><small>Gestionnaire</small></div>
            </div>
        </header>

        <section class="welcome">
            <div>
                <span class="welcome-tag">GESTION DE STOCK</span>
                <h2>Gérez votre boutique simplement.</h2>
                <p>Suivez vos produits, vos quantités et la valeur de votre stock.</p>
            </div>
            <div class="welcome-symbol">📦</div>
        </section>

        <section class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue">▤</div>
                <p>Total des produits</p>
                <strong><?= (int)$stats['nb'] ?></strong>
                <small>Produits enregistrés</small>
            </div>

            <div class="stat-card">
                <div class="stat-icon purple">₮</div>
                <p>Valeur du stock</p>
                <strong><?= number_format((float)$stats['valeur'], 3, ',', ' ') ?> DT</strong>
                <small>Valeur totale estimée</small>
            </div>

            <div class="stat-card">
                <div class="stat-icon orange">!</div>
                <p>Stock faible</p>
                <strong><?= (int)$stats['faible'] ?></strong>
                <small>Produits avec moins de 5 unités</small>
            </div>

            <div class="stat-card">
                <div class="stat-icon green">↗</div>
                <p>Visites</p>
                <strong><?= e($visites) ?></strong>
                <small>Compteur Redis</small>
            </div>
        </section>

        <section class="panel" id="ajouter">
            <div class="section-heading">
                <div>
                    <h2><?= $edition ? 'Modifier le produit' : 'Ajouter un produit' ?></h2>
                    <p>Remplissez les informations du produit.</p>
                </div>
            </div>

            <form method="post" class="product-form">
                <?php if ($edition): ?>
                    <input type="hidden" name="id" value="<?= (int)$edition['id'] ?>">
                <?php endif; ?>

                <div class="field">
                    <label>Nom du produit</label>
                    <input type="text" name="nom" placeholder="Ex : Ordinateur portable"
                        value="<?= e($edition['nom'] ?? '') ?>" required>
                </div>

                <div class="field">
                    <label>Catégorie</label>
                    <select name="categorie">
                        <?php
                        $categories = ['Informatique', 'Papeterie', 'Audio', 'Autre'];
                        foreach ($categories as $cat):
                            $selected = ($edition['categorie'] ?? '') === $cat ? 'selected' : '';
                        ?>
                            <option value="<?= e($cat) ?>" <?= $selected ?>><?= e($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label>Prix (DT)</label>
                    <input type="number" step="0.001" min="0" name="prix"
                        placeholder="0.000" value="<?= e($edition['prix'] ?? '') ?>" required>
                </div>

                <div class="field">
                    <label>Quantité</label>
                    <input type="number" min="0" name="quantite"
                        placeholder="0" value="<?= e($edition['quantite'] ?? '') ?>" required>
                </div>

                <div class="form-actions">
                    <?php if ($edition): ?>
                        <button class="btn-primary" type="submit" name="modifier">Enregistrer</button>
                        <a class="btn-secondary" href="index.php">Annuler</a>
                    <?php else: ?>
                        <button class="btn-primary" type="submit" name="ajouter">＋ Ajouter le produit</button>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <section class="panel" id="produits">
            <div class="section-heading products-heading">
                <div>
                    <h2>Liste des produits</h2>
                    <p>Consultez et gérez les produits de votre boutique.</p>
                </div>

                <form method="get" class="search-form">
                    <input type="text" name="q" placeholder="Rechercher un produit..."
                        value="<?= e($q) ?>">
                    <button type="submit">Rechercher</button>
                    <?php if ($q !== ''): ?>
                        <a class="btn-secondary" href="index.php">Tout afficher</a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Produit</th>
                            <th>Catégorie</th>
                            <th>Prix</th>
                            <th>Quantité</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (count($produits) > 0): ?>
                        <?php foreach ($produits as $p): ?>
                            <tr>
                                <td>#<?= (int)$p['id'] ?></td>
                                <td><strong><?= e($p['nom']) ?></strong></td>
                                <td><span class="category"><?= e($p['categorie']) ?></span></td>
                                <td><?= number_format((float)$p['prix'], 3, ',', ' ') ?> DT</td>
                                <td><?= (int)$p['quantite'] ?></td>
                                <td>
                                    <?php if ((int)$p['quantite'] < 5): ?>
                                        <span class="badge-low">Stock faible</span>
                                    <?php else: ?>
                                        <span class="badge-ok">Disponible</span>
                                    <?php endif; ?>
                                </td>
                                <td class="actions">
                                    <a class="edit-link" href="?modifier=<?= (int)$p['id'] ?>#ajouter">Modifier</a>
                                    <a class="delete-link"
                                       href="?supprimer=<?= (int)$p['id'] ?>"
                                       onclick="return confirm('Voulez-vous vraiment supprimer ce produit ?')">Supprimer</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="empty">Aucun produit trouvé.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <footer>
            StockPro · Conteneur : <?= e(gethostname()) ?> · PHP <?= e(phpversion()) ?>
        </footer>
    </main>
</div>

</body>
</html>
