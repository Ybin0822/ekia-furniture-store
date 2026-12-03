<?php
// ==============================================================================
// Profile function (LJQ)
// ==============================================================================

// get 30 members
function getMembers($db, int $offset, int $limit = 30, string $search = "", string $filter = "registration_date", string $sort = "ASC"): array {

     $allowedFilters = [
        "name" => "u.name",
        "email" => "u.email",
        "phone_number" => "u.phone_number",
        "registration_date" => "m.registration_date"
    ];

    $filterColumn = $allowedFilters[$filter] ?? $allowedFilters["registration_date"];
    $sort = ($sort === 'DESC') ? 'DESC' : 'ASC';

    $sql = "SELECT m.*, u.*
            FROM member AS m
            INNER JOIN user AS u ON u.user_id = m.member_id
            WHERE 1 ";

    $params = [];

    if ($search !== "") {
        $sql .= " AND $filterColumn LIKE :search";
        $params[':search'] = "%$search%";
    }

    $sql .= " GROUP BY m.member_id
              ORDER BY $filterColumn $sort
              LIMIT :limit OFFSET :offset";

    $stmt = $db->prepare($sql);

    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }

    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_OBJ);
}

function fetchAvatar($_db, $user_id) {
    $sql = "SELECT avatar_url FROM user WHERE user_id = :id LIMIT 1";
    $stmt = $_db->prepare($sql);
    $stmt->bindParam(':id', $user_id);
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    return $row ? $row['avatar_url'] : null;
}

function deleteAvatar($oldAvatar, $decodedFilename = null) {
    if ($oldAvatar && file_exists("../" . $oldAvatar) && $oldAvatar != $decodedFilename) {
        // Only delete if NOT a preset avatar
        $presetAvatars = [
            "images/avatar/default-avatar.jpg",
            "images/avatar/img1.jpg",
            "images/avatar/img2.jpg",
            "images/avatar/img3.jpg",
            "images/avatar/img4.jpg",
            "images/avatar/img5.jpg",
            "images/avatar/img6.jpg",
            "images/avatar/img7.jpg",
            "images/avatar/img8.jpg",
            "images/avatar/img9.jpg"
        ];

        if (!in_array($oldAvatar, $presetAvatars)) {
            unlink("../" . $oldAvatar); // DELETE FILE
        }
    }
}

function getMemberCounts(PDO $db, string $search = "", string $filter = "name"): int {

    $allowedFilters = [
        "name" => "u.name",
        "email" => "u.email",
        "phone_number" => "u.phone_number",
        "registration_date" => "m.registration_date"
    ];

    $filterColumn = $allowedFilters[$filter] ?? $allowedFilters["name"];

    $sql = "SELECT COUNT(*) AS total
            FROM member AS m
            INNER JOIN user AS u ON u.user_id = m.member_id
            WHERE 1 ";

    $params = [];

    if ($search !== "") {
        $sql .= " AND ($filterColumn LIKE :search)";
        $params[':search'] = "%$search%";
    }

    $stmt = $db->prepare($sql);

    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }

    $stmt->execute();
    return (int)$stmt->fetchColumn();
}

function getReviewList($db, $member_id): array {
    $sql = "SELECT r.*, p.*
            FROM product_review AS r
            JOIN product AS p ON r.product_id = p.product_id
            WHERE r.member_id = :member_id";

    $stmt = $db->prepare($sql);
    $stmt->bindValue(':member_id', $member_id, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_OBJ);
}

// get browsing history
function getBrowseHistory($db, $member_id): array {
    $sql = "SELECT b.*, p.*
            FROM product AS p
            INNER JOIN browse_history AS b ON b.product_id = p.product_id
            WHERE b.member_id = :member_id
            ORDER BY b.browse_date_time DESC";

    $stmt = $db->prepare($sql);
    $stmt->bindValue(':member_id', $member_id, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_OBJ);
}

function getTopSpendingCustomers($_db) {
    $sql = "SELECT 
                u.user_id,
                u.name,
                u.email,
                SUM(o.total_amount) AS total_spent
            FROM user AS u
            JOIN member AS m ON u.user_id = m.member_id
            JOIN `orders` AS o ON m.member_id = o.member_id
            WHERE o.status = 'paid'
            AND o.order_date >= DATE_SUB(CURDATE(), INTERVAL 1 MONTH)
            GROUP BY u.user_id, u.name, u.email
            ORDER BY total_spent DESC
            LIMIT 10";

    $stmt = $_db->prepare($sql);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_OBJ);
}

function getUserRegistrationData($_db) {
    $sql = "
        SELECT 
            DATE_FORMAT(registration_date, '%Y-%m') AS reg_month,
            COUNT(*) AS count
        FROM member
        WHERE registration_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
        GROUP BY reg_month
        ORDER BY reg_month ASC
    ";

    $stmt = $_db->prepare($sql);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_OBJ);

    $labels = [];
    $data = [];

    foreach ($rows as $row) {
        // chanege format, e.g. '2024-01' to 'Jan 2024'
        $labels[] = date('M Y', strtotime($row->reg_month . '-01'));
        $data[] = (int)$row->count;
    }

    return [
        'labels' => $labels,
        'data' => $data
    ];
}


function getMembersStatusCount($_db) {
    $sql = "SELECT
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active_count,
                SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) AS inactive_count
            FROM member";

    $stmt = $_db->prepare($sql);
    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_OBJ);
}