<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="/style.css?v=11">
</head>

<body>
    <?php include __DIR__ . '/../partials/notifications.php'; ?>
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>

    <h1><?= !empty($chambre['id']) ? 'Modifier la chambre' : 'Créer une chambre' ?></h1>

    <p><a href="/chambres">Retour à la liste</a></p>

    <?php if (!empty($error)): ?>
        <p style="color: red;"><?= htmlspecialchars((string) $error) ?></p>
    <?php endif; ?>

    <form action="<?= !empty($chambre['id']) ? '/chambres/' . $chambre['id'] . '/update' : '/chambres' ?>" method="POST" enctype="multipart/form-data">
        <label for="numero">Numéro :</label>
        <input type="text" name="numero" id="numero" value="<?= $chambre['numero'] ?? '' ?>" required><br>

        <label for="id_categorie">Catégorie :</label>
        <select name="id_categorie" id="id_categorie" required>
            <?php $selectedCat = (int) ($chambre['id_categorie'] ?? 0); ?>
            <?php foreach ($categories as $categorie): ?>
                <option value="<?= (int) $categorie['id'] ?>" <?= $selectedCat === (int) $categorie['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars((string) $categorie['nom']) ?>
                </option>
            <?php endforeach; ?>
        </select><br>

        <label for="capacite">Capacité :</label>
        <input type="number" name="capacite" id="capacite" value="<?= $chambre['capacite'] ?? '' ?>" min="1" required><br>

        <label>Cuisine :</label>
        <?php $cuisineVal = isset($chambre['cuisine']) ? (int) $chambre['cuisine'] : 0; ?>
        <label for="cuisine-oui">Oui</label>
        <input type="radio" name="cuisine" value="1" id="cuisine-oui" <?= $cuisineVal === 1 ? 'checked' : '' ?> required>
        <label for="cuisine-non">Non</label>
        <input type="radio" name="cuisine" value="0" id="cuisine-non" <?= $cuisineVal === 0 ? 'checked' : '' ?> required><br>

        <label for="description">Description :</label>
        <textarea name="description" id="description"><?= $chambre['description'] ?? '' ?></textarea><br>

        <label for="prix">Prix :</label>
        <input type="number" name="prix" id="prix" step="0.01" min="0.01" value="<?= $chambre['prix'] ?? '' ?>" required><br>

        <?php if (!empty($chambre['photo'])): ?>
            <p>
                Photo actuelle :<br>
                <img src="<?= htmlspecialchars((string) $chambre['photo']) ?>" alt="Photo chambre" style="max-width: 200px;">
            </p>
        <?php endif; ?>
        <label for="photo">Photo :</label>
        <input type="file" name="photo" id="photo" accept="image/*"><br>

        <button type="submit"><?= !empty($chambre['id']) ? 'Mettre à jour' : 'Créer' ?></button>
    </form>
</body>

</html>