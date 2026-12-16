<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/src/bootstrap.php';
if(PHP_SAPI!=='cli'){fwrite(STDERR,"CLI uniquement.\n");exit(1);}
$name=trim(readline("Nom administrateur : "));$email=strtolower(trim(readline("E-mail administrateur : ")));$pw=readline("Mot de passe (12 caractères minimum) : ");
if(mb_strlen($name)<2||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($pw)<12){fwrite(STDERR,"Informations invalides.\n");exit(1);}
$s=db()->prepare("INSERT INTO users(name,email,password_hash,role) VALUES(?,?,?,'admin')");$s->execute([$name,$email,password_hash($pw,PASSWORD_DEFAULT)]);echo "Administrateur créé.\n";
