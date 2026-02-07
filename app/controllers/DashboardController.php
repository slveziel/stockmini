<?php
/**
 * StockMini - Dashboard Controller
 */

require_once __DIR__ . '/../app/config.php';

function authenticate() {
    $headers = getallheaders();
    $token = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    if (empty($token)) {
        jsonResponse(['success' => false, 'message' => 'Token não informado'], 401);
    }
    $token = str_replace('Bearer ', '', $token);
    $stmt = $pdo->prepare("SELECT id, nome, email, negocio FROM usuarios WHERE token_api = ? AND ativo = 1");
    $stmt->execute([$token]);
    $usuario = $stmt->fetch();
    if (!$usuario) {
        jsonResponse(['success' => false, 'message' => 'Token inválido'], 401);
    }
    return $usuario;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method == 'GET') {
    $usuario = authenticate();
    
    // Estatísticas
    $stmt = $pdo->prepare("
        SELECT 
            (SELECT COUNT(*) FROM produtos WHERE usuario_id = ? AND ativo = 1) as total_produtos,
            (SELECT COUNT(*) FROM produtos WHERE usuario_id = ? AND estoque_atual <= estoque_minimo AND ativo = 1) as estoque_baixo,
            (SELECT COUNT(*) FROM vendas WHERE usuario_id = ? AND status = 'pago' AND DATE(data_venda) = CURDATE()) as vendas_hoje,
            (SELECT COALESCE(SUM(valor_total), 0) FROM vendas WHERE usuario_id = ? AND status = 'pago' AND DATE(data_venda) = CURDATE()) as receita_hoje,
            (SELECT COUNT(*) FROM vendas WHERE usuario_id = ? AND status = 'pago' AND MONTH(data_venda) = MONTH(CURDATE()) AND YEAR(data_venda) = YEAR(CURDATE())) as vendas_mes,
            (SELECT COALESCE(SUM(valor_total), 0) FROM vendas WHERE usuario_id = ? AND status = 'pago' AND MONTH(data_venda) = MONTH(CURDATE()) AND YEAR(data_venda) = YEAR(CURDATE())) as receita_mes
    ");
    $stmt->execute([$usuario['id'], $usuario['id'], $usuario['id'], $usuario['id'], $usuario['id'], $usuario['id']]);
    $stats = $stmt->fetch();
    
    // Calcular lucro do mês
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(vi.quantidade * (vi.preco_unitario - vi.preco_custo)), 0) as lucro_mes
        FROM venda_itens vi
        JOIN vendas v ON vi.venda_id = v.id
        WHERE v.usuario_id = ? AND v.status = 'pago'
        AND MONTH(v.data_venda) = MONTH(CURDATE()) AND YEAR(v.data_venda) = YEAR(CURDATE())
    ");
    $stmt->execute([$usuario['id']]);
    $lucro = $stmt->fetch();
    $stats['lucro_mes'] = $lucro['lucro_mes'];
    
    // Produtos com estoque baixo
    $stmt = $pdo->prepare("
        SELECT id, nome, estoque_atual, estoque_minimo FROM produtos 
        WHERE usuario_id = ? AND ativo = 1 AND estoque_atual <= estoque_minimo
        ORDER BY estoque_atual ASC LIMIT 5
    ");
    $stmt->execute([$usuario['id']]);
    $estoqueBaixo = $stmt->fetchAll();
    
    // Últimas vendas
    $stmt = $pdo->prepare("
        SELECT v.id, v.data_venda, v.valor_total, v.status, c.nome as cliente
        FROM vendas v
        LEFT JOIN clientes c ON v.cliente_id = c.id
        WHERE v.usuario_id = ?
        ORDER BY v.created_at DESC LIMIT 5
    ");
    $stmt->execute([$usuario['id']]);
    $ultimasVendas = $stmt->fetchAll();
    
    jsonResponse([
        'success' => true,
        'data' => [
            'usuario' => $usuario,
            'stats' => $stats,
            'estoque_baixo' => $estoqueBaixo,
            'ultimas_vendas' => $ultimasVendas
        ]
    ]);
}

jsonResponse(['success' => false, 'message' => 'Método não permitido'], 405);
