
<?php

class App
{
    protected $controller = "home";
    protected $method = "index";
    protected $params = [];

    public function __construct()
    {
        $URL = $this->getURL();

        $controllerName = strtolower($URL[0] ?? "home");

        $controllerPath = "../Private/controller/" . $controllerName . ".php";

        if (file_exists($controllerPath)) {
            $this->controller = $controllerName;
        }

        require_once "../Private/controller/" . $this->controller . ".php";

        $className = $this->controller;

        $this->controller = new $className();

        if (isset($URL[1]) && method_exists($this->controller, $URL[1])) {
            $this->method = $URL[1];
            unset($URL[1]);
        }

        unset($URL[0]);

        $this->params = array_values($URL);

        call_user_func_array(
            [$this->controller, $this->method],
            $this->params
        );
    }

    private function getURL()
    {
        $url = $_GET["url"] ?? "home";

        $url = preg_replace('/[^A-Za-z0-9\-\/!_]/', '', $url);

        if ($url === "") {
            $url = "home";
        }

        return explode("/", trim($url, "/"));
    }
}
