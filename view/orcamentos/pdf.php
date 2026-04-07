<?php
use Model\Orcamentos;
use Model\Configuracoes;

function gerarOrcamentoPdf(int $id, array $sessUsuario): void
{
    $modelOrc  = new Orcamentos($sessUsuario);
    $orc       = $modelOrc->get($id);

    $modelConf = new Configuracoes($sessUsuario);
    $empresa   = $modelConf->getEmpresa();

    $fmtMoeda = function(float $v): string {
        return 'R$&nbsp;' . number_format($v, 2, ',', '.');
    };

    $labelStatus = [
        'em_elaboracao' => 'Em elaboração',
        'enviado'       => 'Enviado',
        'aprovado'      => 'Aprovado',
        'recusado'      => 'Recusado',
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

    $dataEmissao = date('d/m/Y', strtotime($orc['criado_em']));
    $statusLabel = $labelStatus[$orc['status']] ?? $orc['status'];

    // Itens
    $itensHtml  = '';
    foreach ($orc['itens'] as $item) {
        $itensHtml .= '<tr>
            <td>' . htmlspecialchars($item['descricao']) . '</td>
            <td class="center">' . number_format((float)$item['quantidade'], 2, ',', '.') . '</td>
            <td class="right">' . $fmtMoeda((float)$item['valor_unitario']) . '</td>
            <td class="right">' . $fmtMoeda((float)$item['valor_total'])   . '</td>
        </tr>';
    }

    $maoDeObra  = (float)($orc['mao_de_obra'] ?? 0);
    $transporte = (float)($orc['transporte']  ?? 0);
    $desconto   = (float)($orc['desconto']    ?? 0);
    $valorTotal = (float)($orc['valor_total'] ?? 0);

    $extrasHtml = '';
    if ($maoDeObra  > 0) $extrasHtml .= '<tr><td colspan="3" class="right" style="color:#555;">Mão de obra</td><td class="right">' . $fmtMoeda($maoDeObra)  . '</td></tr>';
    if ($transporte > 0) $extrasHtml .= '<tr><td colspan="3" class="right" style="color:#555;">Transporte</td><td class="right">'  . $fmtMoeda($transporte) . '</td></tr>';
    if ($desconto   > 0) $extrasHtml .= '<tr><td colspan="3" class="right" style="color:#555;">Desconto</td><td class="right" style="color:#c0392b;">- ' . $fmtMoeda($desconto) . '</td></tr>';

    $prazo    = $orc['prazo_dias']    ? htmlspecialchars($orc['prazo_dias'])    . ' dias' : '—';
    $validade = $orc['validade_dias'] ? htmlspecialchars($orc['validade_dias']) . ' dias' : '—';

    $obsHtml = '';
    if (!empty($orc['observacoes'])) {
        $obsHtml = '<div class="section">
            <div class="section-title">Observações</div>
            <p>' . nl2br(htmlspecialchars($orc['observacoes'])) . '</p>
        </div>';
    }

    $condHtml = '';
    if (!empty($orc['condicoes_pagamento'])) {
        $condHtml = '<div class="section">
            <div class="section-title">Condições de Pagamento</div>
            <p>' . nl2br(htmlspecialchars($orc['condicoes_pagamento'])) . '</p>
        </div>';
    }

    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Orçamento #' . $orc['id'] . ' — ' . $nomeEmpresa . '</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family: Arial, sans-serif; font-size:11px; color:#333; background:#f0f0f0; }

  /* Botão de impressão — some ao imprimir */
  #printBar {
    position:fixed; top:0; left:0; right:0;
    background:#2c3e50; color:#fff; padding:10px 20px;
    display:flex; align-items:center; justify-content:space-between;
    z-index:1000;
  }
  #printBar span { font-size:13px; }
  #printBar button {
    background:#27ae60; color:#fff; border:none; border-radius:4px;
    padding:7px 18px; font-size:13px; cursor:pointer;
  }
  #printBar button:hover { background:#219a52; }

  .page {
    background:#fff;
    max-width:800px;
    margin:60px auto 40px;
    padding:40px 48px;
    box-shadow:0 2px 12px rgba(0,0,0,.15);
  }

  /* Header */
  .header { display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:24px; padding-bottom:16px; border-bottom:2px solid #2c3e50; }
  .header-empresa .nome { font-size:18px; font-weight:bold; color:#2c3e50; margin-bottom:4px; }
  .header-empresa .info { color:#555; line-height:1.7; font-size:10px; }
  .header-orc { text-align:right; }
  .header-orc .num { font-size:20px; font-weight:bold; color:#2c3e50; }
  .header-orc .status { display:inline-block; margin:4px 0; padding:2px 10px; border-radius:4px; font-size:10px; background:#e8f4fd; color:#2980b9; border:1px solid #aed6f1; }
  .header-orc .data { color:#666; font-size:10px; }

  /* Seções */
  .section { margin-bottom:18px; }
  .section-title { font-size:10px; font-weight:bold; color:#2c3e50; border-bottom:1px solid #bdc3c7; padding-bottom:3px; margin-bottom:10px; text-transform:uppercase; letter-spacing:.6px; }

  .info-grid { display:flex; gap:32px; }
  .info-cell { flex:1; }
  .info-label { color:#888; font-size:9px; text-transform:uppercase; letter-spacing:.4px; }
  .info-value { font-size:11px; margin-bottom:8px; }

  /* Tabela itens */
  table.itens { width:100%; border-collapse:collapse; }
  table.itens thead th { background:#2c3e50; color:#fff; padding:6px 8px; font-size:10px; text-transform:uppercase; }
  table.itens tbody td { padding:5px 8px; border-bottom:1px solid #ecf0f1; }
  table.itens tbody tr:nth-child(even) { background:#f8f9fa; }
  table.itens tfoot td { padding:6px 8px; }
  .right { text-align:right; }
  .center { text-align:center; }
  .total-final { font-size:13px; font-weight:bold; color:#2c3e50; border-top:2px solid #2c3e50; }

  /* Rodapé */
  .footer { margin-top:32px; padding-top:10px; border-top:1px solid #ddd; text-align:center; color:#aaa; font-size:9px; }

  p { line-height:1.7; }

  /* Print */
  @media print {
    #printBar { display:none !important; }
    body { background:#fff; }
    .page { margin:0; padding:30px 36px; box-shadow:none; max-width:100%; }
  }
</style>
</head>
<body>

<div id="printBar">
  <span>Orçamento #' . $orc['id'] . ' — ' . $nomeEmpresa . '</span>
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
    <div class="header-orc">
      <div class="num">Orçamento #' . $orc['id'] . '</div>
      <div><span class="status">' . $statusLabel . '</span></div>
      <div class="data">Emissão: ' . $dataEmissao . '</div>
    </div>
  </div>

  <div class="section">
    <div class="section-title">Dados do Orçamento</div>
    <div class="info-grid">
      <div class="info-cell">
        <div class="info-label">Cliente</div>
        <div class="info-value">' . htmlspecialchars($orc['cliente_nome']) . '</div>
        <div class="info-label">Responsável</div>
        <div class="info-value">' . htmlspecialchars($orc['usuario_nome']) . '</div>
      </div>
      <div class="info-cell">
        <div class="info-label">Descrição do Projeto</div>
        <div class="info-value">' . htmlspecialchars($orc['descricao']) . '</div>
        <div class="info-label">Prazo de Execução &nbsp; | &nbsp; Validade</div>
        <div class="info-value">' . $prazo . ' &nbsp;|&nbsp; ' . $validade . '</div>
      </div>
    </div>
  </div>

  <div class="section">
    <div class="section-title">Itens</div>
    <table class="itens">
      <thead>
        <tr>
          <th>Descrição</th>
          <th class="center" style="width:80px;">Qtd</th>
          <th class="right" style="width:120px;">Valor Unit.</th>
          <th class="right" style="width:120px;">Total</th>
        </tr>
      </thead>
      <tbody>' . $itensHtml . '</tbody>
      <tfoot>
        ' . $extrasHtml . '
        <tr class="total-final">
          <td colspan="3" class="right">TOTAL GERAL</td>
          <td class="right">' . $fmtMoeda($valorTotal) . '</td>
        </tr>
      </tfoot>
    </table>
  </div>

  ' . $condHtml . '
  ' . $obsHtml . '

  <div class="footer">
    Documento gerado em ' . date('d/m/Y \à\s H:i') . ' &mdash; ' . $nomeEmpresa . '
  </div>

</div>

<script>
  // Abre o diálogo de impressão automaticamente após carregar
  window.addEventListener("load", function() {
    // pequeno delay para garantir que as imagens carregaram
    setTimeout(function() {
      // Não abre automaticamente — usuário clica no botão
    }, 500);
  });
</script>
</body>
</html>';
}
