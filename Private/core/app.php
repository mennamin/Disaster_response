
<?php
declare(strict_types=1);

class App
{
    protected string $controller = "home";
    protected string $method = "index";
    protected array $params = [];

    public function __construct()
    {
        $url = $this->getURL();
        $controllerName = strtolower($url[0] ?? "home");

        $isResourceSupply = ($controllerName === "resourcesupply");

        try {
            if ($isResourceSupply) {
                require_once __DIR__ . "/database.php";
                require_once __DIR__ . "/../../Controllers/ResourceSupplyController.php";

                $database = new database();

                $this->controller = new ResourceSupplyController(
                    $database->getConnection()
                );
            } else {
                $controllerPath = __DIR__ . "/../controller/"
                    . $controllerName . ".php";

                if (file_exists($controllerPath)) {
                    $this->controller = $controllerName;
                }

                require_once __DIR__ . "/../controller/"
                    . $this->controller . ".php";

                $className = $this->controller;
                $this->controller = new $className();
            }

            unset($url[0]);

            if ($isResourceSupply) {
                $this->handleResourceSupply($url);
                return;
            }

            $url = array_values($url);

            if (isset($url[0]) &&
                method_exists($this->controller, $url[0])) {
                $this->method = $url[0];
                unset($url[0]);
            }

            $this->params = array_values($url);

            call_user_func_array(
                [$this->controller, $this->method],
                $this->params
            );

        } catch (Throwable $e) {
            if ($isResourceSupply) {
                $this->sendJson([
                    'success' => false,
                    'message' => $e->getMessage()
                ], $this->getErrorStatus($e));
            } else {
                throw $e;
            }
        }
    }

    private function handleResourceSupply(array $url): void
    {
        $url = array_values($url);

        $httpMethod = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

        $action = $url[0] ?? null;
        $input = $this->getRequestData();

        if ($action === null || $action === '') {
            if ($httpMethod === 'POST') {
                $action = 'store';
            } elseif ($httpMethod === 'PUT' || $httpMethod === 'PATCH') {
                $action = 'update';
            } elseif ($httpMethod === 'DELETE') {
                $action = 'destroy';
            } else {
                $action = 'index';
            }
        }

        $id = isset($url[1]) ? (int) $url[1] : 0;

        switch ($action) {
            case 'index':
                $result = $this->controller->index(
                    $_GET['department'] ?? null
                );
                break;

            case 'show':
                $result = $this->controller->show($id);
                break;

            case 'store':
                $result = $this->controller->store($input);
                break;

            case 'update':
                $result = $this->controller->update($id, $input);
                break;

            case 'destroy':
                $result = $this->controller->destroy($id);
                break;

            case 'issue':
                $quantity = (int) ($input['quantity'] ?? $url[2] ?? 0);
                $result = $this->controller->issue($id, $quantity);
                break;

            case 'returnStock':
                $quantity = (int) ($input['quantity'] ?? $url[2] ?? 0);
                $result = $this->controller->returnStock($id, $quantity);
                break;

            default:
                $this->sendJson([
                    'success' => false,
                    'message' => 'Resource Supply action not found.'
                ], 404);
                return;
        }

        $this->sendJson($result);
    }

    private function getRequestData(): array
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST)) {
            return $_POST;
        }

        $rawInput = file_get_contents('php://input');

        if ($rawInput === false || trim($rawInput) === '') {
            return [];
        }

        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (stripos($contentType, 'application/json') !== false) {
            $data = json_decode($rawInput, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new InvalidArgumentException(
                    'Invalid JSON request body.'
                );
            }

            if (!is_array($data)) {
                throw new InvalidArgumentException(
                    'Request body must contain an object.'
                );
            }

            return $data;
        }

        $data = [];
        parse_str($rawInput, $data);

        return is_array($data) ? $data : [];
    }

    private function sendJson(array $data, int $status = 200): void
    {
        http_response_code($status);

        header('Content-Type: application/json; charset=utf-8');

        echo json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
    }

    private function getErrorStatus(Throwable $e): int
    {
        if ($e instanceof InvalidArgumentException) {
            return 422;
        }

        if ($e instanceof DomainException) {
            return 409;
        }

        if ($e instanceof RuntimeException &&
            $e->getMessage() === 'Resource supply was not found.') {
            return 404;
        }

        return 500;
    }

    private function getURL(): array
    {
        $url = $_GET["url"] ?? "home";

        $url = preg_replace(
            '/[^A-Za-z0-9\-\/!_]/',
            '',
            $url
        );

        if ($url === "") {
            $url = "home";
        }

        return explode("/", trim($url, "/"));
    }
}
