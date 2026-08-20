<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/DateEngine.php';

try {
    $engine = new DateEngine();
    $method = $_SERVER['REQUEST_METHOD'];
    $input = ($method === 'POST') 
        ? json_decode(file_get_contents('php://input'), true) ?? [] 
        : $_GET;

    $action = $input['action'] ?? 'calculate';

    switch ($action) {
        case 'calculate':
            $start = $input['start_date'] ?? null;
            $end = $input['end_date'] ?? 'now';
            $tz = $input['timezone'] ?? 'UTC';

            if (!$start) {
                throw new InvalidArgumentException("Missing 'start_date' parameter.");
            }

            $data = $engine->computeFullAnalysis($start, $end, $tz);
            echo json_encode(['status' => 'success', 'data' => $data], JSON_PRETTY_PRINT);
            break;

        case 'manipulate':
            $base = $input['base_date'] ?? 'now';
            $years = (int)($input['years'] ?? 0);
            $months = (int)($input['months'] ?? 0);
            $days = (int)($input['days'] ?? 0);
            $operation = ($input['operation'] ?? 'add') === 'sub' ? 'sub' : 'add';
            $workdays = filter_var($input['business_days'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $holidays = (array)($input['holidays'] ?? []);
            $tz = $input['timezone'] ?? 'UTC';

            $data = $engine->manipulateDate($base, $years, $months, $days, $operation, $workdays, $holidays, $tz);
            echo json_encode(['status' => 'success', 'data' => $data], JSON_PRETTY_PRINT);
            break;

        default:
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => "Unknown action '{$action}'."]);
            break;
    }
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode([
        'status'  => 'error',
        'message' => $e->getMessage(),
        'file'    => basename($e->getFile()),
        'line'    => $e->getLine()
    ]);
}