<?php
session_start();
include"conexao.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST["email"];
    $senha = $_POST["senha"];

    $stmt = $conn->prepare("SELECT id, nome, senha FROM usuarios WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $stmt->bind_result($id, $nome, $senhaHash);
        $stmt->fetch();

        if (password_verify($senha, $senhaHash)) {
            $_SESSION["usuario_id"] = $id;
            $_SESSION["usuario_nome"] = $nome;
            echo "success";
        } else {
            echo "wrong_password";
        }
    } else {
        echo "user_not_found";
    }

    $stmt->close();
    $conn->close();
}
?>
