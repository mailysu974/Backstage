<?php

declare(strict_types=1);

namespace App\Repository;

use Medoo\Medoo;
use PDO;
use RuntimeException;

final class ManagementRepository
{
    private const TABLES = [
        'events' => 'events',
        'activities' => 'activities',
        'volunteers' => 'users',
        'equipment' => 'equipment',
        'incidents' => 'incidents',
    ];

    public function __construct(private Medoo $database)
    {
    }

    public function all(string $resource): array
    {
        $table = $this->table($resource);
        $where = $resource === 'volunteers'
            ? ['role' => 'VOLUNTEER', 'ORDER' => ['last_name' => 'ASC']]
            : ['ORDER' => ['id' => 'DESC']];

        $columns = $resource === 'volunteers'
            ? ['id', 'first_name', 'last_name', 'email', 'role', 'is_active']
            : '*';

        return $this->database->select($table, $columns, $where);
    }

    public function find(string $resource, int $id): ?array
    {
        $columns = $resource === 'volunteers'
            ? ['id', 'first_name', 'last_name', 'email', 'role', 'is_active']
            : '*';
        $row = $this->database->get($this->table($resource), $columns, ['id' => $id]);

        if (!is_array($row) || ($resource === 'volunteers' && $row['role'] !== 'VOLUNTEER')) {
            return null;
        }

        return $row;
    }

    public function save(string $resource, ?int $id, array $values): int
    {
        $table = $this->table($resource);

        if ($id === null) {
            $this->database->insert($table, $values);
            return (int) $this->database->id();
        }

        $this->database->update($table, $values, ['id' => $id]);
        return $id;
    }

    public function delete(string $resource, int $id): void
    {
        $result = $this->database->delete($this->table($resource), ['id' => $id]);
        if (!$result instanceof \PDOStatement || $result->rowCount() !== 1) {
            throw new RuntimeException('La suppression n’a pas pu être confirmée.');
        }
    }

    public function hasEmail(string $email, ?int $exceptId = null): bool
    {
        $rows = $this->database->select(
            'users',
            ['id'],
            ['email' => $email]
        );

        foreach ($rows as $row) {
            if ($exceptId === null || (int) $row['id'] !== $exceptId) {
                return true;
            }
        }

        return false;
    }

    public function exists(string $table, int $id): bool
    {
        $foundId = $this->database->get($table, 'id', ['id' => $id]);
        return $foundId !== null && $foundId !== false;
    }

    public function hasReferences(string $resource, int $id): bool
    {
        return match ($resource) {
            'events' => $this->database->count('activities', ['event_id' => $id]) > 0,
            'activities' => $this->database->count('assignments', ['activity_id' => $id]) > 0
                || $this->database->count('equipment_allocations', ['activity_id' => $id]) > 0
                || $this->database->count('incidents', ['activity_id' => $id]) > 0,
            'volunteers' => $this->database->count('assignments', ['user_id' => $id]) > 0
                || $this->database->count('incidents', ['reported_by' => $id]) > 0
                || $this->database->count('audit_logs', ['actor_user_id' => $id]) > 0,
            'equipment' => $this->database->count('equipment_allocations', ['equipment_id' => $id]) > 0,
            'incidents' => false,
            default => throw new RuntimeException('Type de ressource invalide.'),
        };
    }

    public function deleteActivityReferences(int $activityId): void
    {
        foreach (['assignments', 'equipment_allocations', 'incidents'] as $table) {
            $result = $this->database->delete($table, ['activity_id' => $activityId]);
            if (!$result instanceof \PDOStatement) {
                throw new RuntimeException('Les données liées à l’activité n’ont pas pu être supprimées.');
            }
        }
    }

    public function activityScheduleConflict(
        int $activityId,
        string $startsAt,
        string $endsAt
    ): ?array {
        $statement = $this->database->query(
            'SELECT other.title
             FROM assignments ass
             INNER JOIN activities other ON other.id = ass.activity_id
             INNER JOIN assignments target_ass
                ON target_ass.user_id = ass.user_id
              AND target_ass.activity_id = :targetActivityId
               AND target_ass.status = \'ASSIGNED\'
            WHERE ass.activity_id <> :otherActivityId
               AND ass.status = \'ASSIGNED\'
               AND other.starts_at < :endsAt
               AND other.ends_at > :startsAt
             LIMIT 1',
            [
                ':targetActivityId' => $activityId,
                ':otherActivityId' => $activityId,
                ':startsAt' => $startsAt,
                ':endsAt' => $endsAt,
            ]
        );
        $row = $statement === null ? false : $statement->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $row : null;
    }

    public function peakApprovedQuantity(int $equipmentId): int
    {
        $statement = $this->database->query(
            'SELECT COALESCE(MAX(
                 (SELECT SUM(other_allocation.quantity_requested)
                  FROM equipment_allocations AS other_allocation
                  INNER JOIN activities AS other_activity
                    ON other_activity.id = other_allocation.activity_id
                  WHERE other_allocation.equipment_id = anchor.equipment_id
                    AND other_allocation.status = \'APPROVED\'
                    AND other_activity.starts_at <= anchor_activity.starts_at
                    AND other_activity.ends_at > anchor_activity.starts_at)
             ), 0) AS quantity
             FROM equipment_allocations AS anchor
             INNER JOIN activities AS anchor_activity
                ON anchor_activity.id = anchor.activity_id
             WHERE anchor.equipment_id = :equipmentId
               AND anchor.status = \'APPROVED\'',
            [':equipmentId' => $equipmentId]
        );
        $row = $statement === null ? false : $statement->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? (int) $row['quantity'] : 0;
    }

    public function options(string $table, array $columns, array $order): array
    {
        return $this->database->select($table, $columns, ['ORDER' => $order]);
    }

    public function assignedCount(int $activityId): int
    {
        return (int) $this->database->count('assignments', [
            'activity_id' => $activityId,
            'status' => 'ASSIGNED',
        ]);
    }

    public function assignedVolunteerIds(int $activityId): array
    {
        return array_map(
            'intval',
            $this->database->select('assignments', 'user_id', [
                'activity_id' => $activityId,
                'status' => 'ASSIGNED',
                'ORDER' => ['user_id' => 'ASC'],
            ])
        );
    }

    public function eventPublicationIssue(int $eventId): ?array
    {
        if ($this->database->count('activities', [
            'event_id' => $eventId,
            'status[!]' => 'CANCELLED',
        ]) === 0) {
            return ['title' => null, 'assigned' => 0, 'minimum' => 1];
        }

        $statement = $this->database->query(
            'SELECT a.title,
                    COUNT(DISTINCT CASE WHEN ass.status = \'ASSIGNED\' THEN ass.user_id END) AS assigned,
                    CASE WHEN a.min_volunteers < 1 THEN 1 ELSE a.min_volunteers END AS minimum
             FROM activities a
             LEFT JOIN assignments ass ON ass.activity_id = a.id
             WHERE a.event_id = :eventId
               AND a.status <> \'CANCELLED\'
             GROUP BY a.id, a.title, a.min_volunteers
             HAVING assigned < minimum
             LIMIT 1',
            [':eventId' => $eventId]
        );
        $row = $statement === null ? false : $statement->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $row : null;
    }

    public function unpublishEventIfUnderstaffed(int $eventId): void
    {
        if ($this->eventPublicationIssue($eventId) !== null) {
            $this->database->update('events', ['status' => 'DRAFT'], [
                'id' => $eventId,
                'status' => 'PUBLISHED',
            ]);
        }
    }

    public function transaction(callable $work): mixed
    {
        $result = null;
        $this->database->action(static function (Medoo $database) use ($work, &$result): void {
            $result = $work();
        });

        return $result;
    }

    public function audit(
        ?int $actorId,
        string $entityType,
        int $entityId,
        string $action,
        string $details
    ): void {
        $this->database->insert('audit_logs', [
            'actor_user_id' => $actorId,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'action' => $action,
            'details' => $details,
        ]);
    }

    private function table(string $resource): string
    {
        if (!isset(self::TABLES[$resource])) {
            throw new RuntimeException('Type de ressource invalide.');
        }

        return self::TABLES[$resource];
    }
}
