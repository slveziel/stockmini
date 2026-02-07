<?php
/**
 * StockMini - Auth Controller
 */

require_once __DIR__ . '/../app/config.php';

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

if ($method == 'POST') {
    $action = $input['action'] ?? '';
    
    if ($action == 'register') {
        $nome = sanitize($input['nome'] ?? '');
        $email = sanitize($input['email'] ?? '');
        $telefone = sanitize($input['telefone'] ?? '');
        $senha = $input['senha'] ?? '';
        $negocio = sanitize($input['negocio'] ?? '');
        $cidade = sanitize($input['cidade'] ?? '');
        
        if (empty($nome) || empty($email) || empty($senha) || empty($negocio)) {
            jsonResponse(['success' => false, 'message' => 'Preencha todos os campos obrigatórios'], 400);
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            jsonResponse(['success' => false, 'message' => 'Email inválido'], 400);
        }
        
        if (strlen($senha) < 6) {
            jsonResponse(['success' => false, 'message' => 'Senha deve ter no mínimo 6 caracteres'], 400);
        }
        
        $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            jsonResponse(['success' => false, 'message' => 'Email já cadastrado'], 400);
        }
        
        $token = generateToken();
        $stmt = $pdo->prepare("
            INSERT INTO usuarios (nome, email, telefone, senha, negocio, cidade, token_api)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        
        try {
            $stmt->execute([$nome, $email, $telefone, hashPassword($senha), $negocio, $cidade, $token]);
            $id = $pdo->lastInsertId();
            
            // Criar categoria padrão
            $stmt = $pdo->prepare("INSERT INTO categorias (usuario_id, nome) VALUES (?, 'Geral')");
            $stmt->execute([$id]);
            
            jsonResponse([
                'success' => true,
                'message' => 'Cadastro realizado com sucesso!',
                'data' => [
                    'id' => $id,
                    'nome' => $nome,
                    'email' => $email,
                    'negocio' => $negocio,
                    'token_api' => $token
                ]
            ], 201);
        } catch (Exception $e) {
            jsonResponse(['success' => false, 'message' => 'Erro ao cadastrar'], 500);
        }
    }
    
    elseif ($action == 'login') {
        $email = sanitize($input['email'] ?? '');
        $senha = $input['senha'] ?? '';
        
        if (empty($email) || empty($senha)) {
            jsonResponse(['success' => false, 'message' => 'Email e senha são obrigatórios'], 400);
        }
        
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = ? AND ativo = 1");
        $stmt->execute([$email]);
        $usuario = $stmt->fetch();
        
        if (!$usuario || !verifyPassword($senha, $usuario['senha'])) {
            jsonResponse(['success' => false, 'message' => 'Credenciais inválidas'], 401);
        }
        
        $token = generateToken();
        $stmt = $pdo->prepare("UPDATE usuarios SET token_api = ? WHERE id = ?");
        $stmt->execute([$token, $usuario['id']]);
        
        jsonResponse([
            'success' => true,
            'message' => 'Login realizado com sucesso!',
            'data' => [
                'id' => $usuario['id'],
                'nome' => $usuario['nome'],
                'email' => $usuario['email'],
                'negocio' => $usuario['negocio'],
                'token_api' => $token
            ]
        ]);
    }
}

jsonResponse(['success' => false, 'message' => 'Método não permitido'], 405);
