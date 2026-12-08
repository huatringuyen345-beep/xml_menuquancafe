<?php
declare(strict_types=1);

// ==========================================================================
// TÙY CHỌN MÓN (nóng/đá, đường, topping, đồ ăn kèm) VÀ COMBO
// Dữ liệu nằm trong data/tuy-chon.xml và data/combo.xml.
// Giá của mỗi dòng trong hóa đơn luôn được TÍNH LẠI Ở MÁY CHỦ từ các tệp này,
// không tin giá do trình duyệt gửi lên.
// ==========================================================================

const API_ORDER_NOTE_MAX_LENGTH = 120;
const API_ORDER_LINE_MAX_QUANTITY = 99;

// Tạo tệp rỗng nếu chưa có để ứng dụng vẫn chạy được (không có tùy chọn, không có combo).
function api_catalog_files_ensure(): void
{
    if (!is_file(API_OPTIONS_FILE)) {
        @file_put_contents(API_OPTIONS_FILE, "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<options />\n", LOCK_EX);
    }
    if (!is_file(API_COMBOS_FILE)) {
        @file_put_contents(API_COMBOS_FILE, "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<combos />\n", LOCK_EX);
    }
}

// Đọc các nhóm tùy chọn từ tuy-chon.xml.
function api_options_read(): array
{
    api_catalog_files_ensure();
    if (!is_file(API_OPTIONS_FILE)) {
        return [];
    }
    $root = api_xml_document(API_OPTIONS_FILE);
    $groups = [];
    foreach ($root->group as $element) {
        $groupId = (string) $element['id'];
        if (preg_match('/^[a-z0-9_-]{1,40}$/', $groupId) !== 1) {
            continue;
        }
        $options = [];
        foreach ($element->option as $option) {
            $optionId = (string) $option['id'];
            if (preg_match('/^[a-z0-9_-]{1,40}$/', $optionId) !== 1) {
                continue;
            }
            $options[] = [
                'id' => $optionId,
                'name' => api_xml_text($option, 'name'),
                'price' => max(0, (int) api_xml_text($option, 'price', '0')),
                'default' => api_xml_text($option, 'default', 'false') === 'true',
            ];
        }
        if ($options === []) {
            continue;
        }
        $appliesTo = array_values(array_filter(array_map(
            'trim',
            explode(',', api_xml_text($element, 'applies_to'))
        ), static function (string $category): bool {
            return $category !== '';
        }));
        $groups[] = [
            'id' => $groupId,
            'name' => api_xml_text($element, 'name', $groupId),
            'type' => api_xml_text($element, 'type', 'single') === 'multiple' ? 'multiple' : 'single',
            'required' => api_xml_text($element, 'required', 'false') === 'true',
            'applies_to' => $appliesTo,
            'options' => $options,
        ];
    }
    return $groups;
}

// Nhóm tùy chọn có áp dụng cho danh mục này không ("Combo" là danh mục riêng cho combo).
function api_option_group_applies(array $group, string $category): bool
{
    return $group['applies_to'] === [] || in_array($category, $group['applies_to'], true);
}

// Chuẩn hóa MỘT dòng trong giỏ hàng: kiểm tra món/combo, lựa chọn, rồi tính giá thật.
function api_order_resolve_line($line, array $menuById, array $combosById, array $groups): array
{
    if (!is_array($line) || !is_int($line['id'] ?? null) || !is_int($line['quantity'] ?? null)) {
        throw new InvalidArgumentException('Thông tin món trong đơn hàng không hợp lệ.');
    }
    $quantity = $line['quantity'];
    if ($quantity < 1 || $quantity > API_ORDER_LINE_MAX_QUANTITY) {
        throw new InvalidArgumentException('Số lượng mỗi món phải từ 1 đến ' . API_ORDER_LINE_MAX_QUANTITY . '.');
    }

    $kind = $line['kind'] ?? 'item';
    $comboItems = [];
    if ($kind === 'combo') {
        $combo = $combosById[$line['id']] ?? null;
        if ($combo === null || !$combo['orderable']) {
            throw new InvalidArgumentException('Combo đã tạm hết hoặc không còn được bán.');
        }
        $name = $combo['name'];
        $basePrice = $combo['price'];
        $category = 'Combo';
        foreach ($combo['items'] as $entry) {
            $comboItems[] = ['name' => $entry['name'], 'quantity' => $entry['quantity']];
        }
    } elseif ($kind === 'item') {
        $menuItem = $menuById[$line['id']] ?? null;
        if ($menuItem === null || !api_menu_status_is_orderable($menuItem['status'])) {
            throw new InvalidArgumentException('Món đã tạm hết hoặc không còn được bán.');
        }
        $name = $menuItem['name'];
        $basePrice = $menuItem['price'];
        $category = $menuItem['category'];
    } else {
        throw new InvalidArgumentException('Loại món trong đơn hàng không hợp lệ.');
    }

    $options = $line['options'] ?? [];
    $selections = is_array($options) && is_array($options['selections'] ?? null) ? $options['selections'] : [];
    $note = is_array($options) && is_string($options['note'] ?? null) ? trim($options['note']) : '';
    if (mb_strlen($note) > API_ORDER_NOTE_MAX_LENGTH) {
        throw new InvalidArgumentException('Ghi chú tối đa ' . API_ORDER_NOTE_MAX_LENGTH . ' ký tự.');
    }

    $choices = [];
    $extrasPrice = 0;
    foreach ($groups as $group) {
        if (!api_option_group_applies($group, $category)) {
            continue;
        }
        $optionsById = [];
        foreach ($group['options'] as $option) {
            $optionsById[$option['id']] = $option;
        }

        $picked = $selections[$group['id']] ?? null;
        $pickedIds = [];
        if ($group['type'] === 'multiple') {
            if ($picked !== null && !is_array($picked)) {
                throw new InvalidArgumentException('Lựa chọn "' . $group['name'] . '" không hợp lệ.');
            }
            foreach ((array) $picked as $optionId) {
                if (!is_string($optionId) || !isset($optionsById[$optionId])) {
                    throw new InvalidArgumentException('Lựa chọn "' . $group['name'] . '" không hợp lệ.');
                }
                $pickedIds[$optionId] = $optionId;
            }
        } else {
            if (is_string($picked) && $picked !== '') {
                if (!isset($optionsById[$picked])) {
                    throw new InvalidArgumentException('Lựa chọn "' . $group['name'] . '" không hợp lệ.');
                }
                $pickedIds[$picked] = $picked;
            } elseif ($group['required']) {
                // Không chọn thì dùng lựa chọn mặc định (hoặc lựa chọn đầu tiên).
                $fallback = $group['options'][0];
                foreach ($group['options'] as $option) {
                    if ($option['default']) {
                        $fallback = $option;
                        break;
                    }
                }
                $pickedIds[$fallback['id']] = $fallback['id'];
            }
        }

        foreach ($pickedIds as $optionId) {
            $option = $optionsById[$optionId];
            $extrasPrice += $option['price'];
            $choices[] = [
                'group' => $group['id'],
                'group_name' => $group['name'],
                'id' => $option['id'],
                'name' => $option['name'],
                'price' => $option['price'],
            ];
        }
    }

    return [
        'id' => $line['id'],
        'kind' => $kind,
        'name' => $name,
        'price' => $basePrice + $extrasPrice,
        'base_price' => $basePrice,
        'extras_price' => $extrasPrice,
        'quantity' => $quantity,
        'note' => $note,
        'choices' => $choices,
        'combo_items' => $comboItems,
    ];
}
