<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Documents</title>
    <link rel="stylesheet" href="/style.css?v=11">
</head>
<body>
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>
    <?php include __DIR__ . '/../partials/notifications.php'; ?>

    <h1><?= !empty($user['id']) ? 'Modifier un utilisateur' : 'Créer un utilisateur' ?></h1>

    <p><a href="/users">Retour à la liste</a></p>

    <?php if (!empty($error)): ?>
        <p style="color: red;"><?= htmlspecialchars((string) $error) ?></p>
    <?php endif; ?>

    <form
        action="<?= !empty($user['id']) ? '/users/' . (int) $user['id'] . '/update' : '/users' ?>"
        method="POST"
    >
        <label for="nom">Nom :</label>
        <input type="text" name="nom" id="nom" maxlength="50" value="<?= htmlspecialchars((string) ($user['nom'] ?? '')) ?>" required><br>

        <label for="prenom">Prénom :</label>
        <input type="text" name="prenom" id="prenom" maxlength="50" value="<?= htmlspecialchars((string) ($user['prenom'] ?? '')) ?>" required><br>

        <label for="email">Email :</label>
        <input type="email" name="email" id="email" maxlength="100" value="<?= htmlspecialchars((string) ($user['email'] ?? '')) ?>" required><br>

        <label for="id_role">Rôle :</label>
        <?php $selectedRole = (int) ($user['id_role'] ?? 0); ?>
        <select name="id_role" id="id_role" required>
            <?php foreach (($roles ?? []) as $r): ?>
                <option value="<?= (int) $r['id'] ?>" <?= $selectedRole === (int) $r['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars((string) $r['role']) ?>
                </option>
            <?php endforeach; ?>
        </select><br>

        <label for="telephone">Téléphone (si rôle client) :</label>
        <input type="text" name="telephone" id="telephone" maxlength="15" value="<?= htmlspecialchars((string) ($user['telephone'] ?? '')) ?>"><br>

        <label for="password">
            Mot de passe <?= !empty($user['id']) ? '(laisser vide pour ne pas changer)' : '*' ?> :
        </label>
        <input type="password" name="password" id="password" <?= empty($user['id']) ? 'required' : '' ?>><br>

        <button type="submit"><?= !empty($user['id']) ? 'Enregistrer' : 'Créer' ?></button>
    </form>
</body>
</html>