<?php
session_start();

// Simulação de usuário logado
if(!isset($_SESSION['usuario_id'])){
    $_SESSION['usuario_id'] = 1; // ID do usuário logado
    $_SESSION['usuario_nome'] = 'Usuário Finax';
}

// Configurações do banco de dados (ajuste conforme necessário)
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

try{
    $pdo = new PDO($dsn, $user, $pass, $options);
}catch(Exception $e){
    // Exibe erro de conexão (necessário para depuração)
    die("Erro na conexão com o banco: ".$e->getMessage());
}

// 1. Buscar transações do usuário logado
$stmt = $pdo->prepare("SELECT * FROM transacoes WHERE usuario_id = ? ORDER BY data_transacao DESC");
$stmt->execute([$_SESSION['usuario_id']]);
$transacoes = $stmt->fetchAll();

// 2. Calcular receitas, despesas e saldo
$receitas = 0;
$despesas = 0;
$dados_grafico = []; // Para acumular despesas por categoria
foreach($transacoes as $t){
    $valor = (float)$t['valor'];
    $tipo = strtolower($t['tipo']);
    
    if($tipo === 'receita') {
        $receitas += $valor;
    } else {
        $despesas += $valor;
        // Acumula despesas para o gráfico
        $categoria = htmlspecialchars($t['categoria'] ?? 'Outros');
        $dados_grafico[$categoria] = ($dados_grafico[$categoria] ?? 0) + $valor;
    }
}
$saldo = $receitas - $despesas;

// 3. Preparar dados do gráfico em JSON para o JavaScript
$categorias_json = json_encode(array_keys($dados_grafico));
$valores_json = json_encode(array_values($dados_grafico));
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard - Finax</title>

<!-- Tailwind CSS -->
<script src="https://cdn.tailwindcss.com"></script>

<!-- Fontes: Inter -->
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap" rel="stylesheet">

<!-- Font Awesome para Ícones -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" xintegrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />

<!-- Chart.js para gráficos -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>

<style>
    /* Configurações Globais e Cores */
    :root {
        --color-primary: #10B981; /* Green */
        --color-secondary: #3B82F6; /* Blue */
        --color-danger: #EF4444; /* Red */
        --color-text-dark: #1F2937;
        --color-text-light: #4B5563;
        --color-background: #F4F6F9;
        --color-card-bg: #FFFFFF;
        --border-radius: 12px;
    }

    body { 
        font-family: 'Inter', sans-serif; 
        background: var(--color-background); 
        color: var(--color-text-dark); 
        line-height: 1.5;
    }
    
    .container { max-width: 1200px; margin: 0 auto; padding: 1rem; }
    
    /* Header e Navegação */
    header { 
        background: var(--color-card-bg); 
        padding: 1rem 0; 
        display: flex; 
        justify-content: space-between; 
        align-items: center; 
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }
    .header-content { 
        display: flex; 
        justify-content: space-between; 
        align-items: center; 
        width: 100%; 
        padding: 0 1rem;
    }
    
    /* Logotipo */
    .logo-container {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    .logo-text { 
        font-size: 1.5rem; 
        font-weight: 800; 
        color: var(--color-primary);
    }

    .user-greeting { 
        font-weight: 600; 
        color: var(--color-text-light); 
        font-size: 0.9rem;
    }
    .user-greeting span { color: var(--color-primary); }

    /* Seções Principais */
    h1 { font-size: 2rem; font-weight: 800; margin-bottom: 1.5rem; }
    h2 { font-size: 1.5rem; font-weight: 700; margin-bottom: 1rem; color: var(--color-text-dark); }

    /* Cartões de Métrica (Summary Grid) */
    .summary-grid { 
        display: grid; 
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); 
        gap: 1.5rem; 
        margin-bottom: 2.5rem;
    }
    .metric-card { 
        background: var(--color-card-bg); 
        padding: 1.5rem; 
        border-radius: var(--border-radius); 
        box-shadow: 0 4px 12px rgba(0,0,0,0.08); 
        transition: transform 0.2s;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    .metric-card:hover { transform: translateY(-5px); }
    
    .metric-card span { 
        display: flex;
        align-items: center;
        font-size: 0.9rem; 
        color: var(--color-text-light); 
        font-weight: 500; 
        margin-bottom: 0.5rem;
    }
    .metric-card div { 
        font-size: 2rem; 
        font-weight: 800;
    }
    
    /* Cores das Métricas */
    .card-income div { color: var(--color-primary); }
    .card-expense div { color: var(--color-danger); }
    .card-balance div { color: var(--color-secondary); }

    /* Seções de Conteúdo (Transações/Gráfico) */
    .main-content {
        display: grid;
        grid-template-columns: 1fr;
        gap: 1.5rem;
    }
    @media (min-width: 768px) {
        .main-content {
            grid-template-columns: 2fr 1fr;
        }
    }

    .transaction-section, .chart-section {
        background: var(--color-card-bg); 
        padding: 1.5rem; 
        border-radius: var(--border-radius); 
        box-shadow: 0 4px 12px rgba(0,0,0,0.05); 
        margin-bottom: 0;
    }
    .chart-section {
        display: flex;
        flex-direction: column;
    }
    .chart-container {
        flex-grow: 1;
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 250px; /* Garante que o gráfico tenha espaço */
    }

    /* Lista de Transações */
    .transaction-list { list-style: none; padding: 0; }
    .transaction-item { 
        display: flex; 
        justify-content: space-between; 
        align-items: center; 
        padding: 1rem 0; 
        border-bottom: 1px solid #E5E7EB;
    }
    .transaction-item:last-child { border-bottom: none; }
    
    .transaction-item strong { font-weight: 600; font-size: 1rem; }
    .transaction-item div div { font-size: 0.85rem; color: var(--color-text-light); margin-top: 2px; }

    .amount-positive { color: var(--color-primary); font-weight: 700; font-size: 1.1rem; }
    .amount-negative { color: var(--color-danger); font-weight: 700; font-size: 1.1rem; }
    
    /* FAB (Floating Action Button) */
    .fab-container { position: fixed; bottom: 30px; right: 30px; z-index: 100; }
    .fab-button { 
        width: 60px; height: 60px; border-radius: 50%; 
        background: var(--color-secondary); color: #fff; 
        border: none; font-size: 2rem; cursor: pointer;
        box-shadow: 0 10px 20px rgba(59, 130, 246, 0.4);
        transition: transform 0.2s, background 0.2s;
        display: flex;
        justify-content: center;
        align-items: center;
    }
    .fab-button:hover { 
        background: #2563EB; 
        transform: scale(1.05); 
    }

    /* Modal */
    .modal-overlay { 
        position: fixed; top: 0; left: 0; width: 100%; height: 100%; 
        background: rgba(31, 41, 55, 0.8);
        display: flex; justify-content: center; align-items: center; 
        visibility: hidden; opacity: 0; transition: opacity 0.3s, visibility 0.3s;
        z-index: 999;
    }
    .modal-overlay.open { visibility: visible; opacity: 1; }
    
    .modal-content { 
        background: var(--color-card-bg); 
        padding: 1.5rem; 
        border-radius: var(--border-radius); 
        width: 90%; 
        max-width: 450px; 
        transform: translateY(-50px); 
        transition: transform 0.3s, opacity 0.3s;
        box-shadow: 0 10px 30px rgba(0,0,0,0.2);
    }
    .modal-overlay.open .modal-content { transform: translateY(0); opacity: 1; }
    
    .modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
    }
    .close-button {
        background: none; border: none; font-size: 1.8rem; cursor: pointer; 
        color: #9CA3AF; transition: color 0.2s;
    }
    .close-button:hover { color: var(--color-danger); }

    /* Estilos do Formulário */
    #transaction-form label { display: block; font-weight: 600; margin-top: 1rem; margin-bottom: 0.25rem; color: var(--color-text-dark); }
    #transaction-form input, #transaction-form select { width: 100%; padding: 0.75rem; border: 1px solid #D1D5DB; border-radius: 8px; transition: border-color 0.2s, box-shadow 0.2s; }
    #transaction-form input:focus, #transaction-form select:focus { border-color: var(--color-secondary); outline: none; box-shadow: 0 0 0 3px rgba(59,130,246,0.2); }
    #transaction-form button[type="submit"] { width: 100%; padding: 0.75rem; margin-top: 1.5rem; border: none; border-radius: 8px; font-weight: 700; color: white; background: var(--color-secondary); transition: background 0.2s; cursor: pointer; }
    #transaction-form button[type="submit"]:hover { background: #2563EB; }

    /* Botões de Tipo de Transação */
    .type-toggle { display: flex; background: #E5E7EB; border-radius: 8px; margin-bottom: 1rem; overflow: hidden; }
    .type-toggle button { flex: 1; padding: 0.75rem 0; border: none; font-weight: 600; cursor: pointer; transition: all 0.2s; background: transparent; color: var(--color-text-dark); }
    .active-expense { background: var(--color-danger) !important; color: white !important; box-shadow: 0 2px 4px rgba(239,68,68,0.4); }
    .active-income { background: var(--color-primary) !important; color: white !important; box-shadow: 0 2px 4px rgba(16,185,129,0.4); }

    #feedback-message { text-align: center; margin-top: 1rem; font-weight: 600; }
</style>
</head>
<body>

<header>
    <div class="header-content container">
        <!-- Logotipo Finax -->
        <div class="logo-container">
            <!-- Ícone de Gráfico de Linha (Crescimento) -->
            <i class="fa-solid fa-chart-line text-2xl text-green-500"></i>
            <div class="logo-text">Finax</div>
        </div>
        <div class="user-greeting">Bem-vindo(a), <span><?= htmlspecialchars($_SESSION['usuario_nome']) ?></span>!</div>
    </div>
</header>

<main class="container">
    <h1>Painel Financeiro</h1>

    <div class="summary-grid">
        <div class="metric-card card-income">
            <span><i class="fa-solid fa-arrow-up text-green-500 mr-2"></i>Receitas Totais</span>
            <div>R$ <?= number_format($receitas,2,',','.') ?></div>
        </div>
        <div class="metric-card card-expense">
            <span><i class="fa-solid fa-arrow-down text-red-500 mr-2"></i>Despesas Totais</span>
            <div>R$ <?= number_format($despesas,2,',','.') ?></div>
        </div>
        <div class="metric-card card-balance">
            <span><i class="fa-solid fa-wallet text-blue-500 mr-2"></i>Saldo Disponível</span>
            <div>R$ <?= number_format($saldo,2,',','.') ?></div>
        </div>
    </div>

    <div class="main-content">
        <div class="transaction-section">
            <h2><i class="fa-solid fa-receipt mr-2 text-gray-600"></i>Últimas Transações</h2>
            <ul class="transaction-list" id="transaction-list">
            <?php foreach($transacoes as $t): ?>
                <li class="transaction-item">
                    <div>
                        <strong><?= htmlspecialchars($t['descricao']) ?></strong>
                        <div><?= date('d/m/Y', strtotime($t['data_transacao'])) ?> • <?= htmlspecialchars($t['categoria'] ?? 'Outros') ?></div>
                    </div>
                    <div class="<?= strtolower($t['tipo'])==='receita'?'amount-positive':'amount-negative' ?>">
                        <?= strtolower($t['tipo'])==='receita'?'+':'-' ?> R$ <?= number_format($t['valor'],2,',','.') ?>
                    </div>
                </li>
            <?php endforeach; ?>
            <?php if(empty($transacoes)): ?>
                <li class="transaction-item" style="justify-content:center; color:#9CA3AF; border-bottom: none;">
                    <i class="fa-solid fa-coins mr-2"></i>Nenhuma transação registrada. Comece adicionando uma!
                </li>
            <?php endif; ?>
            </ul>
        </div>

        <div class="chart-section">
            <h2><i class="fa-solid fa-chart-pie mr-2 text-gray-600"></i>Distribuição de Despesas</h2>
            <div class="chart-container">
                <canvas id="expenseChart"></canvas>
            </div>
            <?php if(empty($dados_grafico)): ?>
                <p class="text-center text-gray-500 mt-4">Adicione despesas para ver o gráfico.</p>
            <?php endif; ?>
        </div>
    </div>
</main>

<div class="fab-container">
    <button class="fab-button" id="open-transaction-modal"><i class="fa-solid fa-plus"></i></button>
</div>

<div class="modal-overlay" id="transaction-modal-overlay">
    <div class="modal-content">
        <div class="modal-header">
            <h2 id="modal-title"><i class="fa-solid fa-circle-plus mr-2 text-gray-600"></i>Adicionar Nova Transação</h2>
            <button class="close-button" id="close-transaction-modal">&times;</button>
        </div>
        
        <form id="transaction-form">
            <label>Tipo:</label>
            <div class="type-toggle">
                <button type="button" id="type-expense" class="active-expense">Despesa</button>
                <button type="button" id="type-income">Receita</button>
            </div>
            
            <label for="value">Valor:</label>
            <input type="number" id="value" step="0.01" required placeholder="Ex: 150.00">
            
            <label for="description">Descrição:</label>
            <input type="text" id="description" required placeholder="Ex: Conta de Luz, Salário">
            
            <label for="category">Categoria:</label>
            <select id="category" required>
                <option value="">Selecione</option>
                <option value="Moradia">Moradia</option>
                <option value="Alimentação">Alimentação</option>
                <option value="Transporte">Transporte</option>
                <option value="Salário">Salário</option>
                <option value="Investimento">Investimento</option>
                <option value="Lazer">Lazer</option>
                <option value="Outros">Outros</option>
            </select>
            
            <label for="date">Data:</label>
            <input type="date" id="date" required>
            
            <button type="submit">Salvar Transação</button>
        </form>
        <div id="feedback-message"></div>
    </div>
</div>

<script>
// Variáveis e Constantes
const modalOverlay = document.getElementById('transaction-modal-overlay');
const openModalButton = document.getElementById('open-transaction-modal');
const closeModalButton = document.getElementById('close-transaction-modal');
const form = document.getElementById('transaction-form');
const typeExpenseButton = document.getElementById('type-expense');
const typeIncomeButton = document.getElementById('type-income');
let transactionType = 'expense'; // Estado inicial
const msg = document.getElementById('feedback-message');

// Dados iniciais do PHP
let initialCategories = <?php echo $categorias_json; ?>;
let initialValues = <?php echo $valores_json; ?>;

// Definição das cores para o gráfico
const chartColors = [
    '#3B82F6', // Blue
    '#10B981', // Green
    '#F59E0B', // Yellow/Amber
    '#EF4444', // Red
    '#8B5CF6', // Violet
    '#F472B6', // Pink
    '#6B7280', // Gray
];

// --- Configuração e Inicialização do Gráfico ---
let chartCtx = document.getElementById('expenseChart').getContext('2d');
let expenseChart;

function initializeChart() {
    // Só inicializa se houver dados
    if (initialCategories.length === 0) return;

    expenseChart = new Chart(chartCtx, {
        type: 'pie',
        data: {
            labels: initialCategories,
            datasets: [{
                data: initialValues,
                backgroundColor: chartColors.slice(0, initialCategories.length),
                borderColor: '#fff',
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false, // Permite que o chart container controle o tamanho
            plugins: {
                legend: { position: 'bottom' },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            // Formatação para R$ (reais) no tooltip
                            const value = context.raw;
                            return context.label + ': R$ ' + value.toFixed(2).replace('.', ',');
                        }
                    }
                }
            }
        }
    });
}

// Inicializa o gráfico quando a página carrega
document.addEventListener('DOMContentLoaded', initializeChart);

// --- Funções de Modal e UI ---

function toggleType(type){ 
    transactionType = type; 
    // Remove todas as classes de 'active'
    [typeExpenseButton, typeIncomeButton].forEach(btn => {
        btn.classList.remove('active-expense', 'active-income');
    });

    // Adiciona a classe correta
    if(type === 'expense'){ 
        typeExpenseButton.classList.add('active-expense'); 
    } else { 
        typeIncomeButton.classList.add('active-income'); 
    } 
}

function openModal(){ 
    modalOverlay.classList.add('open'); 
    form.reset(); 
    toggleType('expense'); // Default para Despesa
    document.getElementById('date').valueAsDate = new Date(); // Data atual
    msg.textContent = ''; // Limpa a mensagem de feedback
}

function closeModal(){ 
    modalOverlay.classList.remove('open'); 
}

// Event Listeners para Modal e Tipo
openModalButton.addEventListener('click', openModal);
closeModalButton.addEventListener('click', closeModal);
modalOverlay.addEventListener('click', e => {if(e.target === modalOverlay) closeModal();});
typeExpenseButton.addEventListener('click', () => toggleType('expense'));
typeIncomeButton.addEventListener('click', () => toggleType('income'));


// --- Funções de Atualização Dinâmica ---

// Atualiza o card de Despesas e o Gráfico
function updateExpenseData(categoria, valor) {
    // Se o gráfico não estiver inicializado (porque não havia dados), inicializa agora.
    if (!expenseChart) {
        // Simulação de inicialização dos dados
        initialCategories = [categoria];
        initialValues = [valor];
        initializeChart();
        return;
    }

    let idx = expenseChart.data.labels.indexOf(categoria);
    
    if (idx === -1) {
        // Nova categoria
        expenseChart.data.labels.push(categoria);
        expenseChart.data.datasets[0].data.push(valor);
        // Adiciona cor nova
        const newColorIndex = expenseChart.data.labels.length - 1;
        expenseChart.data.datasets[0].backgroundColor.push(chartColors[newColorIndex % chartColors.length]);
    } else {
        // Categoria existente
        expenseChart.data.datasets[0].data[idx] += valor;
    }
    expenseChart.update();
}

// Função para formatar o valor (PHP style)
function formatCurrency(value) {
    return 'R$ ' + value.toFixed(2).replace('.', ',');
}

// Atualiza o painel de resumo (cards) e a lista de transações
function updateDashboardSummary(data) {
    const valor = data.valor;
    const tipo = data.tipo.toLowerCase();

    // 1. Atualizar Cards
    const saldoDiv = document.querySelector('.card-balance div');
    const receitasDiv = document.querySelector('.card-income div');
    const despesasDiv = document.querySelector('.card-expense div');

    // Remove formatação para cálculo
    let currentSaldo = parseFloat(saldoDiv.textContent.replace('R$ ', '').replace('.', '').replace(',', '.'));
    let currentReceitas = parseFloat(receitasDiv.textContent.replace('R$ ', '').replace('.', '').replace(',', '.'));
    let currentDespesas = parseFloat(despesasDiv.textContent.replace('R$ ', '').replace('.', '').replace(',', '.'));

    // Atualiza os valores
    if (tipo === 'receita') {
        currentReceitas += valor;
        currentSaldo += valor;
    } else { // despesa
        currentDespesas += valor;
        currentSaldo -= valor;
        updateExpenseData(data.categoria, valor);
    }

    // Atualiza a exibição
    saldoDiv.textContent = formatCurrency(currentSaldo);
    receitasDiv.textContent = formatCurrency(currentReceitas);
    despesasDiv.textContent = formatCurrency(currentDespesas);

    // 2. Atualizar Lista de Transações (apenas adiciona ao topo)
    const list = document.getElementById('transaction-list');
    
    // Remover a mensagem de "Nenhuma transação" se existir
    const noTransactionsMsg = list.querySelector('.transaction-item[style*="justify-content:center"]');
    if(noTransactionsMsg) { noTransactionsMsg.remove(); }


    const newItem = document.createElement('li');
    newItem.className = 'transaction-item';
    
    const formattedDate = new Date(data.data_transacao).toLocaleDateString('pt-BR');
    const amountClass = tipo === 'receita' ? 'amount-positive' : 'amount-negative';
    const sign = tipo === 'receita' ? '+' : '-';

    newItem.innerHTML = `
        <div>
            <strong>${data.descricao}</strong>
            <div>${formattedDate} • ${data.categoria}</div>
        </div>
        <div class="${amountClass}">
            ${sign} ${formatCurrency(valor)}
        </div>
    `;

    list.prepend(newItem);
}

// --- Submit do Formulário (AJAX) ---

form.addEventListener('submit', async e => {
    e.preventDefault();
    
    const valueInput = document.getElementById('value');
    const descriptionInput = document.getElementById('description');
    const categorySelect = document.getElementById('category');
    const dateInput = document.getElementById('date');
    
    const dataToSend = {
        tipo: transactionType === 'expense' ? 'despesa' : 'receita',
        valor: parseFloat(valueInput.value),
        descricao: descriptionInput.value,
        categoria: categorySelect.value,
        data_transacao: dateInput.value
    };

    msg.textContent = 'Salvando...';
    msg.style.color = 'var(--color-secondary)';

    try {
        const res = await fetch('add_transaction.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(dataToSend)
        });

        if (!res.ok) {
            const errorData = await res.json().catch(() => ({ message: `Erro HTTP: ${res.status}` }));
            throw new Error(errorData.message);
        }

        const result = await res.json();
        
        if (result.success) {
            msg.style.color = 'var(--color-primary)';
            msg.textContent = 'Transação salva com sucesso!';
            
            // 1. Atualiza o Dashboard dinamicamente (sem recarregar a página)
            updateDashboardSummary(dataToSend);
            
            // 2. Fecha o modal
            setTimeout(() => { closeModal(); }, 1500);

        } else {
             throw new Error(result.message || "Erro desconhecido ao salvar.");
        }

    } catch (err) {
        console.error("Erro ao salvar transação:", err);
        msg.style.color = 'var(--color-danger)';
        msg.textContent = `Erro: ${err.message || 'Verifique a conexão ou o console.'}`;
    }
});
</script>
</body>
</html>
