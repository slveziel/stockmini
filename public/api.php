<?php
/**
 * StockMini - API Router
 */

require_once __DIR__ . '/../app/config.php';

$route = $_GET['route'] ?? '';

switch ($route) {
    case 'auth':
        require_once __DIR__ . '/../app/controllers/AuthController.php';
        break;
    case 'produtos':
        require_once __DIR__ . '/../app/controllers/ProdutosController.php';
        break;
    case 'vendas':
        require_once __DIR__ . '/../app/controllers/VendasController.php';
        break;
    case 'dashboard':
        require_once __DIR__ . '/../app/controllers/DashboardController.php';
        break;
    default:
        jsonResponse([
            'success' => true,
            'message' => 'StockMini API - Controle de Estoque e Vendas',
            'version' => '1.0.0',
            'endpoints' => [
                'auth' => 'POST - register, login',
                'produtos' => 'GET, POST, PUT, DELETE',
                'vendas' => 'GET, POST, DELETE',
                'dashboard' => 'GET'
            ]
        ]);
}
