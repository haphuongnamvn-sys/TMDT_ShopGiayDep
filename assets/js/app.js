/**
 * Giày - dép Mapu | Storefront Interactions (Vanilla JS, nhẹ, tối ưu tốc độ)
 */
(function () {
    'use strict';

    // Toast helper
    window.showToast = function (msg, isError) {
        const box = document.getElementById('toastBox');
        if (!box) return;
        const el = document.createElement('div');
        el.className = 'toast-item' + (isError ? ' toast-error' : '');
        el.textContent = msg;
        box.appendChild(el);
        setTimeout(() => el.remove(), 3200);
    };

    // 1. Sticky Header shadow on scroll
    const header = document.getElementById('siteHeader');
    if (header) {
        window.addEventListener('scroll', () => {
            header.classList.toggle('is-scrolled', window.scrollY > 10);
        }, { passive: true });
    }

    // 2. Mobile menu & Search toggle
    const mobileBtn = document.getElementById('mobileMenuToggle');
    const mainNav = document.getElementById('mainNav');
    if (mobileBtn && mainNav) {
        mobileBtn.addEventListener('click', () => mainNav.classList.toggle('open'));
    }

    const searchBtn = document.getElementById('searchToggleBtn');
    const searchBar = document.getElementById('headerSearchBar');
    const searchClose = document.getElementById('searchCloseBtn');
    if (searchBtn && searchBar) {
        searchBtn.addEventListener('click', () => {
            searchBar.classList.toggle('open');
            const inp = searchBar.querySelector('input');
            if (searchBar.classList.contains('open') && inp) inp.focus();
        });
    }
    if (searchClose && searchBar) {
        searchClose.addEventListener('click', () => searchBar.classList.remove('open'));
    }

    // 3. Homepage Featured Carousel
    const track = document.getElementById('featuredTrack');
    const dotsWrap = document.getElementById('featuredDots');
    const prevBtn = document.getElementById('featuredPrev');
    const nextBtn = document.getElementById('featuredNext');
    if (track && dotsWrap) {
        const slides = Array.from(track.children);
        let pageIdx = 0;

        function perView() {
            return window.innerWidth <= 860 ? 1 : 3;
        }
        function totalPages() {
            return Math.max(1, Math.ceil(slides.length / perView()));
        }
        function renderSlider() {
            const tp = totalPages();
            if (pageIdx >= tp) pageIdx = 0;
            if (pageIdx < 0) pageIdx = tp - 1;
            track.style.transform = 'translateX(-' + (pageIdx * 100) + '%)';

            dotsWrap.innerHTML = '';
            for (let i = 0; i < tp; i++) {
                const d = document.createElement('button');
                d.type = 'button';
                d.className = 'slider-dot' + (i === pageIdx ? ' active' : '');
                d.addEventListener('click', () => { pageIdx = i; renderSlider(); });
                dotsWrap.appendChild(d);
            }
        }
        if (prevBtn) prevBtn.addEventListener('click', () => { pageIdx--; renderSlider(); });
        if (nextBtn) nextBtn.addEventListener('click', () => { pageIdx++; renderSlider(); });
        window.addEventListener('resize', renderSlider);
        renderSlider();
    }

    // 4. Shop AJAX Live Filtering, Sorting, Layout, Per-Page & Pagination (không reload trang)
    const shopForm = document.getElementById('shopFilterForm');
    const shopWrap = document.getElementById('shopContentWrap');
    const rMin = document.getElementById('rangeMin');
    const rMax = document.getElementById('rangeMax');
    const iMin = document.getElementById('inputMinPrice');
    const iMax = document.getElementById('inputMaxPrice');
    const trackFill = document.getElementById('rangeTrackFill');
    const rangeSummary = document.getElementById('priceRangeSummary');
    const filterClearLink = document.getElementById('filterClearLink');

    let syncRangeVisual = () => {};
    if (rMin && rMax && iMin && iMax) {
        const fmtVnd = (n) => Number(n || 0).toLocaleString('vi-VN') + '₫';
        syncRangeVisual = () => {
            const minBound = +rMin.min || 0;
            const maxBound = +rMin.max || 1;
            const span = Math.max(1, maxBound - minBound);
            const vMin = Math.max(minBound, Math.min(+rMin.value, maxBound));
            const vMax = Math.max(minBound, Math.min(+rMax.value, maxBound));
            if (trackFill) {
                const leftPct = ((vMin - minBound) / span) * 100;
                const rightPct = 100 - ((vMax - minBound) / span) * 100;
                trackFill.style.left = leftPct + '%';
                trackFill.style.right = rightPct + '%';
            }
            if (rangeSummary) {
                rangeSummary.textContent = fmtVnd(vMin) + ' – ' + fmtVnd(vMax);
            }
        };
        syncRangeVisual();
    }

    if (shopForm && shopWrap) {
        let shopAbort = null;
        let priceTimer = null;

        const buildShopUrl = () => {
            const baseUrl = new URL(shopForm.getAttribute('action') || ((window.MAPU_BASE || '') + '/san-pham'), window.location.origin);
            const params = new URLSearchParams();
            const fd = new FormData(shopForm);

            const minBound = rMin ? (+rMin.min || 0) : 0;
            const maxBound = rMax ? (+rMax.max || 0) : 0;

            for (const [key, val] of fd.entries()) {
                const str = String(val).trim();
                if (str === '') continue;
                if (key === 'min_price' && +str <= minBound) continue;
                if (key === 'max_price' && maxBound > 0 && +str >= maxBound) continue;
                if (key === 'sort' && str === 'default') continue;
                if (key === 'view' && str === '12') continue;
                if (key === 'layout' && str === 'grid') continue;
                params.append(key, str);
            }
            const qs = params.toString();
            return baseUrl.pathname + (qs ? '?' + qs : '');
        };

        const syncFormHiddenFromUrl = (urlStr) => {
            try {
                const u = new URL(urlStr, window.location.origin);
                const p = u.searchParams;
                const setHidden = (name, defVal) => {
                    const inp = shopForm.querySelector('input[type="hidden"][name="' + name + '"]');
                    if (inp) inp.value = p.get(name) || defVal;
                };
                setHidden('sort', 'default');
                setHidden('view', '12');
                setHidden('layout', 'grid');
            } catch (e) {}
        };

        const syncSidebarFromUrl = (urlStr) => {
            try {
                const u = new URL(urlStr, window.location.origin);
                const p = u.searchParams;
                const cats = p.getAll('cats[]');
                const colors = p.getAll('colors[]');
                shopForm.querySelectorAll('input[name="cats[]"]').forEach(cb => {
                    cb.checked = cats.includes(cb.value);
                    const lbl = cb.closest('label');
                    if (lbl) lbl.classList.toggle('is-active', cb.checked);
                });
                shopForm.querySelectorAll('input[name="colors[]"]').forEach(cb => {
                    cb.checked = colors.includes(cb.value);
                    const lbl = cb.closest('label');
                    if (lbl) lbl.classList.toggle('is-active', cb.checked);
                });
                if (rMin && rMax && iMin && iMax) {
                    const minVal = p.get('min_price') || rMin.min;
                    const maxVal = p.get('max_price') || rMax.max;
                    rMin.value = minVal;
                    iMin.value = minVal;
                    rMax.value = maxVal;
                    iMax.value = maxVal;
                    syncRangeVisual();
                }
                syncFormHiddenFromUrl(urlStr);
            } catch (e) {}
        };

        const loadShopAjax = async (targetUrl, opts = {}) => {
            const push = opts.pushState !== false;
            const scroll = opts.scrollTop === true;

            if (shopAbort) shopAbort.abort();
            shopAbort = new AbortController();

            shopWrap.classList.add('is-loading');
            try {
                const res = await fetch(targetUrl, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    signal: shopAbort.signal,
                });
                const data = await res.json();
                if (!data || !data.ok) throw new Error('Invalid AJAX response');

                shopWrap.innerHTML = data.html;
                if (filterClearLink) {
                    filterClearLink.style.display = data.hasActiveFilters ? '' : 'none';
                }
                syncFormHiddenFromUrl(targetUrl);
                if (push) {
                    window.history.pushState({ mapuShop: true }, '', targetUrl);
                }
                if (scroll) {
                    const topEl = document.querySelector('.shop-layout');
                    if (topEl) {
                        const y = topEl.getBoundingClientRect().top + window.scrollY - 120;
                        window.scrollTo({ top: Math.max(0, y), behavior: 'smooth' });
                    }
                }
            } catch (err) {
                if (err.name === 'AbortError') return;
                window.location.href = targetUrl;
            } finally {
                shopWrap.classList.remove('is-loading');
            }
        };

        // Checkbox Danh mục & Màu sắc -> chỉ đánh dấu giao diện, chờ bấm "Áp dụng bộ lọc"
        shopForm.addEventListener('change', (e) => {
            const target = e.target;
            if (target.matches('input[name="cats[]"], input[name="colors[]"]')) {
                const lbl = target.closest('label');
                if (lbl) lbl.classList.toggle('is-active', target.checked);
            }
        });

        // Bấm nút "Áp dụng bộ lọc" -> lọc bằng AJAX không tải lại trang
        shopForm.addEventListener('submit', (e) => {
            e.preventDefault();
            loadShopAjax(buildShopUrl(), { pushState: true, scrollTop: true });
        });

        // Thanh trượt & ô nhập Khoảng giá -> cập nhật hiển thị ngay, chờ bấm "Áp dụng bộ lọc"
        if (rMin && rMax && iMin && iMax) {
            rMin.addEventListener('input', () => {
                if (+rMin.value > +rMax.value) rMin.value = rMax.value;
                iMin.value = rMin.value;
                syncRangeVisual();
            });
            rMax.addEventListener('input', () => {
                if (+rMax.value < +rMin.value) rMax.value = rMin.value;
                iMax.value = rMax.value;
                syncRangeVisual();
            });
            iMin.addEventListener('input', () => {
                const val = Math.min(+rMax.value, Math.max(+rMin.min || 0, +iMin.value || 0));
                rMin.value = val;
                syncRangeVisual();
            });
            iMax.addEventListener('input', () => {
                const val = Math.max(+rMin.value, Math.min(+rMax.max || 9999999, +iMax.value || 0));
                rMax.value = val;
                syncRangeVisual();
            });
        }

        // Toolbar (Sắp xếp, Lưới/Danh sách, 12/24/ALL), Phân trang & Đặt lại -> AJAX
        shopWrap.addEventListener('change', (e) => {
            const sel = e.target.closest('#shopSortSelect');
            if (sel && sel.value) {
                loadShopAjax(sel.value);
            }
        });

        document.addEventListener('click', (e) => {
            const ajaxLink = e.target.closest('.js-shop-ajax-link');
            if (ajaxLink && shopWrap.contains(ajaxLink)) {
                e.preventDefault();
                loadShopAjax(ajaxLink.href, {
                    pushState: true,
                    scrollTop: ajaxLink.classList.contains('js-shop-page'),
                });
                return;
            }

            const resetLink = e.target.closest('.js-shop-reset');
            if (resetLink) {
                e.preventDefault();
                shopForm.querySelectorAll('input[type="checkbox"]').forEach(cb => {
                    cb.checked = false;
                    const lbl = cb.closest('label');
                    if (lbl) lbl.classList.remove('is-active');
                });
                const qHidden = shopForm.querySelector('input[type="hidden"][name="q"]');
                if (qHidden) qHidden.remove();
                if (rMin && rMax && iMin && iMax) {
                    rMin.value = rMin.min;
                    iMin.value = rMin.min;
                    rMax.value = rMax.max;
                    iMax.value = rMax.max;
                    syncRangeVisual();
                }
                const sortH = shopForm.querySelector('input[type="hidden"][name="sort"]');
                if (sortH) sortH.value = 'default';
                loadShopAjax(resetLink.getAttribute('href') || ((window.MAPU_BASE || '') + '/san-pham'));
            }
        });

        window.addEventListener('popstate', () => {
            syncSidebarFromUrl(window.location.href);
            loadShopAjax(window.location.href, { pushState: false });
        });
    }

    // 5. Product Detail: Swatches, Gallery, Lightbox, Qty, Tabs, Dynamic Variant Price, AJAX Add to Cart
    const pdMainImg = document.getElementById('pdMainImage');
    const pdPriceEl = document.getElementById('pdPriceDisplay');
    const pdAddBtn = document.getElementById('pdAddCartBtn');
    const pdBuyNowBtn = document.getElementById('pdBuyNowBtn');
    const colorInput = document.getElementById('selectedColorInput');
    const sizeInput = document.getElementById('selectedSizeInput');
    const colorText = document.getElementById('selectedColorText');
    const sizeText = document.getElementById('selectedSizeText');
    const stockLine = document.getElementById('pdStockLine');

    function highlightMatchingThumb(imgSrc, colorName) {
        const thumbs = document.querySelectorAll('.pd-thumb-btn');
        if (!thumbs.length) return;
        let matched = null;
        if (imgSrc) {
            matched = Array.from(thumbs).find(t => t.dataset.thumb === imgSrc);
        }
        if (!matched && colorName) {
            matched = Array.from(thumbs).find(t => t.dataset.color === colorName);
        }
        if (matched) {
            thumbs.forEach(t => t.classList.remove('active'));
            matched.classList.add('active');
        }
    }

    function syncVariantState() {
        if (!window.PRODUCT_VARIANTS) return;
        const c = colorInput ? colorInput.value : '';
        const s = sizeInput ? sizeInput.value : '';
        const match = window.PRODUCT_VARIANTS.find(v => v.color === c && v.size === s)
            || window.PRODUCT_VARIANTS.find(v => v.color === c);
        if (match) {
            if (pdPriceEl && match.price_fmt) {
                if (pdPriceEl.textContent.trim() !== match.price_fmt) {
                    pdPriceEl.textContent = match.price_fmt;
                    pdPriceEl.classList.remove('is-price-pop');
                    void pdPriceEl.offsetWidth;
                    pdPriceEl.classList.add('is-price-pop');
                }
            }
            if (stockLine) {
                stockLine.innerHTML = match.stock > 0
                    ? 'Còn <strong>' + match.stock + '</strong> trong kho'
                    : '<span class="out-of-stock">Hết hàng biến thể này</span>';
            }
            const qtyInp = document.getElementById('pdQtyInput');
            if (qtyInp && match.stock > 0) {
                qtyInp.max = match.stock;
                if (+qtyInp.value > match.stock) qtyInp.value = match.stock;
            }
            if (pdAddBtn) {
                pdAddBtn.disabled = match.stock <= 0;
            }
            if (pdBuyNowBtn) {
                pdBuyNowBtn.disabled = match.stock <= 0;
            }
        }
    }

    document.querySelectorAll('.color-swatch').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.color-swatch').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            const color = btn.dataset.color || '';
            const img = btn.dataset.image || '';
            if (colorInput) colorInput.value = color;
            if (colorText) colorText.textContent = color.toUpperCase();
            if (pdMainImg && img) pdMainImg.src = img;
            highlightMatchingThumb(img, color);
            syncVariantState();
        });
    });

    document.querySelectorAll('.size-swatch').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.size-swatch').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            const sz = btn.dataset.size || '';
            if (sizeInput) sizeInput.value = sz;
            if (sizeText) sizeText.textContent = sz;
            syncVariantState();
        });
    });

    document.querySelectorAll('.pd-thumb-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.pd-thumb-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            if (pdMainImg && btn.dataset.thumb) pdMainImg.src = btn.dataset.thumb;
            const thumbColor = btn.dataset.color || '';
            if (thumbColor) {
                const matchSwatch = Array.from(document.querySelectorAll('.color-swatch')).find(s => s.dataset.color === thumbColor);
                if (matchSwatch) {
                    document.querySelectorAll('.color-swatch').forEach(b => b.classList.remove('active'));
                    matchSwatch.classList.add('active');
                    if (colorInput) colorInput.value = thumbColor;
                    if (colorText) colorText.textContent = thumbColor.toUpperCase();
                    syncVariantState();
                }
            }
        });
    });

    // Zoom Lightbox
    const zoomBtn = document.getElementById('pdZoomBtn');
    const lightbox = document.getElementById('imageLightbox');
    const lightboxImg = document.getElementById('lightboxImg');
    const lightboxClose = document.getElementById('lightboxClose');
    if (zoomBtn && lightbox && lightboxImg && pdMainImg) {
        zoomBtn.addEventListener('click', () => {
            lightboxImg.src = pdMainImg.src;
            lightbox.classList.add('open');
        });
        const closeLb = () => lightbox.classList.remove('open');
        if (lightboxClose) lightboxClose.addEventListener('click', closeLb);
        lightbox.addEventListener('click', e => { if (e.target === lightbox) closeLb(); });
    }

    // Qty stepper on Product Detail
    document.querySelectorAll('[data-qty-delta]').forEach(btn => {
        btn.addEventListener('click', () => {
            const inp = document.getElementById('pdQtyInput');
            if (!inp) return;
            const delta = parseInt(btn.dataset.qtyDelta, 10) || 0;
            const max = parseInt(inp.max, 10) || 99;
            inp.value = Math.min(max, Math.max(1, (parseInt(inp.value, 10) || 1) + delta));
        });
    });

    // AJAX Add to cart & Buy Now on Product Detail
    const addForm = document.getElementById('addToCartForm');
    if (addForm) {
        addForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(addForm);
            fd.set('action', 'add');
            try {
                const res = await fetch((window.MAPU_BASE || '') + '/api/cart', { method: 'POST', body: fd });
                const data = await res.json();
                if (data.ok) {
                    const badge = document.getElementById('headerCartCount');
                    if (badge && typeof data.cart_count !== 'undefined') badge.textContent = data.cart_count;
                    window.showToast(data.message || 'Đã thêm vào giỏ hàng!');
                } else if (data.require_login) {
                    window.showToast(data.message || 'Vui lòng đăng nhập để mua sản phẩm.', true);
                    setTimeout(() => { window.location.href = data.redirect || ((window.MAPU_BASE || '') + '/dang-nhap'); }, 650);
                } else {
                    window.showToast(data.message || 'Không thể thêm vào giỏ hàng.', true);
                }
            } catch (err) {
                addForm.submit();
            }
        });

        if (pdBuyNowBtn) {
            pdBuyNowBtn.addEventListener('click', async () => {
                const fd = new FormData(addForm);
                fd.set('action', 'buy_now');
                pdBuyNowBtn.disabled = true;
                try {
                    const res = await fetch((window.MAPU_BASE || '') + '/api/cart', { method: 'POST', body: fd });
                    const data = await res.json();
                    if (data.ok) {
                        window.location.href = data.redirect || ((window.MAPU_BASE || '') + '/thanh-toan?mode=buy_now');
                    } else if (data.require_login) {
                        window.showToast(data.message || 'Vui lòng đăng nhập để mua sản phẩm.', true);
                        setTimeout(() => { window.location.href = data.redirect || ((window.MAPU_BASE || '') + '/dang-nhap'); }, 650);
                    } else {
                        pdBuyNowBtn.disabled = false;
                        window.showToast(data.message || 'Không thể đặt hàng sản phẩm này.', true);
                    }
                } catch (err) {
                    const actInp = addForm.querySelector('input[name="form_action"]');
                    if (actInp) actInp.value = 'buy_now';
                    addForm.submit();
                }
            });
        }
    }

    // Tabs
    document.querySelectorAll('.pd-tab-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const target = btn.dataset.tab;
            document.querySelectorAll('.pd-tab-btn').forEach(b => b.classList.remove('active'));
            document.querySelectorAll('.pd-tab-panel').forEach(p => p.classList.remove('active'));
            btn.classList.add('active');
            const panel = document.getElementById(target);
            if (panel) panel.classList.add('active');
        });
    });

    // 6. Quick View Modal
    const qvModal = document.getElementById('quickViewModal');
    const qvBody = document.getElementById('quickViewBody');
    const qvClose = document.getElementById('quickViewClose');
    if (qvModal && qvBody) {
        const closeQv = () => qvModal.classList.remove('open');
        if (qvClose) qvClose.addEventListener('click', closeQv);
        qvModal.addEventListener('click', e => { if (e.target === qvModal) closeQv(); });

        document.addEventListener('click', async (e) => {
            const btn = e.target.closest('[data-quick-view]');
            if (!btn) return;
            const id = btn.dataset.quickView;
            qvBody.innerHTML = '<div class="qv-loading">Đang tải thông tin sản phẩm...</div>';
            qvModal.classList.add('open');
            try {
                const res = await fetch((window.MAPU_BASE || '') + '/api/quick-view?id=' + encodeURIComponent(id));
                const data = await res.json();
                if (!data.ok) throw new Error(data.message);
                const p = data.product;
                const colors = [...new Map(data.variants.map(v => [v.color_name, v])).values()];
                const sizes = [...new Set(data.variants.map(v => v.size_label))];

                qvBody.innerHTML = `
                    <div class="qv-grid">
                        <div class="qv-img-box"><img id="qvImg" src="${p.image}" alt="${p.name}"></div>
                        <div>
                            <h3 class="qv-title">${p.name}</h3>
                            <div class="qv-price">${p.price_fmt}</div>
                            <p class="qv-desc">${p.short_desc || ''}</p>
                            ${colors.length ? `<div class="form-group"><label>Màu sắc</label><select id="qvColor">${colors.map(c => `<option value="${c.color_name}" data-img="${c.image}">${c.color_name}</option>`).join('')}</select></div>` : ''}
                            ${sizes.length ? `<div class="form-group"><label>Size</label><select id="qvSize">${sizes.map(s => `<option value="${s}">${s}</option>`).join('')}</select></div>` : ''}
                            <div style="display:flex;gap:10px;margin-top:16px;">
                                <button type="button" class="btn-teal" id="qvAddBtn" style="flex:1;">THÊM VÀO GIỎ HÀNG</button>
                                <a href="${p.url}" class="btn-outline">Chi tiết</a>
                            </div>
                        </div>
                    </div>
                `;
                const qvColor = document.getElementById('qvColor');
                const qvSizeSel = document.getElementById('qvSize');
                const qvPriceEl = qvBody.querySelector('.qv-price');
                const syncQvVariant = () => {
                    const c = qvColor ? qvColor.value : '';
                    const s = qvSizeSel ? qvSizeSel.value : '';
                    const mv = data.variants.find(v => v.color_name === c && v.size_label === s)
                        || data.variants.find(v => v.color_name === c);
                    if (mv) {
                        if (qvPriceEl && mv.price_fmt) qvPriceEl.textContent = mv.price_fmt;
                        const qvImg = document.getElementById('qvImg');
                        if (qvImg && mv.image) qvImg.src = mv.image;
                    }
                };
                if (qvColor) qvColor.addEventListener('change', syncQvVariant);
                if (qvSizeSel) qvSizeSel.addEventListener('change', syncQvVariant);
                syncQvVariant();
                document.getElementById('qvAddBtn').addEventListener('click', async () => {
                    const fd = new FormData();
                    fd.append('csrf_token', window.MAPU_CSRF || '');
                    fd.append('action', 'add');
                    fd.append('product_id', p.id);
                    fd.append('qty', '1');
                    fd.append('color', qvColor ? qvColor.value : '');
                    const qvSize = document.getElementById('qvSize');
                    fd.append('size', qvSize ? qvSize.value : '');
                    const r = await fetch((window.MAPU_BASE || '') + '/api/cart', { method: 'POST', body: fd });
                    const jr = await r.json();
                    if (jr.ok) {
                        const badge = document.getElementById('headerCartCount');
                        if (badge) badge.textContent = jr.cart_count;
                        window.showToast(jr.message);
                        closeQv();
                    } else if (jr.require_login) {
                        window.showToast(jr.message || 'Vui lòng đăng nhập để mua sản phẩm.', true);
                        setTimeout(() => { window.location.href = jr.redirect || ((window.MAPU_BASE || '') + '/dang-nhap'); }, 650);
                    } else {
                        window.showToast(jr.message || 'Lỗi thêm giỏ hàng', true);
                    }
                });
            } catch (err) {
                qvBody.innerHTML = '<p class="muted">Không thể tải sản phẩm.</p>';
            }
        });
    }

    // 6b. Cart Page AJAX (tăng/giảm số lượng, xóa sản phẩm, áp mã giảm giá không reload trang)
    const cartRoot = document.getElementById('cartPageRoot');
    if (cartRoot) {
        const updateCartSummaryUI = (cart) => {
            if (!cart) return;
            const badge = document.getElementById('headerCartCount');
            if (badge && typeof cart.cart_count !== 'undefined') {
                badge.textContent = cart.cart_count;
            }
            if (cart.item_count === 0) {
                const shopUrl = cartRoot.dataset.shopUrl || ((window.MAPU_BASE || '') + '/san-pham');
                cartRoot.innerHTML = `
                    <div class="empty-state">
                        <h2>Giỏ hàng của bạn đang trống</h2>
                        <p>Khám phá ngay các mẫu giày thể thao, giày da, dép và sandal chính hãng tại Mapu.</p>
                        <a href="${shopUrl}" class="btn-teal">Tiếp tục mua sắm</a>
                    </div>
                `;
                return;
            }
            const discWrap = document.getElementById('cartDiscountLines');
            const subEl = document.getElementById('cartSubtotalVal');
            const codeEl = document.getElementById('cartCouponLabel');
            const discEl = document.getElementById('cartDiscountVal');
            const totEl = document.getElementById('cartTotalVal');
            if (discWrap) discWrap.style.display = cart.discount > 0 ? '' : 'none';
            if (subEl) subEl.textContent = cart.subtotal_fmt;
            if (codeEl) codeEl.textContent = cart.coupon_code || '';
            if (discEl) discEl.textContent = '-' + cart.discount_fmt;
            if (totEl) totEl.textContent = cart.total_fmt;
        };

        const postCartApi = async (fields) => {
            const fd = new FormData();
            fd.append('csrf_token', window.MAPU_CSRF || '');
            Object.entries(fields).forEach(([k, v]) => fd.append(k, String(v)));
            const res = await fetch((window.MAPU_BASE || '') + '/api/cart', { method: 'POST', body: fd });
            return res.json();
        };

        cartRoot.addEventListener('click', async (e) => {
            const qtyBtn = e.target.closest('.js-cart-qty-btn');
            if (qtyBtn) {
                e.preventDefault();
                const row = qtyBtn.closest('.cart-item-row');
                if (!row || row.classList.contains('is-busy')) return;
                const key = row.dataset.cartKey || '';
                const maxStock = parseInt(row.dataset.maxStock || '99', 10);
                const qtyDisplay = row.querySelector('.js-cart-qty-val');
                const curQty = parseInt(qtyDisplay ? qtyDisplay.textContent : '1', 10) || 1;
                const delta = parseInt(qtyBtn.dataset.delta || '0', 10);
                const nextQty = Math.min(maxStock, Math.max(0, curQty + delta));

                row.classList.add('is-busy');
                try {
                    const data = await postCartApi({ action: 'update', key, qty: nextQty });
                    if (data.ok && data.cart) {
                        const updated = data.cart.items && data.cart.items[key];
                        if (!updated) {
                            row.remove();
                        } else {
                            if (qtyDisplay) qtyDisplay.textContent = updated.qty;
                            const lineTotalEl = row.querySelector('.js-cart-line-total');
                            if (lineTotalEl) lineTotalEl.textContent = updated.line_total_fmt;
                        }
                        updateCartSummaryUI(data.cart);
                        if (nextQty <= 0) window.showToast(data.message || 'Đã xóa sản phẩm.');
                    } else {
                        window.showToast((data && data.message) || 'Không thể cập nhật giỏ hàng.', true);
                    }
                } catch (err) {
                    window.showToast('Lỗi kết nối khi cập nhật giỏ hàng.', true);
                } finally {
                    row.classList.remove('is-busy');
                }
                return;
            }

            const removeBtn = e.target.closest('.js-cart-remove-btn');
            if (removeBtn) {
                e.preventDefault();
                const row = removeBtn.closest('.cart-item-row');
                if (!row || row.classList.contains('is-busy')) return;
                const key = row.dataset.cartKey || '';
                row.classList.add('is-busy');
                try {
                    const data = await postCartApi({ action: 'remove', key });
                    if (data.ok && data.cart) {
                        row.remove();
                        updateCartSummaryUI(data.cart);
                        window.showToast(data.message || 'Đã xóa sản phẩm khỏi giỏ hàng.');
                    } else {
                        window.showToast((data && data.message) || 'Không thể xóa sản phẩm.', true);
                    }
                } catch (err) {
                    window.showToast('Lỗi kết nối khi xóa sản phẩm.', true);
                } finally {
                    row.classList.remove('is-busy');
                }
            }
        });

        const couponForm = document.getElementById('cartCouponForm');
        if (couponForm) {
            couponForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const inp = document.getElementById('cartCouponInput');
                const code = inp ? inp.value.trim() : '';
                try {
                    const data = await postCartApi({ action: 'apply_coupon', coupon_code: code });
                    if (data.cart) updateCartSummaryUI(data.cart);
                    window.showToast(data.message || 'Đã xử lý mã giảm giá.', !data.ok);
                } catch (err) {
                    couponForm.submit();
                }
            });
        }
    }

    // 7. Checkout interactions
    const toggleAddrBtn = document.getElementById('toggleEditAddrBtn');
    const addrGrid = document.getElementById('addressFieldsGrid');
    if (toggleAddrBtn && addrGrid) {
        toggleAddrBtn.addEventListener('click', () => {
            addrGrid.classList.toggle('is-collapsed');
            toggleAddrBtn.textContent = addrGrid.classList.contains('is-collapsed') ? 'Chỉnh sửa' : 'Thu gọn';
        });
    }

    document.querySelectorAll('[data-payment-card]').forEach(card => {
        const radio = card.querySelector('input[type="radio"]');
        if (radio) {
            radio.addEventListener('change', () => {
                document.querySelectorAll('[data-payment-card]').forEach(c => c.classList.remove('active'));
                card.classList.add('active');
            });
        }
    });

    const toggleNote = document.getElementById('toggleOrderNote');
    const noteWrap = document.getElementById('orderNoteWrap');
    if (toggleNote && noteWrap) {
        toggleNote.addEventListener('change', () => {
            noteWrap.style.display = toggleNote.checked ? 'block' : 'none';
        });
    }

    // 8. Password visibility toggles
    document.querySelectorAll('.toggle-pass-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const inp = btn.previousElementSibling;
            if (inp) inp.type = inp.type === 'password' ? 'text' : 'password';
        });
    });
})();
