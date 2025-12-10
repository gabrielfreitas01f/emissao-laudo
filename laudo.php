<?php
require __DIR__ . '/config/db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { die('ID inválido'); }

$msg_salvo = '';

// =======================
// SALVAR (POST)
// =======================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $status        = $_POST['status']      ?? 'PEND';
  $obs_laudo     = $_POST['observacao']  ?? '';
  $gestante      = $_POST['gestante'] == '1' ? 1 : 0;
  $jejum         = $_POST['jejum']    == '1' ? 1 : 0;
  $id_lococolet  = (int)($_POST['id_lococolet'] ?? 0);
  $id_prof       = (int)($_POST['id_prof'] ?? 0);
  $respExtrasPost= $_POST['responsaveis_extra'] ?? [];

  // Atualiza RESULEXAME (mantendo local se não vier nada)
  $sqlUp = "UPDATE RESULEXAME
            SET STATUSEXA    = :status,
                OBSERVACAO   = :obs,
                GESTANTE     = :gestante,
                JEJUM        = :jejum,
                ID_LOCOCOLET = COALESCE(:loc, ID_LOCOCOLET),
                ID_PROFISSIO = :prof
            WHERE IDRESULEXME = :id";

  $stmtUp = $pdo->prepare($sqlUp);
  $stmtUp->execute([
    ':status'   => $status,
    ':obs'      => $obs_laudo,
    ':gestante' => $gestante,
    ':jejum'    => $jejum,
    ':loc'      => $id_lococolet ?: null,
    ':prof'     => $id_prof ?: null,
    ':id'       => $id
  ]);

  // ---------- RESPONSÁVEIS EXTRAS ----------
  $pdo->prepare("DELETE FROM LAUDO_PROFISSIONAL WHERE IDRESULEXME = ?")
      ->execute([$id]);

  if (!empty($respExtrasPost)) {
    $ins = $pdo->prepare("
        INSERT INTO LAUDO_PROFISSIONAL (IDRESULEXME, ID_PROFISSIO, FUNCAO)
        VALUES (:idres, :idprof, 'AUTORIZADO')
    ");
    foreach ($respExtrasPost as $idProfExtra) {
      $idProfExtra = (int)$idProfExtra;

      // Regra: NUNCA gravar o profissional principal também como extra
      if ($idProfExtra === $id_prof) {
        continue;
      }

      $ins->execute([
        ':idres'  => $id,
        ':idprof' => $idProfExtra
      ]);
    }
  }

  $msg_salvo = "Laudo salvo com sucesso!";
}

// =======================
// CARREGAR EXAME
// =======================
$sql = "SELECT
          re.*,
          p.NOME           AS pac_nome,
          p.CPF            AS pac_cpf,
          p.DTNASC         AS pac_dtnasc,
          p.SEXO           AS pac_sexo,
          proc.DESCRICAO   AS proc_nome,
          proc.UNIDADE_MEDIDA,
          m.DESCRICAO      AS metodo_nome,
          l.DESCRICAO      AS local_nome,
          pr.NOME          AS prof_nome,
          pr.CONSELHO      AS prof_conselho,
          pr.NUM_REGISTRO  AS prof_registro,
          pr.TIPOPROFI     AS prof_tipoprofi,
          pr.ESPECIALIDADE AS prof_especialidade
        FROM RESULEXAME re
        JOIN PACIENTE p           ON p.ID_PACIENTE   = re.ID_PACIENTE
        JOIN PROCEDIMENTO proc    ON proc.ID_PROCED  = re.ID_PROCED
        LEFT JOIN METODEXAME m    ON m.ID_METODEXAME = re.ID_METODEXAME
        LEFT JOIN LOCOCOLET l     ON l.ID_LOCOCOLET  = re.ID_LOCOCOLET
        LEFT JOIN PROFISSIONAL pr ON pr.ID_PROFISSIO = re.ID_PROFISSIO
        WHERE re.IDRESULEXME = :id";

$st = $pdo->prepare($sql);
$st->execute([':id' => $id]);
$exame = $st->fetch();
if (!$exame) { die('Exame não encontrado'); }

$id_proced = $exame['ID_PROCED'];

// =======================
// IDADE EM MESES (REFPROCED)
// =======================
$idade_meses = null;
if ($exame['pac_dtnasc']) {
  $dn   = new DateTime($exame['pac_dtnasc']);
  $now  = new DateTime();
  $diff = $dn->diff($now);
  $idade_meses = $diff->y * 12 + $diff->m;
}

// =======================
// REFPROCED
// =======================
$sqlRef = "SELECT * FROM REFPROCED
           WHERE ID_PROCED = :id_proced";
$paramsRef = [':id_proced' => $id_proced];

if ($idade_meses !== null) {
  $sqlRef .= " AND (:idade BETWEEN IDADEMIN AND IDADEMAX
               OR (IDADEMIN IS NULL AND IDADEMAX IS NULL))";
  $paramsRef[':idade'] = $idade_meses;
}
$stRef = $pdo->prepare($sqlRef);
$stRef->execute($paramsRef);
$refs = $stRef->fetchAll();

// =======================
// LAUDO_RESULTADO
// =======================
$stRes = $pdo->prepare("SELECT * FROM LAUDO_RESULTADO WHERE IDRESULEXME = ?");
$stRes->execute([$id]);
$laudoRes = [];
foreach ($stRes as $r) {
  $laudoRes[$r['IDREFPROCED']] = $r;
}

// =======================
// LISTAS AUXILIARES
// =======================
$locais = $pdo->query("
    SELECT ID_LOCOCOLET AS IDLOCOCOLET, DESCRICAO
    FROM LOCOCOLET
    ORDER BY DESCRICAO
")->fetchAll();

/* Profissional principal: apenas TIPOPROFI 3 e 4 */
$profsPrincipais = $pdo->query("
    SELECT ID_PROFISSIO, NOME, CONSELHO, NUM_REGISTRO, TIPOPROFI, STATUSPROFI, ESPECIALIDADE
    FROM PROFISSIONAL
    WHERE STATUSPROFI = '1'
      AND TIPOPROFI IN (3,4)
    ORDER BY NOME
")->fetchAll();

/* Todos os profissionais ativos para “Outros responsáveis” */
$profsTodos = $pdo->query("
    SELECT ID_PROFISSIO, NOME, CONSELHO, NUM_REGISTRO, TIPOPROFI, STATUSPROFI, ESPECIALIDADE
    FROM PROFISSIONAL
    WHERE STATUSPROFI = '1'
    ORDER BY NOME
")->fetchAll();

// responsáveis extras já vinculados
$stExtra = $pdo->prepare("
    SELECT ID_PROFISSIO
    FROM LAUDO_PROFISSIONAL
    WHERE IDRESULEXME = ?
");
$stExtra->execute([$id]);
$respExtrasIds = $stExtra->fetchAll(PDO::FETCH_COLUMN);

// dados completos dos extras
$stExtraData = $pdo->prepare("
    SELECT pr.NOME, pr.CONSELHO, pr.NUM_REGISTRO, pr.TIPOPROFI, pr.ESPECIALIDADE
    FROM LAUDO_PROFISSIONAL lp
    JOIN PROFISSIONAL pr ON pr.ID_PROFISSIO = lp.ID_PROFISSIO
    WHERE lp.IDRESULEXME = ?
");
$stExtraData->execute([$id]);
$respExtrasData = $stExtraData->fetchAll();

$mapTipoProfi = [
  '1' => 'Administrativo',
  '2' => 'Técnico básico',
  '3' => 'Técnico supervisor',
  '4' => 'Master'
];

/* ID do profissional principal “atual”
   - se veio por POST, usa o do formulário
   - senão, o que está no exame */
$idProfAtual = isset($_POST['id_prof'])
  ? (int)$_POST['id_prof']
  : (int)($exame['ID_PROFISSIO'] ?? 0);

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <title>Laudo - Exame <?=$exame['IDRESULEXME']?></title>
  <style>
    :root{
      --brand-main:#0b8457;
      --brand-dark:#0b3b35;
      --bg-page:#f2f4f7;
      --bg-card:#ffffff;
      --border-soft:#d5d9e2;
      --text-main:#1f2933;
      --text-muted:#6b7280;
      --radius-lg:14px;
      --radius-md:10px;
    }

    *{box-sizing:border-box;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",system-ui,sans-serif;}

    body{
      margin:0;
      background:linear-gradient(90deg,#e6f1ec 0,#f2f4f7 30%,#f2f4f7 100%);
      color:var(--text-main);
      display:flex;
      flex-direction:column;
      min-height:100vh;
    }

    .app-header{
      background-color:#0b8457;
      padding:12px 28px;
      display:flex;
      justify-content:space-between;
      align-items:center;
      box-shadow:0 2px 10px rgba(15,35,52,.15);
      border-bottom:3px solid var(--brand-main);
      z-index:10;
    }
    .app-header-left{
      display:flex;
      flex-direction:column;
      gap:2px;
    }
    .app-header h1{
      margin:0;
      font-size:20px;
      font-weight:600;
      letter-spacing:.03em;
      text-transform:uppercase;
      color:#fff;
    }
    .app-header span{
      font-size:12px;
      color:#fff;
    }

    .app-header a.btn{
      text-decoration:none;
    }

    .app-container{
      flex:1;
      padding:18px 24px 22px;
      display:flex;
      justify-content:center;
      align-items:flex-start;
    }

    .card{
      background:var(--bg-card);
      border-radius:var(--radius-lg);
      box-shadow:0 8px 24px rgba(15,23,42,.12);
      padding:18px 20px;
      border:1px solid rgba(148,163,184,.35);
      width:100%;
      max-width:1200px;
    }

    .detail-layout{
      display:grid;
      grid-template-columns:minmax(0, 1.35fr) minmax(360px, 0.95fr);
      gap:18px;
      width:100%;
      align-items:stretch;
    }

    .form-column{
      display:flex;
      flex-direction:column;
      min-width:0;
    }

    .preview-column{
      min-width:0;
      display:flex;
      flex-direction:column;
      gap:10px;
    }

    .btn{
      border:none;
      border-radius:999px;
      padding:8px 18px;
      font-size:13px;
      cursor:pointer;
      display:inline-flex;
      align-items:center;
      gap:6px;
      font-weight:500;
      transition:background .15s ease, color .15s ease,
                 box-shadow .15s ease, transform .05s ease;
    }
    .btn-primary{
      background:var(--brand-main);
      color:#fff;
      box-shadow:0 4px 12px rgba(11,132,87,.25);
    }
    .btn-primary:hover{
      background:#086746;
      transform:translateY(-1px);
      box-shadow:0 6px 18px rgba(11,132,87,.32);
    }
    .btn-outline{
      background:#ffffff;
      color:var(--brand-main);
      border:1px solid var(--brand-main);
    }
    .btn-outline:hover{
      background:#e6f3ed;
    }

    input[type="text"],select,textarea{
      width:100%;
      padding:7px 9px;
      border-radius:8px;
      border:1px solid #ccd1dd;
      font-size:13px;
      outline:none;
      background:#f9fafb;
      transition:border-color .12s ease, box-shadow .12s ease, background .12s ease;
    }
    input:disabled,textarea:disabled,select:disabled{
      background:#f3f4f6;
      color:#6b7280;
    }
    input:focus,select:focus,textarea:focus{
      border-color:var(--brand-main);
      background:#ffffff;
      box-shadow:0 0 0 1px rgba(11,132,87,.16);
    }

    label{
      font-size:11px;
      color:var(--text-muted);
      display:block;
      margin-bottom:3px;
      text-transform:uppercase;
      letter-spacing:.04em;
    }

    .field-row{
      display:grid;
      grid-template-columns:repeat(2,minmax(0,1fr));
      gap:12px;
      margin-bottom:10px;
    }

    .section-title{
      font-size:12px;
      font-weight:600;
      letter-spacing:.08em;
      text-transform:uppercase;
      color:var(--brand-dark);
      border-left:3px solid var(--brand-main);
      padding-left:8px;
      margin:14px 0 8px;
    }

    table{
      width:100%;
      border-collapse:collapse;
      font-size:12px;
    }
    thead{
      background:#f3f4f6;
    }
    th,td{
      padding:6px 8px;
      border-bottom:1px solid #e2e4ee;
    }
    th{
      font-weight:600;
      color:#4b5563;
      text-align:left;
      font-size:11px;
      text-transform:uppercase;
      letter-spacing:.04em;
    }
    tbody tr:nth-child(even){
      background:#fafbff;
    }

    textarea{
      min-height:80px;
      resize:vertical;
    }

    .actions{
      display:flex;
      justify-content:flex-end;
      align-items:center;
      margin-top:14px;
      gap:10px;
      border-top:1px solid #e5e7f0;
      padding-top:10px;
    }

    .msg{
      padding:9px 12px;
      background:#e6f4ea;
      border-radius:8px;
      color:#166534;
      margin-bottom:10px;
      font-size:13px;
      border:1px solid #bbdec4;
    }

    .preview-laudo{
      border-radius:var(--radius-lg);
      padding:10px 12px;
      background:#fbfbfc;
      border:1px solid #e0e4f0;
      box-shadow:inset 0 0 0 1px #f5f5f7;
      max-height:480px;
      overflow:auto;
      font-size:12px;
    }
    .preview-header{
      display:flex;
      gap:12px;
      border-bottom:1px solid #e1e4ea;
      padding-bottom:8px;
      margin-bottom:8px;
      align-items:center;
    }
    .logo{
      width:52px;
      height:52px;
      border-radius:16px;
      background:var(--brand-main);
      display:flex;
      align-items:center;
      justify-content:center;
      color:#fff;
      font-weight:700;
      font-size:18px;
    }
    .preview-block{
      margin-bottom:8px;
    }
    .preview-block h4{
      margin:4px 0;
      font-size:11px;
      text-transform:uppercase;
      letter-spacing:.08em;
      color:#4b5563;
      border-bottom:1px solid #e1e4ea;
      padding-bottom:2px;
    }
    .preview-block p{
      margin:2px 0;
    }
    .preview-table{
      width:100%;
      border-collapse:collapse;
      margin-top:4px;
    }
    .preview-table th,.preview-table td{
      border:1px solid #dfe3eb;
      padding:4px;
      font-size:11px;
    }
    .preview-footer{
      border-top:1px solid #e1e4ea;
      padding-top:6px;
      margin-top:6px;
      font-size:11px;
      text-align:center;
      color:#4b5563;
    }

    /* RESPONSÁVEIS TÉCNICOS */
    .resp-wrapper{
      margin-top:4px;
      border:1px solid #dde2f0;
      border-radius:var(--radius-lg);
      padding:12px 14px 10px;
      background:#f8fafc;
      display:grid;
      grid-template-columns:minmax(0,1.08fr) minmax(0,1.5fr);
      gap:14px;
    }
    .resp-main-header,
    .resp-extra-header{
      display:flex;
      justify-content:space-between;
      align-items:center;
      margin-bottom:6px;
    }
    .resp-main-label{
      font-weight:600;
      font-size:13px;
      color:var(--brand-dark);
    }
    .resp-main-badge{
      font-size:11px;
      padding:2px 8px;
      border-radius:999px;
      background:#e6f3ed;
      color:var(--brand-main);
      text-transform:uppercase;
      letter-spacing:.05em;
    }
    .resp-hint{
      font-size:11px;
      color:var(--text-muted);
      margin-top:4px;
    }
    .resp-main .field-row{
      grid-template-columns:1fr;
    }
    .resp-extra-header span:first-child{
      font-weight:600;
      font-size:13px;
      color:var(--brand-dark);
    }
    .resp-extra-count{
      font-size:11px;
      color:#4b5563;
    }
    .resp-extra-list{
      max-height:180px;
      overflow:auto;
      border:1px solid #dde2f0;
      border-radius:var(--radius-md);
      background:#fff;
      padding:4px 0;
    }
    .resp-item{
      display:flex;
      align-items:flex-start;
      gap:8px;
      padding:6px 10px;
      cursor:pointer;
      border-bottom:1px solid #f1f2f6;
    }
    .resp-item:last-child{
      border-bottom:none;
    }
    .resp-item input[type="checkbox"]{
      margin-top:4px;
    }
    .resp-item-info{
      display:flex;
      flex-direction:column;
    }
    .resp-item-nome{
      font-size:13px;
      font-weight:600;
      color:#111827;
    }
    .resp-item-reg{
      font-size:12px;
      color:#4b5563;
    }
    .resp-item-meta{
      font-size:11px;
      color:#6b7280;
    }

    @media(max-width:1100px){
      .detail-layout{
        grid-template-columns:1fr;
      }
      .preview-laudo{
        max-height:none;
      }
    }

    @media(max-width:768px){
      .app-container{padding:12px;}
      .card{padding:14px;}
    }
  </style>
  <script>
    function imprimirLaudo(){
      window.print();
    }

    function atualizaRegistroPrincipal(){
      const select = document.getElementById('id_prof');
      const opt    = select ? select.options[select.selectedIndex] : null;
      const reg    = opt ? opt.getAttribute('data-registro') : '';
      const input  = document.getElementById('registro_principal');
      if (input) input.value = reg || '';
    }

    function atualizaQtdResponsaveis(){
      const checks = document.querySelectorAll('.resp-extra-list input[type="checkbox"]');
      let total = 0;
      checks.forEach(ch => { if (ch.checked) total++; });
      const label = document.getElementById('resp-extra-count');
      if (label) {
        label.textContent = total === 0
          ? 'Nenhum selecionado'
          : (total === 1 ? '1 selecionado' : total + ' selecionados');
      }
    }

    // Esconde na lista de extras o mesmo ID escolhido como principal
    function sincronizaPrincipalExtras(){
      const select = document.getElementById('id_prof');
      const principalId = select ? select.value : '';

      document.querySelectorAll('.resp-item').forEach(row => {
        const id = row.getAttribute('data-id-prof');
        const cb = row.querySelector('input[type="checkbox"]');

        if (principalId !== '' && id === principalId) {
          row.style.display = 'none';
          if (cb) cb.checked = false;
        } else {
          row.style.display = '';
        }
      });

      atualizaQtdResponsaveis();
    }

    document.addEventListener('change', function(e){
      if (e.target.matches('.resp-extra-list input[type="checkbox"]')) {
        atualizaQtdResponsaveis();
      }
    });

    document.addEventListener('DOMContentLoaded', function(){
      atualizaRegistroPrincipal();
      sincronizaPrincipalExtras();
    });
  </script>
</head>
<body>
<header class="app-header">
  <div class="app-header-left">
    <h1>Laudo Laboratorial</h1>
    <span>Protocolo <?=$exame['IDRESULEXME']?> · Módulo Biomedicina</span>
  </div>
  <a href="index.php" class="btn btn-outline">← Voltar para a lista</a>
</header>

<div class="app-container">
  <div class="card">
    <?php if (!empty($msg_salvo)): ?>
      <div class="msg"><?=$msg_salvo?></div>
    <?php endif; ?>

    <form method="post" style="width:100%;">
      <div class="detail-layout">
        <!-- COLUNA ESQUERDA: FORMULÁRIO -->
        <div class="form-column">
          <div class="section-title">Dados do exame</div>
          <div class="field-row">
            <div>
              <label>Protocolo</label>
              <input type="text" value="<?=$exame['IDRESULEXME']?>" disabled>
            </div>
            <div>
              <label>Status</label>
              <select name="status">
                <?php
                $sts = ['PEND'=>'Pendente','ANDA'=>'Em andamento','CONC'=>'Concluído','CANC'=>'Cancelado'];
                foreach($sts as $k=>$v): ?>
                  <option value="<?=$k?>" <?=$exame['STATUSEXA']==$k?'selected':''?>><?=$v?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="field-row">
            <div>
              <label>Procedimento</label>
              <input type="text" value="<?=$exame['proc_nome']?>" disabled>
            </div>
            <div>
              <label>Método</label>
              <input type="text" value="<?=$exame['metodo_nome']?>" disabled>
            </div>
          </div>
          <div class="field-row">
            <div>
              <label>Data da coleta</label>
              <input type="text" value="<?= $exame['DATCOLE'] ? date('d/m/Y H:i', strtotime($exame['DATCOLE'])) : '' ?>" disabled>
            </div>
            <div>
              <label>Local de coleta</label>
              <select name="id_lococolet">
                <option value="">Selecione...</option>
                <?php foreach($locais as $loc): ?>
                  <option value="<?=$loc['IDLOCOCOLET']?>" <?=$exame['ID_LOCOCOLET']==$loc['IDLOCOCOLET']?'selected':''?>>
                    <?=$loc['DESCRICAO']?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="section-title">Dados do paciente</div>
          <div class="field-row">
            <div>
              <label>Nome</label>
              <input type="text" value="<?=$exame['pac_nome']?>" disabled>
            </div>
            <div>
              <label>CPF</label>
              <input type="text" value="<?=$exame['pac_cpf']?>" disabled>
            </div>
          </div>
          <div class="field-row">
            <div>
              <label>Data de nascimento</label>
              <input type="text"
                     value="<?= $exame['pac_dtnasc'] ? date('d/m/Y', strtotime($exame['pac_dtnasc'])) : '' ?>"
                     disabled>
            </div>
            <div>
              <label>Sexo</label>
              <input type="text" value="<?= $exame['pac_sexo']=='F'?'Feminino':'Masculino' ?>" disabled>
            </div>
          </div>
          <div class="field-row">
            <div>
              <label>Gestante</label>
              <select name="gestante">
                <option value="0" <?=$exame['GESTANTE']?'':'selected'?>>Não</option>
                <option value="1" <?=$exame['GESTANTE']?'selected':''?>>Sim</option>
              </select>
            </div>
            <div>
              <label>Jejum</label>
              <select name="jejum">
                <option value="1" <?=$exame['JEJUM']?'selected':''?>>Sim</option>
                <option value="0" <?=$exame['JEJUM']?'':'selected'?>>Não</option>
              </select>
            </div>
          </div>

          <div class="section-title">Resultados</div>
          <table>
            <thead>
              <tr>
                <th>Exame / Analito</th>
                <th>Resultado</th>
                <th>Unid.</th>
                <th>Ref. mín</th>
                <th>Ref. máx</th>
                <th>Obs</th>
              </tr>
            </thead>
            <tbody>
            <?php foreach($refs as $r):
              $rExist = $laudoRes[$r['IDREFPROCED']] ?? null;
            ?>
              <tr>
                <td><?=htmlspecialchars($r['DESCRICAO'])?></td>
                <td>
                  <input type="text"
                         value="<?=htmlspecialchars($rExist['VALOR'] ?? '')?>"
                         style="width:80px;"
                         disabled>
                </td>
                <td><?=$exame['UNIDADE_MEDIDA']?></td>
                <td><?=$r['VALMIN']?></td>
                <td><?=$r['VALMAX']?></td>
                <td>
                  <input type="text"
                         value="<?=htmlspecialchars($rExist['OBSERVACAO'] ?? '')?>"
                         style="width:100%;"
                         disabled>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if(!$refs): ?>
              <tr><td colspan="6">Nenhuma referência cadastrada para este procedimento.</td></tr>
            <?php endif; ?>
            </tbody>
          </table>

          <div class="section-title">Observações do laudo</div>
          <textarea name="observacao"><?=htmlspecialchars($exame['OBSERVACAO'] ?? '')?></textarea>
        </div>

        <!-- COLUNA DIREITA: PRÉ-VISUALIZAÇÃO + RESPONSÁVEIS -->
        <div class="preview-column">
          <div class="preview-laudo">
            <div class="preview-header">
              <div class="logo">LAB</div>
              <div>
                <strong>Laboratório Fasiclin</strong><br>
                CNPJ 17.517.109/0001-01<br>
                Rua Rondonópolis, Quadra 12, Lote 07, CPA 1, Cuiabá-MT. - Tel: (65) 3548-3900 / 9 8464-0233.
              </div>
            </div>

            <div class="preview-block">
              <h4>Dados do Paciente</h4>
              <p><strong>Nome:</strong> <?=$exame['pac_nome']?></p>
              <p><strong>Documento:</strong> <?=$exame['pac_cpf']?></p>
              <p><strong>Data de nascimento:</strong>
                <?=$exame['pac_dtnasc'] ? date('d/m/Y', strtotime($exame['pac_dtnasc'])) : ''?></p>
              <p><strong>Sexo:</strong> <?=$exame['pac_sexo']=='F'?'Feminino':'Masculino'?></p>
              <p><strong>Gestante:</strong> <?=$exame['GESTANTE']?'Sim':'Não'?></p>
              <p><strong>Jejum:</strong> <?=$exame['JEJUM']?'Sim':'Não'?></p>
            </div>

            <div class="preview-block">
              <h4>Dados do Exame</h4>
              <p><strong>Protocolo:</strong> <?=$exame['IDRESULEXME']?></p>
              <p><strong>Procedimento:</strong> <?=$exame['proc_nome']?></p>
              <p><strong>Método:</strong> <?=$exame['metodo_nome']?></p>
              <p><strong>Data da coleta:</strong>
                <?=$exame['DATCOLE'] ? date('d/m/Y H:i', strtotime($exame['DATCOLE'])) : ''?></p>
              <p><strong>Local de coleta:</strong> <?=$exame['local_nome']?></p>
            </div>

            <div class="preview-block">
              <h4>Resultados</h4>
              <table class="preview-table">
                <thead>
                  <tr>
                    <th>Exame</th>
                    <th>Resultado</th>
                    <th>Unid.</th>
                    <th>Ref. mín</th>
                    <th>Ref. máx</th>
                    <th>Obs</th>
                  </tr>
                </thead>
                <tbody>
                <?php foreach($refs as $r):
                  $rExist = $laudoRes[$r['IDREFPROCED']] ?? null;
                ?>
                  <tr>
                    <td><?=htmlspecialchars($r['DESCRICAO'])?></td>
                    <td><?=htmlspecialchars($rExist['VALOR'] ?? '')?></td>
                    <td><?=$exame['UNIDADE_MEDIDA']?></td>
                    <td><?=$r['VALMIN']?></td>
                    <td><?=$r['VALMAX']?></td>
                    <td><?=htmlspecialchars($rExist['OBSERVACAO'] ?? '')?></td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            </div>

            <div class="preview-block">
              <h4>Observações</h4>
              <p><?=nl2br(htmlspecialchars($exame['OBSERVACAO'] ?? ''))?></p>
            </div>

            <div class="preview-block">
              <h4>Responsáveis técnicos</h4>
              <?php
              $responsaveisPreview = [];

              if (!empty($exame['prof_nome'])) {
                $tipo = $mapTipoProfi[$exame['prof_tipoprofi']] ?? '';
                $esp  = $exame['prof_especialidade'] ?? '';
                $responsaveisPreview[] =
                  $exame['prof_nome'].' — '.
                  $exame['prof_conselho'].' '.$exame['prof_registro'].
                  ($tipo ? ' • '.$tipo : '').
                  ($esp ? ' • '.$esp : '');
              }

              foreach ($respExtrasData as $r) {
                $tipo = $mapTipoProfi[$r['TIPOPROFI']] ?? '';
                $esp  = $r['ESPECIALIDADE'] ?? '';
                $responsaveisPreview[] =
                  $r['NOME'].' — '.
                  $r['CONSELHO'].' '.$r['NUM_REGISTRO'].
                  ($tipo ? ' • '.$tipo : '').
                  ($esp ? ' • '.$esp : '');
              }

              foreach ($responsaveisPreview as $linha): ?>
                <p><?=$linha?></p>
              <?php endforeach; ?>
            </div>

            <div class="preview-footer">
              <p>Emitido em <?=date('d/m/Y H:i')?></p>
            </div>
          </div>

          <!-- RESPONSÁVEIS TÉCNICOS (FORM) ABAIXO DA PRÉ-VISUALIZAÇÃO -->
          <div class="section-title">Responsáveis técnicos</div>

          <div class="resp-wrapper">
            <!-- BLOCO: PROFISSIONAL PRINCIPAL -->
            <div class="resp-main">
              <div class="resp-main-header">
                <span class="resp-main-label">Profissional principal</span>
                <span class="resp-main-badge">obrigatório</span>
              </div>

              <div class="field-row">
                <div>
                  <label>Profissional principal</label>
                  <select name="id_prof" id="id_prof"
                          onchange="atualizaRegistroPrincipal();sincronizaPrincipalExtras();">
                    <option value="">Selecione...</option>
                    <?php foreach($profsPrincipais as $pf): ?>
                      <option
                        value="<?=$pf['ID_PROFISSIO']?>"
                        data-registro="<?=$pf['CONSELHO'].' '.$pf['NUM_REGISTRO']?>"
                        <?=$idProfAtual==$pf['ID_PROFISSIO']?'selected':''?>
                      >
                        <?=$pf['NOME']?> – <?=$pf['CONSELHO']?> <?=$pf['NUM_REGISTRO']?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div>
                  <label>Registro (principal)</label>
                  <input type="text"
                         id="registro_principal"
                         value="<?=($exame['prof_conselho'] ?? '').' '.($exame['prof_registro'] ?? '')?>"
                         readonly>
                </div>
              </div>
              <p class="resp-hint">
                Este profissional aparecerá em destaque no laudo e no rodapé do PDF.
              </p>
            </div>

            <!-- BLOCO: OUTROS RESPONSÁVEIS -->
            <div class="resp-extra">
              <div class="resp-extra-header">
                <span>Outros responsáveis que assinam o laudo</span>
                <span class="resp-extra-count" id="resp-extra-count">Nenhum selecionado</span>
              </div>

              <div class="resp-extra-list">
              <?php foreach($profsTodos as $pf):

                // NÃO filtramos mais o principal aqui!
                // O principal será escondido apenas via JavaScript (sincronizaPrincipalExtras)

                $checked = in_array($pf['ID_PROFISSIO'], $respExtrasIds);
                $tipoCodigo = $pf['TIPOPROFI'] ?? null;
                $tipo = ($tipoCodigo && isset($mapTipoProfi[$tipoCodigo])) ? $mapTipoProfi[$tipoCodigo] : null;

                $detalhes = [];
                if ($tipo) $detalhes[] = $tipo;
                if (!empty($pf['ESPECIALIDADE'])) $detalhes[] = $pf['ESPECIALIDADE'];
                $detStr = implode(' • ', $detalhes);
              ?>
                <label class="resp-item" data-id-prof="<?=$pf['ID_PROFISSIO']?>">
                  <input
                    type="checkbox"
                    name="responsaveis_extra[]"
                    value="<?=$pf['ID_PROFISSIO']?>"
                    <?=$checked ? 'checked' : ''?>
                  >
                  <div class="resp-item-info">
                    <span class="resp-item-nome"><?=$pf['NOME']?></span>
                    <span class="resp-item-reg"><?=$pf['CONSELHO']?> <?=$pf['NUM_REGISTRO']?></span>
                    <?php if($detStr): ?>
                      <span class="resp-item-meta"><?=$detStr?></span>
                    <?php endif; ?>
                  </div>
                </label>
              <?php endforeach; ?>
            </div>

            </div>
          </div>

          <div class="actions">
            <button type="submit" class="btn btn-primary">Salvar laudo</button>
            <a href="laudo_pdf.php?id=<?=$exame['IDRESULEXME']?>" target="_blank"
               class="btn btn-outline">Emitir Laudo</a>
          </div>
        </div>
      </div>
    </form>
  </div>
</div>
</body>
</html>
