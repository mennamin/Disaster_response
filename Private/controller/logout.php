<?php



class logout extends Controller
{
    function index()
    {

        $_SESSION = [];
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', 0 , $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        header("Location: /Disaster_response/Public/home");
        exit;
    }
}