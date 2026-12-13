<?php

declare(strict_types=1);

namespace App\Repository;

use Medoo\Medoo;
use PDO;

final class PlanningRepository
{
    public function __construct(private Medoo $database)
    {
    }

    public function activity(int $id): ?array
    {
        $row = $this->database->get(
            'activities',
            ['id', 'event_id', 'title', 'starts_at', 'ends_at', 'status', 'min_volunteers'],
            ['id' => $id]
        );
        return is_array($row) ? $row : null;
    }

    public function user(int $id): ?array
    {
        $row = $this->database->get(
            'users',
            ['id', 'first_name', 'last_name', 'role', 'is_active'],
            ['id' => $id]
        );
        return is_array($row) ? $row : null;
    }

    public function assignmentForActivityUser(int $activityId, int $userId): ?array
    {
        $row = $this->database->get(
            'assignments',
            ['id', 'status'],
            ['activity_id' => $activityId, 'user_id' => $userId]
        );
        return is_array($row) ? $row : null;
    }

    public function equipment(int $id): ?array
    {
        $row = $this->database->get(
            'equipment',
            ['id', 'name', 'quantity', 'status'],
            ['id' => $id]
        );
        return is_array($row) ? $row : null;
    }

    public function overlappingAssignment(int $userId, int $activityId): ?array
    {
        $statement = $this->database->query(
            'SELECT a.id, a.title, a.starts_at, a.ends_at
             FROM assignments ass
             INNER JOIN activities a ON a.id = ass.activity_id
             INNER JOIN activities target ON target.id = :activityId
             WHERE ass.user_id = :userId
               AND ass.status = \'ASSIGNED\'
               AND ass.activity_id <> :activityId
               AND a.starts_at < target.ends_at
               AND a.ends_at > target.starts_at
             LIMIT 1',
            [
                ':userId' => $userId,
                ':activityId' => $activityId,
            ]
        );
        $row = $statement === null ? false : $statement->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    }

    public function createAssignment(int $activityId, int $userId): array
    {
        $this->database->insert('assignments', [
            'activity_id' => $activityId,
            'user_id' => $userId,
            'status' => 'ASSIGNED',
        ]);
        $id = (int) $this->database->id();

        $row = $this->database->get(
            'assignments',
            ['id', 'activity_id', 'user_id', 'status', 'created_at'],
            ['id' => $id]
        );
        return is_array($row) ? $row : [];
    }

    public function reactivateAssignment(int $assignmentId): array
    {
        $this->database->update(
            'assignments',
            ['status' => 'ASSIGNED'],
            ['id' => $assignmentId, 'status' => 'CANCELLED']
        );
        return $this->assignment($assignmentId) ?? [];
    }

    public function assignment(int $id): ?array
    {
        $row = $this->database->get(
            'assignments',
            ['id', 'activity_id', 'user_id', 'status', 'created_at'],
            ['id' => $id]
        );
        return is_array($row) ? $row : null;
    }

    public function activeAssignmentUserIds(int $activityId): array
    {
        return array_map(
            'intval',
            $this->database->select('assignments', 'user_id', [
                'activity_id' => $activityId,
                'status' => 'ASSIGNED',
            ])
        );
    }

    public function overlappingAssignmentForPeriod(
        int $userId,
        ?int $activityId,
        string $startsAt,
        string $endsAt
    ): ?array {
        $statement = $this->database->query(
            'SELECT a.title
             FROM assignments ass
             INNER JOIN activities a ON a.id = ass.activity_id
             WHERE ass.user_id = :userId
               AND ass.status = \'ASSIGNED\'
               AND ass.activity_id <> :activityId
               AND a.starts_at < :endsAt
               AND a.ends_at > :startsAt
             LIMIT 1',
            [
                ':userId' => $userId,
                ':activityId' => $activityId ?? 0,
                ':startsAt' => $startsAt,
                ':endsAt' => $endsAt,
            ]
        );
        $row = $statement === null ? false : $statement->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $row : null;
    }

    public function eventIdForActivity(int $activityId): ?int
    {
        $eventId = $this->database->get('activities', 'event_id', ['id' => $activityId]);
        return $eventId === null || $eventId === false ? null : (int) $eventId;
    }

    public function unpublishEventIfUnderstaffed(int $activityId): void
    {
        $eventId = $this->eventIdForActivity($activityId);
        if ($eventId === null) {
            return;
        }

        if ($this->database->count('activities', [
            'event_id' => $eventId,
            'status[!]' => 'CANCELLED',
        ]) === 0) {
            $this->database->update('events', ['status' => 'DRAFT'], [
                'id' => $eventId,
                'status' => 'PUBLISHED',
            ]);
            return;
        }

        $statement = $this->database->query(
            'SELECT a.id
             FROM activities a
             LEFT JOIN assignments ass ON ass.activity_id = a.id
             WHERE a.event_id = :eventId
               AND a.status <> \'CANCELLED\'
             GROUP BY a.id, a.min_volunteers
             HAVING COUNT(DISTINCT CASE WHEN ass.status = \'ASSIGNED\' THEN ass.user_id END)
                    < CASE WHEN a.min_volunteers < 1 THEN 1 ELSE a.min_volunteers END
             LIMIT 1',
            [':eventId' => $eventId]
        );
        $understaffed = $statement === null ? false : $statement->fetch(PDO::FETCH_ASSOC);
        if (is_array($understaffed)) {
            $this->database->update('events', ['status' => 'DRAFT'], [
                'id' => $eventId,
                'status' => 'PUBLISHED',
            ]);
        }
    }

    public function cancelAssignment(int $assignmentId): bool
    {
        $result = $this->database->update(
            'assignments',
            ['status' => 'CANCELLED'],
            ['id' => $assignmentId, 'status' => 'ASSIGNED']
        );
        return $result !== null && $result->rowCount() > 0;
    }

    public function assignedCount(int $activityId): int
    {
        return (int) $this->database->count('assignments', [
            'activity_id' => $activityId,
            'status' => 'ASSIGNED',
        ]);
    }

    public function markActivityReady(int $activityId): void
    {
        $this->database->update('activities', ['status' => 'READY'], ['id' => $activityId]);
    }


    public function overlappingApprovedQuantity(int $equipmentId, int $activityId): int
    {
        $statement = $this->database->query(
            'SELECT COALESCE(SUM(ea.quantity_requested), 0) AS quantity
             FROM equipment_allocations ea
             INNER JOIN activities a ON a.id = ea.activity_id
             INNER JOIN activities target ON target.id = :activityId
             WHERE ea.equipment_id = :equipmentId
               AND ea.status = \'APPROVED\'
               AND a.starts_at < target.ends_at
               AND a.ends_at > target.starts_at',
            [
                ':equipmentId' => $equipmentId,
                ':activityId' => $activityId,
            ]
        );
        $row = $statement === null ? false : $statement->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? (int) $row['quantity'] : 0;
    }

    public function createAllocation(int $activityId, int $equipmentId, int $quantity): array
    {
        $this->database->insert('equipment_allocations', [
            'activity_id' => $activityId,
            'equipment_id' => $equipmentId,
            'quantity_requested' => $quantity,
            'status' => 'APPROVED',
            'expected_return_at' => null,
            'actual_return_at' => null,
        ]);
        $id = (int) $this->database->id();
        $row = $this->database->get(
            'equipment_allocations',
            ['id', 'activity_id', 'equipment_id', 'quantity_requested', 'status', 'expected_return_at', 'actual_return_at'],
            ['id' => $id]
        );
        return is_array($row) ? $row : [];
    }

    public function allocationForActivityEquipment(int $activityId, int $equipmentId): ?array
    {
        $row = $this->database->get(
            'equipment_allocations',
            ['id', 'activity_id', 'equipment_id', 'quantity_requested', 'status'],
            ['activity_id' => $activityId, 'equipment_id' => $equipmentId]
        );
        return is_array($row) ? $row : null;
    }

    public function reactivateAllocation(int $allocationId, int $quantity): array
    {
        $this->database->update(
            'equipment_allocations',
            [
                'quantity_requested' => $quantity,
                'status' => 'APPROVED',
                'expected_return_at' => null,
                'actual_return_at' => null,
            ],
            ['id' => $allocationId, 'status' => 'CANCELLED']
        );
        return $this->allocation($allocationId) ?? [];
    }

    public function cancelAllocation(int $allocationId): bool
    {
        $result = $this->database->update(
            'equipment_allocations',
            ['status' => 'CANCELLED'],
            ['id' => $allocationId]
        );
        return $result !== null && $result->rowCount() > 0;
    }

    public function allocation(int $id): ?array
    {
        $row = $this->database->get(
            'equipment_allocations',
            ['id', 'activity_id', 'equipment_id', 'quantity_requested', 'status'],
            ['id' => $id]
        );
        return is_array($row) ? $row : null;
    }

    public function dashboardActivities(): array
    {
        return $this->database->select(
            'activities',
            ['id', 'title', 'location', 'starts_at', 'ends_at', 'status', 'min_volunteers'],
            ['ORDER' => ['starts_at' => 'ASC']]
        );
    }

    public function volunteerAssignments(int $userId): array
    {
        $statement = $this->database->query(
            'SELECT a.id AS activity_id, a.title, a.location, a.starts_at, a.ends_at, a.status
             FROM assignments ass
             INNER JOIN activities a ON a.id = ass.activity_id
             WHERE ass.user_id = :userId AND ass.status = \'ASSIGNED\'
             ORDER BY a.starts_at ASC',
            [':userId' => $userId]
        );
        return $statement === null ? [] : $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}
