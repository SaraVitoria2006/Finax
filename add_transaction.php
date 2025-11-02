<?php
session_start();
header('Content-Type: application/json');

// Verifica se o usuário está logado
if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'message' => 'Usuário não autenticado.']);
    exit;
}

// Recebe o JSON enviado pelo fetch
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Dados inválidos.']);
    exit;
}

// Validação mínima
$tipo = strtolower($input['tipo'] ?? '');
$valor = floatval($input['valor'] ?? 0);
$descricao = trim($input['descricao'] ?? '');
$categoria = trim($input['categoria'] ?? 'Outros');
$data_transacao = $input['data_transacao'] ?? date('Y-m-d');

if (!in_array($tipo, ['receita','despesa']) || $valor <= 0 || $descricao === '') {
    echo json_encode(['success' => false, 'message' => 'Preencha todos os campos corretamente.']);
    exit;
}

// Conexão com o banco
$host = 'localhost';
$db   = 'finax_db';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE              => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);

    // Insere no banco
    $stmt = $pdo->prepare("INSERT INTO transacoes (usuario_id, tipo, valor, descricao, categoria, data_transacao) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$_SESSION['usuario_id'], $tipo, $valor, $descricao, $categoria, $data_transacao]);

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erro ao salvar transação: '.$e->getMessage()]);
}
