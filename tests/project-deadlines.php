<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require __DIR__ . '/../espace-client/inc/project-deadlines.php';

function check(string $name, $actual, $expected): void
{
    if ($actual !== $expected) {
        throw new RuntimeException($name . ': ' . var_export($actual, true));
    }
}

check('leap day', valid_project_deadline('2028-02-29'), true);
check('invalid leap day', valid_project_deadline('2027-02-29'), false);
check('invalid date format', valid_project_deadline('12/04/2028'), false);
check('date outside MySQL range', valid_project_deadline('0999-12-31'), false);

$today = new DateTimeImmutable('2026-03-27', new DateTimeZone('Europe/Paris'));
$project = ['status' => 'encours', 'due_date' => '2026-03-30'];
check('three calendar days across daylight saving', project_deadline_alert($project, $today), 'Dans 3 jours');
check('four days is too early', project_deadline_alert(array_merge($project, ['due_date' => '2026-03-31']), $today), null);
check('tomorrow', project_deadline_alert(array_merge($project, ['due_date' => '2026-03-28']), $today), 'Dans 1 jour');
check('today', project_deadline_alert(array_merge($project, ['due_date' => '2026-03-27']), $today), 'Aujourd’hui');
check('overdue', project_deadline_alert(array_merge($project, ['due_date' => '2026-03-26']), $today), 'En retard');
check('unpaid project is still reported', project_deadline_alert(array_merge($project, ['status' => 'apayer']), $today), 'Dans 3 jours');
check('finished project is excluded', project_deadline_alert(array_merge($project, ['status' => 'termine']), $today), null);
check('refused project is excluded', project_deadline_alert(array_merge($project, ['status' => 'refuse']), $today), null);
check('unset date is excluded', project_deadline_alert(array_merge($project, ['due_date' => null]), $today), null);
check('invalid date is excluded', project_deadline_alert(array_merge($project, ['due_date' => '2026-02-30']), $today), null);
echo "Project deadline tests passed.\n";
