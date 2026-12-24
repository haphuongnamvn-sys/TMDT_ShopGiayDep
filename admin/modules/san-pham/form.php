<?php
/**
 * Form Thêm / Chỉnh sửa Sản phẩm (Biến thể giá, Thư viện ảnh, Thông tin bổ sung, Danh mục)
 */
$allCats = $pdo->query("SELECT * FROM categories ORDER BY parent_id IS NOT NULL, sort_order ASC, id ASC")->fetchAll();
$catTreeAdmin = [];
foreach ($allCats as $c) {
    if ($c['parent_id'] === null) {
        $catTreeAdmin[(int)$c['id']] = ['parent' => $c, 'children' => []];
    }
}
foreach ($allCats as $c) {
    if ($c['parent_id'] !== null && isset($catTreeAdmin[(int)$c['parent_id']])) {
        $catTreeAdmin[(int)$c['parent_id']]['children'][] = $c;
    }
}

$existingGallery = [];
if ($editProd) {
    foreach (get_product_images($pdo, (int)$editProd['id']) as $gPath) {
        if ($gPath && $gPath !== $editProd['image'] && !in_array($gPath, $existingGallery, true)) {
            $existingGallery[] = $gPath;
        }
    }
}

$editProdVars = $editProd ? get_product_variants($pdo, (int)$editProd['id']) : [];

$mainImgPath = $editProd['image'] ?? 'assets/images/products/hunter-running-trang.png';
$productImagePool = [$mainImgPath];
foreach ($existingGallery as $gp) {
    if ($gp !== '' && !in_array($gp, $productImagePool, true)) {
        $productImagePool[] = $gp;
    }
}
$colorImgMap = [];
foreach ($editProdVars as $ev) {
    $cn = (string)$ev['color_name'];
    $vImg = trim((string)($ev['image'] ?? ''));
    if ($vImg === '') {
        $vImg = $mainImgPath;
    }
    if (!isset($colorImgMap[$cn])) {
        $colorImgMap[$cn] = $vImg;
    }
    if (!in_array($vImg, $productImagePool, true)) {
        $productImagePool[] = $vImg;
    }
}

$defaultColorsCsv = !empty($editProdVars)
    ? implode(', ', array_unique(array_column($editProdVars, 'color_name')))
    : 'Đen, Trắng';
$defaultSizesCsv = !empty($editProdVars)
    ? implode(', ', array_unique(array_column($editProdVars, 'size_label')))
    : '39, 40, 41, 42';

$decodedSpecs = $editProd ? get_product_specs($pdo, (int)$editProd['id']) : [];
if (empty($decodedSpecs)) {
    $editSpecsList = [
        'Thương hiệu' => SITE_NAME,
        'Màu sắc'     => $defaultColorsCsv,
        'Kích thước'  => $defaultSizesCsv,
        'Bảo hành'    => 'Đổi size trong 7 ngày, bảo hành keo chỉ 6 tháng',
    ];
} else {
    $editSpecsList = $decodedSpecs;
}
?>
<form method="post" action="<?= url('quan-tri/san-pham') ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="admin_action" value="save_product">
    <input type="hidden" name="id" value="<?= (int)($editProd['id'] ?? 0) ?>">
    <input type="hidden" name="existing_image" value="<?= e($editProd['image'] ?? 'assets/images/products/hunter-running-trang.png') ?>">

    <div class="adm-prod-workspace">
        <!-- CỘT TRÁI (NỘI DUNG CHÍNH) -->
        <div class="adm-prod-main">
            <!-- 1. Tên sản phẩm -->
            <div class="adm-prod-name-wrap">
                <input type="text" name="name" class="adm-prod-name-input" required autofocus value="<?= e($editProd['name'] ?? '') ?>" placeholder="Nhập tên sản phẩm... (VD: Giày Chạy Bộ Biti's Hunter Running)">
            </div>

            <!-- 2. Mô tả chi tiết sản phẩm -->
            <div class="adm-panel">
                <div class="adm-panel-head">
                    <h3>Mô tả chi tiết sản phẩm</h3>
                </div>
                <div class="adm-panel-body">
                    <textarea name="description" rows="11" class="adm-textarea-clean adm-textarea-detail" placeholder="Nhập thông tin chi tiết về chất liệu, công nghệ đế, thiết kế, hướng dẫn bảo quản (hỗ trợ HTML cơ bản)..."><?= e($editProd['description'] ?? '') ?></textarea>
                </div>
            </div>

            <!-- 3. Dữ liệu sản phẩm -->
            <div class="adm-panel">
                <div class="adm-panel-head">
                    <h3>Dữ liệu sản phẩm</h3>
                </div>
                <div class="adm-pdata-grid">
                    <div class="adm-pdata-tabs" role="tablist">
                        <button type="button" class="adm-pdata-tab active" data-pdata-tab="pdata-general">Giá bán &amp; Mã hàng</button>
                        <button type="button" class="adm-pdata-tab" data-pdata-tab="pdata-variants">Biến thể (Màu &amp; Size)</button>
                        <button type="button" class="adm-pdata-tab" data-pdata-tab="pdata-specs">Thông tin bổ sung</button>
                    </div>
                    <div class="adm-pdata-panels">
                        <div class="adm-pdata-panel active" id="pdata-general">
                            <div class="adm-inline-field">
                                <label>Giá bán gốc (VNĐ) <span class="adm-req">*</span></label>
                                <input type="number" name="price" id="admBasePriceInput" required min="0" value="<?= (int)($editProd['price'] ?? 500000) ?>">
                            </div>
                            <div class="adm-inline-field" style="margin-bottom:0;">
                                <label>Mã hàng (SKU)</label>
                                <input type="text" value="<?= $editProd && !empty($editProd['sku']) ? e($editProd['sku']) : 'Hệ thống tự sinh khi lưu (VD: MP-0048)' ?>" readonly disabled class="adm-input-readonly">
                            </div>
                            <small class="adm-help" style="margin-top:10px;">Giá gốc dùng làm giá mặc định khi tạo biến thể mới. Bạn có thể chỉnh giá riêng cho từng biến thể ở tab <strong>Biến thể (Màu &amp; Size)</strong>; số lượng tồn kho được quản lý tại <a href="<?= url('quan-tri/san-pham?tab=inventory') ?>">tab <strong>Hàng trong kho</strong></a>.</small>
                        </div>

                        <div class="adm-pdata-panel" id="pdata-variants">
                            <div class="adm-var-gen-bar">
                                <div class="adm-field" style="margin-bottom:0;flex:1;">
                                    <label>Màu sắc (cách nhau dấu phẩy)</label>
                                    <input type="text" name="colors_csv" id="admColorsCsv" value="<?= e($defaultColorsCsv) ?>" placeholder="VD: Đen, Trắng, Nâu đậm">
                                </div>
                                <div class="adm-field" style="margin-bottom:0;flex:1;">
                                    <label>Size (cách nhau dấu phẩy)</label>
                                    <input type="text" name="sizes_csv" id="admSizesCsv" value="<?= e($defaultSizesCsv) ?>" placeholder="VD: 39, 40, 41, 42, 43">
                                </div>
                                <button type="button" class="adm-btn" id="admGenVariantsBtn" style="align-self:flex-end;">Tạo bảng biến thể</button>
                            </div>

                            <div class="adm-var-table-wrap">
                                <table class="adm-var-table">
                                    <thead>
                                        <tr>
                                            <th>Màu sắc</th>
                                            <th style="width:110px;">Size</th>
                                            <th style="width:180px;">Giá biến thể (VNĐ)</th>
                                            <th style="width:44px;"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="admVariantRows">
                                        <?php if (!empty($editProdVars)): ?>
                                            <?php foreach ($editProdVars as $ev): ?>
                                                <?php $evPrice = ((int)($ev['price'] ?? 0) > 0) ? (int)$ev['price'] : (int)$editProd['price']; ?>
                                                <tr>
                                                    <td><input type="text" name="var_color[]" value="<?= e($ev['color_name']) ?>" required></td>
                                                    <td><input type="text" name="var_size[]" value="<?= e($ev['size_label']) ?>" required></td>
                                                    <td><input type="number" name="var_price[]" value="<?= $evPrice ?>" min="0" required></td>
                                                    <td><button type="button" class="adm-var-del-btn" onclick="this.closest('tr').remove()" title="Xóa dòng">&times;</button></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:10px;gap:10px;flex-wrap:wrap;">
                                <button type="button" class="adm-btn adm-btn-sm" id="admAddVariantRowBtn">+ Thêm dòng biến thể</button>
                                <small class="adm-help" style="margin:0;">Tự nhập giá riêng cho từng biến thể (tồn kho quản lý tại <a href="<?= url('quan-tri/san-pham?tab=inventory') ?>">tab <strong>Hàng trong kho</strong></a>).</small>
                            </div>

                            <div class="adm-color-img-section" style="margin-top:16px;padding-top:14px;border-top:1px solid #e5e7eb;">
                                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;gap:8px;flex-wrap:wrap;">
                                    <strong style="font-size:13px;">Gán ảnh hiển thị cho từng màu biến thể</strong>
                                    <small class="adm-help" style="margin:0;">Chọn đúng ảnh trong thư viện sản phẩm để khi khách chọn màu sẽ đổi đúng ảnh.</small>
                                </div>
                                <div class="adm-var-table-wrap">
                                    <table class="adm-var-table">
                                        <thead>
                                            <tr>
                                                <th style="width:160px;">Màu sắc</th>
                                                <th style="width:56px;">Xem</th>
                                                <th>Ảnh gán cho màu này</th>
                                            </tr>
                                        </thead>
                                        <tbody id="admColorImageRows">
                                            <?php foreach ($colorImgMap as $cName => $cImgPath): ?>
                                                <tr>
                                                    <td>
                                                        <input type="hidden" name="color_img_name[]" value="<?= e($cName) ?>">
                                                        <strong><?= e($cName) ?></strong>
                                                    </td>
                                                    <td>
                                                        <img src="<?= asset($cImgPath) ?>" class="adm-color-img-prev" alt="<?= e($cName) ?>">
                                                    </td>
                                                    <td>
                                                        <select name="color_img_path[]" class="adm-color-img-select">
                                                            <?php foreach ($productImagePool as $poolPath): ?>
                                                                <option value="<?= e($poolPath) ?>" data-url="<?= e(asset($poolPath)) ?>" <?= $poolPath === $cImgPath ? 'selected' : '' ?>>
                                                                    <?= e(basename($poolPath)) ?><?= $poolPath === $mainImgPath ? ' (Ảnh chính)' : '' ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <div class="adm-pdata-panel" id="pdata-specs">
                            <div class="adm-var-table-wrap adm-specs-table-wrap">
                                <table class="adm-var-table">
                                    <thead>
                                        <tr>
                                            <th style="width:190px;">Tên thông số</th>
                                            <th>Nội dung hiển thị</th>
                                            <th style="width:44px;"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="admSpecRows">
                                        <?php foreach ($editSpecsList as $spLabel => $spVal): ?>
                                            <tr>
                                                <td><input type="text" name="spec_label[]" value="<?= e((string)$spLabel) ?>" placeholder="VD: Thương hiệu, Bảo hành..."></td>
                                                <td><input type="text" name="spec_value[]" value="<?= e((string)$spVal) ?>" placeholder="Nhập nội dung hiển thị..."></td>
                                                <td><button type="button" class="adm-var-del-btn" onclick="this.closest('tr').remove()" title="Xóa thông số">&times;</button></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:10px;gap:10px;flex-wrap:wrap;">
                                <button type="button" class="adm-btn adm-btn-sm" id="admAddSpecRowBtn">+ Thêm thông số</button>
                                <small class="adm-help" style="margin:0;">Hiển thị tại bảng <strong>Thông tin bổ sung</strong> trên trang chi tiết sản phẩm.</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4. Mô tả ngắn -->
            <div class="adm-panel">
                <div class="adm-panel-head">
                    <h3>Mô tả ngắn</h3>
                </div>
                <div class="adm-panel-body">
                    <textarea name="short_desc" rows="3" class="adm-textarea-clean adm-textarea-short" placeholder="Tóm tắt ngắn gọn 1–2 câu đặc điểm nổi bật của sản phẩm..."><?= e($editProd['short_desc'] ?? '') ?></textarea>
                </div>
            </div>
        </div>

        <!-- CỘT PHẢI (XUẤT BẢN, ẢNH ĐẠI DIỆN, ẢNH BIẾN THỂ, DANH MỤC) -->
        <div class="adm-prod-side">
            <div class="adm-panel">
                <div class="adm-panel-head">
                    <h3>Xuất bản</h3>
                </div>
                <div class="adm-panel-body">
                    <label class="adm-inline-check">
                        <input type="checkbox" name="is_featured" value="1" <?= !empty($editProd['is_featured']) ? 'checked' : '' ?>>
                        <span>Đánh dấu là <strong>Sản phẩm nổi bật</strong></span>
                    </label>
                </div>
                <div class="adm-panel-foot">
                    <a href="<?= url('quan-tri/san-pham') ?>" class="adm-btn">Hủy</a>
                    <button type="submit" class="adm-btn adm-btn-primary"><?= $editProd ? 'Cập nhật' : 'Thêm sản phẩm' ?></button>
                </div>
            </div>

            <div class="adm-panel">
                <div class="adm-panel-head">
                    <h3>Ảnh đại diện sản phẩm</h3>
                </div>
                <div class="adm-panel-body">
                    <div class="adm-side-preview-box">
                        <img id="admProdImgPreview" src="<?= asset($editProd['image'] ?? 'assets/images/products/hunter-running-trang.png') ?>" alt="Ảnh đại diện">
                    </div>
                    <label class="adm-upload-link" for="admProdImgInput">Chọn ảnh đại diện mới...</label>
                    <input type="file" name="image_file" id="admProdImgInput" accept=".jpg,.jpeg,.png,.webp" class="adm-file-hidden">
                </div>
            </div>

            <div class="adm-panel">
                <div class="adm-panel-head">
                    <h3>Ảnh các biến thể</h3>
                </div>
                <div class="adm-panel-body">
                    <div class="adm-gallery-grid" id="admGalleryGrid">
                        <?php foreach ($existingGallery as $gPath): ?>
                            <div class="adm-gal-thumb">
                                <input type="hidden" name="existing_gallery[]" value="<?= e($gPath) ?>">
                                <img src="<?= asset($gPath) ?>" alt="Ảnh biến thể">
                                <button type="button" class="adm-gal-remove" title="Xóa ảnh này" onclick="this.parentElement.remove()">&times;</button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <label class="adm-upload-link" for="admGalleryInput">+ Thêm ảnh biến thể...</label>
                    <input type="file" name="gallery_files[]" id="admGalleryInput" accept=".jpg,.jpeg,.png,.webp" multiple class="adm-file-hidden">
                    <small class="adm-help">Có thể chọn nhiều ảnh cùng lúc để làm ảnh biến thể bên dưới ảnh chính.</small>
                </div>
            </div>

            <div class="adm-panel">
                <div class="adm-panel-head">
                    <h3>Danh mục sản phẩm</h3>
                </div>
                <div class="adm-panel-body">
                    <div class="adm-cat-checklist">
                        <?php foreach ($catTreeAdmin as $pId => $group): ?>
                            <?php $parent = $group['parent']; $children = $group['children']; ?>
                            <label class="adm-cl-item adm-cl-parent">
                                <input type="checkbox"
                                       class="js-adm-parent-cat"
                                       name="category_ids[]"
                                       value="<?= $pId ?>"
                                       data-parent-id="<?= $pId ?>"
                                       <?= in_array($pId, $editProdCatIds, true) ? 'checked' : '' ?>>
                                <span><?= e($parent['name']) ?></span>
                            </label>
                            <?php foreach ($children as $ch): ?>
                                <label class="adm-cl-item adm-cl-child">
                                    <input type="checkbox"
                                           class="js-adm-child-cat"
                                           name="category_ids[]"
                                           value="<?= (int)$ch['id'] ?>"
                                           data-of-parent="<?= $pId ?>"
                                           <?= in_array((int)$ch['id'], $editProdCatIds, true) ? 'checked' : '' ?>>
                                    <span><?= e($ch['name']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
(function () {
    document.querySelectorAll('.adm-pdata-tab').forEach(btn => {
        btn.addEventListener('click', () => {
            const targetId = btn.dataset.pdataTab;
            document.querySelectorAll('.adm-pdata-tab').forEach(b => b.classList.remove('active'));
            document.querySelectorAll('.adm-pdata-panel').forEach(p => p.classList.remove('active'));
            btn.classList.add('active');
            const panel = document.getElementById(targetId);
            if (panel) panel.classList.add('active');
        });
    });

    const fileInp = document.getElementById('admProdImgInput');
    const preview = document.getElementById('admProdImgPreview');
    if (fileInp && preview) {
        fileInp.addEventListener('change', () => {
            const f = fileInp.files && fileInp.files[0];
            if (f) preview.src = URL.createObjectURL(f);
        });
    }

    const galInp = document.getElementById('admGalleryInput');
    const galGrid = document.getElementById('admGalleryGrid');
    if (galInp && galGrid) {
        galInp.addEventListener('change', () => {
            galGrid.querySelectorAll('.adm-gal-thumb.is-new').forEach(el => el.remove());
            Array.from(galInp.files || []).forEach(f => {
                const box = document.createElement('div');
                box.className = 'adm-gal-thumb is-new';
                const img = document.createElement('img');
                img.src = URL.createObjectURL(f);
                img.alt = f.name;
                box.appendChild(img);
                galGrid.appendChild(box);
            });
        });
    }

    document.querySelectorAll('.js-adm-child-cat').forEach(ch => {
        ch.addEventListener('change', () => {
            if (ch.checked) {
                const p = document.querySelector('.js-adm-parent-cat[data-parent-id="' + ch.dataset.ofParent + '"]');
                if (p) p.checked = true;
            }
        });
    });
    document.querySelectorAll('.js-adm-parent-cat').forEach(p => {
        p.addEventListener('change', () => {
            if (!p.checked) {
                document.querySelectorAll('.js-adm-child-cat[data-of-parent="' + p.dataset.parentId + '"]').forEach(ch => {
                    ch.checked = false;
                });
            }
        });
    });

    const escHtml = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
    const varTbody = document.getElementById('admVariantRows');
    const genBtn = document.getElementById('admGenVariantsBtn');
    const addRowBtn = document.getElementById('admAddVariantRowBtn');
    const basePriceInp = document.getElementById('admBasePriceInput');
    const colorsCsvInp = document.getElementById('admColorsCsv');
    const sizesCsvInp = document.getElementById('admSizesCsv');
    const specTbody = document.getElementById('admSpecRows');
    const addSpecBtn = document.getElementById('admAddSpecRowBtn');
    const colorImgTbody = document.getElementById('admColorImageRows');
    const productImagePool = <?= json_encode(array_map(function ($p) use ($mainImgPath) {
        return [
            'path'  => $p,
            'url'   => asset($p),
            'label' => basename($p) . ($p === $mainImgPath ? ' (Ảnh chính)' : ''),
        ];
    }, $productImagePool), JSON_UNESCAPED_UNICODE) ?>;

    function bindColorImgSelect(sel) {
        sel.addEventListener('change', () => {
            const opt = sel.options[sel.selectedIndex];
            const prevImg = sel.closest('tr') ? sel.closest('tr').querySelector('.adm-color-img-prev') : null;
            if (prevImg && opt && opt.dataset.url) {
                prevImg.src = opt.dataset.url;
            }
        });
    }

    function syncColorImageRows() {
        if (!varTbody || !colorImgTbody) return;
        const currentSelections = {};
        colorImgTbody.querySelectorAll('tr').forEach(tr => {
            const nInp = tr.querySelector('input[name="color_img_name[]"]');
            const pSel = tr.querySelector('select[name="color_img_path[]"]');
            if (nInp && pSel) {
                currentSelections[nInp.value.trim().toLowerCase()] = pSel.value;
            }
        });

        const uniqueColors = [];
        const seen = {};
        varTbody.querySelectorAll('input[name="var_color[]"]').forEach(inp => {
            const c = inp.value.trim();
            const key = c.toLowerCase();
            if (c !== '' && !seen[key]) {
                seen[key] = true;
                uniqueColors.push(c);
            }
        });

        colorImgTbody.innerHTML = '';
        uniqueColors.forEach(cName => {
            const key = cName.toLowerCase();
            const chosenPath = currentSelections[key] || (productImagePool[0] ? productImagePool[0].path : '');
            const chosenObj = productImagePool.find(x => x.path === chosenPath) || productImagePool[0] || { path: '', url: '', label: '' };
            const tr = document.createElement('tr');
            const optionsHtml = productImagePool.map(item =>
                '<option value="' + escHtml(item.path) + '" data-url="' + escHtml(item.url) + '"' + (item.path === chosenObj.path ? ' selected' : '') + '>' + escHtml(item.label) + '</option>'
            ).join('');
            tr.innerHTML =
                '<td><input type="hidden" name="color_img_name[]" value="' + escHtml(cName) + '"><strong>' + escHtml(cName) + '</strong></td>' +
                '<td><img src="' + escHtml(chosenObj.url) + '" class="adm-color-img-prev" alt="' + escHtml(cName) + '"></td>' +
                '<td><select name="color_img_path[]" class="adm-color-img-select">' + optionsHtml + '</select></td>';
            const sel = tr.querySelector('select');
            if (sel) bindColorImgSelect(sel);
            colorImgTbody.appendChild(tr);
        });
    }

    if (colorImgTbody) {
        colorImgTbody.querySelectorAll('.adm-color-img-select').forEach(bindColorImgSelect);
    }
    if (varTbody) {
        varTbody.addEventListener('change', (e) => {
            if (e.target && e.target.name === 'var_color[]') syncColorImageRows();
        });
        varTbody.addEventListener('click', (e) => {
            if (e.target && e.target.classList.contains('adm-var-del-btn')) {
                setTimeout(syncColorImageRows, 0);
            }
        });
    }

    function syncSpecByLabel(targetLabel, newVal) {
        if (!specTbody || !newVal) return;
        specTbody.querySelectorAll('tr').forEach(tr => {
            const lbl = tr.querySelector('input[name="spec_label[]"]');
            const val = tr.querySelector('input[name="spec_value[]"]');
            if (lbl && val && lbl.value.trim().toLowerCase() === targetLabel.toLowerCase()) {
                val.value = newVal;
            }
        });
    }

    function appendVariantRow(color, size, price) {
        if (!varTbody) return;
        const tr = document.createElement('tr');
        tr.innerHTML =
            '<td><input type="text" name="var_color[]" value="' + escHtml(color) + '" required placeholder="VD: Đen"></td>' +
            '<td><input type="text" name="var_size[]" value="' + escHtml(size) + '" required placeholder="VD: 40"></td>' +
            '<td><input type="number" name="var_price[]" value="' + (parseInt(price, 10) || 0) + '" min="0" required></td>' +
            '<td><button type="button" class="adm-var-del-btn" title="Xóa dòng">&times;</button></td>';
        tr.querySelector('.adm-var-del-btn').addEventListener('click', () => tr.remove());
        varTbody.appendChild(tr);
    }

    if (genBtn && varTbody) {
        genBtn.addEventListener('click', () => {
            const colors = (colorsCsvInp ? colorsCsvInp.value : '').split(',').map(s => s.trim()).filter(Boolean);
            const sizes = (sizesCsvInp ? sizesCsvInp.value : '').split(',').map(s => s.trim()).filter(Boolean);
            const basePrice = parseInt(basePriceInp ? basePriceInp.value : '500000', 10) || 500000;
            if (!colors.length || !sizes.length) return;
            varTbody.innerHTML = '';
            colors.forEach(c => {
                sizes.forEach(s => appendVariantRow(c, s, basePrice));
            });
            syncSpecByLabel('Màu sắc', colors.join(', '));
            syncSpecByLabel('Kích thước', sizes.join(', '));
            syncColorImageRows();
        });
    }
    if (addRowBtn && varTbody) {
        addRowBtn.addEventListener('click', () => {
            const basePrice = parseInt(basePriceInp ? basePriceInp.value : '500000', 10) || 500000;
            appendVariantRow('', '', basePrice);
        });
    }

    if (addSpecBtn && specTbody) {
        addSpecBtn.addEventListener('click', () => {
            const tr = document.createElement('tr');
            tr.innerHTML =
                '<td><input type="text" name="spec_label[]" value="" placeholder="VD: Chất liệu, Xuất xứ..."></td>' +
                '<td><input type="text" name="spec_value[]" value="" placeholder="Nhập nội dung hiển thị..."></td>' +
                '<td><button type="button" class="adm-var-del-btn" title="Xóa thông số">&times;</button></td>';
            tr.querySelector('.adm-var-del-btn').addEventListener('click', () => tr.remove());
            specTbody.appendChild(tr);
        });
    }
})();
</script>
