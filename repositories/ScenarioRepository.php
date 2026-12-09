<?php

declare(strict_types=1);

final class ScenarioRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function all(): array
    {
        return $this->pdo->query('SELECT * FROM scenarios ORDER BY updated_at DESC, id DESC')->fetchAll();
    }

    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM scenarios WHERE id = ?');
        $statement->execute([$id]);
        $scenario = $statement->fetch();
        return $scenario === false ? null : $scenario;
    }

    public function save(?int $id, string $name, array $values): bool
    {
        $parameters = [$name, moneyDecimal($values['price']), moneyDecimal($values['cost']),
            moneyDecimal($values['cac']), moneyDecimal($values['fixed']), $values['sales']];

        if ($id === null) {
            $statement = $this->pdo->prepare('INSERT INTO scenarios
                (name, average_check, unit_cost, cac, fixed_costs, sales_count) VALUES (?, ?, ?, ?, ?, ?)');
        } else {
            $statement = $this->pdo->prepare('UPDATE scenarios
                SET name = ?, average_check = ?, unit_cost = ?, cac = ?, fixed_costs = ?, sales_count = ?,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?');
            $parameters[] = $id;
        }

        $statement->execute($parameters);
        return $statement->rowCount() === 1;
    }

    public function delete(int $id): bool
    {
        $statement = $this->pdo->prepare('DELETE FROM scenarios WHERE id = ?');
        $statement->execute([$id]);
        return $statement->rowCount() === 1;
    }
}

function scenarioInputs(array $scenario): array
{
    return [
        'price' => (string) $scenario['average_check'],
        'cost' => (string) $scenario['unit_cost'],
        'cac' => (string) $scenario['cac'],
        'fixed' => (string) $scenario['fixed_costs'],
        'sales' => (string) $scenario['sales_count'],
    ];
}
