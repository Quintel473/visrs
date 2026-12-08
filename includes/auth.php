<?php

/*
 * VISRS Authentication & Authorization
 *
 * Handles:
 * - Secure session initialization
 * - Login protection
 * - Role validation
 * - Role-based access control
 * - CSRF protection (delegated to includes/csrf.php)
 * - Remember-me persistent login
 */


/*
|--------------------------------------------------------------------------
| Secure Session Configuration
|--------------------------------------------------------------------------
*/

if (session_status() === PHP_SESSION_NONE) {

    session_set_cookie_params([
        "httponly" => true,
        "samesite" => "Lax"
    ]);

    session_start();
}


/*
|--------------------------------------------------------------------------
| Remember-Me Support
|--------------------------------------------------------------------------
|
| Loads the remember-me helpers and, if there is no
| active session, attempts to authenticate the visitor
| via their persistent remember-me cookie.
|
*/

require_once __DIR__ . "/database.php";

require_once __DIR__ . "/remember.php";

require_once __DIR__ . "/csrf.php";


if (!isset($_SESSION["UserID"])) {

    $remembered = remember_attempt($pdo);

    if ($remembered) {

        session_regenerate_id(true);

        $_SESSION["UserID"]       = (int) $remembered["UserID"];
        $_SESSION["FirstName"]    = $remembered["FirstName"];
        $_SESSION["LastName"]     = $remembered["LastName"];
        $_SESSION["Email"]        = $remembered["Email"];
        $_SESSION["Role"]         = $remembered["Role"];
        $_SESSION["ProfileImage"] = $remembered["ProfileImage"] ?? "";

    }

}


/*
|--------------------------------------------------------------------------
| Require Login
|--------------------------------------------------------------------------
|
| Every protected page that includes this file requires
| the user to be authenticated.
|
*/

if (!isset($_SESSION["UserID"])) {

    header("Location: /visrs/login.php");

    exit;
}


/*
|--------------------------------------------------------------------------
| Validate Session Role
|--------------------------------------------------------------------------
|
| Only valid VISRS roles are allowed to maintain an
| authenticated session.
|
*/

$validRoles = [
    "Admin",
    "Police",
    "Insurance",
    "User"
];


if (
    !isset($_SESSION["Role"]) ||
    !in_array(
        $_SESSION["Role"],
        $validRoles,
        true
    )
) {

    session_unset();

    session_destroy();

    header("Location: /visrs/login.php");

    exit;
}


/*
|--------------------------------------------------------------------------
| Role Authorization
|--------------------------------------------------------------------------
|
| Example:
|
| requireRole(["Admin"]);
|
| requireRole(["Admin", "Police"]);
|
*/

function requireRole($allowedRoles)
{
    if (
        !isset($_SESSION["Role"]) ||
        !in_array(
            $_SESSION["Role"],
            $allowedRoles,
            true
        )
    ) {

        http_response_code(403);

        ?>
        <!DOCTYPE html>

        <html lang="en">

        <head>

            <meta charset="UTF-8">

            <meta
                name="viewport"
                content="width=device-width, initial-scale=1.0"
            >

            <title>Access Denied - VISRS</title>

            <link
                rel="stylesheet"
                href="/visrs/css/style.css"
            >

        </head>

        <body>

        <div class="layout">

            <main
                class="main-content"
                style="margin-left:0;width:100%;"
            >

                <div
                    class="content"
                    style="max-width:700px;margin:80px auto;"
                >

                    <div class="card">

                        <div
                            style="
                                background:#fee2e2;
                                color:#991b1b;
                                padding:14px;
                                border-radius:8px;
                                margin-bottom:20px;
                            "
                        >
                            <strong>Access Denied</strong>
                        </div>

                        <h2>
                            You do not have permission to access this page.
                        </h2>

                        <p>
                            Your current account role does not have
                            permission to perform this action.
                        </p>

                        <a
                            href="/visrs/dashboard.php"
                            class="button"
                        >
                            Return to Dashboard
                        </a>

                    </div>

                </div>

            </main>

        </div>

        </body>

        </html>

        <?php

        exit;
    }
}


/*
|--------------------------------------------------------------------------
| Vehicle Permissions
|--------------------------------------------------------------------------
*/

function canManageVehicles()
{
    return isset($_SESSION["Role"]) &&
        in_array(
            $_SESSION["Role"],
            [
                "Admin",
                "Police",
            ],
            true
        );
}


/*
|--------------------------------------------------------------------------
| Owner Permissions
|--------------------------------------------------------------------------
*/

function canManageOwners()
{
    return isset($_SESSION["Role"]) &&
        in_array(
            $_SESSION["Role"],
            [
                "Admin",
                "Police"
            ],
            true
        );
}


/*
|--------------------------------------------------------------------------
| Ownership History Permissions
|--------------------------------------------------------------------------
*/

function canManageOwnershipHistory()
{
    return isset($_SESSION["Role"]) &&
        in_array(
            $_SESSION["Role"],
            [
                "Admin",
                "Police"
            ],
            true
        );
}


/*
|--------------------------------------------------------------------------
| Insurance Permissions
|--------------------------------------------------------------------------
*/

function canManageInsurance()
{
    return isset($_SESSION["Role"]) &&
        in_array(
            $_SESSION["Role"],
            [
                "Admin",
                "Police",
                "Insurance"
            ],
            true
        );
}


/*
|--------------------------------------------------------------------------
| Accident Permissions
|--------------------------------------------------------------------------
*/

function canManageAccidents()
{
    return isset($_SESSION["Role"]) &&
        in_array(
            $_SESSION["Role"],
            [
                "Admin",
                "Police"
            ],
            true
        );
}


/*
|--------------------------------------------------------------------------
| Administrator Check
|--------------------------------------------------------------------------
*/

function isAdmin()
{
    return isset($_SESSION["Role"]) &&
        $_SESSION["Role"] === "Admin";
}


/*
|--------------------------------------------------------------------------
| CSRF Helpers
|--------------------------------------------------------------------------
|
| generateCSRFToken(), verifyCSRFToken(), and
| requireValidCSRF() now live in includes/csrf.php
| so that login.php can use them without needing
| to include auth.php (which would force a login).
|
| They are loaded above via:
|
|     require_once __DIR__ . "/csrf.php";
|
*/

?>