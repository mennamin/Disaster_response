
<?php

class profile extends Controller
{
    public function index($id = null)
    {
        if (empty($_SESSION['user_id'])) {
            header("Location: /Disaster_response/Public/login");
            exit;
        }

        $myId = (int)$_SESSION['user_id'];
        $targetId = $myId;

        if ($id !== null && ($_SESSION['role'] ?? '') === 'admin') {
            $targetId = (int)$id;
        }

        $user = $this->load_model("user")->findById($targetId);

        if (!$user) {
            header("Location: /Disaster_response/Public/login");
            exit;
        }

        unset($user->Psswd);

        $this->view('profile', ['user' => $user]);
    }

    public function delete()
    {
        // Only admins can delete users
        $this->require_login('admin');

        // Deletion must use POST
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method not allowed');
        }

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

        if (!$id || $id <= 0) {
            exit('Invalid user ID.');
        }

        $myId = (int)$_SESSION['user_id'];

        // Prevent deleting yourself
        if ($id === $myId) {
            exit('You cannot delete your own account.');
        }

        $userModel = $this->load_model('user');

        // Find the target user
        $targetUser = $userModel->findById($id);

        if (!$targetUser) {
            exit('User not found.');
        }

        // Admin accounts cannot be deleted
        if (strtolower($targetUser->Role) === 'admin') {
            exit('Admin accounts cannot be deleted.');
        }

        try {
            $userModel->delete($id);

            header("Location: /Disaster_response/Public/users");
            exit;

        } catch (PDOException $e) {
            http_response_code(409);
            exit('Cannot delete this user because they have related records.');
        }
    }
}
