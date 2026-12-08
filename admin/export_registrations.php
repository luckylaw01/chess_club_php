<?php
session_start();
include "../includes/db_connect.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die("Access denied.");
}

if (!isset($_GET['id'])) {
    die("Tournament ID required.");
}

$tid = (int)$_GET['id'];

// Fetch tournament title
$tRow = $conn->query("SELECT title FROM tournaments WHERE id = $tid")->fetch_assoc();
if (!$tRow) die("Tournament not found.");
$tournamentTitle = $tRow['title'];

// Fetch all registrations for this tournament
$regResult = $conn->query(
    "SELECT r.*, u.username, u.email AS u_email
     FROM tournament_registrations r
     LEFT JOIN users u ON r.user_id = u.id
     WHERE r.tournament_id = $tid
     ORDER BY r.registration_date DESC"
);

// Collect rows: each participant becomes one spreadsheet row
$rows = [];
while ($r = $regResult->fetch_assoc()) {
    $participantsStmt = $conn->prepare(
        "SELECT * FROM tournament_registration_participants
         WHERE registration_id = ?
         ORDER BY is_primary DESC, id ASC"
    );
    $participantsStmt->bind_param('i', $r['id']);
    $participantsStmt->execute();
    $participantsResult = $participantsStmt->get_result();

    while ($p = $participantsResult->fetch_assoc()) {
        $rows[] = [
            'reg_id'            => $r['id'],
            'registration_type' => $r['registration_type'],
            'team_name'         => $r['team_name'] ?? '',
            'participant_count' => $r['participant_count'],
            'registration_date' => $r['registration_date'],
            'payment_status'    => $r['payment_status'],
            'linked_user'       => $r['username'] ?? '',
            'full_name'         => $p['full_name'],
            'email'             => $p['email'],
            'phone'             => $p['phone'],
            'date_of_birth'     => $p['date_of_birth'] ?? '',
            'gender'            => $p['gender'] ?? '',
            'club_type'         => $p['club_type'] ?? '',
            'club_name'         => $p['club_name'] ?? '',
            'category'          => $p['category'] ?? '',
            'guardian_phone'    => $p['guardian_phone'] ?? '',
            'is_primary'        => $p['is_primary'] ? 'Yes' : 'No',
        ];
    }
    $participantsStmt->close();
}

// ----- Build SpreadsheetML XML -----
$safeTitle = preg_replace('/[^A-Za-z0-9_\- ]/', '', $tournamentTitle);
$filename  = 'Registrations_' . str_replace(' ', '_', $safeTitle) . '_' . date('Ymd') . '.xls';

header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');

function xe($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_XML1, 'UTF-8');
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<?mso-application progid="Excel.Sheet"?>' . "\n";
?>
<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"
 xmlns:o="urn:schemas-microsoft-com:office:office"
 xmlns:x="urn:schemas-microsoft-com:office:excel"
 xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"
 xmlns:html="http://www.w3.org/TR/REC-html40">

 <Styles>
  <Style ss:ID="Header">
   <Font ss:Bold="1" ss:Color="#FFFFFF" ss:Size="10"/>
   <Interior ss:Color="#1a472a" ss:Pattern="Solid"/>
   <Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/>
  </Style>
  <Style ss:ID="SubHeader">
   <Font ss:Bold="1" ss:Color="#1a472a" ss:Size="10"/>
   <Interior ss:Color="#e6f4ec" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="TitleStyle">
   <Font ss:Bold="1" ss:Size="14" ss:Color="#1a472a"/>
  </Style>
  <Style ss:ID="Normal">
   <Alignment ss:Vertical="Center"/>
  </Style>
  <Style ss:ID="AltRow">
   <Interior ss:Color="#f9fafb" ss:Pattern="Solid"/>
   <Alignment ss:Vertical="Center"/>
  </Style>
 </Styles>

 <Worksheet ss:Name="Registrations">
  <Table ss:DefaultColumnWidth="120">

   <!-- Title row -->
   <Row ss:Height="28">
    <Cell ss:StyleID="TitleStyle" ss:MergeAcross="16">
     <Data ss:Type="String"><?php echo xe($tournamentTitle); ?> - Tournament Registrations</Data>
    </Cell>
   </Row>
   <Row ss:Height="18">
    <Cell ss:MergeAcross="16">
     <Data ss:Type="String">Exported on: <?php echo date('F d, Y \a\t H:i'); ?></Data>
    </Cell>
   </Row>
   <Row ss:Height="6"/>

   <!-- Column headers -->
   <Row ss:Height="36">
    <Cell ss:StyleID="Header"><Data ss:Type="String">#</Data></Cell>
    <Cell ss:StyleID="Header"><Data ss:Type="String">Reg ID</Data></Cell>
    <Cell ss:StyleID="Header"><Data ss:Type="String">Type</Data></Cell>
    <Cell ss:StyleID="Header"><Data ss:Type="String">Team Name</Data></Cell>
    <Cell ss:StyleID="Header"><Data ss:Type="String">Reg Date</Data></Cell>
    <Cell ss:StyleID="Header"><Data ss:Type="String">Payment</Data></Cell>
    <Cell ss:StyleID="Header"><Data ss:Type="String">Linked User</Data></Cell>
    <Cell ss:StyleID="Header"><Data ss:Type="String">Full Name</Data></Cell>
    <Cell ss:StyleID="Header"><Data ss:Type="String">Email</Data></Cell>
    <Cell ss:StyleID="Header"><Data ss:Type="String">Phone</Data></Cell>
    <Cell ss:StyleID="Header"><Data ss:Type="String">Date of Birth</Data></Cell>
    <Cell ss:StyleID="Header"><Data ss:Type="String">Gender</Data></Cell>
    <Cell ss:StyleID="Header"><Data ss:Type="String">Club Type</Data></Cell>
    <Cell ss:StyleID="Header"><Data ss:Type="String">Club Name</Data></Cell>
    <Cell ss:StyleID="Header"><Data ss:Type="String">Category</Data></Cell>
    <Cell ss:StyleID="Header"><Data ss:Type="String">Guardian Phone</Data></Cell>
    <Cell ss:StyleID="Header"><Data ss:Type="String">Primary</Data></Cell>
   </Row>

   <?php if (empty($rows)): ?>
   <Row>
    <Cell ss:MergeAcross="16"><Data ss:Type="String">No registrations found.</Data></Cell>
   </Row>
   <?php else: ?>
   <?php foreach ($rows as $i => $row):
       $style = ($i % 2 === 0) ? 'Normal' : 'AltRow';
   ?>
   <Row ss:Height="22">
    <Cell ss:StyleID="<?php echo $style; ?>"><Data ss:Type="Number"><?php echo $i + 1; ?></Data></Cell>
    <Cell ss:StyleID="<?php echo $style; ?>"><Data ss:Type="Number"><?php echo (int)$row['reg_id']; ?></Data></Cell>
    <Cell ss:StyleID="<?php echo $style; ?>"><Data ss:Type="String"><?php echo xe($row['registration_type']); ?></Data></Cell>
    <Cell ss:StyleID="<?php echo $style; ?>"><Data ss:Type="String"><?php echo xe($row['team_name']); ?></Data></Cell>
    <Cell ss:StyleID="<?php echo $style; ?>"><Data ss:Type="String"><?php echo xe($row['registration_date']); ?></Data></Cell>
    <Cell ss:StyleID="<?php echo $style; ?>"><Data ss:Type="String"><?php echo xe($row['payment_status']); ?></Data></Cell>
    <Cell ss:StyleID="<?php echo $style; ?>"><Data ss:Type="String"><?php echo xe($row['linked_user']); ?></Data></Cell>
    <Cell ss:StyleID="<?php echo $style; ?>"><Data ss:Type="String"><?php echo xe($row['full_name']); ?></Data></Cell>
    <Cell ss:StyleID="<?php echo $style; ?>"><Data ss:Type="String"><?php echo xe($row['email']); ?></Data></Cell>
    <Cell ss:StyleID="<?php echo $style; ?>"><Data ss:Type="String"><?php echo xe($row['phone']); ?></Data></Cell>
    <Cell ss:StyleID="<?php echo $style; ?>"><Data ss:Type="String"><?php echo xe($row['date_of_birth']); ?></Data></Cell>
    <Cell ss:StyleID="<?php echo $style; ?>"><Data ss:Type="String"><?php echo xe($row['gender']); ?></Data></Cell>
    <Cell ss:StyleID="<?php echo $style; ?>"><Data ss:Type="String"><?php echo xe($row['club_type']); ?></Data></Cell>
    <Cell ss:StyleID="<?php echo $style; ?>"><Data ss:Type="String"><?php echo xe($row['club_name']); ?></Data></Cell>
    <Cell ss:StyleID="<?php echo $style; ?>"><Data ss:Type="String"><?php echo xe($row['category']); ?></Data></Cell>
    <Cell ss:StyleID="<?php echo $style; ?>"><Data ss:Type="String"><?php echo xe($row['guardian_phone']); ?></Data></Cell>
    <Cell ss:StyleID="<?php echo $style; ?>"><Data ss:Type="String"><?php echo xe($row['is_primary']); ?></Data></Cell>
   </Row>
   <?php endforeach; ?>
   <?php endif; ?>

   <!-- Summary row -->
   <Row ss:Height="6"/>
   <Row ss:Height="22">
    <Cell ss:StyleID="SubHeader" ss:MergeAcross="1"><Data ss:Type="String">Total Participants</Data></Cell>
    <Cell ss:StyleID="SubHeader"><Data ss:Type="Number"><?php echo count($rows); ?></Data></Cell>
   </Row>

  </Table>

  <WorksheetOptions xmlns="urn:schemas-microsoft-com:office:excel">
   <FreezePanes/>
   <FrozenNoSplit/>
   <SplitHorizontal>4</SplitHorizontal>
   <TopRowBottomPane>4</TopRowBottomPane>
   <ActivePane>2</ActivePane>
   <Panes>
    <Pane><Number>2</Number></Pane>
    <Pane><Number>3</Number></Pane>
   </Panes>
  </WorksheetOptions>
 </Worksheet>
</Workbook>
