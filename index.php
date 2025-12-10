<?php
require __DIR__ . '/config/db.php';

$busca  = $_GET['busca']  ?? '';
$status = $_GET['status'] ?? '';

$sql = "SELECT
          re.IDRESULEXME,
          re.DATCOLE,
          re.STATUSEXA,
          p.NOME          AS paciente,
          proc.DESCRICAO  AS procedimento,
          l.DESCRICAO     AS local
        FROM RESULEXAME re
        JOIN PACIENTE p        ON p.ID_PACIENTE   = re.ID_PACIENTE
        JOIN PROCEDIMENTO proc ON proc.ID_PROCED  = re.ID_PROCED
        LEFT JOIN LOCOCOLET l  ON l.ID_LOCOCOLET  = re.ID_LOCOCOLET
        WHERE 1=1";

$params = [];

if ($busca !== '') {
  $sql .= " AND (p.NOME LIKE :busca OR re.IDRESULEXME = :prot)";
  $params[':busca'] = "%$busca%";
  $params[':prot']  = $busca;
}

if ($status !== '') {
  $sql .= " AND re.STATUSEXA = :status";
  $params[':status'] = $status;
}

$sql .= " ORDER BY re.DATCOLE DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$exames = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Laudos - Lista</title>

  <style>
    :root{
      --primary:#0b8457;
      --primary-soft:#e4f7ef;
      --primary-dark:#07623f;
      --bg:#f4f5f7;
      --card-bg:#ffffff;
      --border:#d0d4da;
      --border-soft:#e1e4ea;
      --text:#1f2933;
      --text-muted:#6b7280;
      --radius-lg:12px;
      --radius-pill:999px;
      --shadow-sm:0 1px 3px rgba(15,23,42,.10);
      --shadow-md:0 4px 10px rgba(15,23,42,.12);
    }

    *{
      box-sizing:border-box;
      font-family:system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;
    }

    body{
      margin:0;
      background:var(--bg);
      color:var(--text);
    }

    /* HEADER */
    .app-header{
      background-color:#0b8457;
      color:#fff;
      padding:16px 24px;
      display:flex;
      justify-content:space-between;
      align-items:flex-start;
      box-shadow:var(--shadow-md);
    }
    .app-header h1{
      margin:0 0 4px;
      font-size:22px;
      letter-spacing:.02em;
    }
    .app-header small{
      font-size:13px;
      opacity:.9;
    }

    /* CONTAINER */
    .app-container{
      padding:20px 24px 32px;
      max-width:1200px;
      margin:0 auto;
    }

    .card{
      background:var(--card-bg);
      border-radius:var(--radius-lg);
      box-shadow:var(--shadow-sm);
      padding:18px 20px 20px;
      margin-bottom:16px;
      border:1px solid rgba(148,163,184,.25);
    }

    .card h2{
      margin:0 0 8px;
      font-size:18px;
    }

    /* FORM / FILTERS */
    .filters{
      display:grid;
      grid-template-columns:2fr 1fr 1fr 1fr;
      gap:12px;
      margin-bottom:14px;
    }

    label{
      font-size:12px;
      color:var(--text-muted);
      display:block;
      margin-bottom:4px;
      font-weight:500;
    }

    input[type="text"],
    input[type="date"],
    select{
      width:100%;
      padding:7px 10px;
      border-radius:8px;
      border:1px solid var(--border);
      font-size:13px;
      background:#fff;
      transition:border-color .15s ease, box-shadow .15s ease;
    }

    input:focus,
    select:focus{
      outline:none;
      border-color:var(--primary);
      box-shadow:0 0 0 1px rgba(11,132,87,.25);
    }

    input[disabled],
    select[disabled]{
      background:#f3f4f6;
      color:#9ca3af;
      cursor:not-allowed;
    }

    .btn{
      border:none;
      border-radius:var(--radius-pill);
      padding:8px 18px;
      font-size:13px;
      cursor:pointer;
      display:inline-flex;
      align-items:center;
      gap:6px;
      font-weight:500;
      transition:.15s ease;
      text-decoration:none;
      white-space:nowrap;
    }

    .btn-primary{
      background:var(--primary);
      color:#fff;
    }
    .btn-primary:hover{
      background:var(--primary-dark);
      transform:translateY(-1px);
    }

    .btn-outline{
      background:#fff;
      color:var(--primary);
      border:1px solid var(--primary);
    }
    .btn-outline:hover{
      background:var(--primary-soft);
    }

    /* TABELA */
    .table-wrapper{
      border-radius:10px;
      border:1px solid var(--border-soft);
      overflow:hidden;
      background:#fff;
      margin-top:10px;
    }

    .table-scroll{
      width:100%;
      overflow-x:auto;
    }

    table{
      width:100%;
      border-collapse:collapse;
      font-size:13px;
      min-width:760px;
    }

    thead{
      background:#f3f4f6;
    }

    thead th{
      font-size:11px;
      text-transform:uppercase;
      letter-spacing:.05em;
      color:var(--text-muted);
      padding:10px 8px;
      text-align:left;
      border-bottom:1px solid var(--border-soft);
    }

    tbody td{
      padding:8px 10px;
      border-bottom:1px solid var(--border-soft);
    }

    tbody tr:hover td{
      background:#f9fafb;
    }

    /* STATUS */
    .status-pill{
      padding:3px 9px;
      border-radius:999px;
      font-size:11px;
      display:inline-flex;
      align-items:center;
      gap:6px;
      font-weight:500;
      border:1px solid transparent;
    }

    .status-dot{
      width:8px;
      height:8px;
      border-radius:999px;
      background:currentColor;
      flex-shrink:0;
    }

    .status-PEND{ background:#fff7e6; color:#92400e; border-color:#fbbf24; }
    .status-ANDA{ background:#e0f2fe; color:#1d4ed8; border-color:#3b82f6; }
    .status-CONC{ background:#ecfdf3; color:#166534; border-color:#22c55e; }
    .status-CANC{ background:#fef2f2; color:#b91c1c; border-color:#f97373; }

    .empty-state{
      text-align:center;
      padding:20px 0;
      color:var(--text-muted);
      font-size:13px;
    }

    /* RESPONSIVO */
    @media (max-width:900px){
      .filters{
        grid-template-columns:1fr 1fr;
      }
      .app-header{
        flex-direction:column;
        gap:6px;
      }
    }

    @media (max-width:600px){
      .filters{
        grid-template-columns:1fr;
      }
      .app-container{
        padding:16px 12px;
      }
    }
  </style>
</head>
<body>

<header class="app-header">
  <div>
    <h1>Módulo de Emissão de Laudos</h1>
    <small>Lista de resultados e exames</small>
  </div>
</header>

<div class="app-container">
  <div class="card">
    <h2>Exames / Resultados</h2>

    <form method="get">
      <div class="filters">
        <div>
          <label>Paciente / Protocolo</label>
          <input type="text" name="busca" value="<?=htmlspecialchars($busca)?>" placeholder="Digite o nome ou protocolo">
        </div>

        <div>
          <label>Status</label>
          <select name="status">
            <option value="">Todos</option>
            <option value="PEND" <?=$status=='PEND'?'selected':''?>>Pendente</option>
            <option value="ANDA" <?=$status=='ANDA'?'selected':''?>>Em andamento</option>
            <option value="CONC" <?=$status=='CONC'?'selected':''?>>Concluído</option>
            <option value="CANC" <?=$status=='CANC'?'selected':''?>>Cancelado</option>
          </select>
        </div>

        <div>
          <label>Data inicial</label>
          <input type="date" disabled>
        </div>

        <div>
          <label>Data final</label>
          <input type="date" disabled>
        </div>
      </div>

      <button class="btn btn-primary" type="submit">Buscar</button>
      <a class="btn btn-outline" href="index.php">Limpar</a>
    </form>

    <div class="table-wrapper">
      <div class="table-scroll">
        <table>
          <thead>
            <tr>
              <th>Protocolo</th>
              <th>Paciente</th>
              <th>Procedimento</th>
              <th>Data coleta</th>
              <th>Local</th>
              <th>Status</th>
              <th style="width:80px;">Ações</th>
            </tr>
          </thead>

          <tbody>
          <?php foreach($exames as $e): ?>
            <tr>
              <td><?=$e['IDRESULEXME']?></td>
              <td><?=htmlspecialchars($e['paciente'])?></td>
              <td><?=htmlspecialchars($e['procedimento'])?></td>
              <td><?=$e['DATCOLE'] ? date('d/m/Y H:i', strtotime($e['DATCOLE'])) : ''?></td>
              <td><?=htmlspecialchars($e['local'] ?? '')?></td>

              <td>
                <?php
                  $label = [
                    'PEND'=>'Pendente',
                    'ANDA'=>'Em andamento',
                    'CONC'=>'Concluído',
                    'CANC'=>'Cancelado'
                  ][$e['STATUSEXA']] ?? $e['STATUSEXA'];
                ?>
                <span class="status-pill status-<?=$e['STATUSEXA']?>">
                  <span class="status-dot"></span>
                  <?=$label?>
                </span>
              </td>

              <td>
                <a class="btn btn-primary" href="laudo.php?id=<?=$e['IDRESULEXME']?>">Laudo</a>
              </td>
            </tr>
          <?php endforeach; ?>

          <?php if(!$exames): ?>
            <tr>
              <td colspan="7" class="empty-state">
                Nenhum exame encontrado.
              </td>
            </tr>
          <?php endif; ?>
          </tbody>

        </table>
      </div>
    </div>
  </div>
</div>

</body>
</html>
