<?php
require_once '../includes/config.php';

requireAdmin();

$pageTitle = 'Manage Reviews';

$pdo = getDB();

// Handle review deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $review_id = intval($_GET['delete']);
    try {
        $stmt = $pdo->prepare("DELETE FROM reviews WHERE id = ?");
        $stmt->execute([$review_id]);
        $_SESSION['success'] = 'Review deleted successfully.';
        redirect('view-reviews.php');
    } catch (PDOException $e) {
        $_SESSION['error'] = 'Failed to delete review: ' . $e->getMessage();
    }
}

// Get all reviews
$stmt = $pdo->query("SELECT r.*, p.name as product_name, u.username, u.full_name 
                     FROM reviews r 
                     INNER JOIN products p ON r.product_id = p.id 
                     INNER JOIN users u ON r.user_id = u.id 
                     ORDER BY r.created_at DESC");
$reviews = $stmt->fetchAll();

include '../includes/header.php';
?>

<h2>Manage Reviews</h2>

<?php if (empty($reviews)): ?>
<div class="alert alert-info">
    <p>No reviews found.</p>
</div>
<?php else: ?>
<div class="table-responsive">
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>ID</th>
                <th>Product</th>
                <th>User</th>
                <th>Rating</th>
                <th>Comment</th>
                <th>Date</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reviews as $review): ?>
            <tr>
                <td><?php echo $review['id']; ?></td>
                <td>
                    <a href="../product-details.php?id=<?php echo $review['product_id']; ?>" target="_blank">
                        <?php echo h($review['product_name']); ?>
                    </a>
                </td>
                <td><?php echo h($review['full_name'] ?: $review['username']); ?></td>
                <td>
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <span class="<?php echo $i <= $review['rating'] ? 'text-warning' : 'text-muted'; ?>">★</span>
                    <?php endfor; ?>
                    (<?php echo $review['rating']; ?>/5)
                </td>
                <td><?php echo h(substr($review['comment'] ?? '', 0, 100)); ?><?php echo strlen($review['comment'] ?? '') > 100 ? '...' : ''; ?></td>
                <td><?php echo date('M d, Y', strtotime($review['created_at'])); ?></td>
                <td>
                    <a href="?delete=<?php echo $review['id']; ?>" 
                       class="btn btn-sm btn-danger" 
                       onclick="return confirm('Are you sure you want to delete this review?')">Delete</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<div class="mt-3">
    <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
</div>

<?php include '../includes/footer.php'; ?>

