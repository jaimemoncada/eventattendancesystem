<?php
require_once '../config/config.php';
requireLogin();

$page_title = 'Visitors Management - Event Attendance System';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $rfid_tag = sanitize($_POST['rfid_tag']);
                $first_name = sanitize($_POST['first_name']);
                $last_name = sanitize($_POST['last_name']);
                $email = sanitize($_POST['email']);
                $phone = sanitize($_POST['phone']);
                $organization = sanitize($_POST['organization']);
                $position = sanitize($_POST['position']);
                $seat_number = sanitize($_POST['seat_number']);
                $visitor_type = $_POST['visitor_type'];
                $status = $_POST['status'];
                
                // Handle photo upload
                $photo_filename = null;
                if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
                    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                    $file_type = $_FILES['photo']['type'];
                    
                    if (in_array($file_type, $allowed_types)) {
                        $file_extension = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
                        $photo_filename = uniqid() . '_' . time() . '.' . $file_extension;
                        $upload_path = ABS_PHOTOS_PATH . $photo_filename;
                        
                        if (!move_uploaded_file($_FILES['photo']['tmp_name'], $upload_path)) {
                            $photo_filename = null;
                        }
                    }
                }
                
                // Check if RFID tag already exists
                $stmt = $pdo->prepare("SELECT id FROM visitors WHERE rfid_tag = ?");
                $stmt->execute([$rfid_tag]);
                if ($stmt->fetch()) {
                    $_SESSION['message'] = 'Error: RFID tag "' . htmlspecialchars($rfid_tag) . '" already exists. Please use a different RFID tag.';
                    $_SESSION['message_type'] = 'danger';
                } else {
                    $stmt = $pdo->prepare("INSERT INTO visitors (rfid_tag, first_name, last_name, email, phone, organization, position, seat_number, photo, visitor_type, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    if ($stmt->execute([$rfid_tag, $first_name, $last_name, $email, $phone, $organization, $position, $seat_number, $photo_filename, $visitor_type, $status])) {
                        $_SESSION['message'] = 'Visitor added successfully!';
                        $_SESSION['message_type'] = 'success';
                    } else {
                        $_SESSION['message'] = 'Error adding visitor!';
                        $_SESSION['message_type'] = 'danger';
                    }
                }
                break;
                
            case 'edit':
                $id = $_POST['id'];
                $rfid_tag = sanitize($_POST['rfid_tag']);
                $first_name = sanitize($_POST['first_name']);
                $last_name = sanitize($_POST['last_name']);
                $email = sanitize($_POST['email']);
                $phone = sanitize($_POST['phone']);
                $organization = sanitize($_POST['organization']);
                $position = sanitize($_POST['position']);
                $seat_number = sanitize($_POST['seat_number']);
                $visitor_type = $_POST['visitor_type'];
                $status = $_POST['status'];
                
                // Get current visitor data
                $stmt = $pdo->prepare("SELECT photo FROM visitors WHERE id = ?");
                $stmt->execute([$id]);
                $current_visitor = $stmt->fetch();
                $photo_filename = $current_visitor['photo'];
                
                // Handle photo upload
                if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
                    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                    $file_type = $_FILES['photo']['type'];
                    
                    if (in_array($file_type, $allowed_types)) {
                        $file_extension = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
                        $new_photo_filename = uniqid() . '_' . time() . '.' . $file_extension;
                        $upload_path = ABS_PHOTOS_PATH . $new_photo_filename;
                        
                        if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_path)) {
                            // Delete old photo if it exists
                            if ($photo_filename && file_exists(ABS_PHOTOS_PATH . $photo_filename)) {
                                unlink(ABS_PHOTOS_PATH . $photo_filename);
                            }
                            $photo_filename = $new_photo_filename;
                        }
                    }
                }
                
                // Check if RFID tag already exists (excluding current visitor)
                $stmt = $pdo->prepare("SELECT id FROM visitors WHERE rfid_tag = ? AND id != ?");
                $stmt->execute([$rfid_tag, $id]);
                if ($stmt->fetch()) {
                    $_SESSION['message'] = 'Error: RFID tag "' . htmlspecialchars($rfid_tag) . '" already exists. Please use a different RFID tag.';
                    $_SESSION['message_type'] = 'danger';
                } else {
                    $stmt = $pdo->prepare("UPDATE visitors SET rfid_tag = ?, first_name = ?, last_name = ?, email = ?, phone = ?, organization = ?, position = ?, seat_number = ?, photo = ?, visitor_type = ?, status = ? WHERE id = ?");
                    if ($stmt->execute([$rfid_tag, $first_name, $last_name, $email, $phone, $organization, $position, $seat_number, $photo_filename, $visitor_type, $status, $id])) {
                        $_SESSION['message'] = 'Visitor updated successfully!';
                        $_SESSION['message_type'] = 'success';
                    } else {
                        $_SESSION['message'] = 'Error updating visitor!';
                        $_SESSION['message_type'] = 'danger';
                    }
                }
                break;
                
            case 'delete':
                $id = $_POST['id'];
                $stmt = $pdo->prepare("DELETE FROM visitors WHERE id = ?");
                if ($stmt->execute([$id])) {
                    $_SESSION['message'] = 'Visitor deleted successfully!';
                    $_SESSION['message_type'] = 'success';
                } else {
                    $_SESSION['message'] = 'Error deleting visitor!';
                    $_SESSION['message_type'] = 'danger';
                }
                break;
                
            case 'upload_csv':
                if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] == 0) {
                    $filename = $_FILES['csv_file']['name'];
                    $file_ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                    
                    if ($file_ext == 'csv') {
                        $upload_path = ABS_CSV_PATH . uniqid() . '.csv';
                        
                        if (move_uploaded_file($_FILES['csv_file']['tmp_name'], $upload_path)) {
                            $handle = fopen($upload_path, 'r');
                            $row = 0;
                            $success_count = 0;
                            $error_count = 0;
                            
                            while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                                $row++;
                                if ($row == 1) continue; // Skip header row
                                
                                if (count($data) >= 6) {
                                    $rfid_tag = trim($data[0]);
                                    $first_name = trim($data[1]);
                                    $last_name = trim($data[2]);
                                    $email = trim($data[3]);
                                    $phone = trim($data[4]);
                                    $organization = trim($data[5]);
                                    $position = isset($data[6]) ? trim($data[6]) : '';
                                    $seat_number = isset($data[7]) ? trim($data[7]) : '';
                                    $visitor_type = isset($data[8]) ? trim($data[8]) : 'Non-VIP';
                                    
                                    if (!in_array($visitor_type, ['VIP', 'Non-VIP'])) {
                                        $visitor_type = 'Non-VIP';
                                    }
                                    
                                    try {
                                        $stmt = $pdo->prepare("INSERT INTO visitors (rfid_tag, first_name, last_name, email, phone, organization, position, seat_number, visitor_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                                        if ($stmt->execute([$rfid_tag, $first_name, $last_name, $email, $phone, $organization, $position, $seat_number, $visitor_type])) {
                                            $success_count++;
                                        } else {
                                            $error_count++;
                                        }
                                    } catch (PDOException $e) {
                                        $error_count++;
                                    }
                                }
                            }
                            
                            fclose($handle);
                            unlink($upload_path); // Delete temporary file
                            
                            $_SESSION['message'] = "CSV uploaded! $success_count visitors added successfully. $error_count errors.";
                            $_SESSION['message_type'] = $error_count > 0 ? 'warning' : 'success';
                        } else {
                            $_SESSION['message'] = 'Error uploading file!';
                            $_SESSION['message_type'] = 'danger';
                        }
                    } else {
                        $_SESSION['message'] = 'Please upload a valid CSV file!';
                        $_SESSION['message_type'] = 'danger';
                    }
                } else {
                    $_SESSION['message'] = 'Please select a file to upload!';
                    $_SESSION['message_type'] = 'danger';
                }
                break;
        }
        redirect('admin/visitors.php');
    }
}

// Get action from query string
$action = $_GET['action'] ?? 'list';
$edit_id = $_GET['edit'] ?? null;

// Pagination settings
$page = (int)($_GET['page'] ?? 1);
$per_page = (int)($_GET['per_page'] ?? 10);
$per_page = in_array($per_page, [5, 10, 25, 50]) ? $per_page : 10; // Validate per_page value
$offset = ($page - 1) * $per_page;

// Sorting settings
$sort_by = $_GET['sort'] ?? 'created_at';
$sort_order = $_GET['order'] ?? 'desc';

// Validate sort parameters
$allowed_sort_columns = ['first_name', 'last_name', 'email', 'rfid_tag', 'organization', 'visitor_type', 'status', 'created_at'];
$sort_by = in_array($sort_by, $allowed_sort_columns) ? $sort_by : 'created_at';
$sort_order = in_array(strtolower($sort_order), ['asc', 'desc']) ? strtolower($sort_order) : 'desc';

// Get visitors with search and pagination
$search = $_GET['search'] ?? '';
$filter_type = $_GET['type'] ?? '';

$where_conditions = [];
$params = [];

if ($search) {
    $where_conditions[] = "(first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR rfid_tag LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, array_fill(0, 4, $search_param));
}

if ($filter_type) {
    $where_conditions[] = "visitor_type = ?";
    $params[] = $filter_type;
}

$where_clause = !empty($where_conditions) ? " WHERE " . implode(" AND ", $where_conditions) : "";

// Get total count for pagination
$count_sql = "SELECT COUNT(*) FROM visitors" . $where_clause;
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($params);
$total_visitors = $count_stmt->fetchColumn();
$total_pages = ceil($total_visitors / $per_page);

// Get visitors for current page
$sql = "SELECT * FROM visitors" . $where_clause . " ORDER BY " . $sort_by . " " . strtoupper($sort_order) . " LIMIT " . (int)$per_page . " OFFSET " . (int)$offset;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$visitors = $stmt->fetchAll();

// Helper function to generate sortable column headers
function getSortableHeader($column, $label, $current_sort, $current_order, $search = '', $filter_type = '', $per_page = 10) {
    $new_order = ($current_sort === $column && $current_order === 'asc') ? 'desc' : 'asc';
    $icon = '';
    
    if ($current_sort === $column) {
        $icon = $current_order === 'asc' 
            ? '<i class="fas fa-sort-up ms-1"></i>' 
            : '<i class="fas fa-sort-down ms-1"></i>';
    } else {
        $icon = '<i class="fas fa-sort ms-1 text-muted"></i>';
    }
    
    $url = '?sort=' . $column . '&order=' . $new_order;
    if ($search) $url .= '&search=' . urlencode($search);
    if ($filter_type) $url .= '&type=' . urlencode($filter_type);
    if ($per_page != 10) $url .= '&per_page=' . $per_page;
    
    return '<a href="' . $url . '" class="text-decoration-none text-dark fw-bold">' . $label . $icon . '</a>';
}

// Get visitor for editing
$edit_visitor = null;
if ($edit_id) {
    $stmt = $pdo->prepare("SELECT * FROM visitors WHERE id = ?");
    $stmt->execute([$edit_id]);
    $edit_visitor = $stmt->fetch();
    $action = 'edit';
}

include '../includes/header.php';
?>

<?php if ($action == 'list'): ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h2">
        <i class="fas fa-users"></i> Visitors Management
    </h1>
    <div>
        <a href="?action=upload" class="btn btn-info">
            <i class="fas fa-upload"></i> Upload CSV
        </a>
        <a href="?action=add" class="btn btn-primary">
            <i class="fas fa-plus"></i> Add Visitor
        </a>
    </div>
</div>

<!-- Search and Filter -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <input type="text" class="form-control" name="search" placeholder="Search visitors..." 
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-2">
                <select name="type" class="form-select">
                    <option value="">All Types</option>
                    <option value="VIP" <?php echo $filter_type == 'VIP' ? 'selected' : ''; ?>>VIP</option>
                    <option value="Non-VIP" <?php echo $filter_type == 'Non-VIP' ? 'selected' : ''; ?>>Non-VIP</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="per_page" class="form-select" onchange="this.form.submit()">
                    <option value="5" <?php echo $per_page == 5 ? 'selected' : ''; ?>>5 per page</option>
                    <option value="10" <?php echo $per_page == 10 ? 'selected' : ''; ?>>10 per page</option>
                    <option value="25" <?php echo $per_page == 25 ? 'selected' : ''; ?>>25 per page</option>
                    <option value="50" <?php echo $per_page == 50 ? 'selected' : ''; ?>>50 per page</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="sort" class="form-select" onchange="this.form.submit()" title="Quick Sort">
                    <option value="created_at" <?php echo $sort_by == 'created_at' ? 'selected' : ''; ?>>Sort: Date</option>
                    <option value="first_name" <?php echo $sort_by == 'first_name' ? 'selected' : ''; ?>>Sort: Name</option>
                    <option value="visitor_type" <?php echo $sort_by == 'visitor_type' ? 'selected' : ''; ?>>Sort: Type</option>
                    <option value="organization" <?php echo $sort_by == 'organization' ? 'selected' : ''; ?>>Sort: Org</option>
                </select>
                <input type="hidden" name="order" value="<?php echo $sort_order; ?>">
            </div>
            <div class="col-md-1">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-search"></i>
                </button>
            </div>
            <div class="col-md-2 text-end">
                <button type="button" class="btn btn-success" onclick="exportToCSV('visitors-table', 'visitors.csv')">
                    <i class="fas fa-download"></i> Export
                </button>
                <?php if ($sort_by !== 'created_at' || $sort_order !== 'desc'): ?>
                <a href="?<?php echo $search ? 'search=' . urlencode($search) : ''; ?><?php echo $filter_type ? '&type=' . urlencode($filter_type) : ''; ?><?php echo $per_page != 10 ? '&per_page=' . $per_page : ''; ?>" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-undo"></i>
                </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <?php if (!empty($visitors)): ?>
        <div class="table-responsive">
            <table class="table table-striped" id="visitors-table">
                <thead>
                    <tr>
                        <th>Photo</th>
                        <th><?php echo getSortableHeader('rfid_tag', 'RFID Tag', $sort_by, $sort_order, $search, $filter_type, $per_page); ?></th>
                        <th><?php echo getSortableHeader('first_name', 'Name', $sort_by, $sort_order, $search, $filter_type, $per_page); ?></th>
                        <th><?php echo getSortableHeader('email', 'Contact', $sort_by, $sort_order, $search, $filter_type, $per_page); ?></th>
                        <th><?php echo getSortableHeader('organization', 'Organization', $sort_by, $sort_order, $search, $filter_type, $per_page); ?></th>
                        <th>Position</th>
                        <th>Seat Number</th>
                        <th><?php echo getSortableHeader('visitor_type', 'Type', $sort_by, $sort_order, $search, $filter_type, $per_page); ?></th>
                        <th><?php echo getSortableHeader('status', 'Status', $sort_by, $sort_order, $search, $filter_type, $per_page); ?></th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($visitors as $visitor): ?>
                    <tr>
                        <td>
                            <?php if ($visitor['photo']): ?>
                            <img src="<?php echo BASE_URL . PHOTOS_PATH . htmlspecialchars($visitor['photo']); ?>" 
                                 alt="Photo" class="rounded-circle" style="width: 40px; height: 40px; object-fit: cover;">
                            <?php else: ?>
                            <div class="rounded-circle bg-secondary d-flex align-items-center justify-content-center" 
                                 style="width: 40px; height: 40px; color: white;">
                                <i class="fas fa-user"></i>
                            </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <code><?php echo htmlspecialchars($visitor['rfid_tag']); ?></code>
                        </td>
                        <td>
                            <strong><?php echo htmlspecialchars($visitor['first_name'] . ' ' . $visitor['last_name']); ?></strong>
                        </td>
                        <td>
                            <?php if ($visitor['email']): ?>
                            <div><?php echo htmlspecialchars($visitor['email']); ?></div>
                            <?php endif; ?>
                            <?php if ($visitor['phone']): ?>
                            <small class="text-muted"><?php echo htmlspecialchars($visitor['phone']); ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($visitor['organization'] ?? 'N/A'); ?></td>
                        <td>
                            <?php if ($visitor['position']): ?>
                            <span class="text-muted"><?php echo htmlspecialchars($visitor['position']); ?></span>
                            <?php else: ?>
                            <span class="text-muted">N/A</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($visitor['seat_number']): ?>
                            <span class="badge bg-info"><?php echo htmlspecialchars($visitor['seat_number']); ?></span>
                            <?php else: ?>
                            <span class="text-muted">N/A</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge badge-<?php echo $visitor['visitor_type'] == 'VIP' ? 'vip' : 'non-vip'; ?>">
                                <?php echo $visitor['visitor_type']; ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge bg-<?php echo $visitor['status'] == 'active' ? 'success' : 'secondary'; ?>">
                                <?php echo ucfirst($visitor['status']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <a href="?edit=<?php echo $visitor['id']; ?>" class="btn btn-outline-primary">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $visitor['id']; ?>">
                                    <button type="submit" class="btn btn-outline-danger">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination Controls -->
        <?php if ($total_pages > 1): ?>
        <nav aria-label="Visitors pagination" class="mt-4">
            <ul class="pagination justify-content-center">
                <!-- First Page -->
                <?php if ($page > 3 && $total_pages > 5): ?>
                <li class="page-item">
                    <a class="page-link" href="?page=1<?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $filter_type ? '&type=' . urlencode($filter_type) : ''; ?>&per_page=<?php echo $per_page; ?>&sort=<?php echo $sort_by; ?>&order=<?php echo $sort_order; ?>" title="First page">
                        <i class="fas fa-angle-double-left"></i>
                    </a>
                </li>
                <?php endif; ?>
                
                <!-- Previous Page -->
                <?php if ($page > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="?page=<?php echo $page - 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $filter_type ? '&type=' . urlencode($filter_type) : ''; ?>&per_page=<?php echo $per_page; ?>&sort=<?php echo $sort_by; ?>&order=<?php echo $sort_order; ?>">
                        <i class="fas fa-chevron-left"></i> Previous
                    </a>
                </li>
                <?php else: ?>
                <li class="page-item disabled">
                    <span class="page-link"><i class="fas fa-chevron-left"></i> Previous</span>
                </li>
                <?php endif; ?>
                
                <!-- Page Numbers -->
                <?php
                $start_page = max(1, $page - 2);
                $end_page = min($total_pages, $page + 2);
                
                if ($start_page > 1) {
                    echo '<li class="page-item"><a class="page-link" href="?page=1' . ($search ? '&search=' . urlencode($search) : '') . ($filter_type ? '&type=' . urlencode($filter_type) : '') . '&per_page=' . $per_page . '&sort=' . $sort_by . '&order=' . $sort_order . '">1</a></li>';
                    if ($start_page > 2) {
                        echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                    }
                }
                
                for ($i = $start_page; $i <= $end_page; $i++) {
                    if ($i == $page) {
                        echo '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
                    } else {
                        echo '<li class="page-item"><a class="page-link" href="?page=' . $i . ($search ? '&search=' . urlencode($search) : '') . ($filter_type ? '&type=' . urlencode($filter_type) : '') . '&per_page=' . $per_page . '&sort=' . $sort_by . '&order=' . $sort_order . '">' . $i . '</a></li>';
                    }
                }
                
                if ($end_page < $total_pages) {
                    if ($end_page < $total_pages - 1) {
                        echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                    }
                    echo '<li class="page-item"><a class="page-link" href="?page=' . $total_pages . ($search ? '&search=' . urlencode($search) : '') . ($filter_type ? '&type=' . urlencode($filter_type) : '') . '&per_page=' . $per_page . '&sort=' . $sort_by . '&order=' . $sort_order . '">' . $total_pages . '</a></li>';
                }
                ?>
                
                <!-- Next Page -->
                <?php if ($page < $total_pages): ?>
                <li class="page-item">
                    <a class="page-link" href="?page=<?php echo $page + 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $filter_type ? '&type=' . urlencode($filter_type) : ''; ?>&per_page=<?php echo $per_page; ?>&sort=<?php echo $sort_by; ?>&order=<?php echo $sort_order; ?>">
                        Next <i class="fas fa-chevron-right"></i>
                    </a>
                </li>
                <?php else: ?>
                <li class="page-item disabled">
                    <span class="page-link">Next <i class="fas fa-chevron-right"></i></span>
                </li>
                <?php endif; ?>
                
                <!-- Last Page -->
                <?php if ($page < $total_pages - 2 && $total_pages > 5): ?>
                <li class="page-item">
                    <a class="page-link" href="?page=<?php echo $total_pages; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $filter_type ? '&type=' . urlencode($filter_type) : ''; ?>&per_page=<?php echo $per_page; ?>&sort=<?php echo $sort_by; ?>&order=<?php echo $sort_order; ?>" title="Last page">
                        <i class="fas fa-angle-double-right"></i>
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </nav>
        <?php endif; ?>
        
        <!-- Pagination Info -->
        <div class="mt-3 d-flex justify-content-between align-items-center">
            <div>
                <small class="text-muted">
                    Showing <?php echo ($offset + 1); ?>-<?php echo min($offset + $per_page, $total_visitors); ?> of <?php echo $total_visitors; ?> visitors
                    <?php if ($total_visitors > 0): ?>
                    (VIP: <?php echo count(array_filter($visitors, fn($v) => $v['visitor_type'] == 'VIP')); ?> on this page)
                    <?php endif; ?>
                </small>
                <br>
                <small class="text-muted">
                    Sorted by: <?php echo ucwords(str_replace('_', ' ', $sort_by)); ?> 
                    <i class="fas fa-sort-<?php echo $sort_order === 'asc' ? 'up' : 'down'; ?>"></i>
                    (<?php echo strtoupper($sort_order); ?>)
                </small>
            </div>
            <?php if ($total_visitors > 0): ?>
            <div class="text-end">
                <small class="text-muted">
                    Page <?php echo $page; ?> of <?php echo $total_pages; ?>
                </small>
            </div>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <div class="text-center py-5">
            <i class="fas fa-user-plus fa-3x text-muted mb-3"></i>
            <h4>No Visitors Found</h4>
            <p class="text-muted">Add visitors manually or upload a CSV file</p>
            <div>
                <a href="?action=add" class="btn btn-primary me-2">
                    <i class="fas fa-plus"></i> Add Visitor
                </a>
                <a href="?action=upload" class="btn btn-info">
                    <i class="fas fa-upload"></i> Upload CSV
                </a>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php elseif ($action == 'add' || $action == 'edit'): ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h2">
        <i class="fas fa-<?php echo $action == 'add' ? 'plus' : 'edit'; ?>"></i> 
        <?php echo $action == 'add' ? 'Add New Visitor' : 'Edit Visitor'; ?>
    </h1>
    <a href="visitors.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Back to Visitors
    </a>
</div>

<div class="card">
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="<?php echo $action; ?>">
            <?php if ($action == 'edit'): ?>
            <input type="hidden" name="id" value="<?php echo $edit_visitor['id']; ?>">
            <?php endif; ?>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="rfid_tag" class="form-label">RFID Tag *</label>
                        <input type="text" class="form-control" id="rfid_tag" name="rfid_tag" 
                               value="<?php echo $edit_visitor ? htmlspecialchars($edit_visitor['rfid_tag']) : ''; ?>" required>
                        <div id="rfid-feedback" class="form-text"></div>
                        <small class="form-text text-muted">
                            <i class="fas fa-info-circle"></i> Unique RFID identifier - Each visitor must have a different RFID tag
                        </small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="first_name" class="form-label">First Name *</label>
                        <input type="text" class="form-control" id="first_name" name="first_name" 
                               value="<?php echo $edit_visitor ? htmlspecialchars($edit_visitor['first_name']) : ''; ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="last_name" class="form-label">Last Name *</label>
                        <input type="text" class="form-control" id="last_name" name="last_name" 
                               value="<?php echo $edit_visitor ? htmlspecialchars($edit_visitor['last_name']) : ''; ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email" 
                               value="<?php echo $edit_visitor ? htmlspecialchars($edit_visitor['email']) : ''; ?>">
                    </div>
                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone</label>
                        <input type="text" class="form-control" id="phone" name="phone" 
                        value="<?php echo $edit_visitor ? htmlspecialchars($edit_visitor['phone']) : ''; ?>">
                    </div>

                    <div class="mb-3">
                        <label for="visitor_type" class="form-label">Visitor Type *</label>
                        <select class="form-select" id="visitor_type" name="visitor_type" required>
                            <option value="VIP" <?php echo ($edit_visitor && $edit_visitor['visitor_type'] == 'VIP') ? 'selected' : ''; ?>>VIP</option>
                            <option value="Non-VIP" <?php echo ($edit_visitor && $edit_visitor['visitor_type'] == 'Non-VIP') ? 'selected' : ''; ?>>Non-VIP</option>
                        </select>
                    </div>
                </div>
                
                <div class="col-md-6">

                    <div class="mb-3">
                        <label for="organization" class="form-label">Organization</label>
                        <input type="text" class="form-control" id="organization" name="organization" 
                               value="<?php echo $edit_visitor ? htmlspecialchars($edit_visitor['organization']) : ''; ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="position" class="form-label">Position</label>
                        <input type="text" class="form-control" id="position" name="position" 
                               value="<?php echo $edit_visitor ? htmlspecialchars($edit_visitor['position']) : ''; ?>"
                               placeholder="e.g., Manager, Director, Employee">
                        <small class="form-text text-muted">Job title or position</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="seat_number" class="form-label">Seat Number</label>
                        <input type="text" class="form-control" id="seat_number" name="seat_number" 
                               value="<?php echo $edit_visitor ? htmlspecialchars($edit_visitor['seat_number']) : ''; ?>"
                               placeholder="e.g., A-15, B-23, VIP-01">
                        <small class="form-text text-muted">Assigned seat or table number for the event</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="photo" class="form-label">Photo</label>
                        <input type="file" class="form-control" id="photo" name="photo" accept="image/*">
                        <?php if ($edit_visitor && $edit_visitor['photo']): ?>
                        <div class="mt-2">
                            <img src="<?php echo BASE_URL; ?>assets/photos/<?php echo htmlspecialchars($edit_visitor['photo']); ?>" 
                                 alt="Current Photo" class="img-thumbnail" style="max-width: 100px;">
                            <small class="form-text text-muted d-block">Current photo</small>
                        </div>
                        <?php endif; ?>
                        <small class="form-text text-muted">Upload a photo for the visitor (optional)</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="active" <?php echo ($edit_visitor && $edit_visitor['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo ($edit_visitor && $edit_visitor['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="text-end">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> 
                    <?php echo $action == 'add' ? 'Add Visitor' : 'Update Visitor'; ?>
                </button>
            </div>
        </form>
    </div>
</div>

<?php elseif ($action == 'upload'): ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h2">
        <i class="fas fa-upload"></i> Upload Visitors CSV
    </h1>
    <a href="visitors.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Back to Visitors
    </a>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Upload CSV File</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="visitors.php" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="upload_csv">
                    
                    <div class="upload-area mb-3">
                        <div class="text-center">
                            <i class="fas fa-cloud-upload-alt fa-3x text-muted mb-3"></i>
                            <h5>Drop your CSV file here or click to browse</h5>
                            <p class="text-muted">Maximum file size: 5MB</p>
                            <input type="file" class="form-control" id="csv_file" name="csv_file" accept=".csv" required>
                        </div>
                    </div>
                    
                    <div class="text-center">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-upload"></i> Upload CSV
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">CSV Format</h5>
            </div>
            <div class="card-body">
                <p class="small">Your CSV file should have the following columns:</p>
                <ol class="small">
                    <li><strong>RFID Tag</strong> (required)</li>
                    <li><strong>First Name</strong> (required)</li>
                    <li><strong>Last Name</strong> (required)</li>
                    <li><strong>Email</strong> (optional)</li>
                    <li><strong>Phone</strong> (optional)</li>
                    <li><strong>Organization</strong> (optional)</li>
                    <li><strong>Position</strong> (optional)</li>
                    <li><strong>Seat Number</strong> (optional)</li>
                    <li><strong>Visitor Type</strong> (VIP or Non-VIP)</li>
                </ol>
                
                <hr>
                
                <h6>Sample CSV Format:</h6>
                <pre class="small bg-light p-2 rounded">RFID Tag,First Name,Last Name,Email,Phone,Organization,Position,Seat Number,Visitor Type
RF001,John,Doe,john@email.com,123-456-7890,ABC Corp,Manager,A-15,VIP
RF002,Jane,Smith,jane@email.com,098-765-4321,XYZ Ltd,Developer,B-23,Non-VIP</pre>
                
                <div class="mt-3">
                    <a href="<?php echo BASE_URL; ?>assets/sample_visitors.csv" class="btn btn-sm btn-outline-secondary" download>
                        <i class="fas fa-download"></i> Download Sample CSV
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php endif; ?>

<script>
// Real-time RFID tag validation
document.addEventListener('DOMContentLoaded', function() {
    const rfidInput = document.getElementById('rfid_tag');
    const rfidFeedback = document.getElementById('rfid-feedback');
    const submitButton = document.querySelector('button[type="submit"]');
    let validationTimeout;
    
    if (rfidInput && rfidFeedback) {
        rfidInput.addEventListener('input', function() {
            clearTimeout(validationTimeout);
            const rfidValue = this.value.trim();
            
            if (rfidValue.length < 3) {
                rfidFeedback.textContent = '';
                rfidFeedback.className = 'form-text';
                rfidInput.classList.remove('is-valid', 'is-invalid');
                return;
            }
            
            // Show checking status
            rfidFeedback.textContent = 'Checking RFID availability...';
            rfidFeedback.className = 'form-text text-info';
            rfidInput.classList.remove('is-valid', 'is-invalid');
            
            // Debounce the validation request
            validationTimeout = setTimeout(() => {
                checkRFIDAvailability(rfidValue);
            }, 500);
        });
    }
    
    function checkRFIDAvailability(rfidTag) {
        const formData = new FormData();
        formData.append('rfid_tag', rfidTag);
        
        // Check if we're editing (get visitor ID if present)
        const editIdInput = document.querySelector('input[name="id"]');
        if (editIdInput) {
            formData.append('exclude_id', editIdInput.value);
        }
        
        fetch('check_rfid.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                rfidFeedback.textContent = 'Error checking RFID: ' + data.error;
                rfidFeedback.className = 'form-text text-warning';
                rfidInput.classList.remove('is-valid', 'is-invalid');
            } else if (data.exists) {
                rfidFeedback.textContent = 'This RFID tag is already in use. Please choose a different one.';
                rfidFeedback.className = 'form-text text-danger';
                rfidInput.classList.remove('is-valid');
                rfidInput.classList.add('is-invalid');
                if (submitButton) submitButton.disabled = true;
            } else {
                rfidFeedback.textContent = 'RFID tag is available.';
                rfidFeedback.className = 'form-text text-success';
                rfidInput.classList.remove('is-invalid');
                rfidInput.classList.add('is-valid');
                if (submitButton) submitButton.disabled = false;
            }
        })
        .catch(error => {
            rfidFeedback.textContent = 'Network error occurred while checking RFID.';
            rfidFeedback.className = 'form-text text-warning';
            rfidInput.classList.remove('is-valid', 'is-invalid');
            console.error('RFID validation error:', error);
        });
    }
});
</script>

<?php include '../includes/footer.php'; ?>
