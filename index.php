<?php

session_start();

// -----------------------
// Part 1: Data Structure
// -----------------------
if (!isset($_SESSION['products'])) {
    $_SESSION['products'] = [
        [
            'id' => 1,
            'name' => 'Laptop 14"',
            'description' => 'Compact laptop suitable for study and work.',
            'price' => 799.99,
            'category' => 'Electronics',
            'image' => 'https://th.bing.com/th/id/OIP.2jfJQ959PkaNgo9uWwLAZgHaEo?w=253&h=180&c=7&r=0&o=5&dpr=1.3&pid=1.7'
        ],
        [
            'id' => 2,
            'name' => 'Office Chair',
            'description' => 'Ergonomic chair with lumbar support.',
            'price' => 149.5,
            'category' => 'Furniture',
            'image' => 'https://th.bing.com/th/id/OIP.er_qR9wYjPfMkCAS8xicZAHaEJ?w=289&h=180&c=7&r=0&o=5&dpr=1.3&pid=1.7'
        ],
    ];
}

$products = $_SESSION['products']; // work copy

// Categories list for dropdown
$categories = ['Electronics', 'Furniture', 'Clothing', 'Books', 'Groceries', 'Other'];

// Utilities
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function next_id(array $items): int {
    $max = 0;
    foreach ($items as $it) { if ((int)$it['id'] > $max) $max = (int)$it['id']; }
    return $max + 1;
}

// -----------------------------
// Part 2: Form Handling (POST)
// -----------------------------
$errors = [];                 // field-specific errors
$submittedData = [];          // to repopulate form on error
$generalError = '';           // top alert-danger
$success = '';                // alert-success (flash via session is also ok)

// Handle Delete (Optional challenge)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $deleteId = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $found = false;
    foreach ($products as $idx => $p) {
        if ((int)$p['id'] === $deleteId) {
            unset($products[$idx]);
            $products = array_values($products);
            $_SESSION['products'] = $products;
            $_SESSION['flash_success'] = "Product #{$deleteId} deleted successfully.";
            header("Location: " . strtok($_SERVER["REQUEST_URI"], '?')); // PRG pattern
            exit;
        }
    }
    $_SESSION['flash_error'] = "Product not found or already deleted.";
    header("Location: " . strtok($_SERVER["REQUEST_URI"], '?'));
    exit;
}

// Detect edit mode via ?edit_id=
$editMode = false;
$editProduct = null;
if (isset($_GET['edit_id']) && ctype_digit($_GET['edit_id'])) {
    $eid = (int)$_GET['edit_id'];
    foreach ($products as $p) {
        if ((int)$p['id'] === $eid) { $editMode = true; $editProduct = $p; break; }
    }
    if ($editMode) {
        // Pre-fill submittedData from the product so the form shows values
        $submittedData = $editProduct;
    }
}

// Handle Add/Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (!isset($_POST['action']) || $_POST['action'] === 'save')) {
    // 1) Sanitize inputs
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $description = isset($_POST['description']) ? trim($_POST['description']) : '';
    $price = isset($_POST['price']) ? trim($_POST['price']) : '';
    $category = isset($_POST['category']) ? trim($_POST['category']) : '';
    $image = isset($_POST['image']) ? trim($_POST['image']) : '';

    // For update, capture id if present
    $incomingId = isset($_POST['id']) && ctype_digit($_POST['id']) ? (int)$_POST['id'] : null;

    // 2) Validate
    if ($name === '') {
        $errors['name'] = "Name is required.";
    } elseif (mb_strlen($name) < 2) {
        $errors['name'] = "Name must be at least 2 characters.";
    }

    if ($description === '') {
        $errors['description'] = "Description is required.";
    } elseif (mb_strlen($description) < 10) {
        $errors['description'] = "Description must be at least 10 characters.";
    }

    if ($price === '') {
        $errors['price'] = "Price is required.";
    } elseif (!is_numeric($price)) {
        $errors['price'] = "Price must be a numeric value.";
    } elseif ((float)$price <= 0) {
        $errors['price'] = "Price must be greater than 0.";
    }

    if ($category === '' || !in_array($category, $categories, true)) {
        $errors['category'] = "Please select a valid category.";
    }

    if ($image !== '') {
        // Basic URL validation
        if (!filter_var($image, FILTER_VALIDATE_URL)) {
            $errors['image'] = "Image must be a valid URL (or leave it empty).";
        }
    }

    // 3) Preserve submitted data
    $submittedData = [
        'id' => $incomingId,
        'name' => $name,
        'description' => $description,
        'price' => $price,
        'category' => $category,
        'image' => $image
    ];

    // 4) Process if valid
    if (empty($errors)) {
        // Build product array
        $product = [
            'id' => $incomingId ?? next_id($products),
            'name' => $name,
            'description' => $description,
            'price' => (float)$price,
            'category' => $category,
            'image' => $image !== '' ? $image : 'https://via.placeholder.com/60x60?text=P'
        ];

        if ($incomingId !== null) {
            // Update existing
            $updated = false;
            foreach ($products as $idx => $p) {
                if ((int)$p['id'] === $incomingId) {
                    $products[$idx] = $product;
                    $updated = true;
                    break;
                }
            }
            if ($updated) {
                $_SESSION['products'] = $products;
                $_SESSION['flash_success'] = "Product #{$incomingId} updated successfully.";
                // Clear form data after success
                unset($_SESSION['submittedData']);
                header("Location: " . strtok($_SERVER["REQUEST_URI"], '?'));
                exit;
            } else {
                $generalError = "Unable to update: product not found.";
            }
        } else {
            // Add new
            $products[] = $product;
            $_SESSION['products'] = $products;
            $_SESSION['flash_success'] = "New product added successfully.";
            // Clear submitted data to reset the form after success
            $submittedData = [];
            header("Location: " . strtok($_SERVER["REQUEST_URI"], '?'));
            exit;
        }
    } else {
        $generalError = "Please fix the errors below and submit again.";
    }
}

// Retrieve flash messages (success/error) to show once
if (isset($_SESSION['flash_success'])) {
    $success = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}
if (isset($_SESSION['flash_error'])) {
    $generalError = $_SESSION['flash_error'];
    unset($_SESSION['flash_error']);
}

?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8" />
    <title>PHP Product Inventory</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <!-- Part 0: Bootstrap CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-4">
        <div class="row">
            <div class="col-12 col-lg-10 mx-auto">
                <header class="mb-4">
                    <h1 class="h3 mb-1">Product Inventory</h1>
                    <p class="text-muted mb-0">PHP Arrays &amp; Forms · Bootstrap</p>
                </header>

                <!-- Alerts -->
                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?= h($success) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <?php if ($generalError): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?= h($generalError) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <!-- Part 3: Product Table -->
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span class="fw-semibold">Products</span>
                        <span class="badge bg-secondary"><?= count($products) ?></span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-striped mb-0 align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width:70px;">Image</th>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Description</th>
                                        <th class="text-end">Price ($)</th>
                                        <th>Category</th>
                                        <th style="width:170px;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($products)): ?>
                                        <tr><td colspan="7" class="text-center text-muted py-4">No products yet.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($products as $p): ?>
                                            <tr>
                                                <td>
                                                    <img src="<?= h($p['image'] ?? 'https://via.placeholder.com/60x60?text=P') ?>"
                                                         alt="img" class="rounded" style="width:60px;height:60px;object-fit:cover;">
                                                </td>
                                                <td><?= h($p['id']) ?></td>
                                                <td><?= h($p['name']) ?></td>
                                                <td><?= h($p['description']) ?></td>
                                                <td class="text-end"><?= number_format((float)$p['price'], 2) ?></td>
                                                <td><?= h($p['category']) ?></td>
                                                <td>
                                                    <div class="d-flex gap-2">
                                                        <a class="btn btn-sm btn-outline-primary"
                                                           href="?edit_id=<?= h($p['id']) ?>">Edit</a>

                                                        <!-- Delete with confirm modal trigger -->
                                                        <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal"
                                                                data-bs-target="#deleteModal<?= h($p['id']) ?>">
                                                            Delete
                                                        </button>

                                                        <!-- Modal -->
                                                        <div class="modal fade" id="deleteModal<?= h($p['id']) ?>" tabindex="-1" aria-hidden="true">
                                                            <div class="modal-dialog">
                                                                <div class="modal-content">
                                                                    <div class="modal-header">
                                                                        <h5 class="modal-title">Confirm Delete</h5>
                                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                                    </div>
                                                                    <div class="modal-body">
                                                                        Are you sure you want to delete product <strong>#<?= h($p['id']) ?></strong> (<?= h($p['name']) ?>)?
                                                                    </div>
                                                                    <div class="modal-footer">
                                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                                        <form method="post" class="d-inline">
                                                                            <input type="hidden" name="action" value="delete">
                                                                            <input type="hidden" name="id" value="<?= h($p['id']) ?>">
                                                                            <button type="submit" class="btn btn-danger">Delete</button>
                                                                        </form>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <!-- /Modal -->
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Part 3: Add/Update Form -->
                <div class="card">
                    <div class="card-header">
                        <span class="fw-semibold"><?= $editMode ? 'Update Product' : 'Add New Product' ?></span>
                    </div>
                    <div class="card-body">
                        <form method="post" novalidate>
                            <input type="hidden" name="action" value="save">
                            <?php if ($editMode && $editProduct): ?>
                                <input type="hidden" name="id" value="<?= h($editProduct['id']) ?>">
                            <?php endif; ?>

                            <div class="mb-3">
                                <label for="name" class="form-label">Name</label>
                                <input
                                    type="text"
                                    id="name"
                                    name="name"
                                    class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
                                    value="<?= h($submittedData['name'] ?? '') ?>"
                                   
                                >
                                <?php if (isset($errors['name'])): ?>
                                    <div class="invalid-feedback"><?= h($errors['name']) ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="mb-3">
                                <label for="description" class="form-label">Description</label>
                                <textarea
                                    id="description"
                                    name="description"
                                    rows="3"
                                    class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>"
                                ><?= h($submittedData['description'] ?? '') ?></textarea>
                                <?php if (isset($errors['description'])): ?>
                                    <div class="invalid-feedback"><?= h($errors['description']) ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="mb-3">
                                <label for="price" class="form-label">Price ($)</label>
                                <input
                                    type="text"
                                    id="price"
                                    name="price"
                                    class="form-control <?= isset($errors['price']) ? 'is-invalid' : '' ?>"
                                    value="<?= h($submittedData['price'] ?? '') ?>"
                                    
                                >
                                <?php if (isset($errors['price'])): ?>
                                    <div class="invalid-feedback"><?= h($errors['price']) ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="mb-3">
                                <label for="category" class="form-label">Category</label>
                                <select
                                    id="category"
                                    name="category"
                                    class="form-select <?= isset($errors['category']) ? 'is-invalid' : '' ?>"
                                >
                                    <option value="">-- Select --</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= h($cat) ?>"
                                            <?= (isset($submittedData['category']) && $submittedData['category'] === $cat) ? 'selected' : '' ?>>
                                            <?= h($cat) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (isset($errors['category'])): ?>
                                    <div class="invalid-feedback"><?= h($errors['category']) ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="mb-3">
                                <label for="image" class="form-label">Image URL (optional)</label>
                                <input
                                    type="text"
                                    id="image"
                                    name="image"
                                    class="form-control <?= isset($errors['image']) ? 'is-invalid' : '' ?>"
                                    value="<?= h($submittedData['image'] ?? '') ?>"
                                    
                                >
                                <?php if (isset($errors['image'])): ?>
                                    <div class="invalid-feedback"><?= h($errors['image']) ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <?= $editMode ? 'Update' : 'Add' ?>
                                </button>
                                <?php if ($editMode): ?>
                                    <a class="btn btn-outline-secondary" href="<?= h(strtok($_SERVER['REQUEST_URI'], '?')) ?>">Cancel</a>
                                <?php else: ?>
                                    <button type="reset" class="btn btn-outline-secondary">Reset</button>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>

                <footer class="text-center text-muted mt-4 small">
                    &copy; <?= date('Y') ?> PHP Product Inventory (Bootstrap)
                </footer>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</htm