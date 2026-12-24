<?php
/**
 * Xử lý POST (Thêm / Sửa / Xóa) cho Module Sản phẩm (CSDL chuẩn 3NF)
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

    // Xử lý thư viện ảnh biến thể (lưu sang bảng product_images chuẩn 1NF)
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

    if ($name !== '') {
        // Giữ nguyên tồn kho và ảnh màu hiện có khi sửa sản phẩm (tồn kho quản lý tại tab Hàng trong kho)
        $existingProdStock = 10;
        $existingVarStockMap = [];
        $existingColorImgMap = [];
        if ($id > 0) {
            $stStmt = $pdo->prepare("SELECT stock FROM products WHERE id = ? LIMIT 1");
            $stStmt->execute([$id]);
            $fetchedStock = $stStmt->fetchColumn();
            if ($fetchedStock !== false) {
                $existingProdStock = max(0, (int)$fetchedStock);
            }
            foreach (get_product_variants($pdo, $id) as $evRow) {
                $cLower = mb_strtolower(trim((string)$evRow['color_name']), 'UTF-8');
                $evKey = $cLower . '|' . mb_strtolower(trim((string)$evRow['size_label']), 'UTF-8');
                $existingVarStockMap[$evKey] = max(0, (int)$evRow['stock']);
                if (!isset($existingColorImgMap[$cLower]) && !empty($evRow['image'])) {
                    $existingColorImgMap[$cLower] = (string)$evRow['image'];
                }
            }
        }

        // Đọc mapping ảnh trực tiếp cho từng màu do Admin chọn (không map theo index gây lệch ảnh)
        $postedColorImgMap = [];
        $cImgNames = (array)($_POST['color_img_name'] ?? []);
        $cImgPaths = (array)($_POST['color_img_path'] ?? []);
        for ($ci = 0; $ci < count($cImgNames); $ci++) {
            $cnKey = mb_strtolower(trim((string)($cImgNames[$ci] ?? '')), 'UTF-8');
            $cnPath = trim((string)($cImgPaths[$ci] ?? ''));
            if ($cnKey !== '' && $cnPath !== '') {
                $postedColorImgMap[$cnKey] = $cnPath;
                if (!in_array($cnPath, $galleryList, true)) {
                    $galleryList[] = $cnPath;
                }
            }
        }

        // Đọc danh sách biến thể do quản trị viên tự nhập giá
        $varColors = (array)($_POST['var_color'] ?? []);
        $varSizes  = (array)($_POST['var_size'] ?? []);
        $varPrices = (array)($_POST['var_price'] ?? []);
        $customVariants = [];
        $seenVarKeys = [];

        for ($vi = 0; $vi < count($varColors); $vi++) {
            $vc = trim((string)($varColors[$vi] ?? ''));
            $vs = trim((string)($varSizes[$vi] ?? ''));
            if ($vc === '' && $vs === '') continue;
            if ($vc === '') $vc = 'Mặc định';
            if ($vs === '') $vs = 'Freesize';
            $vcLower = mb_strtolower($vc, 'UTF-8');
            $vKey = $vcLower . '|' . mb_strtolower($vs, 'UTF-8');
            if (isset($seenVarKeys[$vKey])) continue;
            $seenVarKeys[$vKey] = true;

            $vp = max(0, (int)($varPrices[$vi] ?? $price));
            if ($vp <= 0) $vp = $price;
            $vst = array_key_exists($vKey, $existingVarStockMap) ? $existingVarStockMap[$vKey] : 10;
            $vImg = $postedColorImgMap[$vcLower] ?? ($existingColorImgMap[$vcLower] ?? $imgPath);
            $customVariants[] = [
                'color' => $vc,
                'size'  => $vs,
                'price' => $vp,
                'stock' => $vst,
                'image' => $vImg,
            ];
        }

        // Xây dựng Thông tin bổ sung (lưu sang bảng product_specs chuẩn 1NF)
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

        if (!empty($customVariants)) {
            $stock = array_sum(array_column($customVariants, 'stock'));
        } elseif ($id > 0) {
            $stock = $existingProdStock;
        } else {
            $stock = max(10, count($fallbackColors) * max(1, count($fallbackSizes)) * 10);
        }

        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE products SET name=?, slug=?, sku=?, price=?, stock=?, is_featured=?, status=?, short_desc=?, description=?, image=? WHERE id=?");
            $stmt->execute([$name, $slug, $sku, $price, $stock, $featured, $status, $short, $desc, $imgPath, $id]);
            $prodId = $id;

            if (!empty($customVariants)) {
                // Cập nhật in-place để bảo toàn variant_id đang tham chiếu trong order_items
                $curRowsStmt = $pdo->prepare("SELECT id, color_id, size_label FROM product_variants WHERE product_id = ?");
                $curRowsStmt->execute([$prodId]);
                $existingByPair = [];
                foreach ($curRowsStmt->fetchAll() as $cr) {
                    $pairKey = (int)$cr['color_id'] . '|' . mb_strtolower(trim((string)$cr['size_label']), 'UTF-8');
                    $existingByPair[$pairKey] = (int)$cr['id'];
                }

                $keptIds = [];
                $vUpd = $pdo->prepare("UPDATE product_variants SET price = ?, stock = ?, image = ? WHERE id = ?");
                $vIns = $pdo->prepare("INSERT INTO product_variants (product_id, color_id, size_label, price, stock, image) VALUES (?, ?, ?, ?, ?, ?)");
                foreach ($customVariants as $cv) {
                    $cid = get_or_create_color_id($pdo, $cv['color']);
                    $pairKey = $cid . '|' . mb_strtolower(trim((string)$cv['size']), 'UTF-8');
                    if (isset($existingByPair[$pairKey])) {
                        $vid = $existingByPair[$pairKey];
                        $vUpd->execute([$cv['price'], $cv['stock'], $cv['image'], $vid]);
                        $keptIds[] = $vid;
                    } else {
                        $vIns->execute([$prodId, $cid, $cv['size'], $cv['price'], $cv['stock'], $cv['image']]);
                        $keptIds[] = (int)$pdo->lastInsertId();
                    }
                }

                // Chỉ xóa biến thể bị gỡ bỏ nếu chưa nằm trong đơn hàng nào
                if (!empty($keptIds)) {
                    $kPh = implode(',', array_fill(0, count($keptIds), '?'));
                    $delParams = array_merge([$prodId], $keptIds);
                    $pdo->prepare("
                        DELETE FROM product_variants
                        WHERE product_id = ?
                          AND id NOT IN ($kPh)
                          AND id NOT IN (SELECT variant_id FROM order_items WHERE variant_id IS NOT NULL)
                    ")->execute($delParams);
                }
            }
            flash_set('success', 'Đã cập nhật sản phẩm "' . $name . '".');
        } else {
            $stmt = $pdo->prepare("INSERT INTO products (name, slug, sku, price, stock, is_featured, status, short_desc, description, image) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $slug, $sku, $price, $stock, $featured, $status, $short, $desc, $imgPath]);
            $prodId = (int)$pdo->lastInsertId();

            $vIns = $pdo->prepare("INSERT INTO product_variants (product_id, color_id, size_label, price, stock, image) VALUES (?, ?, ?, ?, ?, ?)");
            if (!empty($customVariants)) {
                foreach ($customVariants as $cv) {
                    $cid = get_or_create_color_id($pdo, $cv['color']);
                    $vIns->execute([$prodId, $cid, $cv['size'], $cv['price'], $cv['stock'], $cv['image']]);
                }
            } else {
                foreach ($fallbackColors as $c) {
                    $cid = get_or_create_color_id($pdo, $c);
                    $cLow = mb_strtolower($c, 'UTF-8');
                    $vImg = $postedColorImgMap[$cLow] ?? $imgPath;
                    foreach ($fallbackSizes as $s) {
                        $vIns->execute([$prodId, $cid, $s, $price, 10, $vImg]);
                    }
                }
            }
            flash_set('success', 'Đã thêm sản phẩm mới "' . $name . '" (SKU: ' . $sku . ').');
        }

        // Lưu thư viện ảnh vào bảng product_images (1NF)
        $pdo->prepare("DELETE FROM product_images WHERE product_id = ?")->execute([$prodId]);
        $piIns = $pdo->prepare("INSERT INTO product_images (product_id, image_path, sort_order) VALUES (?, ?, ?)");
        foreach (array_values($galleryList) as $gIdx => $gPath) {
            $piIns->execute([$prodId, $gPath, $gIdx]);
        }

        // Lưu thông tin bổ sung vào bảng product_specs (1NF)
        $pdo->prepare("DELETE FROM product_specs WHERE product_id = ?")->execute([$prodId]);
        $psIns = $pdo->prepare("INSERT INTO product_specs (product_id, spec_label, spec_value, sort_order) VALUES (?, ?, ?, ?)");
        $spIdx = 0;
        foreach ($specsArr as $spLabel => $spVal) {
            $psIns->execute([$prodId, $spLabel, $spVal, $spIdx++]);
        }

        // Gán danh mục (tự động đồng bộ kèm danh mục cha nếu sản phẩm được gán vào danh mục con)
        $cleanCatIds = array_values(array_unique(array_filter($catIds, fn($cid) => $cid > 0)));
        if (!empty($cleanCatIds)) {
            $ph = implode(',', array_fill(0, count($cleanCatIds), '?'));
            $pCatStmt = $pdo->prepare("SELECT DISTINCT parent_id FROM categories WHERE id IN ($ph) AND parent_id IS NOT NULL");
            $pCatStmt->execute($cleanCatIds);
            foreach ($pCatStmt->fetchAll(PDO::FETCH_COLUMN) as $parentCid) {
                $pCid = (int)$parentCid;
                if ($pCid > 0 && !in_array($pCid, $cleanCatIds, true)) {
                    $cleanCatIds[] = $pCid;
                }
            }
        }
        $pdo->prepare("DELETE FROM product_categories WHERE product_id = ?")->execute([$prodId]);
        $pcIns = $pdo->prepare("INSERT IGNORE INTO product_categories (product_id, category_id) VALUES (?, ?)");
        foreach ($cleanCatIds as $cid) {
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
