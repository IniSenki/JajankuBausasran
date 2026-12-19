<?php
/**
 * Halaman Chatbot Knowledge Base — JajanKu Bausasran
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
$pdo = get_db();

$kbCount = (int) $pdo->query("
    SELECT COUNT(*)
    FROM knowledge_entries k
    LEFT JOIN umkm_profiles m ON m.id = k.umkm_id
    LEFT JOIN users u ON u.id = m.user_id
    WHERE k.is_active = 1 AND k.verification_status = 'approved'
      AND (k.umkm_id IS NULL OR u.is_active = 1)
")->fetchColumn();

$geminiEnabled = trim((string) (app_config()['gemini_api_key'] ?? '')) !== '';
$csrf = csrf_token();
$apiUrl = base_url('modules/chatbot/api.php');

$pageTitle = 'Chatbot & Knowledge Base — JajanKu Bausasran';
$activeNav = 'chatbot';
require __DIR__ . '/includes/header.php';
?>

<main id="main-content" class="main-content container section flex flex-col gap-lg">
  <!-- Header & Mode Status -->
  <section class="flex flex-wrap items-center justify-between gap-base" style="border-bottom:1px solid var(--outline-variant);padding-bottom:1rem;">
    <div class="flex flex-col gap-xs">
      <h1 class="t-headline-lg">Asisten Informasi UMKM Bausasran</h1>
      <p class="t-body-md t-muted max-prose">
        Tanyakan seputar profil kelurahan, cara pemesanan lewat WhatsApp, fitur aksesibilitas, atau rekomendasi produk warga.
      </p>
    </div>

    <div class="flex flex-wrap items-center gap-sm shrink-0">
      <?php if ($geminiEnabled): ?>
        <span class="badge badge-pill badge-success" style="padding:0.5rem 1rem;">
          <?= icon('spark', 'icon-sm') ?>
          <span>Mode AI Grounded (Gemini API Aktif)</span>
        </span>
      <?php else: ?>
        <span class="badge badge-pill" style="padding:0.5rem 1rem;">
          <?= icon('book', 'icon-sm') ?>
          <span>Mode Knowledge Base (Default)</span>
        </span>
      <?php endif; ?>
    </div>
  </section>

  <!-- Official Disclaimer -->
  <div role="note" class="alert alert-info items-center justify-between flex-wrap">
    <div class="flex items-start gap-sm flex-1" style="min-width:240px;">
      <?= icon('info', 'icon-md t-primary shrink-0') ?>
      <p class="t-body-md m-0">
        Jawaban merujuk pada <strong><?= $kbCount ?> entri Knowledge Base resmi Kelurahan Bausasran</strong> yang aktif. Untuk kepastian stok harian &amp; transaksi, tekan tombol <strong>Pesan lewat WA</strong>.
      </p>
    </div>
    <a href="<?= e(base_url('catalog.php')) ?>" class="btn btn-outline btn-sm shrink-0">
      <?= icon('grid', 'icon-sm') ?>
      <span>Lihat Katalog</span>
    </a>
  </div>

  <!-- Main Workspace Grid -->
  <div class="chat-grid">
    <!-- Chat Column -->
    <section aria-label="Percakapan Chatbot" class="chat-box">
      <div class="chat-notice">
        <?= icon('shield_lock', 'icon-sm') ?>
        <span>
          <?= $geminiEnabled
              ? 'Gemini Grounded aktif di server dengan pembatasan fakta Knowledge Base.'
              : 'Berjalan pada Mode Knowledge Base lokal dari database (aman tanpa API key di browser).' ?>
        </span>
      </div>

      <div id="chat-messages" aria-live="polite" class="chat-thread">
        <div class="chat-msg">
          <div class="chat-avatar"><?= icon('smart_toy', 'icon-md') ?></div>
          <div class="flex flex-col gap-xs">
            <div class="flex flex-wrap items-center gap-sm">
              <span class="t-title-md">Asisten Bausasran</span>
              <span class="badge">Knowledge Base</span>
            </div>
            <div class="chat-bubble">
              <p class="t-body-md m-0">
                Sugeng rawuh! Saya asisten informasi UMKM Kelurahan Bausasran. Anda bisa bertanya tentang cara pemesanan lewat WhatsApp, daftar kategori produk, lokasi kelurahan, atau produk seperti Wedang Uwuh, Nasi Gudeg, dan Klepon.
              </p>
            </div>
          </div>
        </div>
      </div>

      <div id="privacy-alert" hidden role="alert" class="alert alert-danger" style="margin:0 1rem 0.75rem;">
        <?= icon('shield_lock', 'icon-md shrink-0') ?>
        <span>Demi keamanan data pribadi, mohon jangan kirimkan NIK, nomor PIN, kode OTP, kata sandi, atau alamat rumah pribadi di kolom chat ini.</span>
      </div>

      <form id="chat-form" class="chat-input-bar">
        <label for="chat-input" class="sr-only">Tulis pertanyaan Anda</label>
        <input id="chat-input" type="text" maxlength="400" class="form-control flex-1" placeholder="Tulis pertanyaan Anda (misal: cara pesan atau rekomendasi wedang)...">
        <button id="chat-submit" type="submit" class="btn btn-primary btn-lg shrink-0">
          <?= icon('send', 'icon-sm') ?>
          <span>Kirim</span>
        </button>
      </form>
    </section>

    <!-- Sidebar Quick Prompts & KB Scope -->
    <aside class="flex flex-col gap-base">
      <div class="card card-pad card-pad-lg flex flex-col gap-md">
        <h2 class="t-title-lg">Pertanyaan Cepat</h2>
        <p class="t-body-md t-muted m-0">Pilih topik di bawah ini untuk langsung melihat jawaban dari Knowledge Base resmi.</p>
        <div class="flex flex-col gap-sm">
          <button type="button" data-prompt="Bagaimana cara pesan produk lewat WhatsApp?" class="quick-prompt btn btn-outline btn-block" style="justify-content:flex-start;white-space:normal;text-align:left;">Cara pesan lewat WhatsApp</button>
          <button type="button" data-prompt="Apa saja kategori produk UMKM Bausasran?" class="quick-prompt btn btn-outline btn-block" style="justify-content:flex-start;white-space:normal;text-align:left;">Kategori produk yang tersedia</button>
          <button type="button" data-prompt="Di mana lokasi Kantor Kelurahan Bausasran?" class="quick-prompt btn btn-outline btn-block" style="justify-content:flex-start;white-space:normal;text-align:left;">Profil &amp; lokasi Kelurahan Bausasran</button>
          <button type="button" data-prompt="Rekomendasi Wedang Uwuh minuman tradisional hangat" class="quick-prompt btn btn-outline btn-block" style="justify-content:flex-start;white-space:normal;text-align:left;">Rekomendasi minuman hangat</button>
          <button type="button" data-prompt="Bagaimana cara memperbesar ukuran huruf dan dark mode?" class="quick-prompt btn btn-outline btn-block" style="justify-content:flex-start;white-space:normal;text-align:left;">Cara atur ukuran teks &amp; dark mode</button>
        </div>
      </div>

      <div class="card-soft card-pad card-pad-lg flex flex-col gap-sm">
        <div class="flex items-center gap-sm">
          <?= icon('folder', 'icon-md t-primary') ?>
          <h3 class="t-title-md">Cakupan Knowledge Base</h3>
        </div>
        <ul class="t-body-md t-muted m-0" style="padding-left:1.2rem;display:flex;flex-direction:column;gap:0.35rem;">
          <li>Profil Kelurahan &amp; alamat layanan</li>
          <li>Aturan pemesanan langsung via WhatsApp</li>
          <li>Daftar &amp; harga 15+ produk UMKM aktif</li>
          <li>Panduan aksesibilitas ramah lansia</li>
          <li>Panduan Dashboard Admin UMKM &amp; Kelurahan</li>
        </ul>
      </div>
    </aside>
  </div>
</main>

<?php
$extraScripts = '<script>
(function(){
  const API_URL = ' . json_encode($apiUrl) . ';
  const CSRF = ' . json_encode($csrf) . ';
  const thread = document.getElementById("chat-messages");
  const form = document.getElementById("chat-form");
  const input = document.getElementById("chat-input");
  const submitBtn = document.getElementById("chat-submit");
  const privacyAlert = document.getElementById("privacy-alert");

  function scrollBottom() { thread.scrollTop = thread.scrollHeight; }

  function escapeText(str) {
    const d = document.createElement("div");
    d.textContent = str;
    return d.innerHTML;
  }

  function addUserMessage(text) {
    const wrap = document.createElement("div");
    wrap.className = "chat-msg chat-msg-user";
    wrap.innerHTML = `<div class="chat-bubble"><p class="t-body-md m-0"></p></div>`;
    wrap.querySelector("p").textContent = text;
    thread.appendChild(wrap);
    scrollBottom();
  }

  function addBotMessage(text, source, links) {
    const wrap = document.createElement("div");
    wrap.className = "chat-msg";
    let linksHtml = "";
    if (Array.isArray(links) && links.length > 0) {
      linksHtml = `<div class="flex flex-wrap gap-sm mt-xs">` + links.map((l) => {
        const cls = l.type === "wa" ? "btn btn-secondary btn-sm" : "btn btn-outline btn-sm";
        const target = l.type === "wa" ? ` target="_blank" rel="noopener noreferrer"` : "";
        return `<a href="${escapeText(l.href)}" class="${cls}"${target}>${escapeText(l.label)}</a>`;
      }).join("") + `</div>`;
    }
    wrap.innerHTML = `
      <div class="chat-avatar" aria-hidden="true">
        <svg class="icon icon-md" viewBox="0 0 24 24"><rect x="4" y="8" width="16" height="12" rx="3" stroke="currentColor" stroke-width="2" fill="none"/><path d="M12 4v4M9 14h.01M15 14h.01M2 13h2M20 13h2M9 17h6" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/></svg>
      </div>
      <div class="flex flex-col gap-xs">
        <div class="flex flex-wrap items-center gap-sm">
          <span class="t-title-md">Asisten Bausasran</span>
          <span class="badge">${escapeText(source || "Knowledge Base")}</span>
        </div>
        <div class="chat-bubble">
          <p class="t-body-md m-0" style="white-space:pre-line;"></p>
          ${linksHtml}
        </div>
      </div>
    `;
    wrap.querySelector("p").textContent = text;
    thread.appendChild(wrap);
    scrollBottom();
  }

  async function sendQuestion(raw) {
    const q = raw.trim();
    if (!q) return;

    // Quick client-side privacy guard before hitting network
    if (/\\b\\d{16}\\b/.test(q) || /\\b(nik|otp|pin|password|sandi|ktp)\\b/i.test(q)) {
      privacyAlert.hidden = false;
      return;
    }

    privacyAlert.hidden = true;
    addUserMessage(q);
    input.value = "";
    submitBtn.disabled = true;

    try {
      const res = await fetch(API_URL, {
        method: "POST",
        headers: { "Content-Type": "application/json", "X-CSRF-Token": CSRF },
        body: JSON.stringify({ question: q, csrf_token: CSRF })
      });
      const data = await res.json();
      if (!data.ok) {
        addBotMessage(data.error || "Terjadi kesalahan saat memproses pertanyaan.", "Peringatan", []);
      } else if (data.blocked) {
        privacyAlert.hidden = false;
        addBotMessage(data.reply, data.source, []);
      } else {
        addBotMessage(data.reply, data.source, data.links || []);
      }
    } catch (err) {
      addBotMessage("Tidak dapat terhubung ke server saat ini. Pastikan XAMPP Apache & MySQL sedang aktif.", "Gangguan Koneksi", []);
    } finally {
      submitBtn.disabled = false;
      input.focus();
    }
  }

  form.addEventListener("submit", (e) => {
    e.preventDefault();
    sendQuestion(input.value);
  });

  document.querySelectorAll(".quick-prompt").forEach((btn) => {
    btn.addEventListener("click", () => sendQuestion(btn.getAttribute("data-prompt")));
  });
})();
</script>';
require __DIR__ . '/includes/footer.php';
?>
