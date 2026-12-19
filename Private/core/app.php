<?php
class App {
protected $controller ="home";
protected $method ="index";
protected $params = array();

public function __construct()
{
   
    
   $URL=$this->getURL();
  
   if (file_exists("../Private/controller/".$URL[0].".php"))
    {
     $this->controller = strtolower($URL[0]);
      unset($URL[0]);
    }

    require "../Private/controller/".$this->controller.".php";
    
    $this->controller = new $this->controller();//this->controller is the variable 
    //and it changes depending on URL
     if (isset($URL[1]))
        {
         if (method_exists($this->controller,$URL[1]))
            {
           $this->method = strtolower($URL[1]) ;
           unset($URL[1]);
            }
       } 
       $URL= array_values($URL);
       $this->params=$URL;
        call_user_func_array([$this->controller,$this->method],$this->params);
}


private function getURL()
{
   
   $url =  preg_replace('/[^A-Za-z0-9\-\/!_]/', '', $_GET["url"]);
    if ($url ==="")
        {
            $url ="home";
        }
     return explode("/", trim($url, '/') );
}





}




/*
declare(strict_types=1);

class App
{
    protected $controller = "home";
    protected string $method = "index";
    protected array $params = [];

    public function __construct()
    {
        $url = $this->getURL();
        $route = strtolower($url[0] ?? "home");

        if ($route === "resources") {
            require __DIR__ . "/../../PHP/resources.php";
            return;
        }

        if ($route === "resourcesupply") {
            $this->runResourceSupply($url);
            return;
        }

        $controllerPath = __DIR__ . "/../controller/" . $route . ".php";

        if (is_file($controllerPath)) {
            require_once $controllerPath;
            $className = $route;
            $this->controller = new $className();
        } else {
            require_once __DIR__ . "/../controller/home.php";
            $this->controller = new home();
        }

        unset($url[0]);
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
    }

    private function runResourceSupply(array $url): void
    {
        try {
            require_once __DIR__ . "/database.php";
            require_once __DIR__ . "/../../Controllers/ResourceSupplyController.php";

            $database = new database();

            $this->controller = new ResourceSupplyController(
                $database->getConnection()
            );

            $url = array_values(array_slice($url, 1));
            $action = $url[0] ?? "index";
            $id = isset($url[1]) ? (int) $url[1] : 0;

            $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
            $input = $this->getRequestData();

            switch ($action) {
                case 'index':
                    $this->requireMethod($method, ['GET']);
                    $result = $this->controller->index(
                        isset($_GET['department'])
                            ? (string) $_GET['department']
                            : null
                    );
                    break;

                case 'show':
                    $this->requireMethod($method, ['GET']);
                    $result = $this->controller->show($id);
                    break;

                case 'store':
                    $this->requireMethod($method, ['POST']);
                    $result = $this->controller->store($input);
                    break;

                case 'update':
                    $this->requireMethod($method, ['PUT', 'PATCH']);
                    $result = $this->controller->update($id, $input);
                    break;

                case 'destroy':
                    $this->requireMethod($method, ['DELETE']);
                    $result = $this->controller->destroy($id);
                    break;

                case 'issue':
                    $this->requireMethod($method, ['POST']);
                    $quantity = filter_var(
                        $input['quantity'] ?? null,
                        FILTER_VALIDATE_INT
                    );

                    if ($quantity === false || $quantity <= 0) {
                        throw new InvalidArgumentException(
                            'Issue quantity must be a positive whole number.'
                        );
                    }

                    $result = $this->controller->issue($id, $quantity);
                    break;

                case 'returnStock':
                    $this->requireMethod($method, ['POST']);
                    $quantity = filter_var(
                        $input['quantity'] ?? null,
                        FILTER_VALIDATE_INT
                    );

                    if ($quantity === false || $quantity <= 0) {
                        throw new InvalidArgumentException(
                            'Return quantity must be a positive whole number.'
                        );
                    }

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

        } catch (Throwable $e) {
            $status = 500;

            if ($e instanceof InvalidArgumentException) {
                $status = 422;
            } elseif ($e instanceof DomainException) {
                $status = 409;
            } elseif (
                $e instanceof RuntimeException &&
                $e->getMessage() === 'Resource supply was not found.'
            ) {
                $status = 404;
            } elseif ($e instanceof BadMethodCallException) {
                $status = 405;
            }

            $this->sendJson([
                'success' => false,
                'message' => $e->getMessage()
            ], $status);
        }
    }

    private function requireMethod(
        string $actual,
        array $allowed
    ): void {
        if (!in_array($actual, $allowed, true)) {
            header('Allow: ' . implode(', ', $allowed));

            throw new BadMethodCallException(
                'HTTP method not allowed for this action.'
            );
        }
    }

    private function getRequestData(): array
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

        if ($method === 'POST' && !empty($_POST)) {
            return $_POST;
        }

        $rawInput = file_get_contents('php://input');

        if ($rawInput === false || trim($rawInput) === '') {
            return [];
        }

        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (stripos($contentType, 'application/json') !== false) {
            $data = json_decode($rawInput, true);

            if (
                json_last_error() !== JSON_ERROR_NONE ||
                !is_array($data)
            ) {
                throw new InvalidArgumentException(
                    'Invalid JSON request body.'
                );
            }

            return $data;
        }

        $data = [];
        parse_str($rawInput, $data);

        return $data;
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

    private function getURL(): array
    {
        $url = $_GET['url'] ?? 'home';

        $url = preg_replace(
            '/[^A-Za-z0-9\-\/!_]/',
            '',
            $url
        );

        return explode('/', trim($url, '/'));
    }
}
*/