<?php
require_once __DIR__ . '/mailer.php';

function send_login_notification(mysqli $conn, int $uid, string $nombre, string $apellido, string $username, string $email): void {

    // ── 1. Progress por tema ──────────────────────────────
    $sq = $conn->prepare('
        SELECT t.nombre, t.color, COALESCE(p.porcentaje, 0) AS pct, COALESCE(p.completado, 0) AS done
        FROM temas t
        LEFT JOIN progreso p ON p.tema_id = t.id AND p.usuario_id = ?
        ORDER BY t.orden
    ');
    $sq->bind_param('i', $uid);
    $sq->execute();
    $topics = $sq->get_result()->fetch_all(MYSQLI_ASSOC);
    $sq->close();

    // ── 2. Estadísticas globales ──────────────────────────
    $sq2 = $conn->prepare('SELECT COUNT(*) as total, COALESCE(AVG(porcentaje),0) as avg FROM resultados WHERE usuario_id = ?');
    $sq2->bind_param('i', $uid);
    $sq2->execute();
    $stats = $sq2->get_result()->fetch_assoc();
    $sq2->close();

    $sq3 = $conn->prepare('SELECT streak FROM usuarios WHERE id = ?');
    $sq3->bind_param('i', $uid);
    $sq3->execute();
    $sq3->bind_result($streak);
    $sq3->fetch();
    $sq3->close();

    // ── 3. Últimos 5 resultados ───────────────────────────
    $sq4 = $conn->prepare('
        SELECT t.nombre AS tema, r.puntaje, r.total_preguntas, r.porcentaje, r.fecha
        FROM resultados r
        JOIN quizzes q ON q.id = r.quiz_id
        JOIN temas t ON t.id = q.tema_id
        WHERE r.usuario_id = ?
        ORDER BY r.fecha DESC
        LIMIT 5
    ');
    $sq4->bind_param('i', $uid);
    $sq4->execute();
    $recent = $sq4->get_result()->fetch_all(MYSQLI_ASSOC);
    $sq4->close();

    // ── 4. Construir HTML del email ───────────────────────
    $loginTime   = date('l, F j, Y \a\t g:i A');
    $totalQuizzes = (int)$stats['total'];
    $avgScore     = round($stats['avg']);

    // Progreso por tema (filas de tabla)
    $topicRows = '';
    foreach ($topics as $t) {
        $pct   = round($t['pct']);
        $bar   = min(100, $pct);
        $color = $t['done'] ? '#27AE60' : '#FF6B3D';
        $status = $t['done'] ? '✓ Completed' : ($pct > 0 ? 'In Progress' : 'Not started');
        $topicRows .= "
        <tr>
            <td style='padding:10px 0;font-size:14px;color:#1A1A1A;font-weight:600;width:170px'>{$t['nombre']}</td>
            <td style='padding:10px 12px'>
                <table width='100%' cellpadding='0' cellspacing='0'>
                    <tr>
                        <td style='background:#EBEBEB;border-radius:4px;height:8px'>
                            <table width='{$bar}%' cellpadding='0' cellspacing='0'>
                                <tr><td style='background:{$color};height:8px;border-radius:4px;display:block'></td></tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </td>
            <td style='padding:10px 0;font-size:13px;font-weight:700;color:{$color};width:40px;text-align:right'>{$pct}%</td>
            <td style='padding:10px 0 10px 12px;font-size:12px;color:#888;width:100px'>{$status}</td>
        </tr>";
    }

    // Últimos resultados
    $recentRows = '';
    if (!empty($recent)) {
        foreach ($recent as $r) {
            $pct  = round($r['porcentaje']);
            $col  = $pct >= 80 ? '#27AE60' : ($pct >= 50 ? '#FF6B3D' : '#E74C3C');
            $date = date('M j, Y · g:i A', strtotime($r['fecha']));
            $recentRows .= "
            <tr>
                <td style='padding:9px 0;font-size:14px;color:#1A1A1A;border-bottom:1px solid #F0F0F0'>{$r['tema']}</td>
                <td style='padding:9px 0;font-size:14px;color:#555;border-bottom:1px solid #F0F0F0;text-align:center'>{$r['puntaje']}/{$r['total_preguntas']}</td>
                <td style='padding:9px 0;font-size:14px;font-weight:700;color:{$col};border-bottom:1px solid #F0F0F0;text-align:center'>{$pct}%</td>
                <td style='padding:9px 0;font-size:12px;color:#AAA;border-bottom:1px solid #F0F0F0;text-align:right'>{$date}</td>
            </tr>";
        }
    } else {
        $recentRows = "<tr><td colspan='4' style='padding:16px 0;color:#AAA;font-size:14px;text-align:center'>No quizzes taken yet</td></tr>";
    }

    $html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:0;background:#F2F2F2;font-family:Arial,Helvetica,sans-serif">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#F2F2F2;padding:24px 0">
<tr><td align="center">
<table width="580" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,0.10)">

  <!-- HEADER -->
  <tr>
    <td style="background:#0B0B0B;padding:28px 36px;text-align:center">
      <div style="font-size:34px;font-weight:900;letter-spacing:-2px;color:#FF6B3D">APPE</div>
      <div style="font-size:12px;color:#666;margin-top:4px;letter-spacing:1px;text-transform:uppercase">AI-Powered English Platform</div>
    </td>
  </tr>

  <!-- BODY -->
  <tr><td style="padding:32px 36px">

    <!-- Alert -->
    <table width="100%" cellpadding="0" cellspacing="0" style="background:#FFF5F0;border:1px solid #FFD0B0;border-radius:10px;margin-bottom:28px">
      <tr>
        <td style="padding:16px 20px">
          <div style="font-size:13px;font-weight:700;color:#FF6B3D;margin-bottom:4px;text-transform:uppercase;letter-spacing:0.5px">New Login Detected</div>
          <div style="font-size:14px;color:#888">A user signed into APPE · {$loginTime}</div>
        </td>
      </tr>
    </table>

    <!-- User Info -->
    <div style="font-size:11px;font-weight:700;color:#AAAAAA;text-transform:uppercase;letter-spacing:1px;margin-bottom:12px">User Information</div>
    <table width="100%" cellpadding="0" cellspacing="0" style="background:#F8F8F8;border-radius:10px;margin-bottom:28px">
      <tr>
        <td style="padding:20px 24px">
          <table width="100%" cellpadding="0" cellspacing="0">
            <tr>
              <td style="padding:5px 0;font-size:13px;color:#999;width:130px">Full Name</td>
              <td style="padding:5px 0;font-size:14px;font-weight:700;color:#111">{$nombre} {$apellido}</td>
            </tr>
            <tr>
              <td style="padding:5px 0;font-size:13px;color:#999">Username</td>
              <td style="padding:5px 0;font-size:14px;font-weight:700;color:#FF6B3D">@{$username}</td>
            </tr>
            <tr>
              <td style="padding:5px 0;font-size:13px;color:#999">Email</td>
              <td style="padding:5px 0;font-size:14px;color:#111">{$email}</td>
            </tr>
            <tr>
              <td style="padding:5px 0;font-size:13px;color:#999">Login Time</td>
              <td style="padding:5px 0;font-size:14px;font-weight:700;color:#111">{$loginTime}</td>
            </tr>
          </table>
        </td>
      </tr>
    </table>

    <!-- Stats -->
    <div style="font-size:11px;font-weight:700;color:#AAAAAA;text-transform:uppercase;letter-spacing:1px;margin-bottom:12px">Overall Stats</div>
    <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:28px">
      <tr>
        <td width="25%" style="padding:0 6px 0 0">
          <table width="100%" cellpadding="0" cellspacing="0" style="background:#F8F8F8;border-radius:10px;text-align:center">
            <tr><td style="padding:18px 12px">
              <div style="font-size:26px;font-weight:900;color:#FF6B3D">{$totalQuizzes}</div>
              <div style="font-size:11px;color:#999;margin-top:4px">Quizzes Taken</div>
            </td></tr>
          </table>
        </td>
        <td width="25%" style="padding:0 6px">
          <table width="100%" cellpadding="0" cellspacing="0" style="background:#F8F8F8;border-radius:10px;text-align:center">
            <tr><td style="padding:18px 12px">
              <div style="font-size:26px;font-weight:900;color:#FF6B3D">{$avgScore}%</div>
              <div style="font-size:11px;color:#999;margin-top:4px">Avg Score</div>
            </td></tr>
          </table>
        </td>
        <td width="25%" style="padding:0 6px">
          <table width="100%" cellpadding="0" cellspacing="0" style="background:#F8F8F8;border-radius:10px;text-align:center">
            <tr><td style="padding:18px 12px">
              <div style="font-size:26px;font-weight:900;color:#FF6B3D">{$streak}</div>
              <div style="font-size:11px;color:#999;margin-top:4px">Day Streak</div>
            </td></tr>
          </table>
        </td>
        <td width="25%" style="padding:0 0 0 6px">
          <table width="100%" cellpadding="0" cellspacing="0" style="background:#F8F8F8;border-radius:10px;text-align:center">
            <tr><td style="padding:18px 12px">
              <div style="font-size:26px;font-weight:900;color:#FF6B3D">{$nombre[0]}{$apellido[0]}</div>
              <div style="font-size:11px;color:#999;margin-top:4px">Initials</div>
            </td></tr>
          </table>
        </td>
      </tr>
    </table>

    <!-- Progress por tema -->
    <div style="font-size:11px;font-weight:700;color:#AAAAAA;text-transform:uppercase;letter-spacing:1px;margin-bottom:12px">Topic Progress</div>
    <table width="100%" cellpadding="0" cellspacing="0" style="background:#F8F8F8;border-radius:10px;margin-bottom:28px">
      <tr><td style="padding:8px 20px">
        <table width="100%" cellpadding="0" cellspacing="0">
          {$topicRows}
        </table>
      </td></tr>
    </table>

    <!-- Resultados recientes -->
    <div style="font-size:11px;font-weight:700;color:#AAAAAA;text-transform:uppercase;letter-spacing:1px;margin-bottom:12px">Recent Quiz Results</div>
    <table width="100%" cellpadding="0" cellspacing="0" style="background:#F8F8F8;border-radius:10px;margin-bottom:8px">
      <tr><td style="padding:8px 20px">
        <table width="100%" cellpadding="0" cellspacing="0">
          <tr>
            <td style="padding:6px 0;font-size:11px;color:#AAA;font-weight:700;text-transform:uppercase;letter-spacing:0.5px">Topic</td>
            <td style="padding:6px 0;font-size:11px;color:#AAA;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;text-align:center">Score</td>
            <td style="padding:6px 0;font-size:11px;color:#AAA;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;text-align:center">%</td>
            <td style="padding:6px 0;font-size:11px;color:#AAA;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;text-align:right">Date</td>
          </tr>
          {$recentRows}
        </table>
      </td></tr>
    </table>

  </td></tr>

  <!-- FOOTER -->
  <tr>
    <td style="background:#F8F8F8;padding:20px 36px;text-align:center;border-top:1px solid #EBEBEB">
      <div style="font-size:12px;color:#AAAAAA">Sent automatically by <strong style="color:#FF6B3D">APPE</strong> · {$loginTime}</div>
      <div style="font-size:11px;color:#CCCCCC;margin-top:4px">AI-Powered English Platform — Admin Notification</div>
    </td>
  </tr>

</table>
</td></tr>
</table>
</body>
</html>
HTML;

    $subject = "[APPE] New Login — @{$username} · " . date('M j, Y g:i A');

    // Send async (non-blocking) — won't delay the user's login
    appe_send_email(NOTIFY_TO, $subject, $html);
}
