<?php
require_once 'config/database.php';

$pageTitle = 'Média de Vendas por Dia da Semana';
$pageIcon = 'fas fa-calendar-week';

// Período de análise
$periodo = $pdo->query("SELECT MIN(sale_date) as min_date, MAX(sale_date) as max_date FROM app_vendas WHERE sale_date > '0000-00-00'")->fetch();
$dataInicio = $periodo['min_date'];
$dataFim = $periodo['max_date'];

// MÉDIA CORRETA: usando calendário (inclui dias sem venda como R$ 0)
$mediaCorreta = $pdo->prepare("
    SELECT
        cal.dia_semana,
        cal.nro_mes,
        COUNT(DISTINCT cal.data_completa) AS total_dias_periodo,
        COUNT(DISTINCT CASE WHEN v.id IS NOT NULL THEN cal.data_completa END) AS dias_com_venda,
        COUNT(DISTINCT cal.data_completa) - COUNT(DISTINCT CASE WHEN v.id IS NOT NULL THEN cal.data_completa END) AS dias_sem_venda,
        ROUND(IFNULL(SUM(CAST(v.total AS DECIMAL(12,2))),0), 2) AS total_vendas,
        ROUND(IFNULL(SUM(CAST(v.total AS DECIMAL(12,2))),0) / COUNT(DISTINCT cal.data_completa), 2) AS media_correta
    FROM app_calendario cal
    LEFT JOIN app_vendas v ON v.sale_date = cal.data_completa AND v.sale_date > '0000-00-00'
    WHERE cal.data_completa BETWEEN ? AND ?
    GROUP BY cal.dia_semana, DAYOFWEEK(cal.data_completa)
    ORDER BY DAYOFWEEK(cal.data_completa)
");
$mediaCorreta->execute([$dataInicio, $dataFim]);
$dadosCorretos = $mediaCorreta->fetchAll();

// MÉDIA ERRADA (como o estagiário fez): só dias que tiveram venda
$mediaErrada = $pdo->prepare("
    SELECT
        ELT(DAYOFWEEK(v.sale_date),'Domingo','Segunda-feira','Terça-feira','Quarta-feira','Quinta-feira','Sexta-feira','Sábado') AS dia_semana,
        COUNT(DISTINCT v.sale_date) AS dias_com_venda,
        ROUND(SUM(CAST(v.total AS DECIMAL(12,2))), 2) AS total_vendas,
        ROUND(SUM(CAST(v.total AS DECIMAL(12,2))) / COUNT(DISTINCT v.sale_date), 2) AS media_errada
    FROM app_vendas v
    WHERE v.sale_date BETWEEN ? AND ?
      AND v.sale_date > '0000-00-00'
    GROUP BY DAYOFWEEK(v.sale_date)
    ORDER BY DAYOFWEEK(v.sale_date)
");
$mediaErrada->execute([$dataInicio, $dataFim]);
$dadosErrados = $mediaErrada->fetchAll();

// Indexar errados por dia da semana
$erradosPorDia = [];
foreach ($dadosErrados as $e) {
    $erradosPorDia[$e['dia_semana']] = $e;
}

// Comparativo unificado
$comparativo = [];
$menorMedia = PHP_FLOAT_MAX;
$piorDia = '';
$maiorMedia = 0;
$melhorDia = '';

foreach ($dadosCorretos as $c) {
    $dia = $c['dia_semana'];
    $errado = $erradosPorDia[$dia] ?? null;
    $mediaErr = $errado ? (float)$errado['media_errada'] : 0;
    $mediaCor = (float)$c['media_correta'];
    $diferenca = $mediaErr - $mediaCor;
    $difPercentual = $mediaCor > 0 ? (($mediaErr - $mediaCor) / $mediaCor) * 100 : 0;

    $comparativo[] = [
        'dia_semana' => $dia,
        'total_dias' => $c['total_dias_periodo'],
        'dias_com_venda' => $c['dias_com_venda'],
        'dias_sem_venda' => $c['dias_sem_venda'],
        'total_vendas' => (float)$c['total_vendas'],
        'media_errada' => $mediaErr,
        'media_correta' => $mediaCor,
        'diferenca' => $diferenca,
        'dif_percentual' => $difPercentual,
    ];

    if ($mediaCor < $menorMedia) {
        $menorMedia = $mediaCor;
        $piorDia = $dia;
    }
    if ($mediaCor > $maiorMedia) {
        $maiorMedia = $mediaCor;
        $melhorDia = $dia;
    }
}

// Ordenar por média correta (menor para maior)
$comparativoOrdenado = $comparativo;
usort($comparativoOrdenado, fn($a, $b) => $a['media_correta'] <=> $b['media_correta']);

// Dados para gráfico (ordem dom-sab)
$labelsGrafico = array_column($comparativo, 'dia_semana');
$valoresCorreta = array_column($comparativo, 'media_correta');
$valoresErrada = array_column($comparativo, 'media_errada');

// Detalhamento diário: vendas por dia do calendário
$detalheDiario = $pdo->prepare("
    SELECT
        cal.data_completa,
        cal.dia_semana,
        cal.nome_mes,
        cal.ano,
        IFNULL(daily.total_dia, 0) AS total_dia
    FROM app_calendario cal
    LEFT JOIN (
        SELECT sale_date, ROUND(SUM(CAST(total AS DECIMAL(12,2))),2) AS total_dia
        FROM app_vendas
        WHERE sale_date > '0000-00-00'
        GROUP BY sale_date
    ) daily ON daily.sale_date = cal.data_completa
    WHERE cal.data_completa BETWEEN ? AND ?
    ORDER BY cal.data_completa
");
$detalheDiario->execute([$dataInicio, $dataFim]);
$diasDetalhe = $detalheDiario->fetchAll();

// Contar dias zerados totais
$totalDiasZero = 0;
foreach ($diasDetalhe as $dd) {
    if ($dd['total_dia'] == 0) $totalDiasZero++;
}

require_once 'includes/header.php';
?>

<!-- CARDS DE DESTAQUE -->
<div class="row g-4 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #e74c3c, #c0392b);">
                <i class="fas fa-arrow-trend-down"></i>
            </div>
            <div class="stat-info">
                <h3 style="font-size:1rem;color:#e74c3c;"><?= $piorDia ?></h3>
                <small>Pior dia (média correta)</small>
                <div style="font-size:0.75rem;color:var(--text-muted);margin-top:2px;">R$ <?= number_format($menorMedia, 2, ',', '.') ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, var(--accent), var(--accent-dark));">
                <i class="fas fa-arrow-trend-up"></i>
            </div>
            <div class="stat-info">
                <h3 style="font-size:1rem;color:var(--accent-dark);"><?= $melhorDia ?></h3>
                <small>Melhor dia (média correta)</small>
                <div style="font-size:0.75rem;color:var(--text-muted);margin-top:2px;">R$ <?= number_format($maiorMedia, 2, ',', '.') ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #e67e22, #d35400);">
                <i class="fas fa-calendar-xmark"></i>
            </div>
            <div class="stat-info">
                <h3 style="font-size:1.3rem;"><?= $totalDiasZero ?></h3>
                <small>Dias sem nenhuma venda</small>
                <div style="font-size:0.75rem;color:var(--text-muted);margin-top:2px;">de <?= count($diasDetalhe) ?> dias no período</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, var(--primary), var(--primary-dark));">
                <i class="fas fa-calendar-days"></i>
            </div>
            <div class="stat-info">
                <h3 style="font-size:0.85rem;"><?= date('d/m/Y', strtotime($dataInicio)) ?> a <?= date('d/m/Y', strtotime($dataFim)) ?></h3>
                <small>Período analisado</small>
                <div style="font-size:0.75rem;color:var(--text-muted);margin-top:2px;"><?= count($diasDetalhe) ?> dias totais</div>
            </div>
        </div>
    </div>
</div>

<!-- ALERTA EXPLICATIVO -->
<div class="card-custom mb-4" style="border-left:4px solid #e67e22;">
    <div class="card-body-custom" style="padding:16px 24px;">
        <div style="display:flex;align-items:flex-start;gap:12px;">
            <i class="fas fa-triangle-exclamation" style="color:#e67e22;font-size:1.3rem;margin-top:2px;"></i>
            <div>
                <h6 style="margin:0 0 6px;font-weight:700;color:#e67e22;">Por que a média do estagiário estava errada?</h6>
                <p style="margin:0;font-size:0.85rem;color:var(--text-dark);line-height:1.6;">
                    O cálculo original só considerava dias que <strong>tiveram vendas registradas</strong>. Porém, existem
                    <strong><?= $totalDiasZero ?> dias</strong> no período em que a loja abriu mas não registrou nenhuma venda.
                    Esses dias com faturamento zero foram ignorados, <strong>inflando artificialmente</strong> a média.
                    A correção utiliza a <strong>tabela de calendário</strong> como referência, garantindo que todos os dias sejam contabilizados — inclusive os sem vendas.
                </p>
            </div>
        </div>
    </div>
</div>

<!-- GRÁFICO COMPARATIVO -->
<div class="card-custom mb-4">
    <div class="card-header-custom">
        <h5><i class="fas fa-chart-column" style="color:var(--primary);margin-right:6px;"></i> Comparativo: Média Errada vs Média Correta</h5>
    </div>
    <div class="card-body-custom">
        <canvas id="chartComparativo" height="100"></canvas>
    </div>
</div>

<!-- TABELA COMPARATIVA -->
<div class="card-custom mb-4">
    <div class="card-header-custom">
        <h5><i class="fas fa-table" style="color:var(--accent);margin-right:6px;"></i> Análise Detalhada por Dia da Semana</h5>
        <span style="font-size:0.75rem;color:var(--text-muted);">Ordenado da pior para a melhor média correta</span>
    </div>
    <div class="card-body-custom" style="padding:0;">
        <div style="overflow-x:auto;">
            <table class="table-modern">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Dia da Semana</th>
                        <th>Total de Dias</th>
                        <th>Dias c/ Venda</th>
                        <th>Dias s/ Venda</th>
                        <th>Total Vendas (R$)</th>
                        <th>Média Errada (R$)</th>
                        <th>Média Correta (R$)</th>
                        <th>Diferença (R$)</th>
                        <th>Distorção</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($comparativoOrdenado as $i => $row): ?>
                        <?php
                            $isPior = $row['dia_semana'] === $piorDia;
                            $isMelhor = $row['dia_semana'] === $melhorDia;
                        ?>
                        <tr style="<?= $isPior ? 'background:rgba(231,76,60,0.05);' : ($isMelhor ? 'background:rgba(46,204,113,0.05);' : '') ?>">
                            <td>
                                <?php if ($isPior): ?>
                                    <span style="color:#e74c3c;font-size:1.1rem;" title="Pior média"><i class="fas fa-arrow-down"></i></span>
                                <?php elseif ($isMelhor): ?>
                                    <span style="color:var(--accent);font-size:1.1rem;" title="Melhor média"><i class="fas fa-arrow-up"></i></span>
                                <?php else: ?>
                                    <?= $i + 1 ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= $row['dia_semana'] ?></strong>
                                <?php if ($isPior): ?>
                                    <span style="background:rgba(231,76,60,0.12);color:#e74c3c;padding:2px 8px;border-radius:12px;font-size:0.65rem;font-weight:600;margin-left:6px;">PIOR</span>
                                <?php elseif ($isMelhor): ?>
                                    <span style="background:rgba(46,204,113,0.12);color:var(--accent-dark);padding:2px 8px;border-radius:12px;font-size:0.65rem;font-weight:600;margin-left:6px;">MELHOR</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align:center;"><strong><?= $row['total_dias'] ?></strong></td>
                            <td style="text-align:center;color:var(--accent-dark);"><?= $row['dias_com_venda'] ?></td>
                            <td style="text-align:center;">
                                <?php if ($row['dias_sem_venda'] > 0): ?>
                                    <span style="color:#e74c3c;font-weight:600;"><?= $row['dias_sem_venda'] ?></span>
                                <?php else: ?>
                                    0
                                <?php endif; ?>
                            </td>
                            <td>R$ <?= number_format($row['total_vendas'], 2, ',', '.') ?></td>
                            <td style="color:var(--text-muted);text-decoration:line-through;">R$ <?= number_format($row['media_errada'], 2, ',', '.') ?></td>
                            <td><strong style="color:var(--primary);">R$ <?= number_format($row['media_correta'], 2, ',', '.') ?></strong></td>
                            <td style="color:#e74c3c;">
                                + R$ <?= number_format($row['diferenca'], 2, ',', '.') ?>
                            </td>
                            <td>
                                <span style="background:rgba(231,76,60,0.1);color:#e74c3c;padding:4px 10px;border-radius:20px;font-size:0.75rem;font-weight:600;">
                                    +<?= number_format($row['dif_percentual'], 1, ',', '.') ?>%
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- DIAS SEM VENDA DETALHAMENTO -->
<div class="card-custom">
    <div class="card-header-custom">
        <h5><i class="fas fa-calendar-xmark" style="color:#e67e22;margin-right:6px;"></i> Dias sem Nenhuma Venda</h5>
        <span style="font-size:0.75rem;color:var(--text-muted);"><?= $totalDiasZero ?> dias encontrados</span>
    </div>
    <div class="card-body-custom" style="padding:0;">
        <?php if ($totalDiasZero === 0): ?>
            <div class="empty-state">
                <i class="fas fa-check-circle" style="color:var(--accent);"></i>
                <p>Todos os dias tiveram vendas!</p>
            </div>
        <?php else: ?>
            <div style="overflow-x:auto;max-height:400px;overflow-y:auto;">
                <table class="table-modern">
                    <thead style="position:sticky;top:0;">
                        <tr>
                            <th>Data</th>
                            <th>Dia da Semana</th>
                            <th>Mês</th>
                            <th>Ano</th>
                            <th>Vendas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($diasDetalhe as $dd): ?>
                            <?php if ($dd['total_dia'] == 0): ?>
                                <tr style="background:rgba(231,76,60,0.03);">
                                    <td><?= date('d/m/Y', strtotime($dd['data_completa'])) ?></td>
                                    <td><strong><?= $dd['dia_semana'] ?></strong></td>
                                    <td><?= $dd['nome_mes'] ?></td>
                                    <td><?= $dd['ano'] ?></td>
                                    <td><span style="color:#e74c3c;font-weight:600;">R$ 0,00</span></td>
                                </tr>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
const ctx = document.getElementById('chartComparativo').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($labelsGrafico) ?>,
        datasets: [
            {
                label: 'Média Errada (sem calendário)',
                data: <?= json_encode($valoresErrada) ?>,
                backgroundColor: 'rgba(231, 76, 60, 0.2)',
                borderColor: 'rgba(231, 76, 60, 1)',
                borderWidth: 2,
                borderRadius: 6,
                borderDash: [5, 5]
            },
            {
                label: 'Média Correta (com calendário)',
                data: <?= json_encode($valoresCorreta) ?>,
                backgroundColor: 'rgba(26, 115, 167, 0.25)',
                borderColor: 'rgba(26, 115, 167, 1)',
                borderWidth: 2,
                borderRadius: 6
            }
        ]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { position: 'top' },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return context.dataset.label + ': R$ ' + context.parsed.y.toLocaleString('pt-BR', {minimumFractionDigits: 2});
                    }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: false,
                ticks: {
                    callback: function(value) {
                        return 'R$ ' + (value / 1000000).toFixed(1) + 'M';
                    }
                }
            }
        }
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>
