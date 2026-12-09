
<?php

require_once __DIR__ . '/../config/database.php';

// Verificar autenticação do usuário
function autenticarUsuario() {
    global $pdo;

    $headers = function_exists('getallheaders')
        ? getallheaders()
        : [];

    $authorization = $headers['Authorization']
        ?? $headers['authorization']
        ?? ($_SERVER['HTTP_AUTHORIZATION'] ?? '');

    if (!preg_match('/Bearer\s+(\S+)/i', $authorization, $matches)) {
        http_response_code(401);

        echo json_encode([
            'sucesso' => false,
            'mensagem' => 'Token de autenticação não informado.'
        ]);

        return false;
    }

    $tokenHash = hash('sha256', $matches[1]);

    $sql = "SELECT u.id, u.nome, u.email
            FROM usuarios u
            INNER JOIN sessoes s ON s.usuario_id = u.id
            WHERE s.token_hash = :token
            AND s.expira_em > NOW()";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':token' => $tokenHash]);

    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$usuario) {
        http_response_code(401);

        echo json_encode([
            'sucesso' => false,
            'mensagem' => 'Token inválido ou expirado.'
        ]);

        return false;
    }

    return $usuario;
}


// Cadastrar produto
function cadastrarProduto($dados, $usuarioId) {
    global $pdo;

    $nome = trim($dados['nome'] ?? '');

    if ($nome === '' || strlen($nome) > 150) {
        http_response_code(400);

        echo json_encode([
            'sucesso' => false,
            'mensagem' => 'Informe um nome válido para o produto.'
        ]);

        return;
    }

    $sql = "INSERT INTO produtos (usuario_id, nome, comprado)
            VALUES (:usuario_id, :nome, 0)";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':usuario_id' => $usuarioId,
        ':nome' => $nome
    ]);

    http_response_code(201);

    echo json_encode([
        'sucesso' => true,
        'mensagem' => 'Produto cadastrado com sucesso!',
        'id' => $pdo->lastInsertId()
    ]);
}


// Listar produtos
function listarProdutos($usuarioId) {
    global $pdo;

    $sql = "SELECT id, nome, comprado, criado_em
            FROM produtos
            WHERE usuario_id = :usuario_id";

    $parametros = [
        ':usuario_id' => $usuarioId
    ];

    // Pesquisa pelo nome
    if (!empty($_GET['busca'])) {
        $sql .= " AND nome LIKE :busca";
        $parametros[':busca'] = '%' . trim($_GET['busca']) . '%';
    }

    // Filtro por status
    if (isset($_GET['comprado'])) {
        $sql .= " AND comprado = :comprado";
        $parametros[':comprado'] =
            $_GET['comprado'] === '1' ? 1 : 0;
    }

    $sql .= " ORDER BY id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($parametros);

    $produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($produtos as &$produto) {
        $produto['comprado'] = (bool) $produto['comprado'];
    }

    echo json_encode([
        'sucesso' => true,
        'produtos' => $produtos
    ]);
}


// Editar produto
function atualizarProduto($dados, $id, $usuarioId) {
    global $pdo;

    $id = filter_var($id, FILTER_VALIDATE_INT);

    if (!$id || $id <= 0) {
        http_response_code(400);

        echo json_encode([
            'sucesso' => false,
            'mensagem' => 'Identificador inválido.'
        ]);

        return;
    }

    // Verificar se o produto pertence ao usuário
    $stmt = $pdo->prepare(
        "SELECT id FROM produtos
         WHERE id = :id AND usuario_id = :usuario_id"
    );

    $stmt->execute([
        ':id' => $id,
        ':usuario_id' => $usuarioId
    ]);

    if (!$stmt->fetch()) {
        http_response_code(404);

        echo json_encode([
            'sucesso' => false,
            'mensagem' => 'Produto não encontrado.'
        ]);

        return;
    }

    $campos = [];
    $parametros = [
        ':id' => $id,
        ':usuario_id' => $usuarioId
    ];

    if (array_key_exists('nome', $dados)) {
        $nome = trim($dados['nome']);

        if ($nome === '' || strlen($nome) > 150) {
            http_response_code(400);

            echo json_encode([
                'sucesso' => false,
                'mensagem' => 'Nome do produto inválido.'
            ]);

            return;
        }

        $campos[] = 'nome = :nome';
        $parametros[':nome'] = $nome;
    }

    if (array_key_exists('comprado', $dados)) {
        $comprado = $dados['comprado'];

        if (!in_array($comprado, [true, false, 0, 1, '0', '1'], true)) {
            http_response_code(400);

            echo json_encode([
                'sucesso' => false,
                'mensagem' => 'Status do produto inválido.'
            ]);

            return;
        }

        $campos[] = 'comprado = :comprado';
        $parametros[':comprado'] = (int) $comprado;
    }

    if (empty($campos)) {
        http_response_code(400);

        echo json_encode([
            'sucesso' => false,
            'mensagem' => 'Nenhum dado foi informado para atualização.'
        ]);

        return;
    }

    $sql = "UPDATE produtos SET " . implode(', ', $campos) .
           " WHERE id = :id AND usuario_id = :usuario_id";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($parametros);

    echo json_encode([
        'sucesso' => true,
        'mensagem' => 'Produto atualizado com sucesso!'
    ]);
}


// Excluir produto
function excluirProduto($id, $usuarioId) {
    global $pdo;

    $id = filter_var($id, FILTER_VALIDATE_INT);

    if (!$id || $id <= 0) {
        http_response_code(400);

        echo json_encode([
            'sucesso' => false,
            'mensagem' => 'Identificador inválido.'
        ]);

        return;
    }

    $sql = "DELETE FROM produtos
            WHERE id = :id
            AND usuario_id = :usuario_id";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':id' => $id,
        ':usuario_id' => $usuarioId
    ]);

    if ($stmt->rowCount() === 0) {
        http_response_code(404);

        echo json_encode([
            'sucesso' => false,
            'mensagem' => 'Produto não encontrado.'
        ]);

        return;
    }

    echo json_encode([
        'sucesso' => true,
        'mensagem' => 'Produto excluído com sucesso!'
    ]);
}
