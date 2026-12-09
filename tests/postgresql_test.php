<?php

declare(strict_types=1);

require __DIR__ . '/calculator_test.php';
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../repositories/ScenarioRepository.php';

$pdo = database();
expect($pdo->getAttribute(PDO::ATTR_DRIVER_NAME), 'pgsql', 'database driver');
$pdo->beginTransaction();
try {
    $repository = new ScenarioRepository($pdo);
    $name = 'Проверка ' . bin2hex(random_bytes(6));
    $values = ['price' => 1001, 'cost' => 333, 'cac' => 111, 'fixed' => 1000, 'sales' => 2];
    expect($repository->save(null, $name, $values), true, 'insert scenario');
    $saved = array_values(array_filter($repository->all(), static fn ($row) => $row['name'] === $name));
    expect(count($saved), 1, 'list saved scenario');
    $id = (int) $saved[0]['id'];
    expect(scenarioInputs($repository->find($id)), [
        'price' => '10.01', 'cost' => '3.33', 'cac' => '1.11', 'fixed' => '10.00', 'sales' => '2',
    ], 'read exact decimal inputs');

    $pdo->exec("UPDATE scenarios SET updated_at = '2000-01-01 00:00:00+00' WHERE id = $id");
    expect($repository->save($id, $name, $values), true, 'save unchanged scenario');
    expect(new DateTimeImmutable($repository->find($id)['updated_at']) > new DateTimeImmutable('2000-01-01 UTC'),
        true, 'refresh update timestamp');
    expect($repository->delete($id), true, 'delete scenario');
    expect($repository->find($id), null, 'deleted scenario is absent');
    expect($repository->save($id, $name, $values), false, 'update missing scenario');
    expect($repository->delete($id), false, 'delete missing scenario');
} finally {
    $pdo->rollBack();
}

echo "PostgreSQL scenario tests passed\n";
