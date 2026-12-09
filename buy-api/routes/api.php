
<?php

header('Content-Type: application/json; charset=utf-8');

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/../controllers/UsuarioController.php';
require_once __DIR__ . '/../controllers/ProdutoController.php';

$metodo = $_SERVER['REQUEST_METHOD'];
$acao = $_GET['acao'] ?? '';

$dados = json_decode(file_get_contents('php://input'), true);

if (!is_array($dados)) {
    $dados = [];
}

// Cadastro e login não exigem autenticação
if ($metodo === 'POST' && $acao === 'cadastro') {
    cadastrarUsuario($dados);
    exit;
}

if ($metodo === 'POST' && $acao === 'login') {
    loginUsuario($dados);
    exit;
}

// Demais operações exigem autenticação
if (in_array($acao, ['produtos', 'produto'], true)) {

    $usuario = autenticarUsuario();

    if (!$usuario) {
        exit;
    }

    $usuarioId = $usuario['id'];

    if ($acao === 'produtos' && $metodo === 'POST') {
        cadastrarProduto($dados, $usuarioId);

    } elseif ($acao === 'produtos' && $metodo === 'GET') {
        listarProdutos($usuarioId);

    } elseif ($acao === 'produto' && $metodo === 'PUT') {
        atualizarProduto(
            $dados,
            $_GET['id'] ?? null,
            $usuarioId
        );

    } elseif ($acao === 'produto' && $metodo === 'DELETE') {
        excluirProduto(
            $_GET['id'] ?? null,
            $usuarioId
        );

    } else {
        http_response_code(405);

        echo json_encode([
            'sucesso' => false,
            'mensagem' => 'Método não permitido.'
        ]);
    }

    exit;
}

http_response_code(404);

echo json_encode([
    'sucesso' => false,
    'mensagem' => 'Rota não encontrada.'
]);
