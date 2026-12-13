<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\PlanningRepository;
use InvalidArgumentException;

final class PlanningService
{
    public function __construct(private PlanningRepository $repository)
    {
    }

    public function assign(int $activityId, int $userId): array
    {
        $activity = $this->repository->activity($activityId);
        if ($activity === null) {
            throw new InvalidArgumentException('ACTIVITY_NOT_FOUND');
        }

        $user = $this->repository->user($userId);
        if ($user === null || !(bool) $user['is_active'] || $user['role'] !== 'VOLUNTEER') {
            throw new InvalidArgumentException('USER_NOT_FOUND');
        }

        $existing = $this->repository->assignmentForActivityUser($activityId, $userId);
        if (is_array($existing) && $existing['status'] === 'ASSIGNED') {
            throw new InvalidArgumentException('Ce bénévole est déjà affecté à cette activité.');
        }

        $conflict = $this->repository->overlappingAssignment($userId, $activityId);
        if ($conflict !== null) {
            throw new InvalidArgumentException(
                'B1 — Le bénévole est déjà affecté à « ' . $conflict['title'] . ' » sur un créneau qui chevauche cette activité.'
            );
        }

        return is_array($existing)
            ? $this->repository->reactivateAssignment((int) $existing['id'])
            : $this->repository->createAssignment($activityId, $userId);
    }

    public function validateVolunteerSelection(
        ?int $activityId,
        string $startsAt,
        string $endsAt,
        array $userIds
    ): array {
        $validated = [];
        foreach ($userIds as $value) {
            $userId = filter_var($value, FILTER_VALIDATE_INT);
            if ($userId === false || $userId < 1) {
                throw new InvalidArgumentException('La sélection des bénévoles est invalide.');
            }
            if (isset($validated[$userId])) {
                continue;
            }

            $user = $this->repository->user($userId);
            $alreadyAssigned = $activityId !== null
                && in_array($userId, $this->repository->activeAssignmentUserIds($activityId), true);
            if ($user === null || $user['role'] !== 'VOLUNTEER'
                || (!(bool) $user['is_active'] && !$alreadyAssigned)) {
                throw new InvalidArgumentException('Un bénévole sélectionné est introuvable ou inactif.');
            }

            $conflict = $this->repository->overlappingAssignmentForPeriod(
                $userId,
                $activityId,
                $startsAt,
                $endsAt
            );
            if ($conflict !== null) {
                throw new InvalidArgumentException(
                    'B1 — ' . $user['first_name'] . ' ' . $user['last_name']
                    . ' est déjà affecté à « ' . $conflict['title']
                    . ' » sur un créneau qui chevauche cette activité.'
                );
            }

            $validated[$userId] = $userId;
        }

        return array_values($validated);
    }

    public function synchronizeAssignments(int $activityId, array $userIds): void
    {
        $activity = $this->repository->activity($activityId);
        if ($activity === null) {
            throw new InvalidArgumentException('ACTIVITY_NOT_FOUND');
        }

        $userIds = $this->validateVolunteerSelection(
            $activityId,
            (string) $activity['starts_at'],
            (string) $activity['ends_at'],
            $userIds
        );
        $wanted = array_fill_keys($userIds, true);
        $currentIds = $this->repository->activeAssignmentUserIds($activityId);

        foreach ($currentIds as $userId) {
            if (!isset($wanted[$userId])) {
                $assignment = $this->repository->assignmentForActivityUser($activityId, $userId);
                if ($assignment !== null) {
                    $this->repository->cancelAssignment((int) $assignment['id']);
                }
            }
        }

        foreach ($userIds as $userId) {
            if (!in_array($userId, $currentIds, true)) {
                $this->assign($activityId, $userId);
            }
        }

        $this->repository->unpublishEventIfUnderstaffed($activityId);
    }

    public function unassign(int $assignmentId): array
    {
        $assignment = $this->repository->assignment($assignmentId);
        if ($assignment === null) {
            throw new InvalidArgumentException('ASSIGNMENT_NOT_FOUND');
        }
        if ($assignment['status'] !== 'ASSIGNED') {
            throw new InvalidArgumentException('Cette affectation est déjà annulée.');
        }

        if (!$this->repository->cancelAssignment($assignmentId)) {
            throw new InvalidArgumentException('Cette affectation a déjà été annulée.');
        }
        $activity = $this->repository->activity((int) $assignment['activity_id']);
        if ($activity === null) {
            throw new InvalidArgumentException('ACTIVITY_NOT_FOUND');
        }
        $count = $this->repository->assignedCount((int) $activity['id']);
        $this->repository->unpublishEventIfUnderstaffed((int) $activity['id']);

        return [
            'assignment' => $this->repository->assignment($assignmentId),
            'activity' => $this->withPreparationState($activity, $count),
        ];
    }

    public function withPreparationState(array $activity, ?int $assigned = null): array
    {
        $assigned = $assigned ?? $this->repository->assignedCount((int) $activity['id']);
        $minimum = max(1, (int) $activity['min_volunteers']);
        $isBelowMinimum = $assigned < $minimum;
        $preparationStatus = match ((string) $activity['status']) {
            'READY' => $isBelowMinimum ? 'TO_REVIEW' : 'READY',
            'PUBLISHED' => 'PUBLISHED',
            'CANCELLED' => 'CANCELLED',
            default => $isBelowMinimum ? 'INCOMPLETE' : 'IN_PREPARATION',
        };

        $staffScore = (int) round(min(1, $assigned / $minimum) * 60);
        $statusScore = match ($preparationStatus) {
            'READY', 'PUBLISHED' => 40,
            'IN_PREPARATION' => 20,
            'INCOMPLETE', 'TO_REVIEW' => 10,
            default => 0,
        };
        $preparationScore = min(100, $staffScore + $statusScore);
        $preparationColor = match (true) {
            $preparationScore >= 80 => 'GREEN',
            $preparationScore >= 50 => 'AMBER',
            default => 'RED',
        };

        $activity['assigned'] = $assigned;
        $activity['minimum'] = $minimum;
        $activity['preparation_status'] = $preparationStatus;
        $activity['preparation_label'] = match ($preparationStatus) {
            'TO_REVIEW' => 'À REVOIR',
            'READY' => 'Prête',
            'PUBLISHED' => 'Publiée',
            'CANCELLED' => 'Annulée',
            'INCOMPLETE' => 'À compléter',
            default => 'En préparation',
        };
        $activity['preparation_score'] = $preparationScore;
        $activity['preparation_color'] = $preparationColor;

        return $activity;
    }

    public function allocate(int $activityId, int $equipmentId, int $quantity): array
    {
        if ($quantity < 1) {
            throw new InvalidArgumentException('La quantité demandée doit être supérieure à zéro.');
        }

        $activity = $this->repository->activity($activityId);
        if ($activity === null) {
            throw new InvalidArgumentException('ACTIVITY_NOT_FOUND');
        }

        $equipment = $this->repository->equipment($equipmentId);
        if ($equipment === null) {
            throw new InvalidArgumentException('EQUIPMENT_NOT_FOUND');
        }
        if ($equipment['status'] !== 'AVAILABLE') {
            throw new InvalidArgumentException('B3 — Cet équipement n’est pas disponible.');
        }

        $used = $this->repository->overlappingApprovedQuantity($equipmentId, $activityId);
        $remaining = (int) $equipment['quantity'] - $used;
        if ($quantity > $remaining) {
            throw new InvalidArgumentException(
                'B3 — Stock insuffisant : ' . $remaining . ' unité(s) restante(s) sur les créneaux concernés.'
            );
        }

        $existing = $this->repository->allocationForActivityEquipment($activityId, $equipmentId);
        if ($existing !== null) {
            if ($existing['status'] !== 'CANCELLED') {
                throw new InvalidArgumentException('Ce matériel est déjà réservé pour cette activité.');
            }
            return $this->repository->reactivateAllocation((int) $existing['id'], $quantity);
        }

        return $this->repository->createAllocation($activityId, $equipmentId, $quantity);
    }

    public function cancelAllocation(int $allocationId): array
    {
        $allocation = $this->repository->allocation($allocationId);
        if ($allocation === null) {
            throw new InvalidArgumentException('ALLOCATION_NOT_FOUND');
        }
        if ($allocation['status'] === 'CANCELLED') {
            throw new InvalidArgumentException('Cette allocation est déjà annulée.');
        }
        $this->repository->cancelAllocation($allocationId);
        return $this->repository->allocation($allocationId) ?? [];
    }

    public function markReady(int $activityId): array
    {
        $activity = $this->repository->activity($activityId);
        if ($activity === null) {
            throw new InvalidArgumentException('ACTIVITY_NOT_FOUND');
        }

        $assigned = $this->repository->assignedCount($activityId);
        $minimum = max(1, (int) $activity['min_volunteers']);
        if ($assigned < $minimum) {
            throw new InvalidArgumentException(
                'B5 — Effectif insuffisant : ' . $assigned . ' / minimum ' . $minimum . '.'
            );
        }

        $this->repository->markActivityReady($activityId);
        return $this->repository->activity($activityId) ?? [];
    }

    public function dashboard(): array
    {
        $activities = $this->repository->dashboardActivities();
        foreach ($activities as &$activity) {
            $assigned = $this->repository->assignedCount((int) $activity['id']);
            $activity = $this->withPreparationState($activity, $assigned);
        }
        unset($activity);
        return $activities;
    }

    public function volunteerAssignments(int $userId): array
    {
        return $this->repository->volunteerAssignments($userId);
    }
}
