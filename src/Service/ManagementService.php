<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\ManagementRepository;
use DateTimeImmutable;
use InvalidArgumentException;

final class ManagementService
{
    private const STATUSES = [
        'events' => [
            'DRAFT' => 'Brouillon',
            'PUBLISHED' => 'Publié',
            'CLOSED' => 'Clôturé',
        ],
        'activities' => [
            'PLANNED' => 'Planifiée',
            'READY' => 'Prête',
            'PUBLISHED' => 'Publiée',
            'CANCELLED' => 'Annulée',
        ],
        'equipment' => [
            'AVAILABLE' => 'Disponible',
            'MAINTENANCE' => 'En maintenance',
            'UNAVAILABLE' => 'Indisponible',
        ],
        'incidents' => [
            'OPEN' => 'Ouvert',
            'IN_PROGRESS' => 'En cours',
            'RESOLVED' => 'Résolu',
        ],
    ];

    public function __construct(
        private ManagementRepository $repository,
        private EquipmentService $equipmentService,
        private PlanningService $planningService
    ) {
    }

    public function all(string $resource): array
    {
        $this->assertResource($resource);
        return $this->repository->all($resource);
    }

    public function get(string $resource, int $id): ?array
    {
        $this->assertResource($resource);
        return $this->repository->find($resource, $id);
    }

    public function statusOptions(string $resource): array
    {
        if (!isset(self::STATUSES[$resource])) {
            throw new InvalidArgumentException('Type de statut inconnu.');
        }

        return self::STATUSES[$resource];
    }

    public function fields(string $resource): array
    {
        return match ($resource) {
            'events' => [
                ['name' => 'title', 'label' => 'Nom de l’événement', 'type' => 'text', 'required' => true, 'maxlength' => 180],
                ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'maxlength' => 16000],
                ['name' => 'starts_at', 'label' => 'Début (date et heure)', 'type' => 'datetime-local', 'required' => true],
                ['name' => 'ends_at', 'label' => 'Fin (date et heure)', 'type' => 'datetime-local', 'required' => true],
                ['name' => 'status', 'label' => 'État', 'type' => 'select', 'options' => self::STATUSES['events']],
            ],
            'activities' => [
                ['name' => 'event_id', 'label' => 'Événement', 'type' => 'select', 'source' => 'events', 'required' => true],
                ['name' => 'title', 'label' => 'Nom de l’activité', 'type' => 'text', 'required' => true, 'maxlength' => 180],
                ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'maxlength' => 16000],
                ['name' => 'location', 'label' => 'Lieu', 'type' => 'text', 'required' => true, 'maxlength' => 180],
                ['name' => 'starts_at', 'label' => 'Début (date et heure)', 'type' => 'datetime-local', 'required' => true],
                ['name' => 'ends_at', 'label' => 'Fin (date et heure)', 'type' => 'datetime-local', 'required' => true],
                ['name' => 'min_volunteers', 'label' => 'Bénévoles minimum', 'type' => 'number', 'required' => true, 'min' => 1],
                ['name' => 'volunteer_ids', 'label' => 'Bénévoles affectés', 'type' => 'volunteer_picker', 'source' => 'volunteers'],
                ['name' => 'status', 'label' => 'État', 'type' => 'select', 'options' => self::STATUSES['activities']],
            ],
            'volunteers' => [
                ['name' => 'first_name', 'label' => 'Prénom', 'type' => 'text', 'required' => true, 'maxlength' => 100],
                ['name' => 'last_name', 'label' => 'Nom', 'type' => 'text', 'required' => true, 'maxlength' => 100],
                ['name' => 'email', 'label' => 'Adresse e-mail', 'type' => 'email', 'required' => true, 'maxlength' => 254],
                ['name' => 'password', 'label' => 'Mot de passe', 'type' => 'password', 'required_on_create' => true, 'minlength' => 8],
                ['name' => 'is_active', 'label' => 'Compte actif', 'type' => 'checkbox'],
            ],
            'equipment' => [
                ['name' => 'name', 'label' => 'Nom du matériel', 'type' => 'text', 'required' => true, 'maxlength' => 150],
                ['name' => 'quantity', 'label' => 'Quantité disponible', 'type' => 'number', 'required' => true, 'min' => 0],
                ['name' => 'status', 'label' => 'Disponibilité', 'type' => 'select', 'options' => self::STATUSES['equipment']],
            ],
            'incidents' => [
                ['name' => 'activity_id', 'label' => 'Activité concernée', 'type' => 'select', 'source' => 'activities', 'required' => true],
                ['name' => 'title', 'label' => 'Titre', 'type' => 'text', 'required' => true, 'maxlength' => 180],
                ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'required' => true, 'maxlength' => 16000],
                ['name' => 'status', 'label' => 'État', 'type' => 'select', 'options' => self::STATUSES['incidents']],
            ],
            default => throw new InvalidArgumentException('Type de page inconnu.'),
        };
    }

    public function save(
        string $resource,
        ?int $id,
        array $input,
        int $actorId
    ): int {
        $this->assertResource($resource);
        $current = $id === null ? null : $this->repository->find($resource, $id);
        if ($id !== null && $current === null) {
            throw new InvalidArgumentException('Élément introuvable.');
        }

        $selectedVolunteerIds = null;
        if ($resource === 'activities' && array_key_exists('volunteer_ids_present', $input)) {
            $rawSelectedIds = $input['volunteer_ids'] ?? [];
            if (!is_array($rawSelectedIds)) {
                throw new InvalidArgumentException('La sélection des bénévoles est invalide.');
            }
            $startsAt = $this->dateTime($input['starts_at'] ?? null, 'Le début');
            $endsAt = $this->dateTime($input['ends_at'] ?? null, 'La fin');
            $selectedVolunteerIds = $this->planningService->validateVolunteerSelection(
                $id,
                $startsAt,
                $endsAt,
                $rawSelectedIds
            );
        }

        $values = match ($resource) {
            'events' => $this->eventValues($input, $id),
            'activities' => $this->activityValues($input, $id, $selectedVolunteerIds, $current),
            'volunteers' => $this->volunteerValues($input, $id),
            'equipment' => $this->equipmentValues($input, $id),
            'incidents' => $this->incidentValues($input, $actorId, $current),
        };

        if ($resource === 'activities') {
            $savedId = $this->repository->transaction(function () use (
                $resource,
                $id,
                $values,
                $selectedVolunteerIds,
                $current,
                $actorId
            ): int {
                $activityId = $this->repository->save($resource, $id, $values);
                if ($selectedVolunteerIds !== null) {
                    $this->planningService->synchronizeAssignments($activityId, $selectedVolunteerIds);
                } else {
                    $this->repository->unpublishEventIfUnderstaffed((int) $values['event_id']);
                }
                if ($current !== null && (int) $current['event_id'] !== (int) $values['event_id']) {
                    $this->repository->unpublishEventIfUnderstaffed((int) $current['event_id']);
                }
                $this->repository->audit(
                    $actorId,
                    $this->auditType($resource),
                    $activityId,
                    $id === null ? 'CREATED' : 'UPDATED',
                    $selectedVolunteerIds === null
                        ? 'Modification depuis le formulaire de gestion.'
                        : 'Activité enregistrée avec les bénévoles sélectionnés.'
                );

                return $activityId;
            });

            return (int) $savedId;
        }

        $savedId = $resource === 'equipment' && $id === null
            ? (int) $this->equipmentService->create($values)['id']
            : $this->repository->save($resource, $id, $values);
        if ($resource !== 'equipment') {
            $this->repository->audit(
                $actorId,
                $this->auditType($resource),
                $savedId,
                $id === null ? 'CREATED' : 'UPDATED',
                'Modification depuis le formulaire de gestion.'
            );
        }

        return $savedId;
    }

    public function delete(string $resource, int $id, int $actorId): void
    {
        $this->assertResource($resource);
        $item = $this->repository->find($resource, $id);
        if ($item === null) {
            throw new InvalidArgumentException('Élément introuvable.');
        }
        if ($resource === 'volunteers' && !in_array((string) $item['role'], ['VOLUNTEER'], true)) {
            throw new InvalidArgumentException('Seuls les comptes bénévoles peuvent être supprimés ici.');
        }
        if ($resource === 'activities') {
            $this->repository->transaction(function () use ($id, $actorId): void {
                $this->repository->deleteActivityReferences($id);
                $this->repository->delete('activities', $id);
                $this->repository->audit(
                    $actorId,
                    $this->auditType('activities'),
                    $id,
                    'DELETED',
                    'Activité et données liées supprimées depuis le formulaire de gestion.'
                );
            });

            return;
        }
        if ($this->repository->hasReferences($resource, $id)) {
            throw new InvalidArgumentException(
                'Suppression impossible : cet élément est encore référencé ou conservé dans l’historique. Modifiez son état plutôt que d’effacer les liens.'
            );
        }

        $this->repository->delete($resource, $id);
        if ($resource !== 'equipment') {
            $this->repository->audit(
                $actorId,
                $this->auditType($resource),
                $id,
                'DELETED',
                'Suppression depuis le formulaire de gestion.'
            );
        }
    }

    public function options(string $source): array
    {
        return match ($source) {
            'events' => $this->repository->options('events', ['id', 'title'], ['starts_at' => 'ASC']),
            'activities' => $this->repository->options('activities', ['id', 'title'], ['starts_at' => 'ASC']),
            'volunteers' => $this->repository->all('volunteers'),
            default => throw new InvalidArgumentException('Source de liste inconnue.'),
        };
    }

    public function selectedVolunteerIds(int $activityId): array
    {
        return $this->repository->assignedVolunteerIds($activityId);
    }

    private function eventValues(array $input, ?int $id): array
    {
        $values = [
            'title' => $this->requiredString($input, 'title', 'Le nom de l’événement', 180),
            'description' => $this->optionalString($input, 'description'),
            'starts_at' => $this->dateTime($input['starts_at'] ?? null, 'Le début'),
            'ends_at' => $this->dateTime($input['ends_at'] ?? null, 'La fin'),
            'status' => $this->status($input, 'events'),
        ];
        $this->validatePeriod($values['starts_at'], $values['ends_at']);
        if ($values['status'] === 'PUBLISHED') {
            if ($id === null) {
                throw new InvalidArgumentException(
                    'Un événement doit contenir au moins une activité entièrement pourvue en bénévoles avant publication.'
                );
            }
            $issue = $this->repository->eventPublicationIssue($id);
            if ($issue !== null) {
                $activityLabel = $issue['title'] === null
                    ? 'Aucune activité n’est associée à cet événement.'
                    : 'L’activité « ' . $issue['title'] . ' » ne dispose que de '
                        . $issue['assigned'] . ' bénévole(s) sur '
                        . $issue['minimum'] . ' requis.';
                throw new InvalidArgumentException(
                    'Publication refusée — affectez les bénévoles requis avant de publier. '
                    . $activityLabel
                );
            }
        }

        return $values;
    }

    private function activityValues(
        array $input,
        ?int $id,
        ?array $selectedVolunteerIds,
        ?array $current
    ): array
    {
        $eventId = $this->positiveInteger($input['event_id'] ?? null, 'L’événement');
        if (!$this->repository->exists('events', $eventId)) {
            throw new InvalidArgumentException('L’événement sélectionné est introuvable.');
        }

        $startsAt = $this->dateTime($input['starts_at'] ?? null, 'Le début');
        $endsAt = $this->dateTime($input['ends_at'] ?? null, 'La fin');
        $this->validatePeriod($startsAt, $endsAt);

        if ($id !== null) {
            $conflict = $this->repository->activityScheduleConflict($id, $startsAt, $endsAt);
            if ($conflict !== null) {
                throw new InvalidArgumentException(
                    'B1 — Ce changement d’horaire créerait un chevauchement avec « '
                    . $conflict['title'] . ' » pour un bénévole déjà affecté.'
                );
            }
        }

        $minimum = filter_var($input['min_volunteers'] ?? null, FILTER_VALIDATE_INT);
        if ($minimum === false || $minimum < 1 || $minimum > 65535) {
            throw new InvalidArgumentException('Le minimum de bénévoles doit être un entier supérieur ou égal à 1.');
        }
        $status = $this->status($input, 'activities');
        $assignedCount = $selectedVolunteerIds === null
            ? $this->repository->assignedCount($id ?? 0)
            : count($selectedVolunteerIds);
        $isDeclaredReady = $status === 'READY' && ($current['status'] ?? null) === 'READY';
        $effectiveMinimum = max(1, $minimum);
        if (in_array($status, ['READY', 'PUBLISHED'], true)
            && !$isDeclaredReady
            && $assignedCount < $effectiveMinimum) {
            throw new InvalidArgumentException(
                'B5 — Effectif insuffisant : affectez les bénévoles minimum avant de déclarer l’activité prête ou publiée.'
            );
        }

        return [
            'event_id' => $eventId,
            'title' => $this->requiredString($input, 'title', 'Le nom de l’activité', 180),
            'description' => $this->optionalString($input, 'description'),
            'location' => $this->requiredString($input, 'location', 'Le lieu', 180),
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'status' => $status,
            'min_volunteers' => $minimum,
        ];
    }

    private function volunteerValues(array $input, ?int $id): array
    {
        $email = strtolower(trim($this->requiredString($input, 'email', 'L’adresse e-mail', 254)));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('L’adresse e-mail n’est pas valide.');
        }
        if ($this->repository->hasEmail($email, $id)) {
            throw new InvalidArgumentException('Cette adresse e-mail est déjà utilisée.');
        }

        $values = [
            'first_name' => $this->requiredString($input, 'first_name', 'Le prénom', 100),
            'last_name' => $this->requiredString($input, 'last_name', 'Le nom', 100),
            'email' => $email,
            'role' => 'VOLUNTEER',
            'is_active' => $this->checkbox($input, 'is_active', $id === null),
        ];
        $password = $input['password'] ?? '';
        if (!is_string($password)) {
            throw new InvalidArgumentException('Le mot de passe doit être du texte.');
        }
        if ($id === null || $password !== '') {
            if (mb_strlen($password, 'UTF-8') < 8) {
                throw new InvalidArgumentException('Le mot de passe doit contenir au moins 8 caractères.');
            }
            $values['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }

        return $values;
    }

    private function equipmentValues(array $input, ?int $id): array
    {
        $quantity = filter_var($input['quantity'] ?? null, FILTER_VALIDATE_INT);
        if ($quantity === false || $quantity < 0 || $quantity > 4294967295) {
            throw new InvalidArgumentException('La quantité doit être un entier positif ou nul.');
        }
        if ($id !== null && $quantity < $this->repository->peakApprovedQuantity($id)) {
            throw new InvalidArgumentException(
                'Cette quantité est inférieure aux demandes déjà approuvées sur un même créneau.'
            );
        }

        return [
            'name' => $this->requiredString($input, 'name', 'Le nom du matériel', 150),
            'quantity' => $quantity,
            'status' => $this->status($input, 'equipment'),
        ];
    }

    private function incidentValues(array $input, int $actorId, ?array $current): array
    {
        $activityId = $this->positiveInteger($input['activity_id'] ?? null, 'L’activité');
        if (!$this->repository->exists('activities', $activityId)) {
            throw new InvalidArgumentException('L’activité sélectionnée est introuvable.');
        }
        $status = $this->status($input, 'incidents');

        return [
            'activity_id' => $activityId,
            'reported_by' => $current === null ? $actorId : $current['reported_by'],
            'title' => $this->requiredString($input, 'title', 'Le titre', 180),
            'description' => $this->requiredString($input, 'description', 'La description', 16000),
            'status' => $status,
            'resolved_at' => $status === 'RESOLVED'
                ? ($current['resolved_at'] ?? date('Y-m-d H:i:s'))
                : null,
        ];
    }

    private function status(array $input, string $resource): string
    {
        $status = $input['status'] ?? null;
        if (!is_string($status) || !array_key_exists($status, self::STATUSES[$resource])) {
            throw new InvalidArgumentException('L’état sélectionné est invalide.');
        }

        return $status;
    }

    private function requiredString(
        array $input,
        string $key,
        string $label,
        int $maximumLength
    ): string {
        $value = $input[$key] ?? null;
        if (!is_string($value)) {
            throw new InvalidArgumentException($label . ' doit être renseigné.');
        }
        $value = trim($value);
        if ($value === '' || mb_strlen($value, 'UTF-8') > $maximumLength) {
            throw new InvalidArgumentException(
                $label . ' est obligatoire et limité à ' . $maximumLength . ' caractères.'
            );
        }

        return $value;
    }

    private function optionalString(array $input, string $key): ?string
    {
        $value = $input[$key] ?? '';
        if (!is_string($value)) {
            throw new InvalidArgumentException('Le champ ' . $key . ' doit être du texte.');
        }
        $value = trim($value);
        if (mb_strlen($value, 'UTF-8') > 16000) {
            throw new InvalidArgumentException('La description est limitée à 16 000 caractères.');
        }

        return $value === '' ? null : $value;
    }

    private function positiveInteger(mixed $value, string $label): int
    {
        $integer = filter_var($value, FILTER_VALIDATE_INT);
        if ($integer === false || $integer < 1) {
            throw new InvalidArgumentException($label . ' doit être sélectionné.');
        }

        return $integer;
    }

    private function checkbox(array $input, string $key, bool $default): bool
    {
        if (!array_key_exists($key, $input)) {
            return $default;
        }
        if (!is_string($input[$key]) && !is_int($input[$key]) && !is_bool($input[$key])) {
            throw new InvalidArgumentException('Valeur invalide pour le champ ' . $key . '.');
        }

        $value = filter_var($input[$key], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if (!is_bool($value)) {
            throw new InvalidArgumentException('Valeur invalide pour le champ ' . $key . '.');
        }

        return $value;
    }

    private function dateTime(mixed $value, string $label): string
    {
        if (!is_string($value) || trim($value) === '') {
            throw new InvalidArgumentException($label . ' doit être renseigné.');
        }

        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value);
        $errors = DateTimeImmutable::getLastErrors();
        if ($parsed === false || (is_array($errors) && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            throw new InvalidArgumentException($label . ' n’est pas une date valide.');
        }

        return $parsed->format('Y-m-d H:i:s');
    }

    private function validatePeriod(string $startsAt, string $endsAt): void
    {
        if ($endsAt <= $startsAt) {
            throw new InvalidArgumentException('La fin doit être après le début.');
        }
    }

    private function auditType(string $resource): string
    {
        return match ($resource) {
            'events' => 'EVENT',
            'activities' => 'ACTIVITY',
            'volunteers' => 'USER',
            'incidents' => 'INCIDENT',
            default => throw new InvalidArgumentException('Type d’historique inconnu.'),
        };
    }

    private function assertResource(string $resource): void
    {
        if (!in_array($resource, ['events', 'activities', 'volunteers', 'equipment', 'incidents'], true)) {
            throw new InvalidArgumentException('Type de page inconnu.');
        }
    }
}
