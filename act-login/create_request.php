<?php
// create_request.php — Multi-step form pengajuan izin
require __DIR__ . '/auth.php';
require_role("client");
require __DIR__ . '/config.php';

// Ambil nama user buat ditampilkan
$fullname = $_SESSION['fullname'] ?? 'Client';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Buat Pengajuan Izin - Pradita ACT</title>
    <link rel="stylesheet" href="assets/css/main.css">
</head>
<body class="act-body">

<?php include __DIR__ . '/components/navbar.php'; ?>

<div class="act-page-wrapper">
    <div class="act-form-card">
        <h1 class="act-form-title">Form Pengajuan Izin Kegiatan</h1>
        <p class="act-form-subtitle">
            Halo, <strong><?= htmlspecialchars($fullname); ?></strong> 👋<br>
            Lengkapi form berikut untuk mengajukan izin kegiatan, rapat, atau peminjaman ruang melalui Pradita ACT.
        </p>

        <!-- STEP INDICATOR -->
        <div class="act-stepper">
            <div class="act-step active" data-step="1">
                <span class="step-number">1</span> Event Details
            </div>
            <div class="act-step" data-step="2">
                <span class="step-number">2</span> Requirements
            </div>
            <div class="act-step" data-step="3">
                <span class="step-number">3</span> Resources
            </div>
            <div class="act-step" data-step="4">
                <span class="step-number">4</span> Terms
            </div>
            <div class="act-step" data-step="5">
                <span class="step-number">5</span> Review & Submit
            </div>
        </div>

        <form id="actRequestForm" action="create_request-process.php" method="POST">
            <input type="hidden" name="step" id="step" value="1">

            <!-- STEP 1: EVENT DETAILS -->
            <div class="form-step active" data-step="1">
                <div class="step-title">Event Details</div>
                <p class="step-intro">
                    Informasi dasar terkait kegiatan yang akan dilaksanakan di lingkungan SMA Pradita Dirgantara.
                </p>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="event_title">Nama Kegiatan <span class="required">*</span></label>
                        <input type="text" id="event_title" name="event_title" required
                               placeholder="Contoh: Rapat Evaluasi Kegiatan Horizon">
                    </div>

                    <div class="form-group">
                        <label for="event_type">Jenis Kegiatan <span class="required">*</span></label>
                        <select id="event_type" name="event_type" required>
                            <option value="">-- Pilih jenis kegiatan --</option>
                            <option value="rapat">Rapat</option>
                            <option value="kegiatan_internal">Kegiatan Internal</option>
                            <option value="kegiatan_eksternal">Kegiatan Eksternal</option>
                            <option value="peminjaman_ruang">Peminjaman Ruang</option>
                            <option value="lainnya">Lainnya</option>
                        </select>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="date_start">Tanggal Mulai <span class="required">*</span></label>
                        <input type="date" id="date_start" name="date_start" required>
                    </div>

                    <div class="form-group">
                        <label for="date_end">Tanggal Selesai <span class="required">*</span></label>
                        <input type="date" id="date_end" name="date_end">
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="time_start">Waktu Mulai</label>
                        <input type="time" id="time_start" name="time_start">
                    </div>

                    <div class="form-group">
                        <label for="time_end">Waktu Selesai</label>
                        <input type="time" id="time_end" name="time_end">
                    </div>
                </div>

                <div class="form-group">
                    <label for="venue">Lokasi / Ruang yang Digunakan <span class="required">*</span></label>
                    <input type="text" id="venue" name="venue" required
                           placeholder="Contoh: Auditorium, Ruang Rapat Kesiswaan, Lapangan Upacara">
                </div>

                <div class="form-group">
                    <label for="organizer">Penyelenggara / Organisasi Pengaju <span class="required">*</span></label>
                    <input type="text" id="organizer" name="organizer" required
                           placeholder="Contoh: OSIS, PHS, Panitia Horizon XI-3">
                </div>

                <div class="form-group">
                    <label for="description">Deskripsi Singkat Kegiatan</label>
                    <textarea id="description" name="description" rows="3"
                              placeholder="Tuliskan tujuan kegiatan, latar belakang singkat, dan garis besar agenda."></textarea>
                </div>

                <div class="step-actions">
                    <button type="button" class="btn-primary" onclick="nextStep()">Next</button>
                </div>
            </div>

            <!-- STEP 2: REQUIREMENTS -->
            <div class="form-step" data-step="2">
                <div class="step-title">Requirements</div>
                <p class="step-intro">
                    Pilih kebutuhan pendukung yang diperlukan untuk kegiatan ini.
                </p>

                <div class="subsection-title">Kebutuhan Fasilitas & Perlengkapan</div>
                <div class="form-group inline-checkboxes">
                    <div class="checkbox-row">
                        <label><input type="checkbox" name="needs[]" value="sound_system"> Sound System</label>
                        <label><input type="checkbox" name="needs[]" value="mic_wireless"> Mic Wireless</label>
                        <label><input type="checkbox" name="needs[]" value="lighting"> Lighting</label>
                        <label><input type="checkbox" name="needs[]" value="multimedia"> Multimedia / Proyektor</label>
                        <label><input type="checkbox" name="needs[]" value="documentation"> Dokumentasi</label>
                        <label><input type="checkbox" name="needs[]" value="stage"> Panggung / Setting Layout</label>
                        <label><input type="checkbox" name="needs[]" value="consumption"> Konsumsi</label>
                    </div>
                </div>

                <div class="subsection-title">Penanggung Jawab & Pendamping</div>
                <div class="grid-2">
                    <div class="form-group">
                        <label for="pic_name">Nama PIC Kegiatan <span class="required">*</span></label>
                        <input type="text" id="pic_name" name="pic_name"
                               placeholder="Nama ketua panitia / koordinator kegiatan">
                    </div>
                    <div class="form-group">
                        <label for="pic_contact">Kontak PIC (WA)</label>
                        <input type="text" id="pic_contact" name="pic_contact"
                               placeholder="Contoh: 08xxxxxxxxxx">
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="advisor_name">Nama Guru Pendamping</label>
                        <input type="text" id="advisor_name" name="advisor_name"
                               placeholder="Contoh: Ibu Ancila, Pak Yohanes">
                    </div>
                    <div class="form-group">
                        <label for="num_students">Perkiraan Jumlah Peserta</label>
                        <input type="number" id="num_students" name="num_students" min="1"
                               placeholder="Contoh: 30">
                    </div>
                </div>

                <div class="form-group">
                    <label for="guest_info">Informasi Tamu (jika ada)</label>
                    <textarea id="guest_info" name="guest_info" rows="2"
                              placeholder="Tuliskan jika ada tamu dari luar sekolah, instansi mitra, atau orang tua."></textarea>
                </div>

                <div class="form-group">
                    <label for="logistic_notes">Catatan khusus untuk Kesiswaan / Logistik</label>
                    <textarea id="logistic_notes" name="logistic_notes" rows="2"
                              placeholder="Contoh: perlu setting kursi teater, butuh listrik tambahan, dsb."></textarea>
                </div>

                <div class="step-actions">
                    <button type="button" class="btn-secondary" onclick="prevStep()">Previous</button>
                    <button type="button" class="btn-primary" onclick="nextStep()">Next</button>
                </div>
            </div>

            <!-- STEP 3: RESOURCES -->
            <div class="form-step" data-step="3">
                <div class="step-title">Resources & Documents</div>
                <p class="step-intro">
                    Lampirkan informasi dokumen pendukung kegiatan. Untuk versi demo ini, kamu cukup mengisi link drive / keterangan file.
                </p>

                <div class="form-group">
                    <label for="proposal_link">Link Proposal / TOR</label>
                    <input type="text" id="proposal_link" name="proposal_link"
                           placeholder="Link Google Drive / dokumen proposal">
                </div>

                <div class="form-group">
                    <label for="rundown_link">Link Rundown / Susunan Acara</label>
                    <input type="text" id="rundown_link" name="rundown_link"
                           placeholder="Link Google Drive rundown acara">
                </div>

                <div class="form-group">
                    <label for="poster_link">Link Poster / Materi Publikasi</label>
                    <input type="text" id="poster_link" name="poster_link"
                           placeholder="Jika ada poster, masukkan link-nya di sini">
                </div>

                <div class="form-group">
                    <label for="extra_files">Keterangan Dokumen Lain (opsional)</label>
                    <textarea id="extra_files" name="extra_files" rows="2"
                              placeholder="Contoh: daftar peserta, surat undangan, atau dokumen pendukung lain."></textarea>
                </div>

                <div class="step-actions">
                    <button type="button" class="btn-secondary" onclick="prevStep()">Previous</button>
                    <button type="button" class="btn-primary" onclick="nextStep()">Next</button>
                </div>
            </div>

            <!-- STEP 4: TERMS -->
            <div class="form-step" data-step="4">
                <div class="step-title">Terms & Conditions</div>
                <p class="step-intro">
                    Berikut adalah draft ketentuan umum penggunaan fasilitas dan pelaksanaan kegiatan melalui Pradita ACT.
                    Nanti kamu bisa sesuaikan dengan kebijakan resmi dari Wakasek Kesiswaan (Pak Yo).
                </p>

                <div class="terms-box">
                    <p><strong>Ketentuan Umum Pradita ACT:</strong></p>
                    <ol>
                        <li>
                            Seluruh kegiatan yang diajukan melalui sistem ini wajib sesuai dengan visi, misi, 
                            dan tata tertib SMA Pradita Dirgantara.
                        </li>
                        <li>
                            Penggunaan fasilitas sekolah (ruang kelas, auditorium, lapangan, dan lainnya) 
                            hanya diperbolehkan setelah mendapatkan status <strong>Approved</strong> dari pihak yang berwenang.
                        </li>
                        <li>
                            Penanggung jawab kegiatan (PIC) berkewajiban menjaga keamanan, ketertiban, dan kebersihan area yang digunakan.
                        </li>
                        <li>
                            Jika ada perubahan jadwal, lokasi, atau bentuk kegiatan, pengaju wajib memperbarui informasi 
                            melalui kesiswaan atau mekanisme yang ditentukan.
                        </li>
                        <li>
                            Seluruh dokumentasi dan publikasi kegiatan harus tetap menjaga nama baik sekolah 
                            dan mengikuti etika media sosial yang berlaku.
                        </li>
                        <li>
                            Kegiatan yang melibatkan pihak eksternal (tamu dari luar sekolah) wajib dikomunikasikan 
                            terlebih dahulu dengan pihak kesiswaan.
                        </li>
                    </ol>
                    <p style="margin-top: 8px; font-size: 12px; color:#6b7280;">
                        *Catatan: Isi ketentuan ini masih bersifat draft dan dapat disesuaikan dengan kebijakan resmi Wakasek Kesiswaan.
                    </p>
                </div>

                <div class="form-group" style="margin-top: 14px;">
                    <label>
                        <input type="checkbox" name="agree_terms" value="yes" required>
                        Saya telah membaca dan menyetujui ketentuan di atas.
                    </label>
                </div>

                <div class="step-actions">
                    <button type="button" class="btn-secondary" onclick="prevStep()">Previous</button>
                    <button type="button" class="btn-primary" onclick="nextStep()">Next</button>
                </div>
            </div>

            <!-- STEP 5: REVIEW & SUBMIT -->
            <div class="form-step" data-step="5">
                <div class="step-title">Review & Submit</div>
                <p class="step-intro">
                    Cek kembali ringkasan pengajuanmu. Jika sudah sesuai, klik <strong>Submit Request</strong>.
                </p>

                <div class="review-box">
                    <h3>Ringkasan Kegiatan</h3>
                    <ul>
                        <li><strong>Nama Kegiatan:</strong> <span id="review_title">-</span></li>
                        <li><strong>Jenis Kegiatan:</strong> <span id="review_type">-</span></li>
                        <li><strong>Tanggal:</strong> <span id="review_dates">-</span></li>
                        <li><strong>Lokasi:</strong> <span id="review_venue">-</span></li>
                        <li><strong>Penyelenggara:</strong> <span id="review_organizer">-</span></li>
                        <li><strong>PIC:</strong> <span id="review_pic">-</span></li>
                    </ul>

                    <h3 style="margin-top: 16px;">Catatan Tambahan</h3>
                    <p id="review_notes" class="review-notes">Akan terisi berdasarkan form yang kamu input.</p>
                </div>

                <div class="step-actions">
                    <button type="button" class="btn-secondary" onclick="prevStep()">Previous</button>
                    <button type="submit" class="btn-primary">Submit Request</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
// ==== Multi-step logic ====
let currentStep = 1;
const totalSteps = 5;

function showStep(step) {
    const steps = document.querySelectorAll('.form-step');
    const bullets = document.querySelectorAll('.act-step');

    steps.forEach(s => {
        s.classList.toggle('active', Number(s.dataset.step) === step);
    });

    bullets.forEach(b => {
        const s = Number(b.dataset.step);
        b.classList.toggle('active', s === step);
    });

    document.getElementById('step').value = step;

    // Update review section kalau di step 5
    if (step === 5) {
        updateReview();
    }
}

function nextStep() {
    if (currentStep < totalSteps) {
        currentStep++;
        showStep(currentStep);
    }
}

function prevStep() {
    if (currentStep > 1) {
        currentStep--;
        showStep(currentStep);
    }
}

function updateReview() {
    const getVal = id => document.getElementById(id)?.value || "";

    const title = getVal('event_title');
    const type  = document.getElementById('event_type')?.options[
        document.getElementById('event_type').selectedIndex
    ]?.text || "";

    const dateStart = getVal('date_start');
    const dateEnd   = getVal('date_end');
    const venue     = getVal('venue');
    const organizer = getVal('organizer');
    const pic       = getVal('pic_name') || "-";

    const notes = [];

    const desc = getVal('description');
    if (desc) notes.push("Deskripsi: " + desc);

    const logistic = getVal('logistic_notes');
    if (logistic) notes.push("Catatan logistik: " + logistic);

    const guest = getVal('guest_info');
    if (guest) notes.push("Tamu: " + guest);

    const proposal = getVal('proposal_link');
    const rundown  = getVal('rundown_link');
    const poster   = getVal('poster_link');

    if (proposal) notes.push("Proposal: " + proposal);
    if (rundown)  notes.push("Rundown: " + rundown);
    if (poster)   notes.push("Poster: " + poster);

    document.getElementById('review_title').textContent = title || "-";
    document.getElementById('review_type').textContent  = type || "-";
    document.getElementById('review_dates').textContent = dateStart
        ? (dateEnd ? `${dateStart} s/d ${dateEnd}` : dateStart)
        : "-";
    document.getElementById('review_venue').textContent = venue || "-";
    document.getElementById('review_organizer').textContent = organizer || "-";
    document.getElementById('review_pic').textContent = pic || "-";

    document.getElementById('review_notes').textContent =
        notes.length ? notes.join(" | ") : "Tidak ada catatan tambahan.";
}

// Inisialisasi awal
showStep(currentStep);
</script>

</body>
</html>
