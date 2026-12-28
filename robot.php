<?php
declare(strict_types=1);

function turnRobot(int $direction, int $quarterTurns): int
{
    $result = ($direction + $quarterTurns) % 4;
    return $result < 0 ? $result + 4 : $result;
}

function canStep(array $map, int $row, int $col): bool
{
    return $row >= 0 && $row < count($map)
        && $col >= 0 && $col < strlen($map[$row])
        && $map[$row][$col] !== '#';
}

function atGoal(array $position, array $goal): bool
{
    return $position === $goal;
}

function findEndpoints(array $map): array
{
    if (!isset($map[0]) || !is_string($map[0]) || $map[0] === '') {
        throw new InvalidArgumentException('Пустая карта');
    }
    $width = strlen($map[0]);
    $starts = [];
    $goals = [];
    foreach ($map as $r => $line) {
        if (!is_string($line) || strlen($line) !== $width) {
            throw new InvalidArgumentException('Разная длина строк');
        }
        for ($c = 0; $c < $width; $c++) {
            $cell = $line[$c];
            if ($cell === 'S') {
                $starts[] = [$r, $c];
            } elseif ($cell === 'G') {
                $goals[] = [$r, $c];
            } elseif ($cell !== '.' && $cell !== '#') {
                throw new InvalidArgumentException("Неизвестный символ в ($r,$c)");
            }
        }
    }
    if (count($starts) !== 1 || count($goals) !== 1) {
        throw new InvalidArgumentException('Нужны ровно один S и один G');
    }
    return [$starts[0], $goals[0]];
}

function runRobot(array $map): array
{
    $map = array_values($map);
    [$position, $goal] = findEndpoints($map);
    // По часовой стрелке: север, восток, юг, запад.
    $directions = [[-1, 0], [0, 1], [1, 0], [0, -1]];
    $direction = 1;
    $path = [$position];
    $seen = [];
    $checks = 0;

    while (true) {
        if (atGoal($position, $goal)) {
            $status = 'found';
            break;
        }
        [$row, $col] = $position;
        $state = "$row,$col,$direction";
        if (isset($seen[$state])) {
            $status = 'cycle';
            break;
        }
        $seen[$state] = true;

        // Сначала направо, затем прямо, налево и назад.
        $moved = false;
        foreach ([1, 0, -1, 2] as $turn) {
            $next = turnRobot($direction, $turn);
            [$dr, $dc] = $directions[$next];
            $checks++;
            if (canStep($map, $row + $dr, $col + $dc)) {
                $direction = $next;
                $position = [$row + $dr, $col + $dc];
                $path[] = $position;
                $moved = true;
                break;
            }
        }
        if (!$moved) {
            $status = 'trapped';
            break;
        }
    }
    return ['status' => $status, 'moves' => count($path) - 1,
            'checks' => $checks, 'path' => $path];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    require __DIR__ . '/maps.php';
    foreach ($maps + $invalid as $name => $map) {
        try {
            $result = runRobot($map);
            echo "$name ", json_encode($result, JSON_THROW_ON_ERROR), PHP_EOL;
        } catch (InvalidArgumentException $error) {
            echo "$name Ошибка входа: ", $error->getMessage(), PHP_EOL;
        }
    }
}
