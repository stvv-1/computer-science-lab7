<?php
declare(strict_types=1);

require __DIR__ . '/robot.php';
require __DIR__ . '/maze.php';
require __DIR__ . '/maps.php';

function verify(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

function checkPath(array $maze, array $result, string $name): void
{
    $path = $result['path'];
    if ($result['status'] === 'no_path') {
        verify($path === [] && $result['moves'] === null, $name);
        return;
    }
    verify($path[0] === $maze['start'], "$name Старт");
    verify(count($path) - 1 === $result['moves'], "$name Число шагов");
    foreach ($path as $i => [$r, $c]) {
        verify(canMove($maze['grid'], [$r, $c]), "$name Стена или граница");
        if ($i > 0) {
            [$x, $y] = $path[$i - 1];
            verify(abs($x - $r) + abs($y - $c) === 1, "$name Переход $i");
        }
    }
    verify((end($path) === $maze['goal']) === ($result['status'] === 'found'), "$name Цель");
}

// Статус робота, перемещения робота, кратчайшая длина (null — пути нет).
$expected = [
    'A' => ['found', 4, 4], 'B' => ['found', 8, 8],
    'C' => ['trapped', 0, null], 'D' => ['cycle', 17, 4],
    'E' => ['found', 2, 2], 'V4' => ['found', 14, 8],
    'GitHub-4' => ['cycle', 12, 9], 'Fork' => ['found', 8, 4],
];

verify(turnRobot(0, -1) === 3 && turnRobot(3, 1) === 0, 'Повороты');
verify(!canStep(['S.G'], 0, -1) && !canStep(['S.G'], 0, 3), 'Границы');
foreach ($maps as $name => $map) {
    $maze = parseMaze($map);
    $robot = runRobot($map);
    $reference = rightHand($maze);
    $bfs = bfs($maze);
    [$status, $moves, $length] = $expected[$name];
    verify([$robot['status'], $robot['moves']] === [$status, $moves], "$name Робот");
    verify($bfs['moves'] === $length, "$name Длина BFS");
    verify($bfs['status'] === ($length === null ? 'no_path' : 'found'), "$name BFS");
    foreach ($robot as $key => $value) {
        verify($value === $reference[$key], "$name Отличие от образца в $key");
    }
    checkPath($maze, $robot, $name);
    checkPath($maze, $bfs, $name);
    echo "$name BFS ", json_encode($bfs, JSON_THROW_ON_ERROR), PHP_EOL;
}
foreach ($invalid as $name => $map) {
    try {
        runRobot($map);
        throw new RuntimeException("$name Ошибка не обнаружена");
    } catch (InvalidArgumentException $error) {
        echo "$name OK", PHP_EOL;
    }
}
echo "Все проверки пройдены.", PHP_EOL;
