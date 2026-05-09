<?php
require_once 'db_connect.php';
require_once 'inventory_helpers.php';

header('Content-Type: application/json');

$response = [
    'status' => 'error',
    'message' => 'Something went wrong.',
    'data' => []
];

try {

    // --------------------------------------------------
    // FETCH INVENTORY ITEMS (UPDATED)
    // --------------------------------------------------
    $sql = "
        SELECT 
            i.id,
            i.category_id,
            i.item,
            i.image,
            i.date_added,
            i.created_at,
            i.updated_at,
            c.name AS category_name
        FROM inventory i
        LEFT JOIN inventory_categories c 
            ON i.category_id = c.id
        ORDER BY i.created_at DESC
    ";

    $result = $conn->query($sql);
    if (!$result) {
        throw new Exception($conn->error);
    }

    $items = [];

    while ($row = $result->fetch_assoc()) {

        $inventoryId = (int)$row['id'];

        // --------------------------------------------------
        // BASIC INVENTORY DATA
        // --------------------------------------------------
        $item = [
            'id' => $inventoryId,
            'category_id' => (int)$row['category_id'],
            'category' => $row['category_name'], // ✅ now from table
            'item' => $row['item'] ?? '',
            'image' => $row['image'] ?: '../images/placeholder.png',

            // ✅ MULTI-GRADE LEVELS
            'grade_levels' => array_column(
                getInventoryGradeLevels($conn, $inventoryId),
                'code'
            ),

            'date_added' => $row['date_added'] ?? '',
            'created_at' => $row['created_at'] ?? '',
            'updated_at' => $row['updated_at'] ?? '',

            'variants' => [],
            'stock_for_variant' => [],
            'variant_prices' => []
        ];

        // --------------------------------------------------
        // VARIANTS
        // --------------------------------------------------
        $variants = getVariantsByInventory($conn, $inventoryId);

        if (!empty($variants)) {
            foreach ($variants as $v) {

                $variantName = $v['variant'] ?: 'Default';
                $variantId   = (int)$v['id'];
                $variantKey  = $variantName . '_' . $variantId;

                $variantData = [
                    'variant_id'    => $variantId,
                    'variant'       => $variantName,
                    'title'         => $v['title'] ?? '',
                    'subject'       => $v['subject'] ?? '',
                    'variant_image' => $v['variant_image'] ?: $item['image'],
                    'image'         => $v['variant_image'] ?: $item['image'],
                    'qty'           => (int)($v['qty'] ?? 0),
                    'price'         => (float)($v['price'] ?? 0),
                    'gender'        => $v['gender'] ?: 'Unisex'
                ];

                $item['variants'][] = $variantData;
                $item['stock_for_variant'][$variantKey] = $variantData['qty'];
                $item['variant_prices'][$variantKey]    = $variantData['price'];
            }
        }

        // --------------------------------------------------
        // DEFAULT VARIANT FALLBACK
        // --------------------------------------------------
        if (empty($item['variants'])) {

            $item['variants'][] = [
                'variant_id' => 0,
                'variant' => 'Default',
                'title' => '',
                'subject' => '',
                'variant_image' => '',
                'image' => $item['image'],
                'qty' => 0,
                'price' => 0.00,
                'gender' => 'Unisex'
            ];

            $item['stock_for_variant']['Default_0'] = 0;
            $item['variant_prices']['Default_0'] = 0.00;
        }

        $items[] = $item;
    }

    $response['status'] = 'success';
    $response['message'] = 'Inventory fetched successfully.';
    $response['data'] = $items;

} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);