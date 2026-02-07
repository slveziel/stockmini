<?php
/**
 * StockMini - Vendas Controller
 */

require_once __DIR__ . '/../app/config.php';

function authenticate() {
    $headers = getallheaders();
    $token = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    if (empty($token)) {
        jsonResponse(['success' => false, 'message' => 'Token não informado'], 401);
    }
    $token = str_replace('Bearer ', '', $token);
    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE token_api = ? AND ativo = 1");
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
        $dataInicio = $_GET['data_inicio'] ?? date('Y-m-01');
        $dataFim = $_GET['data_fim'] ?? date('Y-m-t');
        $status = $_GET['status'] ?? '';
        
        $sql = "SELECT v.*, c.nome as cliente_nome, c.telefone FROM vendas v 
                LEFT JOIN clientes c ON v.cliente_id = c.id 
                WHERE v.usuario_id = ? AND v.data_venda BETWEEN ? AND ?";
        $params = [$usuario['id'], $dataInicio, $dataFim];
        
        if (!empty($status)) {
            $sql .= " AND v.status = ?";
            $params[] = $status;
        }
        
        $sql .= " ORDER BY v.data_venda DESC, v.id DESC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $vendas = $stmt->fetchAll();
        
        // Buscar itens de cada venda
        foreach ($vendas as &$v) {
            $stmt = $pdo->prepare("
                SELECT vi.*, p.nome as produto_nome 
                FROM venda_itens vi 
                JOIN produtos p ON vi.produto_id = p.id 
                WHERE vi.venda_id = ?
            ");
            $stmt->execute([$v['id']]);
            $v['itens'] = $stmt->fetchAll();
        }
        
        // Resumo
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(*) as total_vendas,
                SUM(valor_total) as total_recebido,
                SUM(valor_total - (SELECT SUM(preco_custo * quantidade) FROM venda_itens WHERE venda_id = v.id)) as lucro
            FROM vendas v WHERE usuario_id = ? AND status = 'pago' AND data_venda BETWEEN ? AND ?
        ");
        $stmt->execute([$usuario['id'], $dataInicio, $dataFim]);
        $resumo = $stmt->fetch();
        
        jsonResponse(['success' => true, 'data' => ['vendas' => $vendas, 'resumo' => $resumo]]);
        break;
        
    case 'POST':
        $usuario = authenticate();
        
        $dataVenda = sanitize($input['data_venda'] ?? date('Y-m-d'));
        $itens = $input['itens'] ?? [];
        $desconto = (float)($input['desconto'] ?? 0);
        $formaPagamento = sanitize($input['forma_pagamento'] ?? '');
        $clienteNome = sanitize($input['cliente_nome'] ?? '');
        $clienteTelefone = sanitize($input['cliente_telefone'] ?? '');
        $observacoes = sanitize($input['observacoes'] ?? '');
        
        if (empty($itens) || !is_array($itens)) {
            jsonResponse(['success' => false, 'message' => 'Adicione pelo menos um item'], 400);
        }
        
        // Calcular total
        $valorTotal = 0;
        foreach ($itens as $item) {
            $valorTotal += (float)$item['preco'] * (int)$item['quantidade'];
        }
        $valorTotal -= $desconto;
        
        // Iniciar transação
        $pdo->beginTransaction();
        
        try {
            // Criar ou encontrar cliente
            $clienteId = null;
            if (!empty($clienteTelefone)) {
                $stmt = $pdo->prepare("SELECT id FROM clientes WHERE telefone = ? AND usuario_id = ?");
                $stmt->execute([$clienteTelefone, $usuario['id']]);
                $cliente = $stmt->fetch();
                
                if (!$cliente) {
                    $stmt = $pdo->prepare("INSERT INTO clientes (usuario_id, nome, telefone) VALUES (?, ?, ?)");
                    $stmt->execute([$usuario['id'], $clienteNome ?: 'Cliente', $clienteTelefone]);
                    $clienteId = $pdo->lastInsertId();
                } else {
                    $clienteId = $cliente['id'];
                }
            }
            
            // Criar venda
            $stmt = $pdo->prepare("
                INSERT INTO vendas (usuario_id, cliente_id, data_venda, valor_total, desconto, forma_pagamento, status, observacoes)
                VALUES (?, ?, ?, ?, ?, ?, 'pago', ?)
            ");
            $stmt->execute([$usuario['id'], $clienteId, $dataVenda, $valorTotal, $desconto, $formaPagamento, $observacoes]);
            $vendaId = $pdo->lastInsertId();
            
            // Inserir itens e atualizar estoque
            foreach ($itens as $item) {
                $produtoId = (int)$item['produto_id'];
                $quantidade = (int)$item['quantidade'];
                $preco = (float)$item['preco'];
                
                // Buscar preço de custo
                $stmt = $pdo->prepare("SELECT preco_custo, estoque_atual FROM produtos WHERE id = ?");
                $stmt->execute([$produtoId]);
                $produto = $stmt->fetch();
                
                if (!$produto) {
                    throw new Exception("Produto não encontrado: $produtoId");
                }
                
                // Inserir item
                $stmt = $pdo->prepare("
                    INSERT INTO venda_itens (venda_id, produto_id, quantidade, preco_unitario, preco_custo)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([$vendaId, $produtoId, $quantidade, $preco, $produto['preco_custo']]);
                
                // Atualizar estoque
                $novoEstoque = $produto['estoque_atual'] - $quantidade;
                $stmt = $pdo->prepare("UPDATE produtos SET estoque_atual = ? WHERE id = ?");
                $stmt->execute([$novoEstoque, $produtoId]);
                
                // Registrar movimentação
                $stmt = $pdo->prepare("INSERT INTO estoque_movimentacoes (produto_id, tipo, quantidade, motivo) VALUES (?, 'saida', ?, 'Venda')");
                $stmt->execute([$produtoId, $quantidade]);
            }
            
            $pdo->commit();
            
            jsonResponse([
                'success' => true,
                'message' => 'Venda registrada!',
                'data' => ['id' => $vendaId, 'valor_total' => $valorTotal]
            ], 201);
            
        } catch (Exception $e) {
            $pdo->rollBack();
            jsonResponse(['success' => false, 'message' => 'Erro ao registrar venda: ' . $e->getMessage()], 500);
        }
        break;
        
    case 'DELETE':
        $usuario = authenticate();
        $id = (int)($_GET['id'] ?? 0);
        
        if ($id <= 0) {
            jsonResponse(['success' => false, 'message' => 'ID inválido'], 400);
        }
        
        $pdo->beginTransaction();
        
        try {
            // Restaurar estoque
            $stmt = $pdo->prepare("SELECT produto_id, quantidade FROM venda_itens WHERE venda_id = ?");
            $stmt->execute([$id]);
            $itens = $stmt->fetchAll();
            
            foreach ($itens as $item) {
                $stmt = $pdo->prepare("UPDATE produtos SET estoque_atual = estoque_atual + ? WHERE id = ?");
                $stmt->execute([$item['quantidade'], $item['produto_id']]);
            }
            
            // Excluir itens e venda
            $stmt = $pdo->prepare("DELETE FROM venda_itens WHERE venda_id = ?");
            $stmt->execute([$id]);
            
            $stmt = $pdo->prepare("DELETE FROM vendas WHERE id = ? AND usuario_id = ?");
            $stmt->execute([$id, $usuario['id']]);
            
            $pdo->commit();
            
            jsonResponse(['success' => true, 'message' => 'Venda cancelada!']);
            
        } catch (Exception $e) {
            $pdo->rollBack();
            jsonResponse(['success' => false, 'message' => 'Erro ao cancelar venda'], 500);
        }
        break;
        
    default:
        jsonResponse(['success' => false, 'message' => 'Método não permitido'], 405);
}
