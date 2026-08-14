<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


/*
|--------------------------------------------------------------------------
| Super Admin Login Check
|--------------------------------------------------------------------------
*/

function platform_login_check()
{

    if (empty($_SESSION['platform_admin_id'])) {

        header("Location: /ssvm/platform/login.php");
        exit;

    }

}



/*
|--------------------------------------------------------------------------
| Get Logged In Super Admin Details
|--------------------------------------------------------------------------
*/

function platform_admin()
{

    if (!empty($_SESSION['platform_admin_id'])) {

        return [
            "id"    => $_SESSION['platform_admin_id'],
            "name"  => $_SESSION['platform_admin_name'] ?? '',
            "email" => $_SESSION['platform_admin_email'] ?? ''
        ];

    }


    return null;

}



/*
|--------------------------------------------------------------------------
| Super Admin Logout
|--------------------------------------------------------------------------
*/

function platform_logout()
{

    session_unset();

    session_destroy();


    header("Location: /ssvm/platform/login.php");

    exit;

}



/*
|--------------------------------------------------------------------------
| Check Super Admin Permission
|--------------------------------------------------------------------------
*/

function platform_can($permission)
{

    /*
       Future permission logic

       Example:

       create_business
       manage_subscription
       manage_users

    */


    return true;

}


?>