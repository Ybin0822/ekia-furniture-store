<?php
// load_members.php - AJAX endpoint for loading paginated members
require_once '../includes/auth.php';
include '../functions/profileFunctions.php';

$user_id = getUserId();
if (!isLoggedIn() || role($_db, $user_id) != "admin") {
    toast_msg("error", "You don't have right to view this page");
    header("Location: ./index.php");
    exit;
}

// Get pagination parameters from AJAX request
$search = isset($_GET['search']) ? trim(get('search')) : "";
$filter = isset($_GET['filter']) ? trim(get('filter')) : "";
$order = isset($_GET['sort']) ? trim(get('sort')) : "";
$offset = isset($_GET['offset']) ? (int)get('offset') : 0;
$limit = isset($_GET['limit']) ? (int)get('limit') : 30;

// Fetch members from database
$_memberList = getMembers($_db, $offset, $limit, $search, $filter, $order);

// Generate HTML for members
if (empty($_memberList)) {
    echo "<p>No members found on this page.</p>";
} else {
    echo "<form id='edit-member-form' method='post'>";
    foreach ($_memberList as $index => $member) { ?>
        <div class="member-item <?= $index === 0 ? 'active' : '' ?>">
            <div class="member-card">
                <div style="display: flex; align-items: start;">
                <input type="checkbox" class="member-checkbox hidden" id="member-checkbox-<?= $member->member_id ?>" name="member-checkbox[]" value="<?= htmlspecialchars($member->member_id) ?>">

                <div style="width: 100%;">
                    <div class="member-header-section">
                        <div class="member-avatar">
                            <img src="<?= htmlspecialchars($member->avatar_url) ?>" alt="member avatar">
                        </div>
                        <div class="member-basic-info">
                            <h3 class="member-name"><?= htmlspecialchars($member->name) ?></h3>
                            <p class="member-email"><?= htmlspecialchars($member->email) ?></p>
                            <p class="member-phone"><?= htmlspecialchars($member->phone_number) ?></p>
                        </div>
                        <div class="member-number">
                            <span class="badge">Member #<?= htmlspecialchars($offset + $index + 1) ?></span>
                        </div>
                    </div>

                    <table class="member-details-table">
                        <tbody>
                            <tr>
                                <td class="label">Date of Birth</td>
                                <td class="value"><?= htmlspecialchars($member->dob) ?></td>
                                <td class="label">Registration Date</td>
                                <td class="value"><?= htmlspecialchars($member->registration_date) ?></td>
                            </tr>
                            <tr>
                                <td class="label">Browsed Items</td>
                                <td class="value"><?= htmlspecialchars($member->browsed_item_count) ?></td>
                                <td class="label">Orders</td>
                                <td class="value"><?= htmlspecialchars($member->order_count) ?></td>
                            </tr>
                            <tr>
                                <td class="label">Wished Items</td>
                                <td class="value"><?= htmlspecialchars($member->wished_item_count) ?></td>
                                <td class="label">Reviews</td>
                                <td class="value"><?= htmlspecialchars($member->review_count) ?></td>
                            </tr>
                            <tr>
                                <td class="label">Reward Points</td>
                                <td class="value points"><?= htmlspecialchars($member->reward_points) ?> pts</td>
                                <td class="label">Status</td>
                                <td class="value <?= $member->status != "inactive" ? "points" : "blocked" ?>"><?= htmlspecialchars($member->status) ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                </div>
            </div>
        </div>
    <?php }
    echo "</form>";
}
?>