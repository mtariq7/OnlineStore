<?php
require_once '../includes/config.php';

requireAdmin();

$pageTitle = 'Manage Products';

$pdo = getDB();

// Get all products
$stmt = $pdo->query("SELECT p.*, c.name as category_name FROM products p 
                     LEFT JOIN categories c ON p.category_id = c.id 
                     ORDER BY p.created_at DESC");
$products = $stmt->fetchAll();

include '../includes/header.php';
?>

<h2>Manage Products</h2>

<div class="mb-3">
    <a href="add-product.php" class="btn btn-primary">Add New Product</a>
    <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
</div>

<?php if (empty($products)): ?>
<div class="alert alert-info">
    <p>No products found.</p>
</div>
<?php else: ?>
<div class="table-responsive">
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Category</th>
                <th>Price</th>
                <th>Stock</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($products as $product): ?>
            <tr>
                <td><?php echo $product['id']; ?></td>
                <td><?php echo h($product['name']); ?></td>
                <td><?php echo h($product['category_name'] ?? 'Uncategorized'); ?></td>
                <td><?php echo formatPrice($product['price']); ?></td>
                <td>
                    <span class="badge bg-<?php echo $product['stock'] > 0 ? 'success' : 'danger'; ?>">
                        <?php echo $product['stock']; ?>
                    </span>
                </td>
                <td>
                    <a href="edit-product.php?id=<?php echo $product['id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                    <a href="delete-product.php?id=<?php echo $product['id']; ?>" class="btn btn-sm btn-danger" 
                       onclick="return confirm('Are you sure you want to delete this product?')">Delete</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>

