
<?php

require_once __DIR__ . '/../config/database.php';

function cadastrarUsuario($dados) {
    global $pdo;

    $nome = trim($dados['nome'] ?? '');
    $email = strtolower(trim($dados['email'] ?? ''));
    $senha = $dados['senha'] ?? '';

    if ($nome === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode([
            'sucesso' => false,
            'mensagem' => 'Informe um nome e um e-mail válido.'
        ]);
        return;
    }

    if (strlen($senha) < 6) {
        http_response_code(400);
        echo json_encode([
            'sucesso' => false,
            'mensagem' => 'A senha deve ter pelo menos 6 caracteres.'
        ]);
        return;
    }

    try {
        $senhaHash = password_hash($senha, PASSWORD_DEFAULT);

        $sql = "INSERT INTO usuarios (nome, email, senha)
                VALUES (:nome, :email, :senha)";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ':nome' => $nome,
            ':email' => $email,
            ':senha' => $senhaHash
        ]);

        http_response_code(201);

        echo json_encode([
            'sucesso' => true,
            'mensagem' => 'Usuário cadastrado com sucesso!'
        ]);

    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            http_response_code(409);
            echo json_encode([
                'sucesso' => false,
                'mensagem' => 'Este e-mail já está cadastrado.'
            ]);
        } else {
            http_response_code(500);
            echo json_encode([
                'sucesso' => false,
                'mensagem' => 'Erro ao cadastrar usuário.'
            ]);
        }
    }
}


function loginUsuario($dados) {
    global $pdo;

    $email = strtolower(trim($dados['email'] ?? ''));
    $senha = $dados['senha'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $senha === '') {
        http_response_code(400);
        echo json_encode([
            'sucesso' => false,
            'mensagem' => 'Informe um e-mail e uma senha válidos.'
        ]);
        return;
    }

    $sql = "SELECT id, nome, email, senha
            FROM usuarios
            WHERE email = :email";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':email' => $email]);

    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$usuario || !password_verify($senha, $usuario['senha'])) {
        http_response_code(401);
        echo json_encode([
            'sucesso' => false,
            'mensagem' => 'E-mail ou senha incorretos.'
        ]);
        return;
    }

    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);

    $sql = "INSERT INTO sessoes
            (usuario_id, token_hash, expira_em)
            VALUES (:usuario_id, :token_hash,
            DATE_ADD(NOW(), INTERVAL 7 DAY))";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':usuario_id' => $usuario['id'],
        ':token_hash' => $tokenHash
    ]);

    http_response_code(200);

    echo json_encode([
        'sucesso' => true,
        'mensagem' => 'Login realizado com sucesso!',
        'token' => $token,
        'usuario' => [
            'id' => $usuario['id'],
            'nome' => $usuario['nome'],
            'email' => $usuario['email']
        ]
    ]);
}
