<?php
require_once 'includes/auth.php';
//-----------------------------------------------------------------------------
// SESSION
//-----------------------------------------------------------------------------
$user_id = getUserId();
if (!$user_id) {
    toast_msg("error", "Please login to continue.");
    header("Location: index.php");
    exit();
}
//-----------------------------------------------------------------------------
// DATA FETCHING
//-----------------------------------------------------------------------------
include 'functions/profileFunctions.php';
if($_db) {
    $_role = role($_db, $user_id);

    if ($_role == "member" && $_role != "admin") { // MEMBER
        // fetch user data from database
        $row = getMemberDetails($_db, $user_id);

        $_dob = $row->dob ?? null;
        $_browsedItems = $row->browsed_item_count ?? 0;
        $_orderCount = $row->order_count ?? 0;
        $_reviewed = $row->review_count ?? 0;
        $_rewardPoints = $row->reward_points ?? 0;
        $_wishedItems = $row->wished_item_count ?? 0;
        $_reviewList = getReviewList($_db, $user_id);
        $_browsingHistory = getBrowseHistory($_db, $user_id);
        $_address_row = getAllAddresses($_db, $user_id);

        $_selected_address = getSelectedAddress($_db, $user_id);
        $hasAddress = $_selected_address !== null;
        $selected_addr_text = $hasAddress ? htmlspecialchars($_selected_address->address) : 'No address selected';
        $selected_addr_id = $hasAddress ? htmlspecialchars($_selected_address->delivery_addr_id) : '';
    }
    else { // ADMIN
        $row = getAdminDetails($_db, $user_id);
    }
    $_name = $row->name ?? "unset user name";
    $_email = $row->email ?? "unset email";
    $_pw = $row->password;
    $_phoneNo = $row->phone_number ?? null;
    $_avatar = $row->avatar_url ?? 'images/avatar/default-avatar.jpg';
    $_phones = getAllPhoneNo($_db);
}
//-----------------------------------------------------------------------------
// Include Header
$_title = ucfirst($_role) . ' Profile | EKIA Shop';
include 'includes/header.php';
?>
    <style>
        @import url('css/profile(LJQ)css/profileLayout.css');
        @import url('css/profile(LJQ)css/profileStyle.css');
    </style>
    <!-- Main Profile Container -->
    <main class="profile-page">

        <section class="profile-header">
            <div class="profile-info">
                <img src="<?= htmlspecialchars($_avatar) ?>" alt="User Avatar" class="avatar">
                <h2 class="name"><?= htmlspecialchars($_name) ?? 'undefined' ?></h2>
                <p class="email"><?= htmlspecialchars($_email) ?? 'undefined' ?></p>
                <p></p>
                <p class="phone"><?= htmlspecialchars($_phoneNo) == null ? 'unset phone number' : htmlspecialchars($_phoneNo) ?></p>
                <?php if ($_role == "member" && $_role != "admin"): ?>
                    <?php if (count($_address_row) < 1):
                        echo "<p>No delivery address(s) available.</p>";
                    else: ?>
                        <p class="address">
                            <?= nl2br(htmlspecialchars($_selected_address->address)) ?>
                        </p>
                    <?php endif;
                endif; ?>

                <div><button class="edit-profile-btn">✏️ Edit Profile</button></div>
                <div><button class="change-pw-btn">🔑 Change Password</button></div>
            </div>

            <?php if ($_role == "member" && $_role != "admin"): ?>
                <div class="profile-stats">
                    <div class="stat-group1">
                        <div class="stat clickable-state" onclick="window.location.href='#history-list'">
                            <span class="number"><?= $_browsedItems ?? 0 ?></span>
                            <span class="label">Browsed Items</span>
                        </div>
                        <div class="stat clickable-state" onclick="window.location.href='order_history.php'">
                            <span class="number"><?= $_orderCount ?? 0 ?></span>
                            <span class="label">Order Count</span>
                        </div>
                        <div class="stat clickable-state" onclick="window.location.href='wishlist.php'">
                            <span class="number"><?= $_wishedItems ?? 0 ?></span>
                            <span class="label">Wished Items</span>
                        </div>
                    </div>

                    <div class="stat-group2">
                        <div class="stat clickable-state" onclick="window.location.href='#review-card'">
                            <span class="number"><?= $_reviewed ?? 0 ?></span>
                            <span class="label">Reviewed</span>
                        </div>
                        <div class="stat">
                            <span class="number"><?= $_rewardPoints ?? 0 ?></span>
                            <span class="label">Reward Points</span>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </section>

        <section class="profile-main">
            <?php if ($_role == "member" && $_role != "admin"):?>
            <!-- member -->
            <!-- Browsing History -->
            <div class="history">
                <h3 id="history-list">Browsing History</h3>
                <div class="history-list">
                    <ul>
                    <?php 
                    if ($_browsingHistory){
                        foreach ($_browsingHistory as $historyItem) { ?>
                        <li>
                            <span class="product-preview-photo">
                                <img src="<?= ($historyItem->photo) ?>" alt="product preview photo">
                            </span>

                            <span class="text-container">
                                <span class="item-name"><?= htmlspecialchars($historyItem->product_name) ?></span>
                                <span class="short-desc"><?= htmlspecialchars($historyItem->short_desc) ?></span>
                                <span class="browse-dateTime"><?= htmlspecialchars($historyItem->browse_date_time) ?></span>
                            </span>

                            <a href="product_detail.php?id=<?= $historyItem->product_id ?>" class="details-link">Go</a>
                        </li>
                    <?php }
                    }else {
                        echo "<div style='padding-left:10px;'>
                            <p>No browsing history(s) available.</p>
                        </div>";
                    } ?>
                    </ul>
                </div>
            </div>

            <!-- User Reviews -->
            <div class="reviews">
                <h3 id="review-card">Your Reviews</h3>
                <div class="review-card">
                <?php if (empty($_reviewList)) { ?>
                    <p>No review(s) available.</p>
                <?php } else { ?>
                        <?php foreach ($_reviewList as $index => $review) { ?>
                            <div class="review-item <?= $index === 0 ? 'active' : '' ?>">
                                <div class="review-header">
                                    <p class="product-name"><?= htmlspecialchars($review->product_name) ?></p>
                                    <p class="review-date">Date: <?= htmlspecialchars($review->review_date) ?></p>
                                </div>
                                <p class="rating">Rating: <?= str_repeat('⭐', (int)$review->rating) ?></p>
                                <hr>
                                <p class="review-text">"<?= htmlspecialchars($review->review_text) ?>"</p>
                            </div>
                        <?php } ?>

                        <div class="actions">
                            <a class="details-link" id="detailsBtn">Go</a>
                            <span class="spacer"></span>
                            <span class="prev no-select">◀</span>
                            <span class="pageCount">review 1 of <?= count($_reviewList) ?></span>
                            <span class="next no-select">▶</span>
                        </div>
                    
                    <script>
                        let i = 0;
                        let reviewCount = <?= count($_reviewList) ?>;

                        // build product_id array from PHP
                        let productArr = <?= json_encode(array_column($_reviewList, 'product_id')) ?>;

                        // initial link setup
                        document.getElementById('detailsBtn').href = "product_detail.php?id=" + productArr[i];
                    </script>
                <?php } ?>
                </div>
            </div>

            <?php else: ?>
                <!-- admin -->
                <!-- Member List Section -->
                <div class="member-list">
                    <h3 style="margin-bottom: 15px;">Member List</h3>
                    <div style="display: flex; gap:15px; margin-bottom:10px;">
                        <div class="member-search">
                            <input type="text" id="search_member" placeholder="Search members..." />
                        </div>
                        <select id="member_filter" name="member_filter">
                            <option value="registration_date">registration date</option>
                            <option value="name">name</option>
                            <option value="email">email</option>
                            <option value="phone_number">phone number</option>
                        </select>
                        <div class="sort-btn" id="sort_btn" data-order="DESC">
                            Sort <span id="sort_icon">↓</span>
                        </div>
                    </div>

                    <p id="member-count-text" style="padding: 0; margin: 0 0 10px 0;"><?= getMemberCounts($_db) ?> row(s)</p>
                    <div class="member-list-card">
                        <form id="edit-member-form" method="post">
                        <?php
                        $member_count = getMemberCounts($_db);
                        $_limit = 30;
                        if ($member_count < 1) {
                            echo "<p>No members available.</p>";
                        } else {
                            $_member_index = 0;
                            $_memberList = getMembers($_db, $_member_index, $_limit, '', '', 'DESC');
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
                                                <span class="badge">Member #<?= htmlspecialchars($_member_index + $index + 1) ?></span>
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
                        } ?>  
                        </form>                                  
                    </div>

                    <?php if ($member_count > 0): ?>
                    <div class="actions">
                        <span class="edit-btn no-select" id="select-member-btn">✅ Select</span>
                        <span class="edit-btn no-select hidden hidden-btn" id="block-member-btn">🚫 Block</span>
                        <span class="edit-btn no-select hidden hidden-btn" id="unblock-member-btn">⭕ Unblock</span>
                        <span class="edit-btn no-select hidden hidden-btn" id="delete-member-btn">🗑️ Delete</span>
                        <span class="spacer"></span>
                        <div id="member-page-action">
                            <span class="prev-member no-select">◀</span>
                            <span class="pageCount">Page 1 of <?= ceil($member_count / $_limit) ?></span>
                            <span class="next-member no-select">▶</span>
                        </div>
                    </div>
                    <script>                        
                        let totalPages = <?= ceil($member_count / $_limit) ?>;
                        const limit = <?= $_limit ?>;
                    </script>
                    <?php endif; ?>
                </div>

                <!-- Admin Charts Section -->
                <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
                <div class="admin-charts">
                    <h3 style="margin: 20px 0 15px 0;">Admin Charts</h3>
                    <div class="chart-pg-navigation">
                        <span class="chart-pg-btn active" data-target="pg1"><span>1</span></span>
                        <span class="chart-pg-btn" data-target="pg2"><span>2</span></span>
                        <span class="chart-pg-btn" data-target="pg3"><span>3</span></span>
                    </div>
                    <div class="chart-wrapper">
                        <div class="active-pie-chart active" id="pg1">
                            <h2>Members Status Pie Chart</h2>
                            <div class="chart-content">
                                <canvas id="memberStatusChart"></canvas>
                            </div>
                            <script>const activeMembersData = <?= json_encode(getMembersStatusCount($_db)) ?>;</script>
                        </div>

                        <div class="user-registration-chart" id="pg2">
                            <h2>User Registrations Trend</h2>
                            <div class="chart-content">
                                <canvas id="userRegistrationChart" width="500" height="300"></canvas>
                            </div>
                            <script>const registrationData = <?= json_encode(getUserRegistrationData($_db)) ?>;</script>
                        </div>

                        <div class="top-spending-customers" id="pg3">
                            <h2>Top 10 Spending Customers (<?= date('M') ?>)</h2>
                            <table class="spending-table">
                                <thead>
                                    <tr>
                                        <th>Rank</th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Total Spending</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $topCustomers = getTopSpendingCustomers($_db);
                                    if (empty($topCustomers)) {
                                        echo '<tr><td colspan="4">No spending data available for this month.</td></tr>';
                                    }else {
                                    foreach ($topCustomers as $index => $customer) { ?>
                                        <tr>
                                            <td><?= $index + 1 ?></td>
                                            <td><?= htmlspecialchars($customer->name) ?></td>
                                            <td><?= htmlspecialchars($customer->email) ?></td>
                                            <td>RM <?= number_format($customer->total_spent, 2) ?></td>
                                        </tr>
                                    <?php } }?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </section>

        <!-- Hidden Modal -->
        <section class="edit-profile-modal hidden">
            <div class="edit-modal-content">
                <span class="edit-close-btn">&times;</span>
                <h2>Edit Profile</h2>
                <form class="edit-profile-form" action="/php/update_profile.php" method="post" enctype="multipart/form-data" novalidate>
                    <div class="avatar-preview">
                        <img src="<?= htmlspecialchars($_avatar); ?>" alt="user avatar">
                    </div>
                    
                    <input type="file" id="upload_avatar" name="avatar_url" accept=".jpg,.jpeg,.png" hidden>
                    <input type="hidden" name="selected_avatar" id="selected_avatar" value="">
                    
                    <div class="avatar-select">    
                        <span id="upload-avatar-btn" class="avatar-option">+</span>
                        <?php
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

                        if (!in_array($_avatar, $presetAvatars)) {
                            echo '<img src="'.htmlspecialchars($_avatar).'" alt="uploaded avatar" class="avatar-option">';
                        }
                        ?>
                        <img src="/images/avatar/default-avatar.jpg" alt="default avatar" class="avatar-option">
                        <img src="/images/avatar/img1.jpg" alt="avatar option 1" class="avatar-option">
                        <img src="/images/avatar/img2.jpg" alt="avatar option 2" class="avatar-option">
                        <img src="/images/avatar/img3.jpg" alt="avatar option 3" class="avatar-option">
                        <img src="/images/avatar/img4.jpg" alt="avatar option 4" class="avatar-option">
                        <img src="/images/avatar/img5.jpg" alt="avatar option 5" class="avatar-option">
                        <img src="/images/avatar/img6.jpg" alt="avatar option 6" class="avatar-option">
                        <img src="/images/avatar/img7.jpg" alt="avatar option 7" class="avatar-option">
                        <img src="/images/avatar/img8.jpg" alt="avatar option 8" class="avatar-option">
                        <img src="/images/avatar/img9.jpg" alt="avatar option 9" class="avatar-option">
                    </div>
                    <span class="err" id="file-err"></span>

                    <label for="name">Name:</label>
                    <input type="text" id="name" name="name" value="<?= htmlspecialchars($_name) ?>">
                    <span class="err" id="name-err"></span>

                    <?php if ($_role == "member" && $_role != "admin") { ?>
                        <label for="dob">Date of Birth:</label>
                        <input type="date" id="dob" name="dob" value="<?= htmlspecialchars($_dob) ?>">
                        <span class="err" id="dob-err"></span>
                    <?php } ?>

                    <label for="phone_number">Phone Number:</label>
                    <input type="text" id="phone_number" name="phone_number" value="<?= htmlspecialchars($_phoneNo) ?>" placeholder="0123456789">
                    <span class="err" id="phone-number-err"></span>
            
                    <?php if ($_role == "member" && $_role != "admin") { ?>
                        <label for="address">Address:</label>
                            <input type="text" id="address" name="address" value="<?= $selected_addr_text ?>" readonly>
                            <input type="hidden" id="address_id" name="address_id" value="<?= $selected_addr_id ?>">

                            <div class="address-wrapper <?= empty($_address_row) ? 'hidden' : '' ?>">
                                <div class="address-option-card">
                                    <?php foreach ($_address_row as $address): ?>
                                        <div class="address-option <?= ($address->delivery_addr_id == $selected_addr_id) ? 'selected_addr' : '' ?>"
                                            data-id="<?= htmlspecialchars($address->delivery_addr_id) ?>">
                                            <span class="addr-text"><?= htmlspecialchars($address->address) ?></span>
                                            <button type="button" class="delete-address-btn edit-btn" data-id="<?= htmlspecialchars($address->delivery_addr_id) ?>">🗑️ Delete</button>
                                        </div>
                                    <?php endforeach; ?>
                                    <div id="add-address-btn" class="add-address">+ Add Address</div>
                                </div>
                            </div>
                    <?php } ?>

                    <button type="submit" class="save-btn" style="margin-top: 110px;">Save Changes</button>
                </form>
                <script>
                        const existingPhones = <?= json_encode($_phones) ?>; // backend phone list
                        const originalPhone = "<?= htmlspecialchars($_phoneNo) ?>"; // exclude own phone number
                </script>
            </div>
        </section>

        <section class="change-pw-modal hidden">
            <div class="pw-modal-content">
                <span class="close-pw-btn">&times;</span>
                <h2>Change Password</h2>
                <form id="changePwForm" class="change-pw-form" action="/php/update_password.php" method="post" novalidate>
                    <label for="current-pw">Current Password: <span style="color:#d93025">*</span></label>
                    <input type="password" id="current-pw" name="current-pw" required>
                    <span class="err" id="current-pw-err"></span>

                    <label for="new_pw">New Password: <span style="color:#d93025">*</span></label>
                    <input type="password" id="new_pw" name="new_pw" required>
                    <span class="err" id="new_pw-err"></span>

                    <label for="confirm_pw">Confirm Password: <span style="color:#d93025">*</span></label>
                    <input type="password" id="confirm_pw" name="confirm_pw" required>
                    <span class="err" id="confirm_pw-err"></span>

                    <button type="submit" class="save-btn">Save Changes</button>
                </form>
            </div>
        </section>

        <div id="confirm-modal" class="confirm-modal hidden">
            <div class="confirm-modal-content">
                <h3 id="confirm-title">Confirm Action</h3>
                <p id="confirm-message">Are you sure?</p>
                <div class="modal-buttons">
                    <button id="confirm-cancel" class="edit-btn">Cancel</button>
                    <button id="confirm-ok" class="edit-btn">Yes</button>
                </div>
            </div>
        </div>

        <div class="address-modal hidden" id="add-address-modal">
            <div class="confirm-modal-content">
                <h3>Add New Address</h3>
                <textarea id="new-address" placeholder="Enter full address" rows="3" style="width:100%;resize:none;"></textarea>
                <span class="err" id="new-address-err" ></span>
                <div style="margin-top:10px; display:flex; gap:8px; justify-content:flex-end;">
                    <button type="button" id="save-address-btn" class="address-btn">Save</button>
                    <button type="button" id="close-modal-btn" class="address-btn">Cancel</button>
                </div>
            </div>
        </div>
    </main>
    <script>const role = "<?= $_role ?>";</script>
    <script src="./js/profile.js"></script>
<?php
include 'includes/footer.php';