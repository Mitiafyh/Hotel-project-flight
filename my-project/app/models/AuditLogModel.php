<?php
namespace app\models;

use PDO;
use Exception;
use Flight;

class AuditLogModel{
    private PDO $pdo;

        public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Flight::db();
    }

    public function addAudit(string $action,string $tableName,string $idTable,string $userId, string $old_value, string $new_value): void
    {
        try {
            $stmt = $this->pdo->prepare('INSERT INTO auditlog (action, user_id, table_name, id_table, old_value, new_value) VALUES (:action, :user_id, :table_name, :id_table, :old_value, :new_value)');
            $stmt->execute([
                ':action' => $action,
                ':user_id' => $userId,
                ':table_name' => $tableName,
                ':id_table' => $idTable,
                ':old_value' => $old_value,
                ':new_value' => $new_value,
            ]);
        } catch (Exception $e) {
            error_log('Failed to add audit log: ' . $e->getMessage());
        }
    }
    public function getAuditLogs(): array
    {
        $stmt = $this->pdo->query('SELECT * FROM auditlog ORDER BY created_at DESC');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    public function searchPage(string $action, string $user, string $date, int $limit, int $page): array
    {
        $conditions = [];
        $parameters = [];

        if ($action !== '') {
            $conditions[] = 'a.action LIKE :action';
            $parameters[':action'] = '%' . $action . '%';
        }

        if ($user !== '') {
            $conditions[] = '(CAST(a.user_id AS TEXT) LIKE :user OR u.nom LIKE :user OR u.prenom LIKE :user OR u.email LIKE :user)';
            $parameters[':user'] = '%' . $user . '%';
        }

        if ($date !== '') {
            $conditions[] = 'date(a.created_at) = :date';
            $parameters[':date'] = $date;
        }

        $where = $conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions);

        $countSql = 'SELECT COUNT(*) FROM auditlog a LEFT JOIN users u ON u.id = a.user_id ' . $where;
        $countStmt = $this->pdo->prepare($countSql);
        $countStmt->execute($parameters);
        $total = (int) $countStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $limit);
        $sql = 'SELECT a.*, u.nom, u.prenom, u.email
                FROM auditlog a
                LEFT JOIN users u ON u.id = a.user_id
                ' . $where . '
                ORDER BY a.created_at DESC, a.id DESC
                LIMIT :limit OFFSET :offset';

        $stmt = $this->pdo->prepare($sql);
        foreach ($parameters as $name => $value) {
            $stmt->bindValue($name, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $pages = max(1, (int) ceil($total / $limit));

        return [
            'logs' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ];
    }
}