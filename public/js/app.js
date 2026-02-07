// StockMini - AngularJS Application
var app = angular.module('stockminiApp', []);

app.run(function($http) {
    $http.defaults.headers.common['Accept'] = 'application/json';
});

app.controller('MainController', function($scope, $http, $window) {
    $scope.apiUrl = '/api.php?route=';
    $scope.page = 'dashboard';
    $scope.isLoggedIn = false;
    $scope.showLogin = true;
    
    $scope.usuario = null;
    $scope.token = null;
    
    $scope.stats = {};
    $scope.produtos = [];
    $scope.categorias = [];
    $scope.vendas = [];
    $scope.estoqueBaixo = [];
    $scope.ultimasVendas = [];
    $scope.resumo = {};
    $scope.auth = {};
    $scope.filtros = {};
    
    $scope.modalType = '';
    $scope.modalTitle = '';
    $scope.produtoForm = {};
    $scope.vendaForm = { itens: [], desconto: 0 };
    var modal = null;
    
    if ($window.localStorage.getItem('stockmini_token')) {
        $scope.token = $window.localStorage.getItem('stockmini_token');
        $scope.usuario = JSON.parse($window.localStorage.getItem('stockmini_usuario'));
        $scope.isLoggedIn = true;
        loadDashboard();
    }
    
    $scope.initModal = function() {
        if (!modal) {
            modal = new bootstrap.Modal(document.getElementById('genericModal'));
        }
    };
    
    // Auth
    $scope.login = function() {
        $http.post($scope.apiUrl + 'auth', {
            action: 'login',
            email: $scope.auth.email,
            password: $scope.auth.password
        }).then(function(response) {
            if (response.data.success) {
                $scope.token = response.data.data.token_api;
                $scope.usuario = response.data.data;
                $window.localStorage.setItem('stockmini_token', $scope.token);
                $window.localStorage.setItem('stockmini_usuario', JSON.stringify($scope.usuario));
                $scope.isLoggedIn = true;
                $scope.auth = {};
                loadDashboard();
            } else {
                $scope.authError = response.data.message;
            }
        }).catch(function(error) {
            $scope.authError = error.data?.message || 'Erro ao fazer login';
        });
    };
    
    $scope.register = function() {
        $http.post($scope.apiUrl + 'auth', {
            action: 'register',
            nome: $scope.auth.nome,
            email: $scope.auth.email,
            telefone: $scope.auth.telefone,
            negocio: $scope.auth.negocio,
            cidade: $scope.auth.cidade,
            password: $scope.auth.password
        }).then(function(response) {
            if (response.data.success) {
                $scope.authSuccess = 'Cadastro realizado! Faça login.';
                $scope.showLogin = true;
                $scope.auth = {};
            } else {
                $scope.authError = response.data.message;
            }
        }).catch(function(error) {
            if (error.data?.errors) {
                $scope.authError = Object.values(error.data.errors).join(', ');
            } else {
                $scope.authError = error.data?.message || 'Erro ao cadastrar';
            }
        });
    };
    
    $scope.logout = function() {
        $scope.token = null;
        $scope.usuario = null;
        $scope.isLoggedIn = false;
        $window.localStorage.removeItem('stockmini_token');
        $window.localStorage.removeItem('stockmini_usuario');
        $scope.page = 'dashboard';
    };
    
    $scope.getHeaders = function() {
        return { 'Authorization': 'Bearer ' + $scope.token };
    };
    
    $scope.showPage = function(page) {
        $scope.page = page;
        if (page === 'dashboard') loadDashboard();
        if (page === 'produtos') loadProdutos();
        if (page === 'vendas') loadVendas();
    };
    
    // Dashboard
    function loadDashboard() {
        $http.get($scope.apiUrl + 'dashboard', { headers: $scope.getHeaders() })
            .then(function(response) {
                if (response.data.success) {
                    $scope.stats = response.data.data.stats;
                    $scope.estoqueBaixo = response.data.data.estoque_baixo;
                    $scope.ultimasVendas = response.data.data.ultimas_vendas;
                }
            });
    }
    
    // Produtos
    function loadProdutos() {
        var url = $scope.apiUrl + 'produtos';
        if ($scope.filtros.busca) url += '&busca=' + $scope.filtros.busca;
        if ($scope.filtros.categoria) url += '&categoria=' + $scope.filtros.categoria;
        
        $http.get(url, { headers: $scope.getHeaders() })
            .then(function(response) {
                if (response.data.success) {
                    $scope.produtos = response.data.data.produtos;
                    $scope.categorias = response.data.data.categorias;
                }
            });
    }
    
    $scope.openModal = function(type) {
        $scope.initModal();
        $scope.modalType = type;
        
        if (type === 'produto') {
            $scope.modalTitle = 'Novo Produto';
            $scope.produtoForm = { unidade: 'un', estoque_minimo: 5 };
        } else if (type === 'venda') {
            $scope.modalTitle = 'Nova Venda';
            $scope.vendaForm = { itens: [], desconto: 0 };
            loadProdutos();
        }
        
        modal.show();
    };
    
    $scope.editProduto = function(produto) {
        $scope.initModal();
        $scope.modalType = 'produto';
        $scope.modalTitle = 'Editar Produto';
        $scope.produtoForm = angular.copy(produto);
        if ($scope.produtoForm.categoria_id) {
            $scope.produtoForm.categoria_id = $scope.produtoForm.categoria_id.toString();
        }
        modal.show();
    };
    
    $scope.saveProduto = function() {
        var req = {
            method: $scope.produtoForm.id ? 'PUT' : 'POST',
            url: $scope.apiUrl + 'produtos',
            headers: $scope.getHeaders(),
            data: $scope.produtoForm
        };
        
        $http(req).then(function() {
            modal.hide();
            loadProdutos();
            $scope.produtoForm = {};
        }).catch(function(error) {
            alert(error.data?.message || 'Erro ao salvar');
        });
    };
    
    $scope.deleteProduto = function(id) {
        if (confirm('Tem certeza?')) {
            $http.delete($scope.apiUrl + 'produtos&id=' + id, { headers: $scope.getHeaders() })
                .then(function() {
                    loadProdutos();
                });
        }
    };
    
    // Vendas
    function loadVendas() {
        $http.get($scope.apiUrl + 'vendas', { headers: $scope.getHeaders() })
            .then(function(response) {
                if (response.data.success) {
                    $scope.vendas = response.data.data.vendas;
                    $scope.resumo = response.data.data.resumo;
                }
            });
    }
    
    $scope.addItem = function() {
        $scope.vendaForm.itens.push({ produto_id: '', quantidade: 1, preco: 0 });
    };
    
    $scope.removeItem = function(index) {
        $scope.vendaForm.itens.splice(index, 1);
    };
    
    $scope.updateItemTotal = function(item) {
        var produto = $scope.produtos.find(function(p) { return p.id == item.produto_id; });
        if (produto) {
            item.preco = produto.preco_venda;
            item.quantidade = Math.min(item.quantidade, produto.estoque_atual);
        }
    };
    
    $scope.calcularTotal = function() {
        var total = 0;
        $scope.vendaForm.itens.forEach(function(item) {
            total += (item.preco || 0) * (item.quantidade || 0);
        });
        return total - ($scope.vendaForm.desconto || 0);
    };
    
    $scope.saveVenda = function() {
        if ($scope.vendaForm.itens.length === 0) {
            alert('Adicione pelo menos um produto');
            return;
        }
        
        $http.post($scope.apiUrl + 'vendas', $scope.vendaForm, { headers: $scope.getHeaders() })
            .then(function(response) {
                modal.hide();
                $scope.vendaForm = { itens: [], desconto: 0 };
                loadVendas();
                loadDashboard();
                alert('Venda registrada!');
            }).catch(function(error) {
                alert(error.data?.message || 'Erro ao registrar venda');
            });
    };
});
