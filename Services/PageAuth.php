<?php
// Services/PageAuth.php
// Who is the current user? Reads $_SESSION['user_id'] and $_SESSION['role'] (set by the real login).
//
// DEV_MODE: the real login doesn't set a session yet, so while DEV_MODE is true and nobody is
// logged in, requests run as user DEV_USER_ID with role DEV_ROLE. SET DEV_MODE TO false
// once the real login works.

class PageAuth
{
    const DEV_MODE    = true;
    const DEV_USER_ID = 1;
    const DEV_ROLE    = 'admin';

    // Spelled both ways because create-user.php and the dashboards disagree.
    const REVIEW_ROLES = ['admin', 'incident_manager', 'incidentmanagment'];

    private static function start(): void
    {
        // Skip if output has already started (e.g. a stray space before <?php in index.php),
        // because session_start() would only produce a warning then.
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
    }

    public static function userId(): ?int
    {
        self::start();
        if (!empty($_SESSION['user_id'])) {
            return (int) $_SESSION['user_id'];
        }
        return self::DEV_MODE ? self::DEV_USER_ID : null;
    }

    public static function role(): string
    {
        self::start();
        if (!empty($_SESSION['user_id'])) {
            return (string) ($_SESSION['role'] ?? '');
        }
        return self::DEV_MODE ? self::DEV_ROLE : '';
    }

    // The project's .htaccess redirects any URL containing /Public/ (a redirect turns a form POST
    // into a GET and loses the data), so every link and form must avoid /Public/.
    // baseUrl()  -> /Disaster_response
    // entryUrl() -> /Disaster_response/index.php  (the .htaccess sends it to Public/index.php, POST intact)
    public static function baseUrl(): string
    {
        return preg_replace('#(/Public)?/index\.php$#i', '', $_SERVER['SCRIPT_NAME']);
    }

    public static function entryUrl(): string
    {
        return self::baseUrl() . '/index.php';
    }

    public static function roleLabel(): string
    {
        return ucwords(str_replace('_', ' ', self::role()));
    }

    public static function canReview(): bool
    {
        return in_array(self::role(), self::REVIEW_ROLES, true);
    }

    public static function isAdmin(): bool
    {
        return self::role() === 'admin';
    }

    public static function flash(string $type, string $text): void
    {
        self::start();
        $_SESSION['flash'] = ['type' => $type, 'text' => $text];
    }

    public static function takeFlash(): ?array
    {
        self::start();
        $f = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $f;
    }
}
