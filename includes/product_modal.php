<!-- S-03: Modal Pratinjau Cepat Produk (Reusable) -->
<div id="detail-modal" hidden role="dialog" aria-modal="true" aria-labelledby="modal-title" class="modal-backdrop">
  <div class="modal-dialog modal-dialog-lg">
    <div class="modal-product-grid">
      <div class="modal-product-img">
        <img id="modal-img" src="<?= e(base_url('assets/img/placeholder.svg')) ?>" alt="">
      </div>
      <div class="card-pad flex flex-col gap-md">
        <div class="flex items-start justify-between gap-sm">
          <span id="modal-cat" class="badge"></span>
          <button type="button" data-modal-close="detail-modal" aria-label="Tutup detail produk" class="icon-btn">
            <?= icon('close', 'icon-md') ?>
          </button>
        </div>
        <div>
          <h3 id="modal-title" class="t-headline-md"></h3>
          <p id="modal-umkm" class="t-label-md t-muted mt-xs m-0"></p>
        </div>
        <p id="modal-price" class="t-headline-md t-primary tabular m-0"></p>
        <p id="modal-desc" class="t-body-md t-muted flex-1 m-0"></p>
        <div class="wa-preview">
          <div class="flex items-start gap-xs">
            <?= icon('location', 'icon-sm t-primary shrink-0') ?>
            <div>
              <span class="t-label-md" style="display:block;">Lokasi Produsen</span>
              <span id="modal-loc" class="t-body-md t-muted"></span>
            </div>
          </div>
          <div class="flex items-center gap-xs t-muted mt-xs" style="font-size:0.875rem;">
            <?= icon('clock', 'icon-sm shrink-0') ?>
            <span id="modal-hours"></span>
          </div>
        </div>
        <div class="flex flex-col gap-sm">
          <a id="modal-wa" href="#" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-lg btn-block">
            <?= icon('chat', 'icon-md') ?>
            <span>Pesan lewat WA</span>
          </a>
          <a id="modal-detail-link" href="#" class="btn btn-outline btn-block">Lihat Halaman Detail Lengkap</a>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
function openQuickModal(p) {
  document.getElementById('modal-img').src = p.img;
  document.getElementById('modal-img').alt = p.name + ' oleh ' + p.umkm;
  document.getElementById('modal-cat').textContent = p.category;
  document.getElementById('modal-title').textContent = p.name;
  document.getElementById('modal-umkm').textContent = p.umkm;
  document.getElementById('modal-price').textContent = p.price;
  document.getElementById('modal-desc').textContent = p.desc;
  document.getElementById('modal-loc').textContent = p.loc;
  document.getElementById('modal-hours').textContent = 'Jam layanan: ' + (p.hours || '07.00 – 20.00 WIB');
  document.getElementById('modal-detail-link').href = p.detailUrl;
  const waBtn = document.getElementById('modal-wa');
  if (p.waUrl) {
    waBtn.href = p.waUrl;
    waBtn.hidden = false;
  } else {
    waBtn.hidden = true;
  }
  JajanKu.openModal('detail-modal');
}
</script>
