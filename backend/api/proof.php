<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    exit('Method not allowed.');
}

require_login(false);

$proofId     = isset($_GET['proof_id']) ? (int) $_GET['proof_id'] : 0;
$complaintId = isset($_GET['complaint_id']) ? (int) $_GET['complaint_id'] : 0;

if ($proofId > 0) {
    $stmt = $pdo->prepare(
        'SELECT proof_id, complaint_id, file_name
         FROM complaint_proofs
         WHERE proof_id = :proof_id
         LIMIT 1'
    );
    $stmt->execute([':proof_id' => $proofId]);
} elseif ($complaintId > 0) {
    $stmt = $pdo->prepare(
        'SELECT proof_id, complaint_id, file_name
         FROM complaint_proofs
         WHERE complaint_id = :complaint_id
         ORDER BY proof_id ASC
         LIMIT 1'
    );
    $stmt->execute([':complaint_id' => $complaintId]);
} else {
    http_response_code(400);
    exit('Missing proof_id or complaint_id.');
}

$proof = $stmt->fetch();
if (!$proof) {
    http_response_code(404);
    exit('Proof not found.');
}

$safeName = basename((string) $proof['file_name']);
$filePath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $safeName;

if ($safeName === '' || !is_file($filePath)) {
    http_response_code(404);
    exit('Proof file not found.');
}

$finfo    = new finfo(FILEINFO_MIME_TYPE);
$mimeType = $finfo->file($filePath) ?: '';
if (!in_array($mimeType, ['image/jpeg', 'image/png'], true)) {
    http_response_code(415);
    exit('Unsupported proof file type.');
}

header('Content-Type: ' . $mimeType);
header('Content-Length: ' . (string) filesize($filePath));
header('Content-Disposition: inline; filename="' . $safeName . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=300');

readfile($filePath);
exit;
