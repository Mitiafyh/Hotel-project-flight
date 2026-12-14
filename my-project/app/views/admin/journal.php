<!DOCTYPE html>
<html lang="<?= htmlspecialchars(\app\utils\Translator::currentLang(), ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Journal d'audit</title>
    <link rel="stylesheet" href="/style.css?v=11">
</head>
<body>
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>

        <main class="content audit-page">
        <h1>Journal d’audit</h1>

        <form method="GET" action="/admin/journal" class="filters list-toolbar">
            <label>Action
                <input type="text" name="action" value="<?= htmlspecialchars((string) ($filterAction ?? '')) ?>" placeholder="connexion, suppression, rôle">
            </label>
            <label>Utilisateur
                <input type="text" name="user" value="<?= htmlspecialchars((string) ($filterUser ?? '')) ?>" placeholder="Nom, email ou ID">
            </label>
            <label>Date
                <input type="date" name="date" value="<?= htmlspecialchars((string) ($filterDate ?? '')) ?>">
            </label>
            <button type="submit">Filtrer</button>
            <a href="/admin/journal">Réinitialiser</a>
        </form>

        <?php if (empty($auditLogs)): ?>
            <p>Aucune action enregistrée.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="audit-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Utilisateur ayant agi</th>
                            <th>Action</th>
                            <th>Table</th>
                            <th>ID concerné</th>
                            <th>Ancienne valeur</th>
                            <th>Nouvelle valeur</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($auditLogs as $log): ?>
                            <tr>
                                <td><?= htmlspecialchars((string) ($log['created_at'] ?? '')) ?></td>
                                <td>
                                    <?php
                                    $auditUserName = trim((string) (($log['prenom'] ?? '') . ' ' . ($log['nom'] ?? '')));
                                    $auditUserLabel = $auditUserName !== ''
                                        ? $auditUserName . ' (' . (string) ($log['email'] ?? '') . ')'
                                        : (($log['user_id'] ?? null) === null ? 'Utilisateur supprimé' : (string) $log['user_id']);
                                    echo htmlspecialchars($auditUserLabel);
                                    ?>
                                </td>
                                <td><?= htmlspecialchars((string) ($log['action'] ?? '')) ?></td>
                                <td><?= htmlspecialchars((string) ($log['table_name'] ?? '')) ?></td>
                                <td><?= htmlspecialchars((string) ($log['id_table'] ?? '')) ?></td>
                                <td><?= htmlspecialchars((string) ($log['old_value'] ?? '')) ?></td>
                                <td><?= htmlspecialchars((string) ($log['new_value'] ?? '')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php
            $paginationTotal = $paginationTotal ?? 0;
            $paginationPage = $paginationPage ?? 1;
            $paginationPages = $paginationPages ?? 1;
            include __DIR__ . '/../partials/pagination.php';
            ?>
        <?php endif; ?>
    </main>
</body>
</html>
