<?php
/**
 * StockMini - Produtos Controller
 */

require_once __DIR__ . '/../app/config.php';

function authenticate() {
    $headers = getallheaders();
    $token = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    if (empty($token)) {
        jsonResponse(['success' => false, 'message' => 'Token não informado'], 401);
    }
    $token = str_replace('Bearer ', '', $token);
    $stmt = $pdo->prepare("SELECT id, nome, negocio FROM usuarios WHERE token_api = ? AND ativo = 1");
    $stmt->execute([$token]);
    $usuario = $stmt->fetch();
    if (!$usuario) {
        jsonResponse(['success' => false, 'message' => 'Token inválido'], 401);
    }
    return $usuario;
}

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

switch ($method) {
    case 'GET':
        $usuario = authenticate();
        $busca = $_GET['busca'] ?? '';
        $categoria = $_GET['categoria'] ?? '';
        $ativo = $_GET['ativo'] ?? '';
        
        $sql = "SELECT p.*, c.nome as categoria FROM produtos p LEFT JOIN categorias c ON p.categoria_id = c.id WHERE p.usuario_id = ?";
        $params = [$usuario['id']];
        
        if (!empty($busca)) {
            $sql .= " AND (p.nome LIKE ? OR p.sku LIKE ?)";
            $params[] = "%$busca%";
            $params[] = "%$busca%";
        }
        
        if (!empty($categoria)) {
            $sql .= " AND p.categoria_id = ?";
            $params[] = $categoria;
        }
        
        if ($ativo !== '') {
            $sql .= " AND p.ativo = ?";
            $params[] = $ativo;
        }
        
        $sql .= " ORDER BY p.nome";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $produtos = $stmt->fetchAll();
        
        // Buscar categorias
        $stmt = $pdo->prepare("SELECT * FROM categorias WHERE usuario_id = ? ORDER BY nome");
        $stmt->execute([$usuario['id']]);
        $categorias = $stmt->fetchAll();
        
        jsonResponse(['success' => true, 'data' => ['produtos' => $produtos, 'categorias' => $categorias]]);
        break;
        
    case 'POST':
        $usuario = authenticate();
        
        $nome = sanitize($input['nome'] ?? '');
        $precoCusto = (float)($input['preco_custo'] ?? 0);
        $precoVenda = (float)($input['preco_venda'] ?? 0);
        $estoque = (int)($input['estoque_atual'] ?? 0);
        $categoriaId = !empty($input['categoria_id']) ? (int)$input['categoria_id'] : null;
        
        if (empty($nome) || $precoVenda <= 0) {
            jsonResponse(['success' => false, 'message' => 'Nome e preço de venda são obrigatórios'], 400);
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO produtos (usuario_id, categoria_id, nome, preco_custo, preco_venda, estoque_atual, sku, unidade, descricao)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        try {
            $stmt->execute([
                $usuario['id'], $categoriaId, $nome, $precoCusto, $precoVenda, $estoque,
                sanitize($input['sku'] ?? ''),
                sanitize($input['unidade'] ?? 'un'),
                sanitize($input['descricao'] ?? '')
            ]);
            $id = $pdo->lastInsertId();
            
            // Registrar entrada no estoque
            if ($estoque > 0) {
                $stmt = $pdo->prepare("INSERT INTO estoque_movimentacoes (produto_id, tipo, quantidade, motivo) VALUES (?, 'entrada', ?, 'Estoque inicial')");
                $stmt->execute([$id, $estoque]);
            }
            
            jsonResponse(['success' => true, 'message' => 'Produto criado!', 'data' => ['id' => $id]], 201);
        } catch (Exception $e) {
            jsonResponse(['success' => false, 'message' => 'Erro ao criar produto'], 500);
        }
        break;
        
    case 'PUT':
        $usuario = authenticate();
        $id = (int)($input['id'] ?? 0);
        
        if ($id <= 0) {
            jsonResponse(['success' => false, 'message' => 'ID inválido'], 400);
        }
        
        $stmt = $pdo->prepare("SELECT id FROM produtos WHERE id = ? AND usuario_id = ?");
        $stmt->execute([$id, $usuario['id']]);
        if (!$stmt->fetch()) {
            jsonResponse(['success' => false, 'message' => 'Produto não encontrado'], 404);
        }
        
        $stmt = $pdo->prepare("
            UPDATE produtos SET 
                nome = ?, preco_custo = ?, preco_venda = ?, estoque_minimo = ?,
                categoria_id = ?, sku = ?, unidade = ?, descricao = ?, ativo = ?
            WHERE id = ? AND usuario_id = ?
        ");
        
        $stmt->execute([
            sanitize($input['nome'] ?? ''),
            (float)($input['preco_custo'] ?? 0),
            (float)($input['preco_venda'] ?? 0),
            (int)($input['estoque_minimo'] ?? 5),
            !empty($input['categoria_id']) ? (int)$input['categoria_id'] : null,
            sanitize($input['sku'] ?? ''),
            sanitize($input['unidade'] ?? 'un'),
            sanitize($input['descricao'] ?? ''),
            isset($input['ativo']) ? (int)$input['ativo'] : 1,
            $id, $usuario['id']
        ]);
        
        jsonResponse(['success' => true, 'message' => 'Produto atualizado!']);
        break;
        
    case 'DELETE':
        $usuario = authenticate();
        $id = (int)($_GET['id'] ?? 0);
        
        if ($id <= 0) {
            jsonResponse(['success' => false, 'message' => 'ID inválido'], 400);
        }
        
        $stmt = $pdo->prepare("DELETE FROM produtos WHERE id = ? AND usuario_id = ?");
        $stmt->execute([$id, $usuario['id']]);
        
        if ($stmt->rowCount() > 0) {
            jsonResponse(['success' => true, 'message' => 'Produto excluído!']);
        } else {
            jsonResponse(['success' => false, 'message' => 'Produto não encontrado'], 404);
        }
        break;
        
    default:
        jsonResponse(['success' => false, 'message' => 'Método não permitido'], 405);
}
