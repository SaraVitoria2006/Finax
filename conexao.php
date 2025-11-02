<?php 
$host ="localhost";
$user="root";
$password="";
$db="finax_db";

$conn = new mysqli($host,$user,$password,$db );

if ($conn->connect_error){
    die("ERRO DE CONEXÃO".$conn->connect_error);
}


?>
