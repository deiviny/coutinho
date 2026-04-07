<?php
use Model\OrdensManutencao;
use Model\Configuracoes;

function gerarManutencaoPdf(int $id, array $sessUsuario): void
{
    $modelOM   = new OrdensManutencao($sessUsuario);
    $om        = $modelOM->get($id);

    $modelConf = new Configuracoes($sessUsuario);
    $empresa   = $modelConf->getEmpresa();

    $fmtMoeda = function(float $v): string {
        return 'R$&nbsp;' . number_format($v, 2, ',', '.');
    };

    $labelStatus = [
        'aberta'       => 'Aberta',
        'em_execucao'  => 'Em execução',
        'encerrada'    => 'Encerrada',
    ];
    $corStatus = [
        'aberta'      => '#e74c3c',
        'em_execucao' => '#f39c12',
        'encerrada'   => '#27ae60',
    ];

    $nomeEmpresa  = htmlspecialchars($empresa['nome']     ?? 'Empresa');
    $cnpjEmpresa  = htmlspecialchars($empresa['cnpj']     ?? '');
    $foneEmpresa  = htmlspecialchars($empresa['telefone'] ?? $empresa['celular'] ?? '');
    $emailEmpresa = htmlspecialchars($empresa['email']    ?? '');
    $endEmpresa   = trim(implode(', ', array_filter([
        $empresa['endereco'] ?? '', $empresa['cidade'] ?? '', $empresa['estado'] ?? '',
    ])));

    $logoHtml = '';
    if (!empty($empresa['logo'])) {
        $logoPath = $_SESSION['dir'] . '/' . $empresa['logo'];
        if (file_exists($logoPath)) {
            $mime     = mime_content_type($logoPath);
            $logoData = base64_encode(file_get_contents($logoPath));
            $logoHtml = '<img src="data:' . $mime . ';base64,' . $logoData . '" style="max-height:70px;max-width:200px;">';
        }
    }

    $statusLabel = $labelStatus[$om['status']] ?? $om['status'];
    $statusCor   = $corStatus[$om['status']]   ?? '#888';
    $dataAbertura = date('d/m/Y', strtotime($om['criado_em']));
    $dataAgendada = !empty($om['data_agendada']) ? date('d/m/Y', strtotime($om['data_agendada'])) : '—';
    $dataExecucao = !empty($om['data_execucao']) ? date('d/m/Y', strtotime($om['data_execucao'])) : '—';

    // Itens
    $itensHtml  = '';
    $custoTotal = 0;
    foreach ($om['itens'] as $item) {
        $total       = (float) $item['custo_total'];
        $custoTotal += $total;
        $itensHtml  .= '<tr>
            <td>' . htmlspecialchars($item['descricao']) . '</td>
            <td class="center">' . number_format((float)$item['quantidade'], 2, ',', '.') . '</td>
            <td class="right">' . $fmtMoeda((float)$item['custo_unitario']) . '</td>
            <td class="right">' . $fmtMoeda($total) . '</td>
        </tr>';
    }

    $obsHtml = '';
    if (!empty($om['observacoes'])) {
        $obsHtml = '<div class="section">
            <div class="section-title">Observações</div>
            <p>' . nl2br(htmlspecialchars($om['observacoes'])) . '</p>
        </div>';
    }

    $pedidoHtml = $om['pedido_numero'] ? '<span class="badge-pedido">' . htmlspecialchars($om['pedido_numero']) . '</span>' : '—';

    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<title>Ordem de Manutenção #' . $om['id'] . ' — ' . $nomeEmpresa . '</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family: Arial, sans-serif; font-size:11px; color:#333; background:#f0f0f0; }

  #printBar {
    position:fixed; top:0; left:0; right:0;
    background:#2c3e50; color:#fff; padding:10px 20px;
    display:flex; align-items:center; justify-content:space-between; z-index:1000;
  }
  #printBar span { font-size:13px; }
  #printBar button {
    background:#27ae60; color:#fff; border:none; border-radius:4px;
    padding:7px 18px; font-size:13px; cursor:pointer;
  }
  #printBar button:hover { background:#219a52; }

  .page {
    background:#fff; max-width:800px; margin:60px auto 40px;
    padding:40px 48px; box-shadow:0 2px 12px rgba(0,0,0,.15);
  }

  .header { display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:24px; padding-bottom:16px; border-bottom:2px solid #2c3e50; }
  .header-empresa .nome { font-size:18px; font-weight:bold; color:#2c3e50; margin-bottom:4px; }
  .header-empresa .info { color:#555; line-height:1.7; font-size:10px; }
  .header-om { text-align:right; }
  .header-om .num { font-size:20px; font-weight:bold; color:#2c3e50; }
  .header-om .status {
    display:inline-block; margin:4px 0; padding:3px 10px; border-radius:4px;
    font-size:10px; font-weight:bold; color:#fff; background:' . $statusCor . ';
  }
  .header-om .data { color:#666; font-size:10px; margin-top:4px; }

  .section { margin-bottom:18px; }
  .section-title { font-size:10px; font-weight:bold; color:#2c3e50; border-bottom:1px solid #bdc3c7; padding-bottom:3px; margin-bottom:10px; text-transform:uppercase; letter-spacing:.6px; }

  .info-grid { display:flex; gap:32px; }
  .info-cell { flex:1; }
  .info-label { color:#888; font-size:9px; text-transform:uppercase; letter-spacing:.4px; }
  .info-value { font-size:11px; margin-bottom:8px; }

  .motivo-box { background:#fef9e7; border-left:4px solid #f39c12; padding:10px 14px; border-radius:3px; font-size:11px; line-height:1.7; }

  table.itens { width:100%; border-collapse:collapse; }
  table.itens thead th { background:#2c3e50; color:#fff; padding:6px 8px; font-size:10px; text-transform:uppercase; }
  table.itens tbody td { padding:5px 8px; border-bottom:1px solid #ecf0f1; }
  table.itens tbody tr:nth-child(even) { background:#f8f9fa; }
  table.itens tfoot td { padding:6px 8px; font-size:13px; font-weight:bold; color:#2c3e50; border-top:2px solid #2c3e50; }
  .right { text-align:right; }
  .center { text-align:center; }

  .badge-pedido { background:#e8f4fd; color:#2980b9; border:1px solid #aed6f1; padding:2px 8px; border-radius:4px; font-size:10px; }

  .assinatura { display:flex; gap:40px; margin-top:40px; }
  .assinatura-linha { flex:1; text-align:center; }
  .assinatura-linha .linha { border-top:1px solid #999; padding-top:6px; margin-top:40px; font-size:10px; color:#555; }

  .footer { margin-top:24px; padding-top:10px; border-top:1px solid #ddd; text-align:center; color:#aaa; font-size:9px; }

  p { line-height:1.7; }

  @media print {
    #printBar { display:none !important; }
    body { background:#fff; }
    .page { margin:0; padding:30px 36px; box-shadow:none; max-width:100%; }
  }
</style>
</head>
<body>

<div id="printBar">
  <span>Ordem de Manutenção #' . $om['id'] . ' — ' . $nomeEmpresa . '</span>
  <button onclick="window.print()">&#128438; Salvar / Imprimir PDF</button>
</div>

<div class="page">

  <div class="header">
    <div class="header-empresa">
      ' . ($logoHtml ? $logoHtml . '<br style="margin-bottom:6px">' : '') . '
      <div class="nome">' . $nomeEmpresa . '</div>
      <div class="info">'
        . ($cnpjEmpresa  ? 'CNPJ: ' . $cnpjEmpresa . '<br>' : '')
        . ($foneEmpresa  ? 'Tel: '  . $foneEmpresa  . '<br>' : '')
        . ($emailEmpresa ? $emailEmpresa . '<br>' : '')
        . ($endEmpresa   ? htmlspecialchars($endEmpresa) : '')
      . '</div>
    </div>
    <div class="header-om">
      <div class="num">O.S. #' . $om['id'] . '</div>
      <div><span class="status">' . $statusLabel . '</span></div>
      <div class="data">Abertura: ' . $dataAbertura . '</div>
    </div>
  </div>

  <div class="section">
    <div class="section-title">Dados da Ordem</div>
    <div class="info-grid">
      <div class="info-cell">
        <div class="info-label">Cliente</div>
        <div class="info-value">' . htmlspecialchars($om['cliente_nome']) . '</div>
        <div class="info-label">Responsável Técnico</div>
        <div class="info-value">' . htmlspecialchars($om['responsavel_nome']) . '</div>
      </div>
      <div class="info-cell">
        <div class="info-label">Pedido de Origem</div>
        <div class="info-value">' . $pedidoHtml . '</div>
        <div class="info-label">Data Agendada &nbsp;|&nbsp; Data de Execução</div>
        <div class="info-value">' . $dataAgendada . ' &nbsp;|&nbsp; ' . $dataExecucao . '</div>
      </div>
    </div>
  </div>

  <div class="section">
    <div class="section-title">Motivo / Descrição do Serviço</div>
    <div class="motivo-box">' . nl2br(htmlspecialchars($om['motivo'])) . '</div>
  </div>

  <div class="section">
    <div class="section-title">Materiais Utilizados</div>
    <table class="itens">
      <thead>
        <tr>
          <th>Descrição</th>
          <th class="center" style="width:80px;">Qtd</th>
          <th class="right" style="width:120px;">Custo Unit.</th>
          <th class="right" style="width:120px;">Total</th>
        </tr>
      </thead>
      <tbody>' . ($itensHtml ?: '<tr><td colspan="4" style="text-align:center;color:#aaa;padding:12px;">Nenhum material registrado</td></tr>') . '</tbody>
      <tfoot>
        <tr>
          <td colspan="3" class="right">CUSTO TOTAL</td>
          <td class="right">' . $fmtMoeda((float)$om['custo_total']) . '</td>
        </tr>
      </tfoot>
    </table>
  </div>

  ' . $obsHtml . '

  <div class="assinatura">
    <div class="assinatura-linha">
      <div class="linha">Responsável Técnico: ' . htmlspecialchars($om['responsavel_nome']) . '</div>
    </div>
    <div class="assinatura-linha">
      <div class="linha">Assinatura do Cliente</div>
    </div>
  </div>

  <div class="footer">
    Documento gerado em ' . date('d/m/Y \à\s H:i') . ' &mdash; ' . $nomeEmpresa . '
  </div>

</div>
</body>
</html>';
}
