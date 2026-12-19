/**
 * Studio Poster UMKM — JajanKu Bausasran (Opsi A: Hybrid AI Teks + HTML5 Canvas)
 * Mendukung 2 mode:
 *   1. Poster Produk (memilih 1 produk spesifik)
 *   2. Poster Profil Usaha (nama usaha, lokasi, jam operasional, nomor WA — tanpa wajib pilih produk)
 */
(function () {
  "use strict";

  const cfg = window.POSTER_STUDIO_CONFIG;
  if (!cfg) return;

  const canvas = document.getElementById("poster-canvas");
  const ctx = canvas.getContext("2d");

  const typeProfileBtn = document.getElementById("ps-type-profile");
  const typeProductBtn = document.getElementById("ps-type-product");
  const modeHint = document.getElementById("ps-mode-hint");
  const previewTitle = document.getElementById("ps-preview-title");

  const productSelect = document.getElementById("ps-product");
  const galleryPickerWrap = document.getElementById("ps-gallery-picker-wrap");
  const galleryHint = document.getElementById("ps-gallery-hint");
  const promptInput = document.getElementById("ps-prompt");
  const aspectSelect = document.getElementById("ps-aspect");
  const layoutSelect = document.getElementById("ps-layout");
  const genBtn = document.getElementById("ps-generate-btn");
  const dlBtn = document.getElementById("ps-download-btn");
  const copyBtn = document.getElementById("ps-copy-caption-btn");
  const statusEl = document.getElementById("ps-status");
  const captionEl = document.getElementById("ps-caption");

  const badgeInput = document.getElementById("ps-badge");
  const headlineInput = document.getElementById("ps-headline");
  const subInput = document.getElementById("ps-subheadline");
  const ctaInput = document.getElementById("ps-cta");

  const colBg = document.getElementById("ps-col-bg");
  const colPrimary = document.getElementById("ps-col-primary");
  const colAccent = document.getElementById("ps-col-accent");
  const colText = document.getElementById("ps-col-text");

  const state = {
    posterType: cfg.products && cfg.products.length > 0 ? "product" : "profile",
    product: (cfg.products && cfg.products[0]) || null,
    profile: cfg.profile || null,
    selectedPhotoIds: [],
    imgCache: {},
    renderToken: 0,
  };

  function getDimensions(aspect) {
    if (aspect === "4:5") return { w: 1080, h: 1350 };
    if (aspect === "9:16") return { w: 1080, h: 1920 };
    return { w: 1080, h: 1080 };
  }

  function hexToRgba(hex, alpha) {
    const clean = (hex || "#000000").replace("#", "");
    if (clean.length !== 6) return `rgba(0,0,0,${alpha})`;
    const r = parseInt(clean.slice(0, 2), 16);
    const g = parseInt(clean.slice(2, 4), 16);
    const b = parseInt(clean.slice(4, 6), 16);
    return `rgba(${r},${g},${b},${alpha})`;
  }

  function getContrastText(hex) {
    const clean = (hex || "#000000").replace("#", "");
    if (clean.length !== 6) return "#FFFFFF";
    const r = parseInt(clean.slice(0, 2), 16);
    const g = parseInt(clean.slice(2, 4), 16);
    const b = parseInt(clean.slice(4, 6), 16);
    const lum = (0.299 * r + 0.587 * g + 0.114 * b) / 255;
    return lum > 0.62 ? "#1F1613" : "#FFFFFF";
  }

  function roundRect(c, x, y, w, h, r) {
    const radius = Math.min(r, w / 2, h / 2);
    c.beginPath();
    c.moveTo(x + radius, y);
    c.arcTo(x + w, y, x + w, y + h, radius);
    c.arcTo(x + w, y + h, x, y + h, radius);
    c.arcTo(x, y + h, x, y, radius);
    c.arcTo(x, y, x + w, y, radius);
    c.closePath();
  }

  function drawCoverImage(c, img, x, y, w, h, radius) {
    c.save();
    roundRect(c, x, y, w, h, radius);
    c.clip();
    const iw = img.naturalWidth || img.width || 4;
    const ih = img.naturalHeight || img.height || 3;
    const scale = Math.max(w / iw, h / ih);
    const sw = w / scale;
    const sh = h / scale;
    const sx = (iw - sw) / 2;
    const sy = (ih - sh) / 2;
    c.drawImage(img, sx, sy, sw, sh, x, y, w, h);
    c.restore();
  }

  function wrapText(c, text, maxWidth, maxLines) {
    const words = (text || "").trim().split(/\s+/).filter(Boolean);
    const lines = [];
    let current = "";
    for (let i = 0; i < words.length; i++) {
      const test = current ? current + " " + words[i] : words[i];
      if (c.measureText(test).width > maxWidth && current) {
        lines.push(current);
        current = words[i];
        if (maxLines && lines.length === maxLines - 1) {
          const rest = words.slice(i).join(" ");
          let truncated = rest;
          while (c.measureText(truncated + "…").width > maxWidth && truncated.length > 3) {
            truncated = truncated.slice(0, -1);
          }
          lines.push(truncated === rest ? rest : truncated.trim() + "…");
          return lines;
        }
      } else {
        current = test;
      }
    }
    if (current) lines.push(current);
    return lines;
  }

  function drawPill(c, text, x, y, opts) {
    c.save();
    c.font = opts.font || "700 24px 'Plus Jakarta Sans', system-ui, sans-serif";
    const padX = opts.padX || 26;
    const h = opts.h || 50;
    const tw = c.measureText(text).width;
    const w = tw + padX * 2;
    const startX = opts.align === "center" ? x - w / 2 : (opts.align === "right" ? x - w : x);
    roundRect(c, startX, y, w, h, h / 2);
    c.fillStyle = opts.bg;
    c.fill();
    c.fillStyle = opts.color;
    c.textBaseline = "middle";
    c.textAlign = "center";
    c.fillText(text, startX + w / 2, y + h / 2 + 1);
    c.restore();
    return w;
  }

  // Mini vector icons for crisp info rows on Profile Poster
  function drawPinIcon(c, cx, cy, r, color) {
    c.save();
    c.strokeStyle = color;
    c.fillStyle = color;
    c.lineWidth = 3;
    c.beginPath();
    c.arc(cx, cy - r * 0.18, r * 0.62, Math.PI, 0, false);
    c.lineTo(cx, cy + r * 0.92);
    c.closePath();
    c.stroke();
    c.beginPath();
    c.arc(cx, cy - r * 0.18, r * 0.22, 0, Math.PI * 2);
    c.fill();
    c.restore();
  }

  function drawClockIcon(c, cx, cy, r, color) {
    c.save();
    c.strokeStyle = color;
    c.lineWidth = 3;
    c.beginPath();
    c.arc(cx, cy, r * 0.78, 0, Math.PI * 2);
    c.stroke();
    c.beginPath();
    c.moveTo(cx, cy - r * 0.42);
    c.lineTo(cx, cy);
    c.lineTo(cx + r * 0.34, cy + r * 0.2);
    c.stroke();
    c.restore();
  }

  function drawChatIcon(c, cx, cy, r, color) {
    c.save();
    c.strokeStyle = color;
    c.lineWidth = 3;
    c.beginPath();
    c.arc(cx, cy - r * 0.05, r * 0.75, 0.3, Math.PI * 2 - 0.5, false);
    c.lineTo(cx - r * 0.7, cy + r * 0.75);
    c.closePath();
    c.stroke();
    c.restore();
  }

  function loadImage(src) {
    if (!src) return Promise.resolve(null);
    if (state.imgCache[src]) return Promise.resolve(state.imgCache[src]);
    return new Promise((resolve) => {
      const img = new Image();
      try {
        const u = new URL(src, window.location.href);
        if (u.origin !== window.location.origin && window.location.protocol !== "file:") {
          img.crossOrigin = "anonymous";
        }
      } catch (e) {}
      img.onload = () => {
        state.imgCache[src] = img;
        resolve(img);
      };
      img.onerror = () => resolve(null);
      img.src = src;
    });
  }

  function drawInfoRow(c, iconType, label, value, x, y, w, primary, textCol, muted) {
    const iconBox = 54;
    roundRect(c, x, y, iconBox, iconBox, 14);
    c.fillStyle = hexToRgba(primary, 0.12);
    c.fill();

    const icx = x + iconBox / 2;
    const icy = y + iconBox / 2;
    if (iconType === "loc") drawPinIcon(c, icx, icy, 14, primary);
    else if (iconType === "clock") drawClockIcon(c, icx, icy, 14, primary);
    else drawChatIcon(c, icx, icy, 14, primary);

    c.textAlign = "left";
    c.fillStyle = muted;
    c.font = "600 18px 'Plus Jakarta Sans', system-ui, sans-serif";
    c.fillText(label.toUpperCase(), x + iconBox + 18, y + 18);

    c.fillStyle = textCol;
    c.font = "700 24px 'Plus Jakarta Sans', system-ui, sans-serif";
    const lines = wrapText(c, value, w - iconBox - 20, 2);
    lines.forEach((ln, idx) => {
      c.fillText(ln, x + iconBox + 18, y + 48 + idx * 30);
    });
    return Math.max(iconBox, 48 + (lines.length - 1) * 30) + 18;
  }

  function drawStorePlaceholder(c, x, y, w, h, radius, primary, umkmName) {
    roundRect(c, x, y, w, h, radius);
    c.fillStyle = hexToRgba(primary, 0.11);
    c.fill();
    c.lineWidth = 2;
    c.strokeStyle = hexToRgba(primary, 0.25);
    c.stroke();

    const initials = (umkmName || "UM")
      .split(/\s+/)
      .filter(Boolean)
      .slice(0, 2)
      .map((s) => s[0].toUpperCase())
      .join("");
    const cx = x + w / 2;
    const cy = y + h / 2 - 14;
    c.fillStyle = primary;
    c.beginPath();
    c.arc(cx, cy, Math.min(w, h) * 0.22, 0, Math.PI * 2);
    c.fill();
    c.fillStyle = getContrastText(primary);
    c.font = "700 44px 'Lora', Georgia, serif";
    c.textAlign = "center";
    c.textBaseline = "middle";
    c.fillText(initials || "JB", cx, cy + 2);
    c.textBaseline = "alphabetic";
    c.fillStyle = primary;
    c.font = "700 22px 'Plus Jakarta Sans', system-ui, sans-serif";
    c.fillText("UMKM Terdaftar Kelurahan Bausasran", cx, cy + Math.min(w, h) * 0.22 + 38);
  }

  async function renderProfilePoster(myToken, w, h, layout, bg, primary, accent, textCol, isDarkBg, surface, muted, badge, headline, subheadline, ctaText) {
    const prof = state.profile;
    if (!prof) return;

    const gallery = Array.isArray(prof.gallery_photos) ? prof.gallery_photos : [];
    const featured = Array.isArray(prof.featured_products) ? prof.featured_products : [];
    let visualSources = [];
    if (state.selectedPhotoIds.length > 0 && gallery.length > 0) {
      state.selectedPhotoIds.forEach((id) => {
        const found = gallery.find((g) => Number(g.id) === Number(id));
        if (found) visualSources.push(found);
      });
    } else if (gallery.length > 0) {
      visualSources = gallery.slice(0, 3);
    } else {
      visualSources = featured.slice(0, 3);
    }

    const loadedImgs = [];
    for (let i = 0; i < Math.min(3, visualSources.length); i++) {
      const im = await loadImage(visualSources[i].photo_url);
      if (im) loadedImgs.push({ img: im, item: visualSources[i] });
    }
    if (myToken !== state.renderToken) return;

    const pad = 60;
    const contentW = w - pad * 2;
    const isTall = h >= 1350;
    const isStory = h >= 1900;
    const rwText = prof.rw_area ? `  •  ${prof.rw_area}` : "";

    if (layout === "bold") {
      const bannerH = isStory ? 340 : (isTall ? 270 : 230);
      ctx.fillStyle = primary;
      ctx.fillRect(0, 0, w, bannerH);

      ctx.fillStyle = getContrastText(primary);
      ctx.textAlign = "center";
      ctx.font = "700 21px 'Plus Jakarta Sans', system-ui, sans-serif";
      ctx.fillText(badge, w / 2, isStory ? 84 : 62);

      ctx.font = "700 58px 'Lora', Georgia, serif";
      const nmLines = wrapText(ctx, prof.umkm_name, contentW, 2);
      nmLines.forEach((ln, idx) => {
        ctx.fillText(ln, w / 2, (isStory ? 168 : 132) + idx * 66);
      });

      ctx.font = "600 24px 'Plus Jakarta Sans', system-ui, sans-serif";
      ctx.fillStyle = hexToRgba(getContrastText(primary), 0.9);
      ctx.fillText(headline, w / 2, bannerH - (isStory ? 44 : 30));

      let y = bannerH + (isStory ? 60 : 38);
      const mediaH = isStory ? 580 : (isTall ? 410 : 310);
      if (loadedImgs.length >= 2) {
        const gap = 18;
        const count = Math.min(loadedImgs.length, 3);
        const tileW = (contentW - gap * (count - 1)) / count;
        loadedImgs.slice(0, count).forEach((entry, idx) => {
          drawCoverImage(ctx, entry.img, pad + idx * (tileW + gap), y, tileW, mediaH, 24);
        });
      } else if (loadedImgs.length === 1) {
        drawCoverImage(ctx, loadedImgs[0].img, pad, y, contentW, mediaH, 28);
      } else {
        drawStorePlaceholder(ctx, pad, y, contentW, mediaH, 28, primary, prof.umkm_name);
      }

      y += mediaH + (isStory ? 50 : 30);
      ctx.fillStyle = muted;
      ctx.textAlign = "center";
      ctx.font = "400 25px 'Plus Jakarta Sans', system-ui, sans-serif";
      wrapText(ctx, subheadline, contentW - 20, 2).forEach((ln) => {
        ctx.fillText(ln, w / 2, y);
        y += 35;
      });

      // Info Card (Lokasi, Jam, WA)
      const cardY = y + (isStory ? 34 : 18);
      const cardH = h - cardY - (isStory ? 72 : 44);
      roundRect(ctx, pad, cardY, contentW, cardH, 30);
      ctx.fillStyle = surface;
      ctx.fill();
      ctx.lineWidth = 2;
      ctx.strokeStyle = hexToRgba(primary, 0.22);
      ctx.stroke();

      let iy = cardY + (isStory ? 52 : 34);
      const ix = pad + 42;
      const iw = contentW - 84;
      iy += drawInfoRow(ctx, "loc", "Alamat / Lokasi", prof.location, ix, iy, iw, primary, textCol, muted);
      iy += (isStory ? 18 : 6);
      iy += drawInfoRow(ctx, "clock", "Jam Operasional", prof.operating_hours, ix, iy, iw, primary, textCol, muted);

      drawPill(ctx, `${ctaText}  •  ${prof.whatsapp_number}`, w / 2, cardY + cardH - (isStory ? 104 : 76), {
        bg: accent,
        color: getContrastText(accent),
        align: "center",
        font: "700 26px 'Plus Jakarta Sans', system-ui, sans-serif",
        h: 58,
        padX: 34,
      });

    } else if (layout === "warm_card") {
      const cardPad = 46;
      roundRect(ctx, cardPad, cardPad, w - cardPad * 2, h - cardPad * 2, 40);
      ctx.fillStyle = surface;
      ctx.fill();
      ctx.lineWidth = 2;
      ctx.strokeStyle = hexToRgba(primary, 0.16);
      ctx.stroke();

      const ix = cardPad + 48;
      const iw = w - (cardPad + 48) * 2;
      let y = cardPad + 56;

      drawPill(ctx, badge, ix, y, {
        bg: hexToRgba(primary, 0.12),
        color: primary,
        font: "700 20px 'Plus Jakarta Sans', system-ui, sans-serif",
        h: 44,
      });
      ctx.fillStyle = muted;
      ctx.font = "700 20px 'Plus Jakarta Sans', system-ui, sans-serif";
      ctx.textAlign = "right";
      ctx.fillText("JajanKu Bausasran" + rwText, ix + iw, y + 29);

      y += 96;
      ctx.fillStyle = textCol;
      ctx.textAlign = "left";
      ctx.font = "700 54px 'Lora', Georgia, serif";
      wrapText(ctx, prof.umkm_name, iw, 2).forEach((ln) => {
        ctx.fillText(ln, ix, y);
        y += 62;
      });

      y += 6;
      ctx.fillStyle = primary;
      ctx.font = "700 28px 'Plus Jakarta Sans', system-ui, sans-serif";
      ctx.fillText(headline, ix, y);
      y += 32;

      const mediaH = isStory ? 520 : (isTall ? 350 : 255);
      if (loadedImgs.length >= 2) {
        const gap = 16;
        const count = Math.min(loadedImgs.length, 3);
        const tileW = (iw - gap * (count - 1)) / count;
        loadedImgs.slice(0, count).forEach((entry, idx) => {
          drawCoverImage(ctx, entry.img, ix + idx * (tileW + gap), y, tileW, mediaH, 24);
        });
      } else if (loadedImgs.length === 1) {
        drawCoverImage(ctx, loadedImgs[0].img, ix, y, iw, mediaH, 26);
      } else {
        drawStorePlaceholder(ctx, ix, y, iw, mediaH, 26, primary, prof.umkm_name);
      }
      y += mediaH + (isStory ? 44 : 30);

      ctx.fillStyle = muted;
      ctx.font = "400 24px 'Plus Jakarta Sans', system-ui, sans-serif";
      wrapText(ctx, subheadline, iw, 2).forEach((ln) => {
        ctx.fillText(ln, ix, y);
        y += 34;
      });

      y += (isStory ? 34 : 18);
      y += drawInfoRow(ctx, "loc", "Alamat / Lokasi", prof.location, ix, y, iw, primary, textCol, muted);
      y += (isStory ? 12 : 4);
      y += drawInfoRow(ctx, "clock", "Jam Operasional", prof.operating_hours, ix, y, iw, primary, textCol, muted);
      y += (isStory ? 12 : 4);
      drawInfoRow(ctx, "chat", "WhatsApp Pemesanan", prof.whatsapp_number, ix, y, iw, accent, textCol, muted);

      drawPill(ctx, ctaText, ix + iw, h - cardPad - 102, {
        bg: accent,
        color: getContrastText(accent),
        align: "right",
        font: "700 23px 'Plus Jakarta Sans', system-ui, sans-serif",
        h: 56,
        padX: 28,
      });

    } else {
      // EDITORIAL PROFIL USAHA
      let y = isStory ? 92 : 60;
      ctx.fillStyle = primary;
      ctx.font = "700 23px 'Plus Jakarta Sans', system-ui, sans-serif";
      ctx.textAlign = "left";
      ctx.fillText("JAJANKU BAUSASRAN" + rwText, pad, y + 26);
      drawPill(ctx, badge, w - pad, y - 4, {
        bg: hexToRgba(accent, isDarkBg ? 0.25 : 0.14),
        color: accent,
        align: "right",
        font: "700 19px 'Plus Jakarta Sans', system-ui, sans-serif",
        h: 42,
        padX: 20,
      });

      y += isStory ? 115 : 88;
      ctx.fillStyle = textCol;
      ctx.textAlign = "left";
      ctx.font = "700 58px 'Lora', Georgia, serif";
      wrapText(ctx, prof.umkm_name, contentW, 2).forEach((ln) => {
        ctx.fillText(ln, pad, y);
        y += 66;
      });

      y += 4;
      ctx.fillStyle = primary;
      ctx.font = "700 28px 'Plus Jakarta Sans', system-ui, sans-serif";
      ctx.fillText(headline, pad, y);
      y += 38;

      ctx.fillStyle = muted;
      ctx.font = "400 24px 'Plus Jakarta Sans', system-ui, sans-serif";
      wrapText(ctx, subheadline, contentW, 2).forEach((ln) => {
        ctx.fillText(ln, pad, y);
        y += 34;
      });

      y += isStory ? 40 : 22;
      const mediaH = isStory ? 600 : (isTall ? 430 : 340);
      if (loadedImgs.length >= 2) {
        const gap = 16;
        const count = Math.min(loadedImgs.length, 3);
        const tileW = (contentW - gap * (count - 1)) / count;
        loadedImgs.slice(0, count).forEach((entry, idx) => {
          drawCoverImage(ctx, entry.img, pad + idx * (tileW + gap), y, tileW, mediaH, 26);
        });
      } else if (loadedImgs.length === 1) {
        drawCoverImage(ctx, loadedImgs[0].img, pad, y, contentW, mediaH, 28);
      } else {
        drawStorePlaceholder(ctx, pad, y, contentW, mediaH, 28, primary, prof.umkm_name);
      }

      // Structured Profile Card
      const cardH = isStory ? 430 : 320;
      const cardY = h - cardH - (isStory ? 84 : 46);
      roundRect(ctx, pad, cardY, contentW, cardH, 30);
      ctx.fillStyle = surface;
      ctx.fill();
      ctx.lineWidth = 2;
      ctx.strokeStyle = hexToRgba(primary, 0.22);
      ctx.stroke();

      let iy = cardY + (isStory ? 48 : 32);
      const ix = pad + 40;
      const iw = contentW - 80;
      iy += drawInfoRow(ctx, "loc", "Lokasi Usaha", prof.location, ix, iy, iw, primary, textCol, muted);
      iy += (isStory ? 18 : 6);
      iy += drawInfoRow(ctx, "clock", "Jam Operasional", prof.operating_hours, ix, iy, iw, primary, textCol, muted);

      drawPill(ctx, `${ctaText}  •  ${prof.whatsapp_number}`, ix, cardY + cardH - (isStory ? 96 : 74), {
        bg: accent,
        color: getContrastText(accent),
        font: "700 24px 'Plus Jakarta Sans', system-ui, sans-serif",
        h: 54,
        padX: 30,
      });
    }
  }

  async function renderPoster() {
    const myToken = ++state.renderToken;
    const aspect = aspectSelect.value;
    const layout = layoutSelect.value;
    const { w, h } = getDimensions(aspect);
    canvas.width = w;
    canvas.height = h;

    const bg = colBg.value || "#FFF3EE";
    const primary = colPrimary.value || "#973311";
    const accent = colAccent.value || "#1B6B45";
    const textCol = colText.value || "#241916";
    const isDarkBg = getContrastText(bg) === "#FFFFFF";
    const surface = isDarkBg ? "#2C1F1B" : "#FFFFFF";
    const muted = isDarkBg ? "#D8C2B9" : "#5B463E";

    const badge = (badgeInput.value || (state.posterType === "profile" ? "UMKM KELURAHAN BAUSASRAN" : "PROMO UMKM BAUSASRAN")).toUpperCase();
    const headline = headlineInput.value || (state.posterType === "profile" ? "Siap Melayani Anda!" : "Cita Rasa Asli Bausasran");
    const subheadline = subInput.value || "";
    const ctaText = ctaInput.value || (state.posterType === "profile" ? "Chat & Pesan via WA" : "Pesan lewat WhatsApp");

    // 1. Background + dekorasi lembut
    ctx.fillStyle = bg;
    ctx.fillRect(0, 0, w, h);

    ctx.save();
    ctx.fillStyle = hexToRgba(primary, isDarkBg ? 0.16 : 0.08);
    ctx.beginPath();
    ctx.arc(w * 0.92, h * 0.08, w * 0.34, 0, Math.PI * 2);
    ctx.fill();

    ctx.fillStyle = hexToRgba(accent, isDarkBg ? 0.14 : 0.08);
    ctx.beginPath();
    ctx.arc(w * 0.06, h * 0.92, w * 0.3, 0, Math.PI * 2);
    ctx.fill();
    ctx.restore();

    if (state.posterType === "profile") {
      await renderProfilePoster(myToken, w, h, layout, bg, primary, accent, textCol, isDarkBg, surface, muted, badge, headline, subheadline, ctaText);
      return;
    }

    // MODE PRODUK
    const p = state.product;
    if (!p) return;

    const img = await loadImage(p.photo_url);
    if (myToken !== state.renderToken) return;

    const pad = 64;
    const contentW = w - pad * 2;
    const isTall = h >= 1350;
    const isStory = h >= 1900;

    if (layout === "bold") {
      const bannerH = isStory ? 260 : 210;
      ctx.fillStyle = primary;
      ctx.fillRect(0, 0, w, bannerH);

      ctx.fillStyle = getContrastText(primary);
      ctx.font = "700 22px 'Plus Jakarta Sans', system-ui, sans-serif";
      ctx.textAlign = "center";
      ctx.fillText("JAJANKU BAUSASRAN • " + p.category.toUpperCase(), w / 2, isStory ? 78 : 60);

      ctx.font = "700 58px 'Lora', Georgia, serif";
      wrapText(ctx, headline, contentW, 2).forEach((ln, idx) => {
        ctx.fillText(ln, w / 2, (isStory ? 148 : 126) + idx * 64);
      });

      const imgY = bannerH + (isStory ? 60 : 40);
      const imgH = isStory ? 780 : (isTall ? 560 : 410);
      if (img) drawCoverImage(ctx, img, pad, imgY, contentW, imgH, 32);
      else {
        roundRect(ctx, pad, imgY, contentW, imgH, 32);
        ctx.fillStyle = hexToRgba(primary, 0.12);
        ctx.fill();
      }
      roundRect(ctx, pad, imgY, contentW, imgH, 32);
      ctx.lineWidth = 6;
      ctx.strokeStyle = surface;
      ctx.stroke();

      drawPill(ctx, badge, pad + 26, imgY + 26, {
        bg: accent,
        color: getContrastText(accent),
        font: "700 22px 'Plus Jakarta Sans', system-ui, sans-serif",
        h: 48,
      });

      drawPill(ctx, p.price_formatted, pad + contentW - 24, imgY + imgH - 86, {
        bg: primary,
        color: getContrastText(primary),
        align: "right",
        font: "700 38px 'Plus Jakarta Sans', system-ui, sans-serif",
        h: 68,
        padX: 34,
      });

      let curY = imgY + imgH + (isStory ? 90 : 62);
      ctx.fillStyle = textCol;
      ctx.textAlign = "center";
      ctx.font = "700 44px 'Lora', Georgia, serif";
      wrapText(ctx, p.name, contentW, 2).forEach((ln) => {
        ctx.fillText(ln, w / 2, curY);
        curY += 52;
      });

      curY += 8;
      ctx.fillStyle = muted;
      ctx.font = "400 27px 'Plus Jakarta Sans', system-ui, sans-serif";
      wrapText(ctx, subheadline, contentW - 40, 3).forEach((ln) => {
        ctx.fillText(ln, w / 2, curY);
        curY += 38;
      });

      const footerH = isStory ? 230 : 175;
      const fy = h - footerH - 48;
      roundRect(ctx, pad, fy, contentW, footerH, 28);
      ctx.fillStyle = surface;
      ctx.fill();
      ctx.lineWidth = 2;
      ctx.strokeStyle = hexToRgba(primary, 0.25);
      ctx.stroke();

      drawPill(ctx, ctaText + "  •  " + p.whatsapp_number, w / 2, fy + (isStory ? 44 : 30), {
        bg: accent,
        color: getContrastText(accent),
        align: "center",
        font: "700 26px 'Plus Jakarta Sans', system-ui, sans-serif",
        h: 60,
        padX: 34,
      });

      ctx.fillStyle = textCol;
      ctx.font = "700 25px 'Plus Jakarta Sans', system-ui, sans-serif";
      ctx.fillText(p.umkm_name, w / 2, fy + (isStory ? 148 : 118));
      ctx.fillStyle = muted;
      ctx.font = "500 21px 'Plus Jakarta Sans', system-ui, sans-serif";
      ctx.fillText(wrapText(ctx, p.location, contentW - 40, 1)[0] || p.location, w / 2, fy + (isStory ? 186 : 150));

    } else if (layout === "warm_card") {
      const cardPad = 48;
      roundRect(ctx, cardPad, cardPad, w - cardPad * 2, h - cardPad * 2, 40);
      ctx.fillStyle = surface;
      ctx.fill();
      ctx.lineWidth = 2;
      ctx.strokeStyle = hexToRgba(primary, 0.16);
      ctx.stroke();

      const innerX = cardPad + 48;
      const innerW = w - (cardPad + 48) * 2;
      let y = cardPad + 60;

      drawPill(ctx, badge, innerX, y, {
        bg: hexToRgba(primary, 0.12),
        color: primary,
        font: "700 21px 'Plus Jakarta Sans', system-ui, sans-serif",
        h: 46,
      });
      ctx.fillStyle = muted;
      ctx.font = "700 21px 'Plus Jakarta Sans', system-ui, sans-serif";
      ctx.textAlign = "right";
      ctx.fillText("JajanKu Bausasran", innerX + innerW, y + 30);

      y += 96;
      ctx.fillStyle = textCol;
      ctx.textAlign = "left";
      ctx.font = "700 54px 'Lora', Georgia, serif";
      wrapText(ctx, headline, innerW, 2).forEach((ln) => {
        ctx.fillText(ln, innerX, y);
        y += 64;
      });

      y += 12;
      const imgH = isStory ? 760 : (isTall ? 530 : 390);
      if (img) drawCoverImage(ctx, img, innerX, y, innerW, imgH, 28);
      else {
        roundRect(ctx, innerX, y, innerW, imgH, 28);
        ctx.fillStyle = hexToRgba(primary, 0.12);
        ctx.fill();
      }
      y += imgH + (isStory ? 66 : 48);

      ctx.fillStyle = textCol;
      ctx.font = "700 38px 'Lora', Georgia, serif";
      const nmLines = wrapText(ctx, p.name, innerW - 220, 2);
      nmLines.forEach((ln, idx) => ctx.fillText(ln, innerX, y + idx * 46));

      ctx.fillStyle = primary;
      ctx.textAlign = "right";
      ctx.font = "700 44px 'Plus Jakarta Sans', system-ui, sans-serif";
      ctx.fillText(p.price_formatted, innerX + innerW, y + 4);

      y += nmLines.length * 46 + 16;
      ctx.fillStyle = muted;
      ctx.textAlign = "left";
      ctx.font = "400 25px 'Plus Jakarta Sans', system-ui, sans-serif";
      wrapText(ctx, subheadline, innerW, 3).forEach((ln) => {
        ctx.fillText(ln, innerX, y);
        y += 35;
      });

      const footY = h - cardPad - 135;
      ctx.fillStyle = hexToRgba(primary, 0.08);
      roundRect(ctx, innerX, footY, innerW, 92, 22);
      ctx.fill();

      ctx.fillStyle = textCol;
      ctx.textAlign = "left";
      ctx.font = "700 24px 'Plus Jakarta Sans', system-ui, sans-serif";
      ctx.fillText(p.umkm_name, innerX + 26, footY + 38);
      ctx.fillStyle = muted;
      ctx.font = "500 20px 'Plus Jakarta Sans', system-ui, sans-serif";
      ctx.fillText(wrapText(ctx, p.location, innerW - 360, 1)[0] || p.location, innerX + 26, footY + 69);

      drawPill(ctx, "WA " + p.whatsapp_number, innerX + innerW - 20, footY + 20, {
        bg: accent,
        color: getContrastText(accent),
        align: "right",
        font: "700 22px 'Plus Jakarta Sans', system-ui, sans-serif",
        h: 52,
        padX: 24,
      });

    } else {
      let y = isStory ? 96 : 64;
      ctx.fillStyle = primary;
      ctx.font = "700 24px 'Plus Jakarta Sans', system-ui, sans-serif";
      ctx.textAlign = "left";
      ctx.fillText("JAJANKU BAUSASRAN", pad, y + 28);
      drawPill(ctx, badge, w - pad, y - 4, {
        bg: hexToRgba(accent, isDarkBg ? 0.25 : 0.14),
        color: accent,
        align: "right",
        font: "700 20px 'Plus Jakarta Sans', system-ui, sans-serif",
        h: 44,
        padX: 22,
      });

      y += isStory ? 115 : 88;
      ctx.fillStyle = textCol;
      ctx.font = "700 58px 'Lora', Georgia, serif";
      ctx.textAlign = "left";
      wrapText(ctx, headline, contentW, 2).forEach((ln) => {
        ctx.fillText(ln, pad, y);
        y += 66;
      });

      y += 6;
      ctx.fillStyle = muted;
      ctx.font = "400 26px 'Plus Jakarta Sans', system-ui, sans-serif";
      wrapText(ctx, subheadline, contentW, isStory ? 3 : 2).forEach((ln) => {
        ctx.fillText(ln, pad, y);
        y += 36;
      });

      y += isStory ? 44 : 26;
      const imgH = isStory ? 840 : (isTall ? 590 : 420);
      if (img) drawCoverImage(ctx, img, pad, y, contentW, imgH, 32);
      else {
        roundRect(ctx, pad, y, contentW, imgH, 32);
        ctx.fillStyle = hexToRgba(primary, 0.12);
        ctx.fill();
      }

      const cardH = isStory ? 280 : 210;
      const cardY = h - cardH - (isStory ? 80 : 46);
      roundRect(ctx, pad + 24, cardY, contentW - 48, cardH, 28);
      ctx.fillStyle = surface;
      ctx.fill();
      ctx.lineWidth = 2;
      ctx.strokeStyle = hexToRgba(primary, 0.22);
      ctx.stroke();

      const cx = pad + 60;
      const cw = contentW - 120;
      ctx.fillStyle = textCol;
      ctx.textAlign = "left";
      ctx.font = "700 38px 'Lora', Georgia, serif";
      ctx.fillText(wrapText(ctx, p.name, cw - 220, 1)[0] || p.name, cx, cardY + (isStory ? 74 : 58));

      ctx.fillStyle = primary;
      ctx.textAlign = "right";
      ctx.font = "700 42px 'Plus Jakarta Sans', system-ui, sans-serif";
      ctx.fillText(p.price_formatted, cx + cw, cardY + (isStory ? 74 : 58));

      ctx.fillStyle = muted;
      ctx.textAlign = "left";
      ctx.font = "600 24px 'Plus Jakarta Sans', system-ui, sans-serif";
      ctx.fillText(p.umkm_name + "  •  " + p.category, cx, cardY + (isStory ? 124 : 102));

      ctx.font = "400 22px 'Plus Jakarta Sans', system-ui, sans-serif";
      ctx.fillText(wrapText(ctx, p.location, cw, 1)[0] || p.location, cx, cardY + (isStory ? 162 : 134));

      drawPill(ctx, ctaText + "  •  " + p.whatsapp_number, cx, cardY + cardH - (isStory ? 84 : 62), {
        bg: accent,
        color: getContrastText(accent),
        font: "700 23px 'Plus Jakarta Sans', system-ui, sans-serif",
        h: 50,
        padX: 28,
      });
    }
  }

  function syncGalleryPickerUI() {
    document.querySelectorAll(".poster-gallery-item").forEach((btn) => {
      const gid = Number(btn.getAttribute("data-gal-id"));
      const idx = state.selectedPhotoIds.indexOf(gid);
      const selected = idx !== -1;
      btn.setAttribute("aria-pressed", String(selected));
      const orderEl = btn.querySelector(".poster-gallery-order");
      if (orderEl) {
        orderEl.hidden = !selected;
        orderEl.textContent = selected ? String(idx + 1) : "";
      }
    });
    if (galleryHint) {
      galleryHint.textContent = state.selectedPhotoIds.length > 0
        ? `${state.selectedPhotoIds.length}/3 foto galeri dipilih untuk poster.`
        : "Kosongkan pilihan untuk otomatis memakai hingga 3 foto galeri terbaru.";
    }
  }

  function syncModeUI(applyDefaults) {
    const isProf = state.posterType === "profile";
    typeProfileBtn.classList.toggle("active", isProf);
    typeProfileBtn.setAttribute("aria-pressed", String(isProf));
    typeProductBtn.classList.toggle("active", !isProf);
    typeProductBtn.setAttribute("aria-pressed", String(!isProf));
    if (galleryPickerWrap) {
      galleryPickerWrap.hidden = !isProf;
    }

    if (isProf) {
      productSelect.value = "";
      modeHint.textContent = "Mode aktif: Poster Profil Usaha (menampilkan nama usaha, lokasi, jam operasional & nomor WA).";
      previewTitle.textContent = "Pratinjau Profil Usaha (HD)";
      if (applyDefaults && state.profile) {
        badgeInput.value = "UMKM KELURAHAN BAUSASRAN";
        headlineInput.value = "Siap Melayani Anda!";
        subInput.value = "Kuliner & produk lokal buatan warga Bausasran. Yuk mampir atau pesan lewat WhatsApp.";
        ctaInput.value = "Chat & Pesan via WA";
        captionEl.value = `${headlineInput.value} — ${state.profile.umkm_name}\n\n${subInput.value}\n\n📍 Lokasi: ${state.profile.location}\n🕒 Jam Layanan: ${state.profile.operating_hours}\n💬 WhatsApp: ${state.profile.whatsapp_number}\n\n#JajanKuBausasran #UMKMBausasran #KulinerJogja`;
      }
    } else if (state.product) {
      productSelect.value = String(state.product.id);
      modeHint.textContent = "Mode aktif: Poster Produk (menampilkan foto, harga, alamat & WA produk terpilih).";
      previewTitle.textContent = "Pratinjau Poster Produk (HD 1080px)";
      if (applyDefaults) {
        badgeInput.value = "SEGAR & TRADISIONAL";
        headlineInput.value = "Cita Rasa Asli Bausasran";
        subInput.value = state.product.description || "";
        ctaInput.value = "Pesan lewat WhatsApp";
        captionEl.value = `${headlineInput.value} — ${state.product.name}\nHarga: ${state.product.price_formatted}\nLokasi: ${state.product.location}\nPesan lewat WA: "Halo, saya mau pesan ${state.product.name}"\n\n#JajanKuBausasran #UMKMBausasran`;
      }
    }
    renderPoster();
  }

  function setStatus(type, msg) {
    statusEl.hidden = false;
    statusEl.className = "alert " + (type === "success" ? "alert-success" : type === "danger" ? "alert-danger" : "alert-info");
    statusEl.textContent = msg;
  }

  async function generateConcept() {
    genBtn.disabled = true;
    const origText = genBtn.textContent;
    genBtn.textContent = "Menyusun Konsep...";

    try {
      const res = await fetch(cfg.apiUrl, {
        method: "POST",
        headers: { "Content-Type": "application/json", "X-CSRF-Token": cfg.csrf },
        body: JSON.stringify({
          csrf_token: cfg.csrf,
          poster_type: state.posterType,
          product_id: state.posterType === "product" && state.product ? state.product.id : 0,
          photo_ids: state.posterType === "profile" ? state.selectedPhotoIds : [],
          prompt: promptInput.value.trim(),
          aspect: aspectSelect.value,
        }),
      });
      const data = await res.json();
      if (!data.ok) {
        setStatus("danger", data.error || "Gagal membuat konsep poster.");
        return;
      }

      const c = data.concept;
      if (data.poster_type === "profile" && data.profile) {
        state.profile = data.profile;
        state.posterType = "profile";
      } else if (data.product) {
        state.product = data.product;
        state.posterType = "product";
      }

      badgeInput.value = c.badge;
      headlineInput.value = c.headline;
      subInput.value = c.subheadline;
      ctaInput.value = c.cta_text;
      layoutSelect.value = c.layout;
      colBg.value = c.palette.bg;
      colPrimary.value = c.palette.primary;
      colAccent.value = c.palette.accent;
      colText.value = c.palette.text;
      captionEl.value = c.caption;

      syncModeUI(false);

      if (c.mode === "gemini_ai") {
        setStatus("success", "Konsep poster berhasil dibuat dengan Gemini AI.");
      } else {
        setStatus("info", data.notice || "Konsep poster dibuat dengan Mode Lokal Cerdas (isi GEMINI_API_KEY di config/env.php untuk hasil AI generatif).");
      }
    } catch (err) {
      setStatus("danger", "Tidak dapat terhubung ke server. Pastikan XAMPP Apache & MySQL aktif.");
    } finally {
      genBtn.disabled = false;
      genBtn.textContent = origText;
    }
  }

  // Event listeners
  typeProfileBtn.addEventListener("click", () => {
    state.posterType = "profile";
    syncModeUI(true);
  });

  typeProductBtn.addEventListener("click", () => {
    if (!cfg.products || cfg.products.length === 0) {
      setStatus("info", "Belum ada produk terdaftar. Tambahkan produk dulu atau gunakan mode Poster Profil Usaha.");
      return;
    }
    state.posterType = "product";
    if (!state.product) state.product = cfg.products[0];
    syncModeUI(true);
  });

  productSelect.addEventListener("change", () => {
    const rawVal = productSelect.value;
    if (!rawVal) {
      state.posterType = "profile";
      syncModeUI(true);
      return;
    }
    const id = Number(rawVal);
    const found = cfg.products.find((it) => Number(it.id) === id);
    if (found) {
      state.product = found;
      state.posterType = "product";
      syncModeUI(true);
    }
  });

  [aspectSelect, layoutSelect, badgeInput, headlineInput, subInput, ctaInput, colBg, colPrimary, colAccent, colText].forEach((el) => {
    el.addEventListener("input", renderPoster);
    el.addEventListener("change", renderPoster);
  });

  document.querySelectorAll("[data-poster-prompt]").forEach((btn) => {
    btn.addEventListener("click", () => {
      promptInput.value = btn.getAttribute("data-poster-prompt") || "";
      generateConcept();
    });
  });

  genBtn.addEventListener("click", generateConcept);

  dlBtn.addEventListener("click", () => {
    const baseName = state.posterType === "profile"
      ? "profil-" + ((state.profile && state.profile.umkm_name) || "umkm")
      : ((state.product && state.product.name) || "produk");
    const slug = baseName.toLowerCase().replace(/[^a-z0-9]+/g, "-").replace(/^-|-$/g, "");
    const link = document.createElement("a");
    link.download = `poster-${slug}-${aspectSelect.value.replace(":", "x")}.png`;
    link.href = canvas.toDataURL("image/png");
    link.click();
  });

  copyBtn.addEventListener("click", async () => {
    const text = captionEl.value.trim();
    if (!text) return;
    try {
      await navigator.clipboard.writeText(text);
      setStatus("success", "Caption promosi berhasil disalin ke clipboard.");
    } catch (e) {
      captionEl.select();
      document.execCommand("copy");
      setStatus("success", "Caption promosi disalin.");
    }
  });

  // Pemilihan thumbnail foto galeri usaha (maks. 3 foto)
  document.querySelectorAll(".poster-gallery-item").forEach((btn) => {
    btn.addEventListener("click", () => {
      const gid = Number(btn.getAttribute("data-gal-id"));
      const idx = state.selectedPhotoIds.indexOf(gid);
      if (idx !== -1) {
        state.selectedPhotoIds.splice(idx, 1);
      } else if (state.selectedPhotoIds.length < 3) {
        state.selectedPhotoIds.push(gid);
      } else {
        setStatus("info", "Maksimal 3 foto galeri dapat dipilih untuk 1 poster. Klik salah satu foto terpilih untuk mengganti.");
        return;
      }
      syncGalleryPickerUI();
      renderPoster();
    });
  });

  // Inisialisasi awal
  syncGalleryPickerUI();
  syncModeUI(true);
})();
