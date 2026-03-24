<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carol - Controle de Vendas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #1a73a7;
            --primary-dark: #0f5a84;
            --primary-light: #2196c8;
            --accent: #2ecc71;
            --accent-dark: #27ae60;
            --accent-light: #58d68d;
            --sidebar-bg: #0c2d48;
            --sidebar-hover: #14456b;
            --sidebar-active: #1a73a7;
            --bg-main: #f0f4f8;
            --card-bg: #ffffff;
            --text-dark: #2c3e50;
            --text-muted: #7f8c8d;
            --border-color: #e1e8ed;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg-main);
            color: var(--text-dark);
            overflow-x: hidden;
        }

        /* SIDEBAR */
        .sidebar {
            position: fixed;
            left: 0; top: 0;
            width: 260px;
            height: 100vh;
            background: linear-gradient(180deg, var(--sidebar-bg) 0%, #0a1f33 100%);
            z-index: 1000;
            transition: transform 0.3s ease;
            overflow-y: auto;
        }
        .sidebar-brand {
            padding: 24px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.08);
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .sidebar-brand .brand-icon {
            width: 42px; height: 42px;
            background: linear-gradient(135deg, var(--primary-light), var(--accent));
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 20px; color: #fff;
        }
        .sidebar-brand h2 {
            color: #fff;
            font-size: 1.2rem;
            font-weight: 700;
            letter-spacing: 0.5px;
        }
        .sidebar-brand small {
            color: rgba(255,255,255,0.5);
            font-size: 0.7rem;
            display: block;
        }
        .sidebar-menu {
            padding: 16px 0;
            list-style: none;
        }
        .sidebar-menu .menu-label {
            padding: 12px 24px 6px;
            font-size: 0.65rem;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: rgba(255,255,255,0.35);
            font-weight: 600;
        }
        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 11px 24px;
            color: rgba(255,255,255,0.7);
            text-decoration: none;
            font-size: 0.88rem;
            font-weight: 400;
            transition: all 0.2s ease;
            border-left: 3px solid transparent;
        }
        .sidebar-menu a:hover {
            background: var(--sidebar-hover);
            color: #fff;
            border-left-color: var(--accent);
        }
        .sidebar-menu a.active {
            background: var(--sidebar-active);
            color: #fff;
            border-left-color: var(--accent);
            font-weight: 500;
        }
        .sidebar-menu a i {
            width: 20px;
            text-align: center;
            font-size: 1rem;
        }

        /* MAIN CONTENT */
        .main-content {
            margin-left: 260px;
            min-height: 100vh;
        }

        /* TOPBAR */
        .topbar {
            background: var(--card-bg);
            padding: 16px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid var(--border-color);
            position: sticky;
            top: 0;
            z-index: 999;
        }
        .topbar .page-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--text-dark);
        }
        .topbar .page-title i {
            color: var(--primary);
            margin-right: 8px;
        }
        .btn-toggle-sidebar {
            display: none;
            background: none;
            border: none;
            font-size: 1.4rem;
            color: var(--text-dark);
            cursor: pointer;
        }
        .topbar-right {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .topbar-date {
            color: var(--text-muted);
            font-size: 0.85rem;
        }

        /* CONTENT AREA */
        .content-area {
            padding: 28px 32px;
        }

        /* CARDS */
        .card-custom {
            background: var(--card-bg);
            border-radius: 14px;
            border: 1px solid var(--border-color);
            box-shadow: 0 2px 12px rgba(0,0,0,0.04);
            overflow: hidden;
        }
        .card-custom .card-header-custom {
            padding: 18px 24px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: linear-gradient(135deg, rgba(26,115,167,0.03), rgba(46,204,113,0.03));
        }
        .card-custom .card-header-custom h5 {
            font-size: 1rem;
            font-weight: 600;
            margin: 0;
        }
        .card-body-custom {
            padding: 24px;
        }

        /* TABLES */
        .table-modern {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }
        .table-modern thead th {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: #fff;
            padding: 12px 16px;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
            border: none;
        }
        .table-modern thead th:first-child { border-radius: 8px 0 0 0; }
        .table-modern thead th:last-child { border-radius: 0 8px 0 0; }
        .table-modern tbody tr {
            transition: background 0.15s ease;
        }
        .table-modern tbody tr:hover {
            background: rgba(26,115,167,0.04);
        }
        .table-modern tbody td {
            padding: 12px 16px;
            border-bottom: 1px solid var(--border-color);
            font-size: 0.88rem;
            vertical-align: middle;
        }

        /* BUTTONS */
        .btn-primary-custom {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            border: none;
            color: #fff;
            padding: 9px 20px;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 500;
            transition: all 0.2s ease;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-primary-custom:hover {
            background: linear-gradient(135deg, var(--primary-dark), #0a4a6e);
            color: #fff;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(26,115,167,0.3);
        }
        .btn-accent {
            background: linear-gradient(135deg, var(--accent), var(--accent-dark));
            border: none;
            color: #fff;
            padding: 9px 20px;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 500;
            transition: all 0.2s ease;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-accent:hover {
            background: linear-gradient(135deg, var(--accent-dark), #1e8e4e);
            color: #fff;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(46,204,113,0.3);
        }
        .btn-sm-action {
            padding: 5px 10px;
            border-radius: 6px;
            font-size: 0.78rem;
            border: none;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .btn-edit {
            background: rgba(26,115,167,0.1);
            color: var(--primary);
        }
        .btn-edit:hover { background: var(--primary); color: #fff; }
        .btn-delete {
            background: rgba(231,76,60,0.1);
            color: #e74c3c;
        }
        .btn-delete:hover { background: #e74c3c; color: #fff; }

        /* FORMS */
        .form-control-custom {
            border: 1.5px solid var(--border-color);
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 0.88rem;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
            font-family: 'Inter', sans-serif;
        }
        .form-control-custom:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(26,115,167,0.1);
            outline: none;
        }
        .form-label-custom {
            font-size: 0.82rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 6px;
        }

        /* STAT CARDS */
        .stat-card {
            background: var(--card-bg);
            border-radius: 14px;
            border: 1px solid var(--border-color);
            padding: 22px;
            display: flex;
            align-items: center;
            gap: 16px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.04);
            transition: transform 0.2s ease;
        }
        .stat-card:hover { transform: translateY(-2px); }
        .stat-card .stat-icon {
            width: 52px; height: 52px;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.3rem; color: #fff;
        }
        .stat-card .stat-info h3 {
            font-size: 1.6rem;
            font-weight: 700;
            line-height: 1;
        }
        .stat-card .stat-info small {
            font-size: 0.78rem;
            color: var(--text-muted);
        }

        /* ALERTS */
        .alert-custom {
            border-radius: 10px;
            padding: 14px 20px;
            font-size: 0.88rem;
            border: none;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .alert-success-custom {
            background: rgba(46,204,113,0.12);
            color: var(--accent-dark);
        }
        .alert-danger-custom {
            background: rgba(231,76,60,0.12);
            color: #c0392b;
        }

        /* RESPONSIVE */
        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.show { transform: translateX(0); }
            .main-content { margin-left: 0; }
            .btn-toggle-sidebar { display: block; }
            .content-area { padding: 20px 16px; }
        }

        /* OVERLAY */
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0,0,0,0.4);
            z-index: 999;
        }
        .sidebar-overlay.show { display: block; }

        /* PRINT / PDF MODE */
        body.pdf-mode .sidebar,
        body.pdf-mode .sidebar-overlay,
        body.pdf-mode .btn-toggle-sidebar {
            display: none !important;
        }
        body.pdf-mode .main-content {
            margin-left: 0 !important;
        }
        body.pdf-mode .topbar {
            position: relative;
        }
        body.pdf-mode .btn-pdf-export {
            display: none;
        }
        .btn-pdf-print {
            background: linear-gradient(135deg, var(--accent), var(--accent-dark));
            border: none;
            color: #fff;
            padding: 7px 16px;
            border-radius: 8px;
            font-size: 0.82rem;
            font-weight: 500;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s ease;
        }
        .btn-pdf-print:hover {
            background: linear-gradient(135deg, var(--accent-dark), #1e8e4e);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(46,204,113,0.3);
        }
        @media print {
            .topbar, .btn-pdf-print { display: none !important; }
            .main-content { margin-left: 0 !important; }
            .sidebar, .sidebar-overlay { display: none !important; }
            .content-area { padding: 0 !important; }
        }

        /* MODAL */
        .modal-content {
            border-radius: 14px;
            border: none;
        }
        .modal-header {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: #fff;
            border-radius: 14px 14px 0 0;
            padding: 16px 24px;
        }
        .modal-header .btn-close {
            filter: invert(1);
        }
        .modal-body { padding: 24px; }
        .modal-footer { padding: 16px 24px; border-top: 1px solid var(--border-color); }

        /* BADGE */
        .badge-category {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.72rem;
            font-weight: 600;
        }

        /* EMPTY STATE */
        .empty-state {
            text-align: center;
            padding: 48px 24px;
            color: var(--text-muted);
        }
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 16px;
            opacity: 0.4;
        }
    </style>
</head>
<body<?php if (isset($_GET['pdf'])) echo ' class="pdf-mode"'; ?>>
    <!-- SIDEBAR OVERLAY -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

    <!-- SIDEBAR -->
    <nav class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <div class="brand-icon">
                <i class="fas fa-chart-line"></i>
            </div>
            <div>
                <h2>Carol</h2>
                <small>Controle de Vendas</small>
            </div>
        </div>
        <ul class="sidebar-menu">
            <li class="menu-label">Principal</li>
            <li><a href="index.php" class="<?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>"><i class="fas fa-home"></i> Dashboard</a></li>

            <li class="menu-label">Cadastros</li>
            <li><a href="clientes.php" class="<?= basename($_SERVER['PHP_SELF']) == 'clientes.php' ? 'active' : '' ?>"><i class="fas fa-users"></i> Clientes</a></li>
            <li><a href="produtos.php" class="<?= basename($_SERVER['PHP_SELF']) == 'produtos.php' ? 'active' : '' ?>"><i class="fas fa-boxes-stacked"></i> Produtos</a></li>

            <li class="menu-label">Operações</li>
            <li><a href="vendas.php" class="<?= basename($_SERVER['PHP_SELF']) == 'vendas.php' ? 'active' : '' ?>"><i class="fas fa-cart-shopping"></i> Vendas</a></li>
            <li><a href="cotacao_dolar.php" class="<?= basename($_SERVER['PHP_SELF']) == 'cotacao_dolar.php' ? 'active' : '' ?>"><i class="fas fa-dollar-sign"></i> Cotação Dólar</a></li>
            <li><a href="custos_importacao.php" class="<?= basename($_SERVER['PHP_SELF']) == 'custos_importacao.php' ? 'active' : '' ?>"><i class="fas fa-ship"></i> Custos Importação</a></li>

            <li class="menu-label">Relatórios</li>
            <li><a href="crm.php" class="<?= basename($_SERVER['PHP_SELF']) == 'crm.php' ? 'active' : '' ?>"><i class="fas fa-users-gear"></i> CRM</a></li>
            <li><a href="analise_lucratividade.php" class="<?= basename($_SERVER['PHP_SELF']) == 'analise_lucratividade.php' ? 'active' : '' ?>"><i class="fas fa-chart-bar"></i> Lucratividade</a></li>
            <li><a href="media_dia_semana.php" class="<?= basename($_SERVER['PHP_SELF']) == 'media_dia_semana.php' ? 'active' : '' ?>"><i class="fas fa-calendar-week"></i> Média por Dia Semana</a></li>
            <li><a href="relatorio_perdas.php" target="_blank" class="<?= basename($_SERVER['PHP_SELF']) == 'relatorio_perdas.php' ? 'active' : '' ?>"><i class="fas fa-file-invoice-dollar"></i> Relatório de Perdas</a></li>
        </ul>
    </nav>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <!-- TOPBAR -->
        <div class="topbar">
            <div style="display:flex;align-items:center;gap:12px;">
                <button class="btn-toggle-sidebar" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="page-title">
                    <i class="<?= $pageIcon ?? 'fas fa-home' ?>"></i> <?= $pageTitle ?? 'Dashboard' ?>
                </div>
            </div>
            <div class="topbar-right">
                <?php $currentPage = basename($_SERVER['PHP_SELF']); ?>
                <?php if (in_array($currentPage, ['index.php', 'crm.php']) && !isset($_GET['pdf'])): ?>
                <a href="<?= $currentPage ?>?pdf=1" target="_blank" class="btn-pdf-export" style="background:linear-gradient(135deg,var(--primary),var(--primary-dark));border:none;color:#fff;padding:7px 16px;border-radius:8px;font-size:0.82rem;font-weight:500;cursor:pointer;display:inline-flex;align-items:center;gap:6px;text-decoration:none;transition:all 0.2s ease;">
                    <i class="fas fa-file-pdf"></i> Exportar PDF
                </a>
                <?php endif; ?>
                <?php if (isset($_GET['pdf'])): ?>
                <button onclick="window.print()" class="btn-pdf-print">
                    <i class="fas fa-print"></i> Imprimir / Salvar PDF
                </button>
                <?php endif; ?>
                <span class="topbar-date">
                    <i class="far fa-calendar-alt"></i>
                    <?= date('d/m/Y') ?>
                </span>
            </div>
        </div>

        <!-- CONTENT -->
        <div class="content-area">
