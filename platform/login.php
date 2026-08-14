<?php

session_start();

require_once "../includes/database.php";


if(isset($_SESSION['platform_admin_id'])){

    header("Location: dashboard.php");
    exit;

}


$error = "";


if($_SERVER['REQUEST_METHOD']=="POST"){

    $email = trim($_POST['email']);
    $password = trim($_POST['password']);


    $stmt = $pdo->prepare("
        SELECT *
        FROM super_admins
        WHERE email = ?
        AND status = 'Active'
        LIMIT 1
    ");


    $stmt->execute([
        $email
    ]);


    $admin = $stmt->fetch();



    if($admin && password_verify($password,$admin['password'])){


        $_SESSION['platform_admin_id'] = $admin['id'];
        $_SESSION['platform_admin_name'] = $admin['name'];
        $_SESSION['platform_admin_email'] = $admin['email'];


        $update = $pdo->prepare("
            UPDATE super_admins
            SET last_login = NOW()
            WHERE id = ?
        ");


        $update->execute([
            $admin['id']
        ]);


        header("Location: dashboard.php");
        exit;


    }
    else{

        $error = "Invalid email or password";

    }

}


?>


<!DOCTYPE html>
<html>
<head>

<title>Sriramajayam - Super Admin Login</title>

<meta name="viewport" content="width=device-width, initial-scale=1">


<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:Inter,Arial,sans-serif;
}


body{

    height:100vh;

    display:flex;

    justify-content:center;

    align-items:center;

    background:linear-gradient(
        135deg,
        #03204f,
        #07508f
    );

}



.login-card{

    width:420px;

    background:#fff;

    padding:40px;

    border-radius:18px;

    box-shadow:
    0 20px 50px rgba(0,0,0,.25);

}



.logo{

    width:75px;

    height:75px;

    border-radius:50%;

    background:#1677ff;

    color:white;

    font-size:30px;

    font-weight:bold;

    display:flex;

    justify-content:center;

    align-items:center;

    margin:auto;

}



h2{

    text-align:center;

    margin-top:20px;

    color:#14213d;

}


.subtitle{

    text-align:center;

    color:#667085;

    margin-top:5px;

    margin-bottom:30px;

}



label{

    display:block;

    margin-bottom:8px;

    font-size:14px;

    color:#344054;

}



input{

    width:100%;

    padding:13px;

    border:1px solid #d5deeb;

    border-radius:8px;

    margin-bottom:20px;

    font-size:14px;

}



input:focus{

    outline:none;

    border-color:#1677ff;

}



button{

    width:100%;

    padding:14px;

    border:none;

    border-radius:8px;

    background:#1677ff;

    color:white;

    font-size:16px;

    cursor:pointer;

}



button:hover{

    background:#095ccc;

}



.error{

    background:#fee4e2;

    color:#b42318;

    padding:12px;

    border-radius:8px;

    margin-bottom:20px;

    font-size:14px;

}



.footer{

    text-align:center;

    margin-top:25px;

    color:#98a2b3;

    font-size:12px;

}


</style>


</head>


<body>


<div class="login-card">


<div class="logo">
SR
</div>


<h2>
Sriramajayam
</h2>


<div class="subtitle">
Super Admin Panel
</div>



<?php if($error){ ?>

<div class="error">
<?= $error ?>
</div>

<?php } ?>



<form method="POST">


<label>
Email Address
</label>

<input 
type="email"
name="email"
placeholder="Enter email"
required>



<label>
Password
</label>

<input
type="password"
name="password"
placeholder="Enter password"
required>



<button type="submit">
Login
</button>


</form>



<div class="footer">

© <?=date('Y')?> Ecommer

</div>


</div>


</body>
</html>