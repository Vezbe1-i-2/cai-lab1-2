<?php

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PATCH, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

// CORS preflight zahtev
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$dataFile = __DIR__ . '/tasks.json';

$allowedPriorities = ['Nizak', 'Srednji', 'Visok'];

// Slanje JSON odgovora
function sendJson($data, $statusCode = 200) {
    http_response_code($statusCode);

    echo json_encode(
        $data,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
    );

    exit;
}

// Učitavanje zadataka iz JSON fajla
function loadTasks($dataFile) {
    $content = file_get_contents($dataFile);

    if ($content === false) {
        sendJson(['error' => 'Nije moguće pročitati fajl sa zadacima.'], 500);
    }

    $tasks = json_decode($content, true);

    if (!is_array($tasks)) {
        sendJson(['error' => 'Podaci o zadacima nisu ispravni.'], 500);
    }

    // Kompatibilnost sa starim zadacima
    foreach ($tasks as &$task) {
        if (!isset($task['priority'])) {
            $task['priority'] = 'Srednji';
        }

        if (!isset($task['done'])) {
            $task['done'] = false;
        }
    }

    unset($task);

    return $tasks;
}

// Čuvanje zadataka u JSON fajlu
function saveTasks($dataFile, $tasks) {
    $json = json_encode(
        array_values($tasks),
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
    );

    if ($json === false) {
        sendJson(['error' => 'Greška pri obradi podataka.'], 500);
    }

    $saved = file_put_contents($dataFile, $json, LOCK_EX);

    if ($saved === false) {
        sendJson(['error' => 'Nije moguće sačuvati promene.'], 500);
    }
}

// Kreiranje početnog fajla ako ne postoji
if (!file_exists($dataFile)) {
    $initialTasks = [
        [
            'id' => 1,
            'title' => 'Kreirati GitHub organizaciju',
            'done' => true,
            'priority' => 'Srednji'
        ],
        [
            'id' => 2,
            'title' => 'Podesiti Branch Protection za main',
            'done' => false,
            'priority' => 'Visok'
        ]
    ];

    file_put_contents(
        $dataFile,
        json_encode(
            $initialTasks,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
        ),
        LOCK_EX
    );
}

$method = $_SERVER['REQUEST_METHOD'];

// GET - vraćanje svih zadataka
if ($method === 'GET') {
    $tasks = loadTasks($dataFile);
    sendJson($tasks);
}

// POST - dodavanje novog zadatka
if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);

    if (!is_array($input)) {
        sendJson(['error' => 'Neispravan JSON zahtev.'], 400);
    }

    if (
        !isset($input['title']) ||
        !is_string($input['title']) ||
        trim($input['title']) === ''
    ) {
        sendJson(['error' => 'Naziv zadatka je obavezan.'], 400);
    }

    $title = trim($input['title']);

    if (strlen($title) > 600) {
        sendJson(['error' => 'Naziv zadatka je predugačak.'], 400);
    }

    $priority = $input['priority'] ?? 'Srednji';

    if (!in_array($priority, $allowedPriorities, true)) {
        sendJson(['error' => 'Neispravna vrednost prioriteta.'], 400);
    }

    $tasks = loadTasks($dataFile);

    // Pronalaženje sledećeg slobodnog ID broja
    $maxId = 0;

    foreach ($tasks as $task) {
        $maxId = max($maxId, (int) ($task['id'] ?? 0));
    }

    $newTask = [
        'id' => $maxId + 1,
        'title' => $title,
        'done' => false,
        'priority' => $priority
    ];

    $tasks[] = $newTask;

    saveTasks($dataFile, $tasks);

    sendJson($newTask, 201);
}

// Za PATCH i DELETE potreban je ID zadatka
if ($method === 'PATCH' || $method === 'DELETE') {
    $id = $_GET['id'] ?? null;

    if ($id === null || !ctype_digit((string) $id)) {
        sendJson(['error' => 'Nedostaje ispravan ID zadatka.'], 400);
    }

    $id = (int) $id;
    $tasks = loadTasks($dataFile);

    $taskIndex = null;

    foreach ($tasks as $index => $task) {
        if ((int) $task['id'] === $id) {
            $taskIndex = $index;
            break;
        }
    }

    if ($taskIndex === null) {
        sendJson(['error' => 'Zadatak nije pronađen.'], 404);
    }

    // PATCH - promena statusa zadatka
    if ($method === 'PATCH') {
        $input = json_decode(file_get_contents('php://input'), true);

        if (
            !is_array($input) ||
            !array_key_exists('done', $input) ||
            !is_bool($input['done'])
        ) {
            sendJson(['error' => 'Status zadatka mora biti true ili false.'], 400);
        }

        $tasks[$taskIndex]['done'] = $input['done'];

        saveTasks($dataFile, $tasks);

        sendJson($tasks[$taskIndex]);
    }

    // DELETE - brisanje zadatka
    if ($method === 'DELETE') {
        $deletedTask = $tasks[$taskIndex];

        unset($tasks[$taskIndex]);

        saveTasks($dataFile, $tasks);

        sendJson([
            'message' => 'Zadatak je uspešno obrisan.',
            'task' => $deletedTask
        ]);
    }
}

// Sve ostale HTTP metode nisu podržane
sendJson(['error' => 'Metoda nije podržana.'], 405);
