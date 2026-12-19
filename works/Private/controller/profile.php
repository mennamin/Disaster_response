<?php

class profile extends Controller
{
    function index($id = null)
    {
        if (empty($_SESSION['user_id'])) {
            header("Location: /Disaster_response/Public/login");
            exit;
        }

        $myId     = (int)$_SESSION['user_id'];
        $targetId = $myId;

       
        if ($id !== null && ($_SESSION['role'] ?? '') === 'admin') {
            $targetId = (int)$id;
        }

        $user = $this->load_model("user")->findById($targetId);

        if (!$user) {
            if ($targetId === $myId) {
              
                session_destroy();
                header("Location: /Disaster_response/Public/login");
            } else {
              
                header("Location: /Disaster_response/Public/users");
            }
            exit;
        }

        unset($user->Psswd);

        $this->view('profile', ['user' => $user]);
    }
}