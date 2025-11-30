<?php
// create_request-process.php — Proses simpan pengajuan izin
require __DIR__ . '/auth.php';
require_role("client");
require __DIR__ . '/config.php';

$user_id = $_SESSION['user_id'] ?? null;

if (!$user_id) {
    header("Location: login.php?error=" . urlencode("Session expired, please login again."));
    exit;
}

// Ambil data dari POST
$event_title   = trim($_POST['event_title'] ?? '');
$event_type    = trim($_POST['event_type'] ?? '');
$date_start    = $_POST['date_start'] ?? null;
$date_end      = $_POST['date_end'] ?? null;
$time_start    = $_POST['time_start'] ?? null;
$time_end      = $_POST['time_end'] ?? null;
$venue         = trim($_POST['venue'] ?? '');
$organizer     = trim($_POST['organizer'] ?? '');
$description   = trim($_POST['description'] ?? '');

$needs         = $_POST['needs'] ?? [];
$pic_name      = trim($_POST['pic_name'] ?? '');
$pic_contact   = trim($_POST['pic_contact'] ?? '');
$advisor_name  = trim($_POST['advisor_name'] ?? '');
$num_students  = trim($_POST['num_students'] ?? '');
$guest_info    = trim($_POST['guest_info'] ?? '');
$logistic_notes= trim($_POST['logistic_notes'] ?? '');

$proposal_link = trim($_POST['proposal_link'] ?? '');
$rundown_link  = trim($_POST['rundown_link'] ?? '');
$poster_link   = trim($_POST['poster_link'] ?? '');
$extra_files   = trim($_POST['extra_files'] ?? '');
$agree_terms   = $_POST['agree_terms'] ?? null;

// Validasi minimal
if ($event_title === '' || $event_type === '' || $date_start === '' || $venue === '' || $organizer === '') {
    header("Location: create_request.php?error=" . urlencode("Mohon lengkapi field wajib pada Step 1."));
    exit;
}

if ($agree_terms !== 'yes') {
    header("Location: create_request.php?error=" . urlencode("Anda harus menyetujui Terms & Conditions."));
    exit;
}

// Susun deskripsi lengkap untuk disimpan di field `description`
$fullDescriptionParts = [];

if ($description !== '') {
    $fullDescriptionParts[] = "Deskripsi: " . $description;
}

$fullDescriptionParts[] = "Lokasi: " . $venue;
$fullDescriptionParts[] = "Penyelenggara: " . $organizer;

if ($time_start || $time_end) {
    $fullDescriptionParts[] = "Waktu: " . ($time_start ?: '-') . " s/d " . ($time_end ?: '-');
}

if (!empty($needs)) {
    $fullDescriptionParts[] = "Kebutuhan: " . implode(', ', $needs);
}

if ($pic_name !== '') {
    $fullDescriptionParts[] = "PIC: " . $pic_name . ($pic_contact ? " (WA: $pic_contact)" : "");
}

if ($advisor_name !== '') {
    $fullDescriptionParts[] = "Guru Pendamping: " . $advisor_name;
}

if ($num_students !== '') {
    $fullDescriptionParts[] = "Perkiraan Peserta: " . $num_students;
}

if ($guest_info !== '') {
    $fullDescriptionParts[] = "Informasi Tamu: " . $guest_info;
}

if ($logistic_notes !== '') {
    $fullDescriptionParts[] = "Catatan Logistik: " . $logistic_notes;
}

if ($proposal_link !== '') {
    $fullDescriptionParts[] = "Proposal: " . $proposal_link;
}
if ($rundown_link !== '') {
    $fullDescriptionParts[] = "Rundown: " . $rundown_link;
}
if ($poster_link !== '') {
    $fullDescriptionParts[] = "Poster: " . $poster_link;
}
if ($extra_files !== '') {
    $fullDescriptionParts[] = "Dokumen lain: " . $extra_files;
}

$full_description = implode(" | ", $fullDescriptionParts);

try {
    $stmt = $pdo->prepare("
        INSERT INTO permission_requests
            (user_id, type, title, description, date_start, date_end, status)
        VALUES
            (:user_id, :type, :title, :description, :date_start, :date_end, 'pending')
    ");

    $stmt->execute([
        'user_id'     => $user_id,
        'type'        => $event_type,
        'title'       => $event_title,
        'description' => $full_description,
        'date_start'  => $date_start,
        'date_end'    => $date_end ?: $date_start,
    ]);

    header("Location: client_dashboard.php?success=" . urlencode("Pengajuan izin berhasil dikirim dan sedang diproses."));
    exit;

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
