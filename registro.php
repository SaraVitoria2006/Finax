<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: text/plain; charset=utf-8');

@include_once 'conexao.php';

// Verifica conexão
if (!isset($conn) || !$conn) {
    http_response_code(500);
    echo "Erro: conexão com o banco falhou.\n";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo "Método inválido. Use POST.\n";
    exit;
}

// Campos
$nome  = trim($_POST['nome'] ?? '');
$email = trim($_POST['email'] ?? '');
$senha = $_POST['senha'] ?? ($_POST['password'] ?? '');

if ($nome === '' || $email === '' || $senha === '') {
    http_response_code(400);
    echo "Erro: campos vazios.\n";
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo "Erro: e-mail inválido.\n";
    exit;
}

if (strlen($senha) < 6) {
    http_response_code(400);
    echo "Erro: senha deve ter no mínimo 6 caracteres.\n";
    exit;
}

/* ---------------------------------------------
   🚨 AJUSTE AQUI o nome da sua tabela:
   use 'usuarios' OU 'usuario', conforme existir
---------------------------------------------- */
$tabela = 'usuarios'; // <--- altere se necessário

// Verifica se o e-mail já existe
$stmt = $conn->prepare("SELECT id FROM $tabela WHERE email = ? LIMIT 1");
if (!$stmt) {
    http_response_code(500);
    echo "Erro ao preparar SELECT: " . $conn->error . "\n";
    exit;
}

$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    $stmt->close();
    echo "exists"; // e-mail já cadastrado
    $conn->close();
    exit;
}
$stmt->close();

// Criptografa a senha
$hash = password_hash($senha, PASSWORD_DEFAULT);
if (!$hash) {
    http_response_code(500);
    echo "Erro ao gerar hash da senha.\n";
    exit;
}

// Inserir novo usuário
$stmt = $conn->prepare("INSERT INTO $tabela (nome, email, senha) VALUES (?, ?, ?)");
if (!$stmt) {
    http_response_code(500);
    echo "Erro ao preparar INSERT: " . $conn->error . "\n";
    exit;
}

$stmt->bind_param("sss", $nome, $email, $hash);
if ($stmt->execute()) {
    echo "success"; // sucesso no cadastro
} else {
    http_response_code(500);
    echo "Erro ao executar INSERT: " . $stmt->error . "\n";
}

$stmt->close();
$conn->close();
?>
