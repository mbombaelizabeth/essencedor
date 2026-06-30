<?php
// admin/api/users/create.php
require_once __DIR__ . '/../../../includes/auth.php';
requireAdmin(); header('Content-Type: application/json');
if (!canDo('can_manage_users')) jsonResponse('error','Permission denied.',403);
if (!verifyCsrf($_POST['csrf_token']??'')) jsonResponse('error','Invalid token.',403);

$first=$_POST['first_name']??''; $last=$_POST['last_name']??'';
$user=$_POST['username']??''; $email=$_POST['email']??'';
$pass=$_POST['password']??''; $roleId=(int)($_POST['role_id']??5);

if(!$first||!$last||!$user||!$email||!$pass) jsonResponse('error','All fields required.',422);
if(!filter_var($email,FILTER_VALIDATE_EMAIL)) jsonResponse('error','Invalid email.',422);
if(strlen($pass)<8) jsonResponse('error','Password min 8 chars.',422);

$pdo=db();
$dup=$pdo->prepare('SELECT 1 FROM users WHERE email=? OR username=?'); $dup->execute([$email,$user]);
if($dup->fetch()) jsonResponse('error','Email or username already taken.',409);

$hash=password_hash($pass,PASSWORD_BCRYPT,['cost'=>12]);
$pdo->prepare('INSERT INTO users (role_id,first_name,last_name,username,email,password_hash,status) VALUES (?,?,?,?,?,?,\'active\')')
    ->execute([$roleId,trim($first),trim($last),trim($user),$email,$hash]);
$uid=$pdo->lastInsertId();

$pdo->prepare('INSERT INTO audit_logs (admin_id,action,target_type,target_id,details,ip_address) VALUES (?,?,?,?,?,?)')
    ->execute([currentUser()['user_id'],'CREATE_USER','user',$uid,"Created: $email",$_SERVER['REMOTE_ADDR']??'']);

jsonResponse('success','User created.',200,['user_id'=>$uid]);
