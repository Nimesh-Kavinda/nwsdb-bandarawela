<?php

/**
 * Dashboard Statistics API
 * Returns real-time statistics for the dashboard
 */

header('Content-Type: application/json');
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

require_once '../config/config.php';

try {
    // Total Customers (Files)
    $total_customers_result = $conn->query("SELECT COUNT(*) as total FROM customers");
    $total_customers = $total_customers_result->fetch_assoc()['total'];

    // Customers added this week
    $week_customers_result = $conn->query("SELECT COUNT(*) as total FROM customers WHERE YEARWEEK(created_at, 1) = YEARWEEK(CURDATE(), 1)");
    $week_customers = $week_customers_result->fetch_assoc()['total'];

    // Customers added today
    $today_customers_result = $conn->query("SELECT COUNT(*) as total FROM customers WHERE DATE(created_at) = CURDATE()");
    $today_customers = $today_customers_result->fetch_assoc()['total'];

    // Weekly upload data for chart (last 7 days)
    $weekly_data = [];
    $weekly_labels = [];
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $count_result = $conn->query("SELECT COUNT(*) as count FROM customers WHERE DATE(created_at) = '$date'");
        $weekly_data[] = (int)$count_result->fetch_assoc()['count'];

        // Get day label
        if ($i == 0) {
            $weekly_labels[] = 'Today';
        } elseif ($i == 1) {
            $weekly_labels[] = 'Yesterday';
        } else {
            $weekly_labels[] = date('D', strtotime("-$i days"));
        }
    }

    // Recently Added Customers (Last 10)
    $recent_customers = [];
    $recent_customers_result = $conn->query("SELECT customer_id, account_number, customer_name, created_at FROM customers ORDER BY created_at DESC LIMIT 10");

    while ($customer = $recent_customers_result->fetch_assoc()) {
        // Calculate time ago
        $created_time = strtotime($customer['created_at']);
        $now = time();
        $diff = $now - $created_time;

        if ($diff < 60) {
            $time_ago = 'Just now';
        } elseif ($diff < 3600) {
            $minutes = floor($diff / 60);
            $time_ago = $minutes . ' minute' . ($minutes > 1 ? 's' : '') . ' ago';
        } elseif ($diff < 86400) {
            $hours = floor($diff / 3600);
            $time_ago = $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
        } elseif ($diff < 604800) {
            $days = floor($diff / 86400);
            $time_ago = $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
        } else {
            $time_ago = date('M d, Y', $created_time);
        }

        $recent_customers[] = [
            'id' => $customer['customer_id'],
            'account_number' => $customer['account_number'],
            'name' => $customer['customer_name'] ?: 'N/A',
            'time_ago' => $time_ago
        ];
    }

    // Calculate percentage change for this month
    $last_month_result = $conn->query("SELECT COUNT(*) as total FROM customers WHERE MONTH(created_at) = MONTH(DATE_SUB(CURRENT_DATE(), INTERVAL 1 MONTH)) AND YEAR(created_at) = YEAR(DATE_SUB(CURRENT_DATE(), INTERVAL 1 MONTH))");
    $last_month_customers = $last_month_result->fetch_assoc()['total'];
    $month_customers_result = $conn->query("SELECT COUNT(*) as total FROM customers WHERE MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())");
    $month_customers = $month_customers_result->fetch_assoc()['total'];

    $percentage_change = 0;
    if ($last_month_customers > 0) {
        $percentage_change = round((($month_customers - $last_month_customers) / $last_month_customers) * 100);
    }

    // Prepare response
    $response = [
        'success' => true,
        'data' => [
            'totalFiles' => $total_customers,
            'weeklyFiles' => $week_customers,
            'todayFiles' => $today_customers,
            'percentageChange' => $percentage_change,
            'weeklyData' => $weekly_data,
            'weeklyLabels' => $weekly_labels,
            'recentCustomers' => $recent_customers
        ],
        'timestamp' => date('Y-m-d H:i:s')
    ];

    echo json_encode($response);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to fetch dashboard statistics',
        'message' => $e->getMessage()
    ]);
}

$conn->close();
