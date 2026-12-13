<?php

declare(strict_types=1);

namespace App\Repository;

use Medoo\Medoo;
use PDO;
use RuntimeException;

final class EquipmentRepository
{
    public function __construct(private Medoo $database)
    {
    }

    public function all(): array
    {
        return $this->database->select(
            'v_equipment_inventory',
            ['id', 'name', 'quantity', 'status', 'created_at'],
            ['ORDER' => ['id' => 'DESC']]
        );
    }

    public function summary(): array
    {
        return $this->database->select(
            'v_equipment_status_summary',
            ['status', 'equipment_count', 'total_quantity'],
            ['ORDER' => ['status' => 'ASC']]
        );
    }

    public function lateReturns(): array
    {
        return $this->database->select(
            'v_late_equipment_returns',
            [
                'allocation_id',
                'equipment_name',
                'activity_title',
                'quantity_requested',
                'expected_return_at',
                'actual_return_at',
                'delay_minutes',
            ],
            ['ORDER' => ['expected_return_at' => 'ASC']]
        );
    }

    public function find(int $id): ?array
    {
        $row = $this->database->get(
            'v_equipment_inventory',
            ['id', 'name', 'quantity', 'status', 'created_at'],
            ['id' => $id]
        );

        return is_array($row) ? $row : null;
    }

    public function create(string $name, int $quantity, string $status): array
    {
        $statement = $this->database->query(
            'CALL sp_create_equipment(:name, :quantity, :status)',
            [
                ':name' => $name,
                ':quantity' => $quantity,
                ':status' => $status,
            ]
        );

        if ($statement === null) {
            throw new RuntimeException('La procédure de création du matériel a échoué.');
        }

        try {
            $result = $statement->fetch(PDO::FETCH_ASSOC);
        } finally {
            $statement->closeCursor();
        }

        $rawId = is_array($result) ? ($result['id'] ?? null) : null;
        $id = filter_var($rawId, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            throw new RuntimeException(
                'La procédure de création du matériel n’a pas retourné son identifiant.'
            );
        }

        $equipment = $this->find($id);
        if ($equipment === null) {
            throw new RuntimeException(
                'Le matériel créé par la procédure est introuvable.'
            );
        }

        return $equipment;
    }
}
