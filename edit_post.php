<?php
// 1. NGƯỜI BẢO VỆ & KẾT NỐI CSDL
require_once 'auth_check.php'; 
require_once 'db.php';

// Lấy ID người dùng
$user_id = $logged_in_user_id;
$errors = [];
$post = null; // Biến để lưu thông tin bài viết

// --- LOGIC XỬ LÝ ---

// 3. XỬ LÝ (POST) - CẬP NHẬT BÀI VIẾT
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Lấy dữ liệu từ form
    $post_id = $_POST['post_id'];
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $category = !empty(trim($_POST['category'])) ? trim($_POST['category']) : NULL;

    // Xác thực
    if (empty($title)) {
        $errors[] = "Tiêu đề là bắt buộc.";
    } elseif (empty($content)) {
        $errors[] = "Nội dung là bắt buộc.";
    }

    if (empty($errors)) {
        try {
            // (U) Update: Phải kiểm tra cả user_id!
            $sql_update = "UPDATE posts SET title = ?, content = ?, category = ? 
                           WHERE id = ? AND user_id = ?";
            $stmt_update = $pdo->prepare($sql_update);
            $stmt_update->execute([$title, $content, $category, $post_id, $user_id]);

            // Chuyển hướng về trang chủ sau khi cập nhật
            header("Location: index.php?update_success=1");
            exit;

        } catch (PDOException $e) {
            $errors[] = "Lỗi CSDL: " . $e->getMessage();
        }
    }
}

// 4. XỬ LÝ (GET) - LẤY THÔNG TIN BÀI VIẾT ĐỂ SỬA
// Kiểm tra xem có 'id' trên URL không
if (isset($_GET['id'])) {
    $post_id_to_edit = $_GET['id'];

    try {
        // (R) Select: Lấy thông tin bài viết
        // Quan trọng: Phải kiểm tra cả user_id!
        $sql_select = "SELECT * FROM posts WHERE id = ? AND user_id = ?";
        $stmt_select = $pdo->prepare($sql_select);
        $stmt_select->execute([$post_id_to_edit, $user_id]);
        $post = $stmt_select->fetch();

        // Nếu không tìm thấy bài viết (hoặc bài viết không thuộc về user này)
        if (!$post) {
            header("Location: index.php"); // Chuyển về trang chủ
            exit;
        }

    } catch (PDOException $e) {
        $errors[] = "Lỗi CSDL: " . $e->getMessage();
    }
} else {
    // Nếu không có ID, không thể sửa, chuyển về trang chủ
    header("Location: index.php");
    exit;
}

?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale-1.0">
    <title>Chỉnh sửa bài viết</title>
    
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
                Chào, <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong>!
            </span>
            
            <a href="logout.php" class="btn btn-outline-light">
                <i class="bi bi-box-arrow-right"></i> Đăng xuất
            </a>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-8">

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $error): ?>
                            <p class="mb-0"><?php echo htmlspecialchars($error); ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if ($post): ?>
                    <div class="card shadow-sm border-primary">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0">Chỉnh sửa bài viết</h5>
                        </div>
                        <div class="card-body">
                            <form action="edit_post.php" method="POST">
                                
                                <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">

                                <div class="mb-3">
                                    <label for="title" class="form-label">Tiêu đề (Bắt buộc)</label>
                                    <input type="text" class="form-control" id="title" name="title" 
                                           value="<?php echo htmlspecialchars($post['title']); ?>" required>
                                </div>

                                <div class="mb-3">
                                    <label for="content" class="form-label">Nội dung (Bắt buộc)</label>
                                    <textarea class="form-control" id="content" name="content" rows="8" required><?php echo htmlspecialchars($post['content']); ?></textarea>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="category" class="form-label">Thể loại (Tùy chọn)</label>
                                    <input type="text" class="form-control" id="category" name="category" 
                                           value="<?php echo htmlspecialchars($post['category']); ?>" placeholder="Ví dụ: Công nghệ, Đời sống...">
                                </div>

                                <div class="mt-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-save"></i> Lưu thay đổi
                                    </button>
                                    <a href="index.php" class="btn btn-secondary">
                                        <i class="bi bi-x-circle"></i> Hủy
                                    </a>
                                </div>

                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning">
                        Không tìm thấy bài viết được yêu cầu.
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div> 

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>