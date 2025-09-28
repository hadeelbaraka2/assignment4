<?php
session_start();

// Database connection
$host = "localhost";
$user = "root";
$pass = "";
$db   = "news_page";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$msg = "";

// Register new user
if (isset($_POST['register'])) {
    $name  = $_POST['name'];
    $email = $_POST['email'];
    $pass  = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $stmt = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $name, $email, $pass);
    $stmt->execute();
    $stmt->close();

    $msg = "<div class='alert alert-success'>Registration successful! Try to login.</div>";
}

// Login
if (isset($_POST['login'])) {
    $email = $_POST['email'];
    $pass  = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE email=? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user && password_verify($pass, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        header("Location: sql.php");
        exit;
    } else {
        $msg = "<div class='alert alert-danger'>Invalid email or password.</div>";
    }
}

// Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: sql.php");
    exit;
}

// Delete News (soft delete)
if (isset($_GET['page']) && $_GET['page'] == 'delete_news' && isset($_GET['id'])) {
    $news_id = $_GET['id'];
    $stmt = $conn->prepare("UPDATE news SET deleted = 1 WHERE id = ?");
    $stmt->bind_param("i", $news_id);
    $stmt->execute();
    $stmt->close();
    echo "<div class='alert alert-success'>News deleted successfully!</div>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>News page</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
<?php if (!isset($_SESSION['user_id'])): ?>
    <!-- Register & Login Forms -->
    <div class="row">
        <div class="col-md-6">
            <h2>Register</h2>
            <?php if (!empty($msg)) echo $msg; ?>
            <form method="POST" class="card p-3 shadow-sm">
                <input type="text" name="name" class="form-control mb-2" placeholder="Name" required>
                <input type="email" name="email" class="form-control mb-2" placeholder="Email" required>
                <input type="password" name="password" class="form-control mb-2" placeholder="Password" required>
                <button type="submit" name="register" class="btn btn-success">Register</button>
            </form>
        </div>
        <div class="col-md-6">
            <h2>Login</h2>
            <?php if (!empty($msg)) echo $msg; ?>
            <form method="POST" class="card p-3 shadow-sm">
                <input type="email" name="email" class="form-control mb-2" placeholder="Email" required>
                <input type="password" name="password" class="form-control mb-2" placeholder="Password" required>
                <button type="submit" name="login" class="btn btn-primary">Login</button>
            </form>
        </div>
    </div>
<?php else: ?>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>Welcome <?= $_SESSION['user_name'] ?> 🎉</h2>
        <a href="sql.php?logout=1" class="btn btn-danger">Logout</a>
    </div>

    <nav class="mb-4">
        <a href="sql.php?page=add_category" class="btn btn-outline-primary btn-sm">Add Category</a>
        <a href="sql.php?page=show_categories" class="btn btn-outline-secondary btn-sm">Show Categories</a>
        <a href="sql.php?page=add_news" class="btn btn-outline-success btn-sm">Add News</a>
        <a href="sql.php?page=show_news" class="btn btn-outline-info btn-sm">Show News</a>
        <a href="sql.php?page=deleted_news" class="btn btn-outline-warning btn-sm">Show Deleted News</a>
    </nav>

    <div class="card p-3 shadow-sm">
        <?php
        // --- Add Category ---
        if (isset($_GET['page']) && $_GET['page'] == 'add_category') {
            if (isset($_POST['save_category'])) {
                $cat_name = $_POST['category_name'];
                $stmt = $conn->prepare("INSERT INTO categories (name) VALUES (?)");
                $stmt->bind_param("s", $cat_name);
                $stmt->execute();
                $stmt->close();
                echo "<div class='alert alert-success'>Category added successfully!</div>";
            }
            ?>
            <h3>Add Category</h3>
            <form method="POST">
                <input type="text" name="category_name" class="form-control mb-2" placeholder="Category Name" required>
                <button type="submit" name="save_category" class="btn btn-success">Save</button>
            </form>
            <?php
        }

        // --- Show Categories ---
        if (isset($_GET['page']) && $_GET['page'] == 'show_categories') {
            $result = $conn->query("SELECT * FROM categories ORDER BY id DESC");
            echo "<h3>All Categories</h3>";
            if ($result->num_rows > 0) {
                echo "<table class='table table-bordered table-striped'>";
                echo "<tr><th>ID</th><th>Category Name</th><th>Created At</th></tr>";
                while ($row = $result->fetch_assoc()) {
                    echo "<tr>
                            <td>{$row['id']}</td>
                            <td>{$row['name']}</td>
                            <td>{$row['created_at']}</td>
                          </tr>";
                }
                echo "</table>";
            } else {
                echo "<div class='alert alert-info'>No categories found.</div>";
            }
        }

        // --- Add News ---
        if (isset($_GET['page']) && $_GET['page'] == 'add_news') {
            if (isset($_POST['save_news'])) {
                $title = $_POST['title'];
                $category_id = $_POST['category_id'];
                $content = $_POST['content'];
                $imageName = null;
                if (!empty($_FILES['image']['name'])) {
                    $imageName = time() . "_" . basename($_FILES['image']['name']);
                    move_uploaded_file($_FILES['image']['tmp_name'], "uploads/" . $imageName);
                }
                $stmt = $conn->prepare("INSERT INTO news (title, category_id, content, image, user_id) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("sissi", $title, $category_id, $content, $imageName, $_SESSION['user_id']);
                $stmt->execute();
                $stmt->close();
                echo "<p class='alert alert-success'>News added successfully!</p>";
            }
            $cats = $conn->query("SELECT * FROM categories");
            ?>
            <h3>Add News</h3>
            <form method="POST" enctype="multipart/form-data">
                <input type="text" name="title" class="form-control mb-2" placeholder="Title" required>
                <select name="category_id" class="form-select mb-2" required>
                    <?php while ($row = $cats->fetch_assoc()): ?>
                        <option value="<?= $row['id'] ?>"><?= $row['name'] ?></option>
                    <?php endwhile; ?>
                </select>
                <textarea name="content" class="form-control mb-2" rows="5" placeholder="Content" required></textarea>
                <input type="file" name="image" class="form-control mb-2">
                <button type="submit" name="save_news" class="btn btn-primary">Save</button>
            </form>
            <?php
        }

        // --- Show News ---
        if (isset($_GET['page']) && $_GET['page'] == 'show_news') {
            $result = $conn->query("SELECT news.*, categories.name AS category_name, users.name AS author_name 
                                    FROM news 
                                    JOIN categories ON news.category_id = categories.id 
                                    JOIN users ON news.user_id = users.id
                                    WHERE news.deleted = 0
                                    ORDER BY news.id DESC");
            echo "<h3>All News</h3>";
            if ($result->num_rows > 0) {
                echo "<table class='table table-bordered table-striped'>";
                echo "<tr><th>ID</th><th>Title</th><th>Category</th><th>Author</th><th>Image</th><th>Actions</th></tr>";
                while ($row = $result->fetch_assoc()) {
                    echo "<tr>
                            <td>{$row['id']}</td>
                            <td>{$row['title']}</td>
                            <td>{$row['category_name']}</td>
                            <td>{$row['author_name']}</td>
                            <td>".($row['image'] ? "<img src='uploads/{$row['image']}' width='50'>" : "-")."</td>
                            <td>
                                <a href='sql.php?page=edit_news&id={$row['id']}' class='btn btn-sm btn-warning'>Edit</a>
                                <a href='sql.php?page=delete_news&id={$row['id']}' class='btn btn-sm btn-danger'>Delete</a>
                            </td>
                          </tr>";
                }
                echo "</table>";
            } else {
                echo "<div class='alert alert-info'>No news found.</div>";
            }
        }

        // --- Edit News ---
        if (isset($_GET['page']) && $_GET['page'] == 'edit_news' && isset($_GET['id'])) {
            $news_id = $_GET['id'];
            $news = $conn->query("SELECT * FROM news WHERE id = $news_id")->fetch_assoc();

            if (isset($_POST['update_news'])) {
                $title = $_POST['title'];
                $category_id = $_POST['category_id'];
                $content = $_POST['content'];

                $imageName = $news['image'];
                if (!empty($_FILES['image']['name'])) {
                    $imageName = time() . "_" . basename($_FILES['image']['name']);
                    move_uploaded_file($_FILES['image']['tmp_name'], "uploads/" . $imageName);
                }

                $stmt = $conn->prepare("UPDATE news SET title=?, category_id=?, content=?, image=? WHERE id=?");
                $stmt->bind_param("sissi", $title, $category_id, $content, $imageName, $news_id);
                $stmt->execute();
                $stmt->close();
                echo "<div class='alert alert-success'>News updated successfully!</div>";
                $news = $conn->query("SELECT * FROM news WHERE id = $news_id")->fetch_assoc();
            }

            $cats = $conn->query("SELECT * FROM categories");
            ?>
            <h3>Edit News</h3>
            <form method="POST" enctype="multipart/form-data">
                <input type="text" name="title" class="form-control mb-2" value="<?= $news['title'] ?>" required>
                <select name="category_id" class="form-select mb-2" required>
                    <?php while ($row = $cats->fetch_assoc()): ?>
                        <option value="<?= $row['id'] ?>" <?= $row['id']==$news['category_id']?'selected':'' ?>><?= $row['name'] ?></option>
                    <?php endwhile; ?>
                </select>
                <textarea name="content" class="form-control mb-2" rows="5" required><?= $news['content'] ?></textarea>
                <input type="file" name="image" class="form-control mb-2">
                <?php if($news['image']): ?>
                    <img src="uploads/<?= $news['image'] ?>" width="80">
                <?php endif; ?>
                <button type="submit" name="update_news" class="btn btn-primary">Update</button>
            </form>
            <?php
        }

      // --- Show Deleted News with Restore ---
if (isset($_GET['page']) && $_GET['page'] == 'deleted_news') {

    // استعادة خبر
    if (isset($_GET['restore_id'])) {
        $restore_id = $_GET['restore_id'];
        $stmt = $conn->prepare("UPDATE news SET deleted = 0 WHERE id = ?");
        $stmt->bind_param("i", $restore_id);
        $stmt->execute();
        $stmt->close();
        echo "<div class='alert alert-success'>News restored successfully!</div>";
    }

    $result = $conn->query("SELECT news.*, categories.name AS category_name, users.name AS author_name 
                            FROM news 
                            JOIN categories ON news.category_id = categories.id 
                            JOIN users ON news.user_id = users.id
                            WHERE news.deleted = 1
                            ORDER BY news.id DESC");
    echo "<h3>Deleted News</h3>";
    if ($result->num_rows > 0) {
        echo "<table class='table table-bordered table-striped'>";
        echo "<tr><th>ID</th><th>Title</th><th>Category</th><th>Author</th><th>Image</th><th>Actions</th></tr>";
        while ($row = $result->fetch_assoc()) {
            echo "<tr>
                    <td>{$row['id']}</td>
                    <td>{$row['title']}</td>
                    <td>{$row['category_name']}</td>
                    <td>{$row['author_name']}</td>
                    <td>".($row['image'] ? "<img src='uploads/{$row['image']}' width='50'>" : "-")."</td>
                    <td>
                        <a href='sql.php?page=deleted_news&restore_id={$row['id']}' class='btn btn-sm btn-success'>Restore</a>
                    </td>
                  </tr>";
        }
        echo "</table>";
    } else {
        echo "<div class='alert alert-info'>No deleted news.</div>";
    }
}

        ?>
    </div>
<?php endif; ?>
</div>
</body>
</html>