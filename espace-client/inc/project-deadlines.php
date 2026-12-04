<?php
declare(strict_types=1);

function valid_project_deadline(string $date): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || (int) substr($date, 0, 4) < 1000) {
        return false;
    }
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date, new DateTimeZone('Europe/Paris'));
    return $parsed !== false && $parsed->format('Y-m-d') === $date;
}

function project_deadline_alert(array $project, DateTimeImmutable $today): ?string
{
    $date = (string) ($project['due_date'] ?? '');
    if (in_array($project['status'], ['termine', 'refuse'], true) || !valid_project_deadline($date)) {
        return null;
    }
    $days = (int) $today->diff(new DateTimeImmutable($date, $today->getTimezone()))->format('%r%a');
    if ($days < 0) {
        return 'En retard';
    }
    if ($days === 0) {
        return 'Aujourd’hui';
    }
    return $days <= 3 ? 'Dans ' . $days . ' jour' . ($days > 1 ? 's' : '') : null;
}
