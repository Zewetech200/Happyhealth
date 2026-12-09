<?php
session_start();
include '../includes/db_connect.php';

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header('Location: /happyhealth/auth.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch all measurements
$stmt = $pdo->prepare('SELECT height_cm, weight_kg, bmi, measurement_date, notes FROM growth_measurements WHERE user_id = ? ORDER BY measurement_date DESC');
$stmt->execute([$user_id]);
$measurements = $stmt->fetchAll();

// Fetch user data for display
$stmt = $pdo->prepare('SELECT full_name FROM users WHERE id = ?');
$stmt->execute([$user_id]);
$user = $stmt->fetch();
$userName = $user['full_name'] ?? $_SESSION['full_name'] ?? 'User';

// Define TCPDF path
$tcpdfPath = '../tcpdf/tcpdf.php'; // Assumes tcpdf is in C:\xampp\htdocs\happyhealth\tcpdf

// Check if TCPDF exists
if (!file_exists($tcpdfPath)) {
    die('Error: TCPDF library not found at ' . $tcpdfPath . '. Please ensure TCPDF is installed in the correct directory.');
}

// Initialize TCPDF
require_once $tcpdfPath;

$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// Set document information
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor($userName);
$pdf->SetTitle('Growth History Report');
$pdf->SetSubject('Growth Measurements');
$pdf->SetKeywords('Growth, Health, Measurements');

// Set default header data
$pdf->SetHeaderData('', 0, 'Growth History Report', "User: $userName\nGenerated on: " . date('F d, Y'));

// Set header and footer fonts
$pdf->setHeaderFont(Array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
$pdf->setFooterFont(Array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));

// Set default monospaced font
$pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);

// Set margins
$pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
$pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
$pdf->SetFooterMargin(PDF_MARGIN_FOOTER);

// Set auto page breaks
$pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);

// Set font
$pdf->SetFont('helvetica', '', 12);

// Add a page
$pdf->AddPage();

// Create table HTML
$html = '<h2>Growth Measurements</h2>';
if (empty($measurements)) {
    $html .= '<p>No measurements found.</p>';
} else {
    $html .= '<table border="1" cellpadding="4">
        <thead>
            <tr style="background-color:#f0f0f0;">
                <th align="left" width="20%"><b>Date</b></th>
                <th align="center" width="15%"><b>Height (cm)</b></th>
                <th align="center" width="15%"><b>Weight (kg)</b></th>
                <th align="center" width="15%"><b>BMI</b></th>
                <th align="left" width="35%"><b>Notes</b></th>
            </tr>
        </thead>
        <tbody>';

    foreach ($measurements as $m) {
        $date = date('M d, Y', strtotime($m['measurement_date']));
        $height = number_format($m['height_cm'], 1);
        $weight = number_format($m['weight_kg'], 1);
        $bmi = $m['bmi'] ? number_format($m['bmi'], 1) : '-';
        $notes = $m['notes'] ? htmlspecialchars($m['notes']) : '-';
        $html .= "<tr>
            <td width=\"20%\">$date</td>
            <td align=\"center\" width=\"15%\">$height</td>
            <td align=\"center\" width=\"15%\">$weight</td>
            <td align=\"center\" width=\"15%\">$bmi</td>
            <td width=\"35%\">$notes</td>
        </tr>";
    }

    $html .= '</tbody></table>';
}

// Write HTML to PDF
$pdf->writeHTML($html, true, false, true, false, '');

// Output the PDF as a download
$pdf->Output('growth_history_' . date('Ymd') . '.pdf', 'D');
exit;
?>