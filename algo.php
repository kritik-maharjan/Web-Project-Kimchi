<?php
/**
 * Returns an array of recommended menu items based on items in the user's cart using category information.
 *
 * @param mysqli $conn The database connection.
 * @param array $cart The user's cart.
 * @param int $limit The maximum number of recommendations.
 * @param string $currentFilter The current category filter (default is 'All').
 *
 * @return array An array of recommended menu items.
 */
function getContentBasedRecommendations($conn, $cart, $limit = 4, $currentFilter = 'All') {
    // If the cart is empty, recommend the most sold items (excluding selected category if any)
    if (empty($cart)) {
        $query = "SELECT DISTINCT * FROM menu_items 
                  WHERE category != ? 
                  ORDER BY (SELECT COUNT(*) FROM orders WHERE orders.menu_item = menu_items.id) DESC 
                  LIMIT ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("si", $currentFilter, $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        $recommendations = [];
        while ($row = $result->fetch_assoc()) {
            $recommendations[] = $row;
        }
        return $recommendations;
    } else {
        // Get item IDs in the cart
        $cartIds = array_keys($cart);
        $placeholders = implode(',', array_fill(0, count($cartIds), '?'));
        
        // Fetch categories of cart items
        $query = "SELECT DISTINCT category FROM menu_items WHERE id IN ($placeholders)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param(str_repeat("i", count($cartIds)), ...$cartIds);
        $stmt->execute();
        $result = $stmt->get_result();
        
        // Collect all unique categories in the cart
        $categoriesInCart = [];
        while ($row = $result->fetch_assoc()) {
            $categoriesInCart[] = $row['category'];
        }

        if (empty($categoriesInCart)) {
            return [];
        }

        // Fetch most sold items from all categories in the cart (excluding items already in the cart)
        $categoryPlaceholders = implode(',', array_fill(0, count($categoriesInCart), '?'));
        $query = "SELECT DISTINCT * FROM menu_items 
                  WHERE category IN ($categoryPlaceholders) 
                  AND id NOT IN ($placeholders) 
                  AND category != ? 
                  ORDER BY (SELECT COUNT(*) FROM orders WHERE orders.menu_item = menu_items.id) DESC 
                  LIMIT ?";
        $stmt = $conn->prepare($query);

        $types = str_repeat("s", count($categoriesInCart)) . str_repeat("i", count($cartIds)) . "si";
        $params = [...$categoriesInCart, ...$cartIds, $currentFilter, $limit];

        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        $recommendations = [];
        while ($row = $result->fetch_assoc()) {
            $recommendations[] = $row;
        }

        // If fewer recommendations than the limit, supplement with other categories
        if (count($recommendations) < $limit) {
            $remainingLimit = $limit - count($recommendations);
            $query = "SELECT DISTINCT * FROM menu_items 
                      WHERE category NOT IN ($categoryPlaceholders) 
                      AND id NOT IN ($placeholders) 
                      AND category != ? 
                      ORDER BY (SELECT COUNT(*) FROM orders WHERE orders.menu_item = menu_items.id) DESC 
                      LIMIT ?";
            $stmt = $conn->prepare($query);
            $types = str_repeat("s", count($categoriesInCart)) . str_repeat("i", count($cartIds)) . "si";
            $params = [...$categoriesInCart, ...$cartIds, $currentFilter, $remainingLimit];
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $recommendations[] = $row;
            }
        }

        return $recommendations;
    }
}
?>
