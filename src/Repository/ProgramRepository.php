<?php

declare(strict_types=1);

namespace App\Repository;

use Medoo\Medoo;

final class ProgramRepository
{
    public function __construct(private Medoo $database)
    {
    }

    public function published(): array
    {
        return $this->database->select(
            'v_public_program',
            [
                'event_id',
                'event_title',
                'activity_id',
                'activity_title',
                'activity_description',
                'location',
                'starts_at',
                'ends_at',
            ],
            ['ORDER' => ['starts_at' => 'ASC']]
        );
    }

    public function publishedActivity(int $activityId): ?array
    {
        $row = $this->database->get(
            'v_public_program',
            [
                'event_id',
                'event_title',
                'activity_id',
                'activity_title',
                'activity_description',
                'location',
                'starts_at',
                'ends_at',
            ],
            ['activity_id' => $activityId]
        );

        return is_array($row) ? $row : null;
    }
}
