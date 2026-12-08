<?php
declare(strict_types=1);

// Tổng hợp doanh thu, số đơn, giảm giá, top món và doanh thu theo thanh toán.
function api_orders_report(array $orders): array
{
    $productTotals = [];
    $paymentTotals = [];
    $dailyTotals = [];
    $hourlyTotals = [];
    $customerTotals = [];
    $todayCustomerTotals = [];
    $revenue = 0;
    $discount = 0;
    $quantity = 0;
    $today = (new DateTimeImmutable())->format('Y-m-d');
    $todayRevenue = 0;
    $todayOrders = 0;
    foreach ($orders as $order) {
        $revenue += $order['total'];
        $discount += $order['discount'];
        $paymentTotals[$order['payment']] = ($paymentTotals[$order['payment']] ?? 0) + $order['total'];
        $date = substr($order['created_at'], 0, 10);
        $hour = substr($order['created_at'], 11, 2);
        $dailyTotals[$date] = ($dailyTotals[$date] ?? 0) + $order['total'];
        if ($hour !== '') {
            $hourlyTotals[$hour] = ($hourlyTotals[$hour] ?? 0) + 1;
        }
        if ($date === $today) {
            $todayRevenue += $order['total'];
            $todayOrders++;
        }
        $customer = trim($order['customer']);
        if ($customer !== '') {
            $customerKey = mb_strtolower($customer, 'UTF-8');
            $customerTotals[$customerKey] = true;
            if ($date === $today) {
                $todayCustomerTotals[$customerKey] = true;
            }
        }
        foreach ($order['items'] as $item) {
            $productTotals[$item['name']] = ($productTotals[$item['name']] ?? 0) + $item['quantity'];
            $quantity += $item['quantity'];
        }
    }
    $topProducts = [];
    foreach ($productTotals as $name => $itemQuantity) {
        $topProducts[] = ['name' => $name, 'quantity' => $itemQuantity];
    }
    usort($topProducts, static function (array $left, array $right): int {
        return $right['quantity'] <=> $left['quantity'];
    });

    $daily = [];
    for ($offset = 6; $offset >= 0; $offset--) {
        $date = (new DateTimeImmutable())->modify("-{$offset} days")->format('Y-m-d');
        $daily[] = [
            'date' => $date,
            'label' => (new DateTimeImmutable($date))->format('d/m'),
            'revenue' => $dailyTotals[$date] ?? 0,
        ];
    }

    $hourly = [];
    foreach ($hourlyTotals as $hour => $count) {
        $hourly[] = ['hour' => (int) $hour, 'orders' => $count];
    }
    usort($hourly, static function (array $left, array $right): int {
        return $right['orders'] <=> $left['orders'];
    });

    return [
        'revenue' => $revenue,
        'orders' => count($orders),
        'discount' => $discount,
        'quantity' => $quantity,
        'average_order' => count($orders) ? (int) round($revenue / count($orders)) : 0,
        'today_revenue' => $todayRevenue,
        'today_orders' => $todayOrders,
        'customers' => count($customerTotals),
        'today_customers' => count($todayCustomerTotals),
        'daily' => $daily,
        'peak_hour' => $hourly[0] ?? null,
        'top_products' => array_slice($topProducts, 0, 5),
        'payments' => (object) $paymentTotals,
    ];
}
