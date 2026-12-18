
<?php
declare(strict_types=1);

class App
{
    protected string $controller = "home";
    protected string $method = "index";
    protected array $params = [];

    public function __construct()
    {
        $URL = $this->getURL();

        $controllerName = strtolower($URL[0] ?? "home");

        // Resource Supply controller
        if ($controllerName === "resourcesupply") {
            require_once __DIR__ . "/database.php";
            require_once __DIR__ . "/../../Controllers/ResourceSupplyController.php";

            $database = new database();

            $this->controller = new ResourceSupplyController(
                $database->getConnection()
            );
        } else {
            // Existing project controllers
            $controllerPath = __DIR__ . "/../controller/" . $controllerName . ".php";

            if (file_exists($controllerPath)) {
                $this->controller = $controllerName;
            }

            require_once __DIR__ . "/../controller/" . $this->controller . ".php";

            $className = $this->controller;
            $this->controller = new $className();
        }

        if (isset($URL[1]) && method_exists($this->controller, $URL[1])) {
            $this->method = $URL[1];
            unset($URL[1]);
        }

        unset($URL[0]);

        $this->params = array_values($URL);

        $result = call_user_func_array(
            [$this->controller, $this->method],
            $this->params
        );

        if ($this->controller instanceof ResourceSupplyController) {
            header('Content-Type: application/json; charset=utf-8');

            echo json_encode(
                $result,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
        }
    }

    private function getURL(): array
    {
        $url = $_GET["url"] ?? "home";

        $url = preg_replace('/[^A-Za-z0-9\-\/!_]/', '', $url);

        if ($url === "") {
            $url = "home";
        }

        return explode("/", trim($url, "/"));
    }
}
