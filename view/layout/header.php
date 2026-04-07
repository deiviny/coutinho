<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coutinho Móveis — <?= htmlspecialchars($pageTitle ?? 'Sistema') ?></title>

    <!-- Bootstrap 4.6 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <!-- Font Awesome 5 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <!-- DataTables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap4.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap4.min.css">

    <style>
        body { background-color: #f4f6f9; }

        /* Sidebar */
        #sidebar {
            min-width: 240px;
            max-width: 240px;
            min-height: 100vh;
            background: #2c3e50;
            transition: all .3s;
        }
        #sidebar.collapsed { min-width: 60px; max-width: 60px; }
        #sidebar .sidebar-brand {
            background: #1a252f;
            padding: 16px 20px;
            color: #fff;
            font-weight: 700;
            font-size: 1rem;
            white-space: nowrap;
            overflow: hidden;
        }
        #sidebar .nav-link {
            color: #c8d6e5;
            padding: 10px 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            white-space: nowrap;
            overflow: hidden;
        }
        #sidebar .nav-link:hover, #sidebar .nav-link.active {
            background: #34495e;
            color: #fff;
        }
        #sidebar .nav-link i { min-width: 18px; text-align: center; }
        #sidebar.collapsed .nav-link span { display: none; }
        #sidebar.collapsed .sidebar-brand span { display: none; }

        /* Wrapper */
        #wrapper { display: flex; width: 100%; }
        #content { flex: 1; padding: 20px; overflow-x: hidden; }

        /* Topbar */
        .topbar {
            background: #fff;
            border-bottom: 1px solid #dee2e6;
            padding: 8px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
            border-radius: 6px;
            box-shadow: 0 1px 4px rgba(0,0,0,.06);
        }

        /* Alertas flutuantes */
        #alertTop {
            position: fixed;
            top: 16px;
            right: 16px;
            z-index: 9999;
            min-width: 300px;
            max-width: 420px;
        }
    </style>
</head>
<body>

<div id="alertTop"></div>

<div id="wrapper">
    <!-- Sidebar -->
    <nav id="sidebar">
        <div class="sidebar-brand">
            <i class="fas fa-couch mr-2"></i>
            <span>Coutinho Móveis</span>
        </div>
        <ul class="nav flex-column mt-2">
            <li class="nav-item">
                <a class="nav-link <?= ($tela ?? '') === 'inicio' ? 'active' : '' ?>"
                   href="index.php?tela=inicio">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= ($tela ?? '') === 'clientes' ? 'active' : '' ?>"
                   href="index.php?tela=clientes">
                    <i class="fas fa-users"></i>
                    <span>Clientes</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= ($tela ?? '') === 'usuarios' ? 'active' : '' ?>"
                   href="index.php?tela=usuarios">
                    <i class="fas fa-user-cog"></i>
                    <span>Usuários</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= ($tela ?? '') === 'estoque' ? 'active' : '' ?>"
                   href="index.php?tela=estoque">
                    <i class="fas fa-boxes"></i>
                    <span>Estoque</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= ($tela ?? '') === 'ferramentas' ? 'active' : '' ?>"
                   href="index.php?tela=ferramentas">
                    <i class="fas fa-tools"></i>
                    <span>Ferramentas</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= ($tela ?? '') === 'orcamentos' ? 'active' : '' ?>"
                   href="index.php?tela=orcamentos">
                    <i class="fas fa-file-invoice-dollar"></i>
                    <span>Orçamentos</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= ($tela ?? '') === 'pedidos' ? 'active' : '' ?>"
                   href="index.php?tela=pedidos">
                    <i class="fas fa-clipboard-list"></i>
                    <span>Pedidos</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= ($tela ?? '') === 'manutencao' ? 'active' : '' ?>"
                   href="index.php?tela=manutencao">
                    <i class="fas fa-wrench"></i>
                    <span>Manutenção</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= ($tela ?? '') === 'compras' ? 'active' : '' ?>"
                   href="index.php?tela=compras">
                    <i class="fas fa-shopping-cart"></i>
                    <span>Compras</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= ($tela ?? '') === 'financeiro' ? 'active' : '' ?>"
                   href="index.php?tela=financeiro">
                    <i class="fas fa-dollar-sign"></i>
                    <span>Financeiro</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= ($tela ?? '') === 'relatorios' ? 'active' : '' ?>"
                   href="index.php?tela=relatorios">
                    <i class="fas fa-chart-bar"></i>
                    <span>Relatórios</span>
                </a>
            </li>
            <?php if (($_SESSION['sess_usuario']['perfil'] ?? '') === 'administrador'): ?>
            <li class="nav-item">
                <a class="nav-link <?= ($tela ?? '') === 'permissoes' ? 'active' : '' ?>"
                   href="index.php?tela=permissoes">
                    <i class="fas fa-shield-alt"></i>
                    <span>Permissões</span>
                </a>
            </li>
            <?php endif; ?>
        </ul>
        <ul class="nav flex-column mt-auto" style="position:absolute;bottom:0;width:100%;">
            <li class="nav-item">
                <a class="nav-link <?= ($tela ?? '') === 'configuracoes' ? 'active' : '' ?>"
                   href="index.php?tela=configuracoes">
                    <i class="fas fa-cog"></i>
                    <span>Configurações</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="#" id="btnSair">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Sair</span>
                </a>
            </li>
        </ul>
    </nav>

    <!-- Conteúdo -->
    <div id="content">
        <div class="topbar">
            <button id="btnToggleSidebar" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-bars"></i>
            </button>
            <div class="text-muted small">
                <i class="fas fa-user mr-1"></i>
                <?= htmlspecialchars($_SESSION['sess_usuario']['nome'] ?? '') ?>
                <span class="badge badge-secondary ml-1">
                    <?= htmlspecialchars($_SESSION['sess_usuario']['perfil'] ?? '') ?>
                </span>
            </div>
        </div>
