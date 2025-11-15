<?php
// 1. NGƯỜI BẢO VỆ & KẾT NỐI CSDL
require_once 'auth_check.php'; 
require_once 'db.php';

// 2. LẤY THÔNG TIN USER
$user_id = $logged_in_user_id; 
$username = $_SESSION['username'];

$errors = [];
$success_message = '';

// --- PHẦN XỬ LÝ LOGIC (C, D) ---

// 3. XỬ LÝ (C) CREATE - THÊM BÀI VIẾT MỚI
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add_post') {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    // Chuyển chuỗi rỗng thành NULL
    $category = !empty(trim($_POST['category'])) ? trim($_POST['category']) : NULL;

    if (empty($title)) {
        $errors[] = "Tiêu đề bài viết là bắt buộc.";
    } elseif (empty($content)) {
        $errors[] = "Nội dung bài viết là bắt buộc.";
    } else {
        try {
            $sql = "INSERT INTO posts (user_id, title, content, category) VALUES (?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$user_id, $title, $content, $category]);
            $success_message = "Đã đăng bài viết mới thành công!";
        } catch (PDOException $e) {
            $errors[] = "Lỗi CSDL: " . $e->getMessage();
        }
    }
}

// 4. XỬ LÝ (D) DELETE - XÓA BÀI VIẾT
if (isset($_GET['action']) && $_GET['action'] == 'delete_post' && isset($_GET['id'])) {
    $post_id = $_GET['id'];

    try {
        // Luôn kiểm tra user_id để đảm bảo user chỉ xóa bài của chính mình
        $sql = "DELETE FROM posts WHERE id = ? AND user_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$post_id, $user_id]);
        $success_message = "Đã xóa bài viết thành công!";
    } catch (PDOException $e) {
        $errors[] = "Lỗi CSDL: " . $e->getMessage();
    }
}

// --- PHẦN (R) READ - LẤY DỮ LIỆU ĐỂ HIỂN THỊ ---

// 5. Lấy danh sách Thể loại (Category) độc nhất để Lọc
try {
    $sql_cat = "SELECT DISTINCT category FROM posts WHERE user_id = ? AND category IS NOT NULL ORDER BY category ASC";
    $stmt_cat = $pdo->prepare($sql_cat);
    $stmt_cat->execute([$user_id]);
    $categories = $stmt_cat->fetchAll();
} catch (PDOException $e) {
    $categories = []; // Nếu lỗi thì mảng rỗng
}

// 6. Xử lý Lọc (Filter) và Sắp xếp (Sort)
$filter_category = $_GET['filter_category'] ?? 'all';
$sort_by = $_GET['sort_by'] ?? 'created_at_desc'; // Mới nhất lên đầu

// Xây dựng câu lệnh SQL
$sql_select = "SELECT * FROM posts WHERE user_id = ?";
$params = [$user_id]; 

// Thêm điều kiện Lọc
if ($filter_category != 'all') {
    $sql_select .= " AND category = ?";
    $params[] = $filter_category;
}

// Thêm điều kiện Sắp xếp
switch ($sort_by) {
    case 'created_at_asc':
        $sql_select .= " ORDER BY created_at ASC";
        break;
    case 'title_asc':
        $sql_select .= " ORDER BY title ASC";
        break;
    case 'created_at_desc':
    default:
        $sql_select .= " ORDER BY created_at DESC";
        break;
}

// Thực thi câu lệnh SELECT chính
$stmt_select = $pdo->prepare($sql_select);
$stmt_select->execute($params);
$posts = $stmt_select->fetchAll();

?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale-1.0">
    <title>Trang chủ - Blog cá nhân</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.3/dist/minty/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-pencil-square"></i> Blog Cá nhân
            </a>
            
            <span class="navbar-text text-white me-3">
                Chào, <strong><?php echo htmlspecialchars($username); ?></strong>!
            </span>
            
            <a href="logout.php" class="btn btn-outline-light">
                <i class="bi bi-box-arrow-right"></i> Đăng xuất
            </a>
        </div>
    </nav>

    <div class="container mt-4">

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $error): ?>
                    <p class="mb-0"><?php echo htmlspecialchars($error); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?php echo htmlspecialchars($success_message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm mb-4 border-primary">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Viết bài mới</h5>
            </div>
            <div class="card-body">
                <form action="index.php" method="POST">
                    <input type="hidden" name="action" value="add_post">
                    
                    <div class="mb-3">
                        <label for="title" class="form-label">Tiêu đề (Bắt buộc)</label>
                        <input type="text" class="form-control" id="title" name="title" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="content" class="form-label">Nội dung (Bắt buộc)</label>
                        <textarea class="form-control" id="content" name="content" rows="5" required></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="category" class="form-label">Thể loại (Tùy chọn)</label>
                        <input type="text" class="form-control" id="category" name="category" placeholder="Ví dụ: Công nghệ, Đời sống...">
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-plus-lg"></i> Đăng bài
                    </button>
                </form>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header">
                <h5 class="mb-0">Bài viết của bạn</h5>
            </div>
            <div class="card-body">

                <form action="index.php" method="GET" class="row g-3 mb-3 pb-3 border-bottom">
                    <div class="col-md-6">
                        <label for="filter_category" class="form-label">Lọc theo thể loại</label>
                        <select name="filter_category" id="filter_category" class="form-select">
                            <option value="all" <?php if ($filter_category == 'all') echo 'selected'; ?>>Tất cả thể loại</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat['category']); ?>" 
                                        <?php if ($filter_category == $cat['category']) echo 'selected'; ?>>
                                    <?php echo htmlspecialchars($cat['category']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="sort_by" class="form-label">Sắp xếp theo</label>
                        <select name="sort_by" id="sort_by" class="form-select">
                            <option value="created_at_desc" <?php if ($sort_by == 'created_at_desc') echo 'selected'; ?>>Ngày tạo (Mới nhất)</option>
                            <option value="created_at_asc" <?php if ($sort_by == 'created_at_asc') echo 'selected'; ?>>Ngày tạo (Cũ nhất)</option>
                            <option value="title_asc" <?php if ($sort_by == 'title_asc') echo 'selected'; ?>>Tiêu đề (A-Z)</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-secondary w-100">Lọc</button>
                    </div>
                </form>
                
                <div class="row pt-3">
                    <?php if (empty($posts)): ?>
                        <div class="col-12">
                            <div class="alert alert-info text-center">
                                Bạn chưa có bài viết nào (hoặc không tìm thấy kết quả lọc).
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($posts as $post): ?>
                            <div class="col-md-6 mb-4">
                                <div class="card shadow-sm h-100">
                                    <div class="card-body d-flex flex-column">
                                        <div class="flex-grow-1">
                                            <h5 class="card-title text-primary">
                                                <?php echo htmlspecialchars($post['title']); ?>
                                            </h5>
                                            
                                            <div class="card-subtitle mb-2 text-muted">
                                                <small>
                                                    <?php if (!empty($post['category'])): ?>
                                                        <span class="badge bg-secondary"><?php echo htmlspecialchars($post['category']); ?></span>
                                                    <?php endif; ?>
                                                    - Đăng lúc: <?php echo date("d/m/Y H:i", strtotime($post['created_at'])); ?>
                                                </small>
                                            </div>

                                            <p class="card-text">
                                                <?php 
                                                    // Rút gọn nội dung để hiển thị
                                                    $content_preview = mb_substr(strip_tags($post['content']), 0, 150);
                                                    echo htmlspecialchars($content_preview);
                                                    if (mb_strlen($post['content']) > 150) echo "...";
                                                ?>
                                            </p>
                                        </div>
                                        
                                        <div>
                                            <hr class="my-2">
                                            <div class="text-end">
                                                <a href="edit_post.php?id=<?php echo $post['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                    <i class="bi bi-pencil"></i> Sửa
                                                </a>
                                                <a href="index.php?action=delete_post&id=<?php echo $post['id']; ?>" 
                                                   class="btn btn-sm btn-outline-danger" 
                                                   onclick="return confirm('Bạn có chắc chắn muốn xóa bài viết này?');">
                                                   <i class="bi bi-trash"></i> Xóa
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div> 

            </div>
        </div>

    </div> 

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>