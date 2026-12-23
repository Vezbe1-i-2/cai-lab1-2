<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

// Odgovor na preflight OPTIONS zahtev pregledača
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$dataFile = __DIR__ . '/tasks.json';

// Kreiranje inicijalnog fajla ako ne postoji
if (!file_exists($dataFile)) {
    $initialTasks = [
        ['id' => 1, 'title' => 'Kreirati GitHub organizaciju', 'done' => true],
        ['id' => 2, 'title' => 'Podesiti Branch Protection za main', 'done' => false]
    ];
    file_put_contents($dataFile, json_encode($initialTasks, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    echo file_get_contents($dataFile);
    exit;
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['title']) || trim($input['title']) === '') {
        http_response_code(400);
        echo json_encode(['error' => 'Naslov zadatka je obavezan.']);
        exit;
    }

    $tasks = json_decode(file_get_contents($dataFile), true);
    $newTask = [
        'id' => time(),
        'title' => htmlspecialchars(trim($input['title']), ENT_QUOTES, 'UTF-8'),
        'done' => false
    ];

    $tasks[] = $newTask;
    file_put_contents($dataFile, json_encode($tasks, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

    http_response_code(201);
    echo json_encode($newTask, JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Metoda nije podržana.']);
