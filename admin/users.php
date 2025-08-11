<?php
require_once '../config/config.php';

// Check if user is logged in and is super admin
if (!isLoggedIn() || $_SESSION['admin_role'] !== 'super_admin') {
    redirect('../login.php');
}

$page_title = 'User Management - Event Attendance System';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_user':
                $username = sanitize($_POST['username']);
                $password = $_POST['password'];
                $full_name = sanitize($_POST['full_name']);
                $first_name = sanitize($_POST['first_name']);
                $last_name = sanitize($_POST['last_name']);
                $email = sanitize($_POST['email']);
                $role = sanitize($_POST['role']);
                $status = sanitize($_POST['status']);
                
                // Validate required fields
                if (empty($username) || empty($password) || empty($email)) {
                    $_SESSION['message'] = 'Username, password, and email are required';
                    $_SESSION['message_type'] = 'danger';
                    break;
                }
                
                // Check if username already exists
                $check_stmt = $pdo->prepare("SELECT id FROM admin_users WHERE username = ?");
                $check_stmt->execute([$username]);
                if ($check_stmt->fetch()) {
                    $_SESSION['message'] = 'Username already exists';
                    $_SESSION['message_type'] = 'danger';
                    break;
                }
                
                // Check if email already exists
                $check_stmt = $pdo->prepare("SELECT id FROM admin_users WHERE email = ?");
                $check_stmt->execute([$email]);
                if ($check_stmt->fetch()) {
                    $_SESSION['message'] = 'Email already exists';
                    $_SESSION['message_type'] = 'danger';
                    break;
                }
                
                // Hash password and insert user
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO admin_users (username, password, full_name, first_name, last_name, email, role, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                
                if ($stmt->execute([$username, $hashed_password, $full_name, $first_name, $last_name, $email, $role, $status])) {
                    $new_user_id = $pdo->lastInsertId();
                    
                    // Log activity
                    logUserActivity($_SESSION['admin_id'], 'user_created', "Created user: $username (ID: $new_user_id)");
                    
                    $_SESSION['message'] = 'User added successfully';
                    $_SESSION['message_type'] = 'success';
                } else {
                    $_SESSION['message'] = 'Error adding user';
                    $_SESSION['message_type'] = 'danger';
                }
                break;
                
            case 'edit_user':
                $user_id = (int)$_POST['user_id'];
                $username = sanitize($_POST['username']);
                $full_name = sanitize($_POST['full_name']);
                $first_name = sanitize($_POST['first_name']);
                $last_name = sanitize($_POST['last_name']);
                $email = sanitize($_POST['email']);
                $role = sanitize($_POST['role']);
                $status = sanitize($_POST['status']);
                
                // Prevent super admin from changing their own role
                if ($user_id == $_SESSION['admin_id'] && $role !== 'super_admin') {
                    $_SESSION['message'] = 'Cannot change your own role';
                    $_SESSION['message_type'] = 'danger';
                    break;
                }
                
                // Check if username already exists (except current user)
                $check_stmt = $pdo->prepare("SELECT id FROM admin_users WHERE username = ? AND id != ?");
                $check_stmt->execute([$username, $user_id]);
                if ($check_stmt->fetch()) {
                    $_SESSION['message'] = 'Username already exists';
                    $_SESSION['message_type'] = 'danger';
                    break;
                }
                
                // Check if email already exists (except current user)
                $check_stmt = $pdo->prepare("SELECT id FROM admin_users WHERE email = ? AND id != ?");
                $check_stmt->execute([$email, $user_id]);
                if ($check_stmt->fetch()) {
                    $_SESSION['message'] = 'Email already exists';
                    $_SESSION['message_type'] = 'danger';
                    break;
                }
                
                $stmt = $pdo->prepare("UPDATE admin_users SET username = ?, full_name = ?, first_name = ?, last_name = ?, email = ?, role = ?, status = ? WHERE id = ?");
                
                if ($stmt->execute([$username, $full_name, $first_name, $last_name, $email, $role, $status, $user_id])) {
                    // Log activity
                    logUserActivity($_SESSION['admin_id'], 'user_updated', "Updated user: $username (ID: $user_id)");
                    
                    $_SESSION['message'] = 'User updated successfully';
                    $_SESSION['message_type'] = 'success';
                } else {
                    $_SESSION['message'] = 'Error updating user';
                    $_SESSION['message_type'] = 'danger';
                }
                break;
                
            case 'reset_password':
                $user_id = (int)$_POST['user_id'];
                $new_password = $_POST['new_password'];
                
                if (empty($new_password)) {
                    $_SESSION['message'] = 'Password is required';
                    $_SESSION['message_type'] = 'danger';
                    break;
                }
                
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE admin_users SET password = ? WHERE id = ?");
                
                if ($stmt->execute([$hashed_password, $user_id])) {
                    // Get username for logging
                    $user_stmt = $pdo->prepare("SELECT username FROM admin_users WHERE id = ?");
                    $user_stmt->execute([$user_id]);
                    $username = $user_stmt->fetchColumn();
                    
                    // Log activity
                    logUserActivity($_SESSION['admin_id'], 'password_reset', "Reset password for user: $username (ID: $user_id)");
                    
                    $_SESSION['message'] = 'Password reset successfully';
                    $_SESSION['message_type'] = 'success';
                } else {
                    $_SESSION['message'] = 'Error resetting password';
                    $_SESSION['message_type'] = 'danger';
                }
                break;
        }
    }
}

// Get all users with pagination and search
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$role_filter = isset($_GET['role']) ? sanitize($_GET['role']) : '';
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $per_page;

// Build where clause
$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(username LIKE ? OR full_name LIKE ? OR first_name LIKE ? OR last_name LIKE ? OR email LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param, $search_param]);
}

if (!empty($role_filter)) {
    $where_conditions[] = "role = ?";
    $params[] = $role_filter;
}

if (!empty($status_filter)) {
    $where_conditions[] = "status = ?";
    $params[] = $status_filter;
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get total count
$count_query = "SELECT COUNT(*) FROM admin_users $where_clause";
$count_stmt = $pdo->prepare($count_query);
$count_stmt->execute($params);
$total_users = $count_stmt->fetchColumn();
$total_pages = ceil($total_users / $per_page);

// Get users
$query = "SELECT * FROM admin_users $where_clause ORDER BY created_at DESC LIMIT $per_page OFFSET $offset";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$users = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2><i class="fas fa-users-cog"></i> User Management</h2>
                    <p class="text-muted mb-0">Manage system users and permissions</p>
                </div>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
                    <i class="fas fa-user-plus"></i> Add New User
                </button>
            </div>

            <!-- Filters and Search -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-4">
                            <label for="search" class="form-label">Search Users</label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   value="<?php echo htmlspecialchars($search); ?>" 
                                   placeholder="Search by username, name, or email">
                        </div>
                        <div class="col-md-2">
                            <label for="role" class="form-label">Role</label>
                            <select class="form-select" id="role" name="role">
                                <option value="">All Roles</option>
                                <option value="user" <?php echo $role_filter === 'user' ? 'selected' : ''; ?>>User</option>
                                <option value="admin" <?php echo $role_filter === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                <option value="super_admin" <?php echo $role_filter === 'super_admin' ? 'selected' : ''; ?>>Super Admin</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="">All Status</option>
                                <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="per_page" class="form-label">Per Page</label>
                            <select class="form-select" id="per_page" name="per_page">
                                <option value="5" <?php echo $per_page == 5 ? 'selected' : ''; ?>>5</option>
                                <option value="10" <?php echo $per_page == 10 ? 'selected' : ''; ?>>10</option>
                                <option value="25" <?php echo $per_page == 25 ? 'selected' : ''; ?>>25</option>
                                <option value="50" <?php echo $per_page == 50 ? 'selected' : ''; ?>>50</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-outline-primary">
                                    <i class="fas fa-search"></i> Filter
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Users Table -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="fas fa-list"></i> Users 
                        <span class="badge bg-primary"><?php echo $total_users; ?></span>
                    </h5>
                    <small class="text-muted">
                        Showing <?php echo $offset + 1; ?>-<?php echo min($offset + $per_page, $total_users); ?> 
                        of <?php echo $total_users; ?> users
                    </small>
                </div>
                <div class="card-body">
                    <?php if (empty($users)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-users fa-3x text-muted mb-3"></i>
                            <h5>No Users Found</h5>
                            <p class="text-muted">No users match your search criteria.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Avatar</th>
                                        <th>Username</th>
                                        <th>Full Name</th>
                                        <th>Email</th>
                                        <th>Role</th>
                                        <th>Status</th>
                                        <th>Last Login</th>
                                        <th>Created</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $user): ?>
                                        <tr>
                                            <td>
                                                <?php if ($user['profile_photo'] && file_exists(ABS_PROFILE_PHOTOS_PATH . $user['profile_photo'])): ?>
                                                    <img src="<?php echo BASE_URL . PROFILE_PHOTOS_PATH . htmlspecialchars($user['profile_photo']); ?>" 
                                                         alt="Profile" 
                                                         class="rounded-circle"
                                                         style="width: 40px; height: 40px; object-fit: cover;">
                                                <?php else: 
                                                    $initials = getUserInitials($user['first_name'], $user['last_name'], $user['full_name']);
                                                    ?>
                                                    <div class="default-avatar rounded-circle" style="width: 40px; height: 40px; font-size: 0.8rem;">
                                                        <span class="avatar-initials"><?php echo $initials; ?></span>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                                                <?php if ($user['id'] == $_SESSION['admin_id']): ?>
                                                    <small class="badge bg-info ms-1">You</small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php 
                                                $display_name = '';
                                                if ($user['first_name'] && $user['last_name']) {
                                                    $display_name = $user['first_name'] . ' ' . $user['last_name'];
                                                } elseif ($user['full_name']) {
                                                    $display_name = $user['full_name'];
                                                }
                                                echo htmlspecialchars($display_name);
                                                ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                                            <td>
                                                <span class="badge bg-<?php 
                                                    echo $user['role'] === 'super_admin' ? 'danger' : 
                                                        ($user['role'] === 'admin' ? 'primary' : 'secondary'); 
                                                ?>">
                                                    <i class="fas fa-<?php 
                                                        echo $user['role'] === 'super_admin' ? 'crown' : 
                                                            ($user['role'] === 'admin' ? 'user-shield' : 'user'); 
                                                    ?>"></i>
                                                    <?php echo ucwords(str_replace('_', ' ', $user['role'])); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo $user['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                                    <i class="fas fa-<?php echo $user['status'] === 'active' ? 'check-circle' : 'times-circle'; ?>"></i>
                                                    <?php echo ucfirst($user['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($user['last_login']): ?>
                                                    <small title="<?php echo date('M j, Y g:i A', strtotime($user['last_login'])); ?>">
                                                        <?php echo timeAgo($user['last_login']); ?>
                                                    </small>
                                                <?php else: ?>
                                                    <small class="text-muted">Never</small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <small title="<?php echo date('M j, Y g:i A', strtotime($user['created_at'])); ?>">
                                                    <?php echo timeAgo($user['created_at']); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <button type="button" class="btn btn-outline-primary btn-sm" 
                                                            onclick="editUser(<?php echo htmlspecialchars(json_encode($user)); ?>)">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-outline-warning btn-sm" 
                                                            onclick="resetPassword(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>')">
                                                        <i class="fas fa-key"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <?php if ($total_pages > 1): ?>
                            <nav class="mt-4">
                                <ul class="pagination justify-content-center">
                                    <?php if ($page > 1): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=<?php echo $page - 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $role_filter ? '&role=' . urlencode($role_filter) : ''; ?><?php echo $status_filter ? '&status=' . urlencode($status_filter) : ''; ?><?php echo $per_page != 10 ? '&per_page=' . $per_page : ''; ?>">
                                                <i class="fas fa-chevron-left"></i> Previous
                                            </a>
                                        </li>
                                    <?php endif; ?>

                                    <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                            <a class="page-link" href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $role_filter ? '&role=' . urlencode($role_filter) : ''; ?><?php echo $status_filter ? '&status=' . urlencode($status_filter) : ''; ?><?php echo $per_page != 10 ? '&per_page=' . $per_page : ''; ?>">
                                                <?php echo $i; ?>
                                            </a>
                                        </li>
                                    <?php endfor; ?>

                                    <?php if ($page < $total_pages): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=<?php echo $page + 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $role_filter ? '&role=' . urlencode($role_filter) : ''; ?><?php echo $status_filter ? '&status=' . urlencode($status_filter) : ''; ?><?php echo $per_page != 10 ? '&per_page=' . $per_page : ''; ?>">
                                                Next <i class="fas fa-chevron-right"></i>
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                            </nav>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-user-plus"></i> Add New User
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add_user">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="add_username" class="form-label">Username <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="add_username" name="username" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="add_email" class="form-label">Email <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" id="add_email" name="email" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="add_first_name" class="form-label">First Name</label>
                                <input type="text" class="form-control" id="add_first_name" name="first_name">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="add_last_name" class="form-label">Last Name</label>
                                <input type="text" class="form-control" id="add_last_name" name="last_name">
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="mb-3">
                                <label for="add_full_name" class="form-label">Full Name</label>
                                <input type="text" class="form-control" id="add_full_name" name="full_name">
                                <small class="form-text text-muted">Used as fallback if first/last name not provided</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="add_password" class="form-label">Password <span class="text-danger">*</span></label>
                                <input type="password" class="form-control" id="add_password" name="password" required>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="add_role" class="form-label">Role</label>
                                <select class="form-select" id="add_role" name="role">
                                    <option value="user">User</option>
                                    <option value="admin">Admin</option>
                                    <option value="super_admin">Super Admin</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="add_status" class="form-label">Status</label>
                                <select class="form-select" id="add_status" name="status">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Add User
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-user-edit"></i> Edit User
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit_user">
                    <input type="hidden" name="user_id" id="edit_user_id">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_username" class="form-label">Username <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="edit_username" name="username" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_email" class="form-label">Email <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" id="edit_email" name="email" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_first_name" class="form-label">First Name</label>
                                <input type="text" class="form-control" id="edit_first_name" name="first_name">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_last_name" class="form-label">Last Name</label>
                                <input type="text" class="form-control" id="edit_last_name" name="last_name">
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="mb-3">
                                <label for="edit_full_name" class="form-label">Full Name</label>
                                <input type="text" class="form-control" id="edit_full_name" name="full_name">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_role" class="form-label">Role</label>
                                <select class="form-select" id="edit_role" name="role">
                                    <option value="user">User</option>
                                    <option value="admin">Admin</option>
                                    <option value="super_admin">Super Admin</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_status" class="form-label">Status</label>
                                <select class="form-select" id="edit_status" name="status">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update User
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reset Password Modal -->
<div class="modal fade" id="resetPasswordModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-key"></i> Reset Password
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="reset_password">
                    <input type="hidden" name="user_id" id="reset_user_id">
                    <p>Reset password for user: <strong id="reset_username"></strong></p>
                    <div class="mb-3">
                        <label for="new_password" class="form-label">New Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" id="new_password" name="new_password" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-key"></i> Reset Password
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editUser(user) {
    document.getElementById('edit_user_id').value = user.id;
    document.getElementById('edit_username').value = user.username;
    document.getElementById('edit_email').value = user.email;
    document.getElementById('edit_first_name').value = user.first_name || '';
    document.getElementById('edit_last_name').value = user.last_name || '';
    document.getElementById('edit_full_name').value = user.full_name || '';
    document.getElementById('edit_role').value = user.role;
    document.getElementById('edit_status').value = user.status;
    
    new bootstrap.Modal(document.getElementById('editUserModal')).show();
}

function resetPassword(userId, username) {
    document.getElementById('reset_user_id').value = userId;
    document.getElementById('reset_username').textContent = username;
    document.getElementById('new_password').value = '';
    
    new bootstrap.Modal(document.getElementById('resetPasswordModal')).show();
}

// Auto-fill full name when first/last names are entered
document.addEventListener('DOMContentLoaded', function() {
    function updateFullName(prefix) {
        const firstName = document.getElementById(prefix + '_first_name');
        const lastName = document.getElementById(prefix + '_last_name');
        const fullName = document.getElementById(prefix + '_full_name');
        
        function updateFull() {
            if (firstName.value || lastName.value) {
                fullName.value = (firstName.value + ' ' + lastName.value).trim();
            }
        }
        
        firstName.addEventListener('input', updateFull);
        lastName.addEventListener('input', updateFull);
    }
    
    updateFullName('add');
    updateFullName('edit');
});
</script>

<?php include '../includes/footer.php'; ?>
