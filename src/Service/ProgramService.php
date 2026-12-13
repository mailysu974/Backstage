<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\ProgramRepository;

final class ProgramService
{
    public function __construct(private ProgramRepository $repository)
    {
    }

    public function published(): array
    {
        return $this->repository->published();
    }

    public function publishedActivity(int $activityId): ?array
    {
        return $this->repository->publishedActivity($activityId);
    }
}
