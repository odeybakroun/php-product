<?php
session_start();

function test_input($data): string {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

$categories = ["Books", "Electronics", "Clothing", "Grocery", "Toys"];

if (!isset($_SESSION['products'])) {
    $_SESSION['products'] = [
        [
            'id' => 1,
            'name' => 'Wireless Mouse',
            'description' => 'Ergonomic 2.4G mouse with USB receiver.',
            'price' => 14.99,
            'category' => 'Electronics'
        ],
        [
            'id' => 2,
            'name' => 'Intro to PHP',
            'description' => 'Beginner-friendly PHP handbook.',
            'price' => 24.50,
            'category' => 'Books'
        ],
    ];
}
$products =& $_SESSION['products'];

$submittedData = [
    'name' => '',
    'description' => '',
    'price' => '',
    'category' => ''
];

$nameErr = $descriptionErr = $priceErr = $categoryErr = "";
$errors = [];
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $submittedData['name'] = isset($_POST['name']) ? test_input($_POST['name']) : '';
    $submittedData['description'] = isset($_POST['description']) ? test_input($_POST['description']) : '';
    $submittedData['price'] = isset($_POST['price']) ? test_input($_POST['price']) : '';
    $submittedData['category'] = isset($_POST['category']) ? test_input($_POST['category']) : '';

    if (empty($submittedData['name'])) {
        $errors['name'] = "Product name is required!";
    } elseif (!preg_match("/^[a-zA-Z0-9-' ()&.,]+$/", $submittedData['name'])) {
        $errors['name'] = "Only letters, numbers, spaces & basic punctuation are allowed.";
    }

    if (empty($submittedData['description'])) {
        $errors['description'] = "Description is required!";
    } elseif (mb_strlen($submittedData['description']) < 10) {
        $errors['description'] = "Description must be at least 10 characters.";
    }

    if ($submittedData['price'] === '') {
        $errors['price'] = "Price is required!";
    } elseif (!is_numeric($submittedData['price'])) {
        $errors['price'] = "Price must be numeric.";
    } elseif (floatval($submittedData['price']) < 0) {
        $errors['price'] = "Price cannot be negative.";
    }

    if (empty($submittedData['category'])) {
        $errors['category'] = "Please select a category.";
    } elseif (!in_array($submittedData['category'], $categories, true)) {
        $errors['category'] = "Invalid category selection.";
    }

    $nameErr = $errors['name'] ?? "";
    $descriptionErr = $errors['description'] ?? "";
    $priceErr = $errors['price'] ?? "";
    $categoryErr = $errors['category'] ?? "";

    if (empty($errors)) {
        $newId = empty($products) ? 1 : (max(array_column($products, 'id')) + 1);
        $products[] = [
            'id' => $newId,
            'name' => $submittedData['name'],
            'description' => $submittedData['description'],
            'price' => floatval($submittedData['price']),
            'category' => $submittedData['category']
        ];
        $_SESSION['products'] = $products;
        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Product added successfully.'];
        header("Location: " . $_SERVER["PHP_SELF"]);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>PHP Product Inventory</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { padding-top: 24px; }
    .error { color: #dc3545; font-size: .9rem; }
  </style>
</head>
<body>
<div class="container">
  <h2 class="mb-4">Product Inventory</h2>

  <?php if (!empty($flash)): ?>
    <div class="alert alert-<?= htmlspecialchars($flash['type']) ?> alert-dismissible fade show" role="alert">
      <?= htmlspecialchars($flash['msg']) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-danger">Please fix the errors below and resubmit the form.</div>
  <?php endif; ?>

  <div class="row g-4">
    <div class="col-lg-7">
      <div class="card">
        <div class="card-header">Products</div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-striped mb-0 align-middle">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Name</th>
                  <th>Description</th>
                  <th class="text-end">Price</th>
                  <th>Category</th>
                </tr>
              </thead>
              <tbody>
              <?php if (empty($products)): ?>
                <tr><td colspan="5" class="text-center py-4">No products yet.</td></tr>
              <?php else: ?>
                <?php foreach ($products as $p): ?>
                  <tr>
                    <td><?= intval($p['id']) ?></td>
                    <td><?= htmlspecialchars($p['name']) ?></td>
                    <td><?= htmlspecialchars($p['description']) ?></td>
                    <td class="text-end">$<?= number_format(floatval($p['price']), 2) ?></td>
                    <td><?= htmlspecialchars($p['category']) ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="card">
        <div class="card-header">Add New Product</div>
        <div class="card-body">
          <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" novalidate>
            <div class="mb-3">
              <label class="form-label">Name</label>
              <input type="text" name="name" class="form-control <?php echo !empty($nameErr) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($submittedData['name']); ?>">
              <div class="invalid-feedback"><?php echo $nameErr; ?></div>
            </div>

            <div class="mb-3">
              <label class="form-label">Description</label>
              <textarea name="description" rows="3" class="form-control <?php echo !empty($descriptionErr) ? 'is-invalid' : ''; ?>"><?php echo htmlspecialchars($submittedData['description']); ?></textarea>
              <div class="invalid-feedback"><?php echo $descriptionErr; ?></div>
            </div>

            <div class="mb-3">
              <label class="form-label">Price (USD)</label>
              <input type="text" name="price" class="form-control <?php echo !empty($priceErr) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($submittedData['price']); ?>">
              <div class="invalid-feedback"><?php echo $priceErr; ?></div>
            </div>

            <div class="mb-3">
              <label class="form-label">Category</label>
              <select name="category" class="form-select <?php echo !empty($categoryErr) ? 'is-invalid' : ''; ?>">
                <option value="">-- Select --</option>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= htmlspecialchars($cat) ?>" <?php if ($submittedData['category'] === $cat) echo "selected"; ?>><?= htmlspecialchars($cat) ?></option>
                <?php endforeach; ?>
              </select>
              <div class="invalid-feedback"><?php echo $categoryErr; ?></div>
            </div>

            <div class="d-grid">
              <button type="submit" class="btn btn-primary">Add</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>