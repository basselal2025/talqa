/* ==========================================================
   طلقة TALQA — التفاعلات
   ========================================================== */
(function () {
  'use strict';

  const $ = (sel, ctx = document) => ctx.querySelector(sel);
  const $$ = (sel, ctx = document) => Array.from(ctx.querySelectorAll(sel));
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

  /* ---------- إشعارات ---------- */
  function toast(message, type = 'success') {
    let wrap = $('.toast-wrap');
    if (!wrap) {
      wrap = document.createElement('div');
      wrap.className = 'toast-wrap';
      document.body.appendChild(wrap);
    }
    const el = document.createElement('div');
    el.className = 'toast ' + type;
    el.innerHTML = (type === 'error' ? '⚠️ ' : '✓ ') + message;
    wrap.appendChild(el);
    setTimeout(() => {
      el.style.opacity = '0';
      el.style.transform = 'translateY(8px)';
      el.style.transition = 'all .25s';
      setTimeout(() => el.remove(), 280);
    }, 3200);
  }
  window.talqaToast = toast;

  /* ---------- تحديث عدّاد السلة ---------- */
  function setCartCount(count) {
    $$('.cart-count').forEach((el) => {
      el.textContent = count;
      el.style.display = count > 0 ? 'grid' : 'none';
    });
  }
  window.talqaCartCount = setCartCount;

  /* ---------- المفضلة ---------- */
  document.addEventListener('click', async (ev) => {
    const btn = ev.target.closest('[data-fav]');
    if (!btn) return;
    ev.preventDefault();
    if (btn.dataset.busy) return;
    btn.dataset.busy = '1';
    try {
      const body = new FormData();
      body.append('type', btn.dataset.fav);
      body.append('id', btn.dataset.id);
      body.append('_csrf', csrf);
      const res = await fetch((document.body.dataset.base || '') + '/api/favorite.php', {
        method: 'POST',
        body,
        headers: { 'X-CSRF-Token': csrf },
      });
      const data = await res.json();
      if (!data.ok) {
        if (data.login) {
          toast('سجّل الدخول لحفظ المفضلة', 'error');
          setTimeout(() => (window.location = (document.body.dataset.base || '') + '/login.php'), 900);
          return;
        }
        toast(data.message || 'تعذّر الحفظ', 'error');
        return;
      }
      btn.classList.toggle('active', data.active);
      const svg = btn.querySelector('svg');
      if (svg) svg.style.fill = data.active ? 'currentColor' : 'none';
      toast(data.active ? 'أضيف إلى المفضلة' : 'أُزيل من المفضلة');
    } catch (e) {
      toast('تحقق من اتصالك بالإنترنت', 'error');
    } finally {
      delete btn.dataset.busy;
    }
  });

  /* ---------- إضافة للسلة بدون إعادة تحميل ---------- */
  document.addEventListener('submit', async (ev) => {
    const form = ev.target;
    if (!form.classList.contains('add-cart-form')) return;
    ev.preventDefault();
    const btn = $('button[type="submit"]', form);
    const original = btn ? btn.innerHTML : '';
    if (btn) {
      btn.disabled = true;
      btn.innerHTML = '... جاري الإضافة';
    }
    try {
      const body = new FormData(form);
      body.append('_csrf', csrf);
      const res = await fetch((document.body.dataset.base || '') + '/api/cart.php', {
        method: 'POST',
        body,
        headers: { 'X-CSRF-Token': csrf },
      });
      const data = await res.json();
      if (data.ok) {
        setCartCount(data.count);
        toast('أضيف إلى السلة بنجاح');
        if (btn) btn.innerHTML = '✓ في السلة';
      } else {
        toast(data.message || 'تعذّرت الإضافة', 'error');
        if (btn) btn.innerHTML = original;
      }
    } catch (e) {
      toast('تعذّر الاتصال، حاول مرة أخرى', 'error');
      if (btn) btn.innerHTML = original;
    } finally {
      if (btn) btn.disabled = false;
      setTimeout(() => {
        if (btn && btn.innerHTML.includes('في السلة')) btn.innerHTML = original;
      }, 1800);
    }
  });

  /* ---------- كمية المنتج في صفحة التفاصيل ---------- */
  $$('.qty').forEach((qty) => {
    const input = $('input', qty);
    $('.qty-minus', qty)?.addEventListener('click', () => {
      const val = Math.max(1, parseInt(input.value || '1', 10) - 1);
      input.value = val;
      if (qty.dataset.autosubmit !== undefined) input.form?.requestSubmit();
    });
    $('.qty-plus', qty)?.addEventListener('click', () => {
      const val = Math.min(99, parseInt(input.value || '1', 10) + 1);
      input.value = val;
      if (qty.dataset.autosubmit !== undefined) input.form?.requestSubmit();
    });
  });

  /* ---------- قائمة لوحات التحكم ---------- */
  const dashToggle = $('.dash-toggle');
  if (dashToggle) {
    const side = $('.dash-side');
    const backdrop = document.createElement('div');
    backdrop.className = 'dash-backdrop';
    document.body.appendChild(backdrop);
    const close = () => {
      side?.classList.remove('open');
      backdrop.classList.remove('show');
    };
    dashToggle.addEventListener('click', () => {
      side?.classList.toggle('open');
      backdrop.classList.toggle('show');
    });
    backdrop.addEventListener('click', close);
  }

  /* ---------- أكورديون ---------- */
  $$('.acc-head').forEach((head) => {
    head.addEventListener('click', () => {
      head.closest('.acc-item')?.classList.toggle('open');
    });
  });

  /* ---------- معاينة الصورة ---------- */
  $$('input[type="file"][data-preview]').forEach((input) => {
    input.addEventListener('change', () => {
      const file = input.files?.[0];
      if (!file) return;
      const box = document.querySelector(input.dataset.preview);
      if (box) {
        const url = URL.createObjectURL(file);
        box.innerHTML = '<img src="' + url + '" alt="معاينة" style="max-height:130px;border-radius:10px;margin:auto">';
      }
    });
  });

  /* ---------- تأكيد العمليات الحساسة ---------- */
  document.addEventListener('click', (ev) => {
    const el = ev.target.closest('[data-confirm]');
    if (el && !window.confirm(el.dataset.confirm)) {
      ev.preventDefault();
      ev.stopPropagation();
    }
  });

  /* ---------- زر العودة للأعلى ---------- */
  const toTop = $('.to-top');
  if (toTop) {
    window.addEventListener('scroll', () => {
      toTop.classList.toggle('show', window.scrollY > 500);
    }, { passive: true });
    toTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
  }

  /* ---------- إغلاق الرسائل تلقائياً ---------- */
  $$('.alert[data-auto]').forEach((alert) => {
    setTimeout(() => {
      alert.style.transition = 'all .3s';
      alert.style.opacity = '0';
      alert.style.transform = 'translateY(-6px)';
      setTimeout(() => alert.remove(), 320);
    }, 4800);
  });

  /* ---------- معرض المنتج ---------- */
  $$('.gallery-thumbs button').forEach((btn) => {
    btn.addEventListener('click', () => {
      const main = $('.gallery-main img');
      if (main && btn.dataset.src) {
        main.src = btn.dataset.src;
        $$('.gallery-thumbs button').forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');
      }
    });
  });

  /* ---------- اقتراحات البحث ---------- */
  const searchInputs = $$('[data-search-suggest]');
  searchInputs.forEach((input) => {
    const box = document.createElement('div');
    box.className = 'search-suggest';
    input.closest('form')?.appendChild(box);
    let timer = null;
    input.addEventListener('input', () => {
      clearTimeout(timer);
      const q = input.value.trim();
      if (q.length < 2) { box.classList.remove('show'); box.innerHTML = ''; return; }
      timer = setTimeout(async () => {
        try {
          const base = document.body.dataset.base || '';
          const res = await fetch(base + '/api/search.php?q=' + encodeURIComponent(q));
          const data = await res.json();
          if (!data.results || !data.results.length) {
            box.innerHTML = '<div class="suggest-empty">لا توجد نتائج مطابقة</div>';
          } else {
            box.innerHTML = data.results.map((r) =>
              '<a href="' + r.url + '"><span class="s-type">' + r.type + '</span><span>' + r.title + '</span></a>'
            ).join('');
          }
          box.classList.add('show');
        } catch (e) { /* تجاهل */ }
      }, 220);
    });
    document.addEventListener('click', (ev) => {
      if (!input.closest('form')?.contains(ev.target)) box.classList.remove('show');
    });
  });

  /* ---------- رسم بياني بسيط (Canvas) ---------- */
  window.drawBarChart = function (canvas, labels, values, color = '#0d9488') {
    if (!canvas || !canvas.getContext) return;
    const dpr = window.devicePixelRatio || 1;
    const rect = canvas.getBoundingClientRect();
    const w = rect.width || canvas.parentElement.clientWidth || 600;
    const h = rect.height || 220;
    canvas.width = w * dpr;
    canvas.height = h * dpr;
    const ctx = canvas.getContext('2d');
    ctx.scale(dpr, dpr);
    ctx.clearRect(0, 0, w, h);
    const pad = { top: 14, right: 10, bottom: 28, left: 44 };
    const max = Math.max(...values, 1);
    const cw = w - pad.left - pad.right;
    const ch = h - pad.top - pad.bottom;
    const bw = Math.min(34, (cw / values.length) * 0.55);
    const gap = cw / values.length;

    ctx.strokeStyle = '#eef3f8';
    ctx.lineWidth = 1;
    ctx.font = '10px Cairo, Tahoma, sans-serif';
    ctx.fillStyle = '#94a3b3';
    for (let i = 0; i <= 4; i++) {
      const y = pad.top + (ch / 4) * i;
      ctx.beginPath();
      ctx.moveTo(pad.left, y);
      ctx.lineTo(w - pad.right, y);
      ctx.stroke();
      const val = Math.round(max - (max / 4) * i);
      ctx.textAlign = 'right';
      ctx.fillText(val >= 1000 ? (val / 1000).toFixed(1) + 'k' : String(val), pad.left - 7, y + 3);
    }
    values.forEach((v, i) => {
      const bh = (v / max) * ch;
      const x = pad.left + gap * i + (gap - bw) / 2;
      const y = pad.top + ch - bh;
      const grad = ctx.createLinearGradient(0, y, 0, pad.top + ch);
      grad.addColorStop(0, color);
      grad.addColorStop(1, 'rgba(13,148,136,.25)');
      ctx.fillStyle = grad;
      ctx.beginPath();
      if (ctx.roundRect) ctx.roundRect(x, y, bw, Math.max(bh, 3), [6, 6, 0, 0]);
      else ctx.rect(x, y, bw, Math.max(bh, 3));
      ctx.fill();
      ctx.fillStyle = '#6c8093';
      ctx.textAlign = 'center';
      ctx.font = '10px Cairo, Tahoma, sans-serif';
      ctx.fillText(labels[i] || '', x + bw / 2, h - 8);
    });
  };

  /* ---------- تشغيل الرسوم عند التحميل ---------- */
  const chart = document.getElementById('salesChart');
  if (chart && window.talqaChartData) {
    window.drawBarChart(chart, window.talqaChartData.labels, window.talqaChartData.values);
    window.addEventListener('resize', () => {
      window.drawBarChart(chart, window.talqaChartData.labels, window.talqaChartData.values);
    });
  }

  /* ---------- حفظ وضع توفير البيانات ---------- */
  const saver = $('[data-data-saver]');
  if (saver) {
    const saved = localStorage.getItem('talqa-saver') === '1';
    saver.checked = saved;
    if (saved) document.body.classList.add('data-saver');
    saver.addEventListener('change', () => {
      localStorage.setItem('talqa-saver', saver.checked ? '1' : '0');
      document.body.classList.toggle('data-saver', saver.checked);
      toast(saver.checked ? 'وضع توفير البيانات مفعّل' : 'وضع توفير البيانات متوقف');
    });
  }

  /* ---------- البحث اللحظي في الجداول ---------- */
  $$('[data-table-search]').forEach((input) => {
    input.addEventListener('input', () => {
      const q = input.value.trim().toLowerCase();
      const table = document.querySelector(input.dataset.tableSearch);
      if (!table) return;
      $$('tbody tr', table).forEach((row) => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
      });
    });
  });

  /* ---------- خريطة التوصيل: تحديد النقاط وحساب المسافة والأجرة ---------- */
  function initDeliveryMap() {
    const block = $('[data-delivery-map]');
    if (!block) return;

    const canvas = $('[data-map-canvas]', block);
    const hint = $('[data-map-hint]', block);
    const fallback = $('.map-fallback', block);
    const distanceInput = $('#deliveryDistance');
    const feeDistance = $('[data-fee-distance]');
    const feeTotal = $('[data-fee-total]');
    const feeSubmit = $('[data-fee-submit]');
    const base = parseFloat(block.dataset.base || '0') || 0;
    const perKm = parseFloat(block.dataset.perKm || '0') || 0;
    const minFee = parseFloat(block.dataset.minFee || '0') || 0;
    const currency = (document.querySelector('.summary [data-fee-total]')?.textContent || '').replace(/[\d.,\s]/g, '') || 'ر.ي';
    const fields = {
      pickup_lat: $('[data-coord="pickup_lat"]'),
      pickup_lng: $('[data-coord="pickup_lng"]'),
      dropoff_lat: $('[data-coord="dropoff_lat"]'),
      dropoff_lng: $('[data-coord="dropoff_lng"]'),
    };

    const num = (el) => (el && el.value !== '' ? parseFloat(el.value) : NaN);
    const money = (n) => Math.round(n).toLocaleString('en-US') + ' ' + currency;
    const haversine = (lat1, lng1, lat2, lng2) => {
      const R = 6371;
      const dLat = (lat2 - lat1) * Math.PI / 180;
      const dLng = (lng2 - lng1) * Math.PI / 180;
      const a = Math.sin(dLat / 2) ** 2 + Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) * Math.sin(dLng / 2) ** 2;
      return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(Math.max(0, 1 - a)));
    };

    let distance = NaN;
    const updateTotals = (km) => {
      distance = km;
      const has = Number.isFinite(km) && km > 0;
      if (distanceInput && has) distanceInput.value = km.toFixed(1);
      if (feeDistance) feeDistance.textContent = has ? km.toFixed(1) + ' كم' : '—';
      const fee = has ? Math.max(minFee, Math.round(base + km * perKm)) : minFee;
      if (feeTotal) feeTotal.textContent = money(fee);
      if (feeSubmit) feeSubmit.innerHTML = 'تأكيد الطلب — ' + money(fee);
    };

    const compute = () => {
      const pLat = num(fields.pickup_lat), pLng = num(fields.pickup_lng);
      const dLat = num(fields.dropoff_lat), dLng = num(fields.dropoff_lng);
      if ([pLat, pLng, dLat, dLng].every(Number.isFinite)) {
        updateTotals(haversine(pLat, pLng, dLat, dLng));
      } else {
        const manual = distanceInput ? parseFloat(distanceInput.value) : NaN;
        updateTotals(Number.isFinite(manual) && manual > 0 ? manual : NaN);
      }
    };

    if (typeof window.L === 'undefined') {
      canvas.hidden = true;
      if (fallback) fallback.hidden = false;
      updateTotals(NaN);
      return;
    }

    const map = L.map(canvas, { scrollWheelZoom: true }).setView([15.3694, 44.1910], 12);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '© OpenStreetMap',
    }).addTo(map);

    const icons = {
      pickup: L.divIcon({ className: 'map-pin-icon', html: '<span style="background:#0d9488">1</span>', iconSize: [30, 30], iconAnchor: [15, 30] }),
      dropoff: L.divIcon({ className: 'map-pin-icon', html: '<span style="background:#e11d48">2</span>', iconSize: [30, 30], iconAnchor: [15, 30] }),
    };
    const markers = { pickup: null, dropoff: null };
    let target = 'pickup';

    const label = (key) => (key === 'pickup' ? 'الاستلام' : 'التسليم');
    const refreshHint = () => {
      const p = markers.pickup, d = markers.dropoff;
      if (p && d) hint.innerHTML = 'تم تحديد الاستلام والتسليم — المسافة محسوبة تلقائياً.';
      else if (p) hint.innerHTML = 'تم تحديد الاستلام. حدّد التسليم الآن.';
      else hint.innerHTML = 'لم يتم تحديد أي نقطة بعد. اختر «تحديد الاستلام» أو «تحديد التسليم» ثم انقر على الخريطة.';
    };

    const setPoint = (key, latlng) => {
      fields[key + '_lat'].value = latlng.lat.toFixed(7);
      fields[key + '_lng'].value = latlng.lng.toFixed(7);
      if (markers[key]) markers[key].setLatLng(latlng);
      else markers[key] = L.marker(latlng, { icon: icons[key], draggable: true }).addTo(map);
      markers[key].off('dragend').on('dragend', () => {
        setPoint(key, markers[key].getLatLng());
      });
      if (key === 'pickup' && !markers.dropoff) target = 'dropoff';
      else if (key === 'dropoff' && !markers.pickup) target = 'pickup';
      syncTarget();
      compute();
      refreshHint();
    };

    const syncTarget = () => {
      $$('[data-map-target]', block).forEach((btn) => btn.classList.toggle('active', btn.dataset.mapTarget === target));
    };

    $$('[data-map-target]', block).forEach((btn) => {
      btn.addEventListener('click', () => {
        target = btn.dataset.mapTarget;
        syncTarget();
        hint.innerHTML = 'انقر على الخريطة لتحديد نقطة ' + label(target) + '.';
      });
    });

    map.on('click', (ev) => setPoint(target, ev.latlng));

    const geoBtn = $('[data-geo="pickup"]', block);
    if (geoBtn) {
      geoBtn.addEventListener('click', () => {
        if (!navigator.geolocation) { toast('المتصفح لا يدعم تحديد الموقع', 'error'); return; }
        geoBtn.disabled = true;
        navigator.geolocation.getCurrentPosition((pos) => {
          geoBtn.disabled = false;
          const latlng = L.latLng(pos.coords.latitude, pos.coords.longitude);
          map.setView(latlng, 16);
          setPoint('pickup', latlng);
          toast('تم تحديد موقعك الحالي كنقطة استلام');
        }, () => {
          geoBtn.disabled = false;
          toast('تعذّر الوصول لموقعك. اسمح للمتصفح بالوصول للموقع.', 'error');
        }, { enableHighAccuracy: true, timeout: 10000 });
      });
    }

    const clearBtn = $('[data-map-clear]', block);
    if (clearBtn) {
      clearBtn.addEventListener('click', () => {
        ['pickup', 'dropoff'].forEach((key) => {
          if (markers[key]) { map.removeLayer(markers[key]); markers[key] = null; }
          fields[key + '_lat'].value = '';
          fields[key + '_lng'].value = '';
        });
        if (distanceInput) distanceInput.value = '';
        updateTotals(NaN);
        refreshHint();
        target = 'pickup';
        syncTarget();
      });
    }

    /* استعادة النقاط المحفوظة عند العودة للصفحة بعد خطأ إدخال */
    ['pickup', 'dropoff'].forEach((key) => {
      const lat = num(fields[key + '_lat']), lng = num(fields[key + '_lng']);
      if (Number.isFinite(lat) && Number.isFinite(lng)) setPoint(key, L.latLng(lat, lng));
    });
    compute();
    refreshHint();
    if (markers.pickup && markers.dropoff) {
      map.fitBounds(L.latLngBounds([markers.pickup.getLatLng(), markers.dropoff.getLatLng()]).pad(0.25));
    } else if (markers.pickup) {
      map.setView(markers.pickup.getLatLng(), 14);
    }

    if (distanceInput && !distanceInput.value) {
      distanceInput.addEventListener('input', () => {
        const km = parseFloat(distanceInput.value);
        if (Number.isFinite(km) && km > 0) updateTotals(km);
      });
    }
  }
  initDeliveryMap();

  /* ---------- تثبيت التطبيق (PWA) ---------- */
  let deferredPrompt = null;
  const isIos = /iphone|ipad|ipod/i.test(navigator.userAgent);

  window.addEventListener('beforeinstallprompt', (ev) => {
    ev.preventDefault();
    deferredPrompt = ev;
    $$('[data-install-app]').forEach((btn) => (btn.disabled = false));
  });

  document.addEventListener('click', async (ev) => {
    const btn = ev.target.closest('[data-install-app]');
    if (!btn) return;
    ev.preventDefault();
    if (deferredPrompt) {
      deferredPrompt.prompt();
      try {
        const choice = await deferredPrompt.userChoice;
        toast(choice.outcome === 'accepted' ? 'تم تثبيت طلقة على جهازك 🎉' : 'يمكنك تثبيت طلقة في أي وقت من قائمة المتصفح');
      } catch (e) { /* تجاهل */ }
      deferredPrompt = null;
    } else if (isIos) {
      toast('على iPhone: اضغط زر المشاركة ثم «إضافة إلى الشاشة الرئيسية»', 'info');
    } else {
      toast('من قائمة المتصفح اختر «تثبيت التطبيق» أو «إضافة إلى الشاشة الرئيسية»', 'info');
    }
  });

  window.addEventListener('appinstalled', () => {
    deferredPrompt = null;
    toast('تم تثبيت طلقة بنجاح 🎉');
  });

  /* ---------- تسجيل عامل الخدمة ---------- */
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
      const base = document.body.dataset.base || '';
      navigator.serviceWorker.register(base + '/sw.js').catch(() => {});
    });
  }
})();
