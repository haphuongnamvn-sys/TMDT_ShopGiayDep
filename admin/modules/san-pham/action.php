<?php
/**
 * Xử lý POST (Thêm / Sửa / Xóa) cho Module Sản phẩm
 */
if ($act === 'save_product') {
    $id       = (int)($_POST['id'] ?? 0);
    $name     = trim((string)($_POST['name'] ?? ''));
    $price    = max(0, (int)($_POST['price'] ?? 0));
    $featured = !empty($_POST['is_featured']) ? 1 : 0;
    $status   = 'published';
    $short    = trim((string)($_POST['short_desc'] ?? ''));
    $desc     = trim((string)($_POST['description'] ?? ''));
    $catIds   = array_map('intval', (array)($_POST['category_ids'] ?? []));
    $imgPath  = trim((string)($_POST['existing_image'] ?? 'assets/images/products/hunter-running-trang.png'));

    // Tự động sinh đường dẫn (slug) duy nhất từ tên sản phẩm
    $baseSlug = slugify($name);
    $slug = $baseSlug;
    $slugSuffix = 2;
    $chkProdSlug = $pdo->prepare("SELECT id FROM products WHERE slug = ? AND id != ? LIMIT 1");
    while (true) {
        $chkProdSlug->execute([$slug, $id]);
        if (!$chkProdSlug->fetch()) break;
        $slug = $baseSlug . '-' . $slugSuffix++;
    }

    // Tự động sinh mã SKU duy nhất (giữ nguyên SKU cũ nếu đang chỉnh sửa)
    $sku = '';
    if ($id > 0) {
        $sStmt = $pdo->prepare("SELECT sku FROM products WHERE id = ? LIMIT 1");
        $sStmt->execute([$id]);
        $sku = trim((string)($sStmt->fetchColumn() ?: ''));
    }
    if ($sku === '') {
        $nextNum = (int)$pdo->query("SELECT COALESCE(MAX(id), 0) + 1 FROM products")->fetchColumn();
        $chkSku = $pdo->prepare("SELECT id FROM products WHERE sku = ? LIMIT 1");
        do {
            $sku = sprintf('MP-%04d', $nextNum);
            $chkSku->execute([$sku]);
            $exists = (bool)$chkSku->fetch();
            $nextNum++;
        } while ($exists);
    }

    // Xử lý upload ảnh đại diện sản phẩm mới (nếu có)
    $uploadDir = __DIR__ . '/../../../assets/images/products';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0775, true);

    if (!empty($_FILES['image_file']['name']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['image_file']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $newName = slugify($name) . '-' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['image_file']['tmp_name'], $uploadDir . '/' . $newName)) {
                $imgPath = 'assets/images/products/' . $newName;
            }
        }
    }

    // Xử lý thư viện ảnh biến thể
    $galleryList = [$imgPath];
    $keptGallery = (array)($_POST['existing_gallery'] ?? []);
    foreach ($keptGallery as $gItem) {
        $gItem = trim((string)$gItem);
        if ($gItem !== '' && !in_array($gItem, $galleryList, true)) {
            $galleryList[] = $gItem;
        }
    }
    if (!empty($_FILES['gallery_files']['name']) && is_array($_FILES['gallery_files']['name'])) {
        $totalFiles = count($_FILES['gallery_files']['name']);
        for ($fi = 0; $fi < $totalFiles; $fi++) {
            if (($_FILES['gallery_files']['error'][$fi] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                continue;
            }
            $origName = (string)$_FILES['gallery_files']['name'][$fi];
            $tmpName  = (string)$_FILES['gallery_files']['tmp_name'][$fi];
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $gName = slugify($name) . '-var-' . time() . '-' . $fi . '.' . $ext;
                if (move_uploaded_file($tmpName, $uploadDir . '/' . $gName)) {
                    $relPath = 'assets/images/products/' . $gName;
                    if (!in_array($relPath, $galleryList, true)) {
                        $galleryList[] = $relPath;
                    }
                }
            }
        }
    }
    $galleryJson = json_encode($galleryList, JSON_UNESCAPED_UNICODE);

    if ($name !== '') {
        // Giữ nguyên tồn kho hiện có khi sửa sản phẩm (tồn kho quản lý tại mục Hàng trong kho)
        $existingProdStock = 10;
        $existingVarStockMap = [];
        if ($id > 0) {
            $stStmt = $pdo->prepare("SELECT stock FROM products WHERE id = ? LIMIT 1");
            $stStmt->execute([$id]);
            $fetchedStock = $stStmt->fetchColumn();
            if ($fetchedStock !== false) {
                $existingProdStock = max(0, (int)$fetchedStock);
            }
            $evStmt = $pdo->prepare("SELECT color_name, size_label, stock FROM product_variants WHERE product_id = ?");
            $evStmt->execute([$id]);
            foreach ($evStmt->fetchAll() as $evRow) {
                $evKey = mb_strtolower(trim((string)$evRow['color_name']), 'UTF-8') . '|' . mb_strtolower(trim((string)$evRow['size_label']), 'UTF-8');
                $existingVarStockMap[$evKey] = max(0, (int)$evRow['stock']);
            }
        }

        // Đọc danh sách biến thể do quản trị viên tự nhập giá
        $varColors = (array)($_POST['var_color'] ?? []);
        $varSizes  = (array)($_POST['var_size'] ?? []);
        $varPrices = (array)($_POST['var_price'] ?? []);
        $customVariants = [];
        $hexMap = ['Đen'=>'#111111','Trắng'=>'#FFFFFF','Xanh dương'=>'#2563EB','Xám'=>'#6B7280','Nâu'=>'#8B6248','Nâu đậm'=>'#4A2C1D','Xanh lá cây'=>'#16A34A','Xanh lá đậm'=>'#14535E'];

        $colorImgOrder = [];
        for ($vi = 0; $vi < count($varColors); $vi++) {
            $vc = trim((string)($varColors[$vi] ?? ''));
            $vs = trim((string)($varSizes[$vi] ?? ''));
            if ($vc === '' && $vs === '') continue;
            if ($vc === '') $vc = 'Mặc định';
            if ($vs === '') $vs = 'Freesize';
            if (!isset($colorImgOrder[$vc])) {
                $colorImgOrder[$vc] = count($colorImgOrder);
            }
            $vp = max(0, (int)($varPrices[$vi] ?? $price));
            if ($vp <= 0) $vp = $price;
            $vKey = mb_strtolower($vc, 'UTF-8') . '|' . mb_strtolower($vs, 'UTF-8');
            $vst = array_key_exists($vKey, $existingVarStockMap) ? $existingVarStockMap[$vKey] : 10;
            $vImg = $galleryList[$colorImgOrder[$vc]] ?? $imgPath;
            $customVariants[] = [
                'color' => $vc,
                'hex'   => $hexMap[$vc] ?? '#222222',
                'size'  => $vs,
                'price' => $vp,
                'stock' => $vst,
                'image' => $vImg,
            ];
        }

        // Xây dựng Thông tin bổ sung (specs_json)
        $fallbackColors = array_values(array_filter(array_map('trim', explode(',', (string)($_POST['colors_csv'] ?? 'Đen, Trắng')))));
        $fallbackSizes  = array_values(array_filter(array_map('trim', explode(',', (string)($_POST['sizes_csv'] ?? '39, 40, 41, 42')))));
        $actualColors   = !empty($customVariants) ? array_values(array_unique(array_column($customVariants, 'color'))) : $fallbackColors;
        $actualSizes    = !empty($customVariants) ? array_values(array_unique(array_column($customVariants, 'size'))) : $fallbackSizes;

        $specLabels = (array)($_POST['spec_label'] ?? []);
        $specValues = (array)($_POST['spec_value'] ?? []);
        $specsArr = [];
        for ($si = 0; $si < count($specLabels); $si++) {
            $sl = trim((string)($specLabels[$si] ?? ''));
            $sv = trim((string)($specValues[$si] ?? ''));
            if ($sl === '') continue;
            if ($sv === '') {
                $slLower = mb_strtolower($sl, 'UTF-8');
                if ($slLower === 'màu sắc') {
                    $sv = implode(', ', $actualColors);
                } elseif ($slLower === 'kích thước') {
                    $sv = implode(', ', $actualSizes);
                } elseif ($slLower === 'thương hiệu') {
                    $sv = SITE_NAME;
                }
            }
            if ($sv !== '') {
                $specsArr[$sl] = $sv;
            }
        }
        if (empty($specsArr)) {
            $specsArr = [
                'Thương hiệu' => SITE_NAME,
                'Màu sắc'     => implode(', ', $actualColors),
                'Kích thước'  => implode(', ', $actualSizes),
                'Bảo hành'    => 'Đổi size trong 7 ngày, bảo hành keo chỉ 6 tháng',
            ];
        }
        $specsJson = json_encode($specsArr, JSON_UNESCAPED_UNICODE);

        if (!empty($customVariants)) {
            $stock = array_sum(array_column($customVariants, 'stock'));
        } elseif ($id > 0) {
            $stock = $existingProdStock;
        } else {
            $stock = max(10, count($fallbackColors) * max(1, count($fallbackSizes)) * 10);
        }

        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE products SET name=?, slug=?, sku=?, price=?, stock=?, is_featured=?, status=?, short_desc=?, description=?, specs_json=?, image=?, gallery_json=? WHERE id=?");
            $stmt->execute([$name, $slug, $sku, $price, $stock, $featured, $status, $short, $desc, $specsJson, $imgPath, $galleryJson, $id]);
            $prodId = $id;

            if (!empty($customVariants)) {
                $pdo->prepare("DELETE FROM product_variants WHERE product_id = ?")->execute([$prodId]);
                $vIns = $pdo->prepare("INSERT INTO product_variants (product_id, color_name, color_hex, size_label, price, stock, image) VALUES (?, ?, ?, ?, ?, ?, ?)");
                foreach ($customVariants as $cv) {
                    $vIns->execute([$prodId, $cv['color'], $cv['hex'], $cv['size'], $cv['price'], $cv['stock'], $cv['image']]);
                }
            }
            flash_set('success', 'Đã cập nhật sản phẩm "' . $name . '".');
        } else {
            $stmt = $pdo->prepare("INSERT INTO products (name, slug, sku, price, stock, is_featured, status, short_desc, description, specs_json, image, gallery_json) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $slug, $sku, $price, $stock, $featured, $status, $short, $desc, $specsJson, $imgPath, $galleryJson]);
            $prodId = (int)$pdo->lastInsertId();

            $vIns = $pdo->prepare("INSERT INTO product_variants (product_id, color_name, color_hex, size_label, price, stock, image) VALUES (?, ?, ?, ?, ?, ?, ?)");
            if (!empty($customVariants)) {
                foreach ($customVariants as $cv) {
                    $vIns->execute([$prodId, $cv['color'], $cv['hex'], $cv['size'], $cv['price'], $cv['stock'], $cv['image']]);
                }
            } else {
                foreach ($fallbackColors as $cIdx => $c) {
                    $vImg = $galleryList[$cIdx] ?? $imgPath;
                    foreach ($fallbackSizes as $s) {
                        $vIns->execute([$prodId, $c, $hexMap[$c] ?? '#222222', $s, $price, 10, $vImg]);
                    }
                }
            }
            flash_set('success', 'Đã thêm sản phẩm mới "' . $name . '" (SKU: ' . $sku . ').');
        }

        // Gán danh mục
        $pdo->prepare("DELETE FROM product_categories WHERE product_id = ?")->execute([$prodId]);
        $pcIns = $pdo->prepare("INSERT INTO product_categories (product_id, category_id) VALUES (?, ?)");
        foreach ($catIds as $cid) {
            $pcIns->execute([$prodId, $cid]);
        }
    }
    redirect('quan-tri/san-pham');
}

if ($act === 'delete_product') {
    $id = (int)($_POST['id'] ?? 0);
    $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$id]);
    flash_set('success', 'Đã xóa sản phẩm.');
    redirect('quan-tri/san-pham');
}
