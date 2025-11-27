<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

requireLogin();

$pageTitle = 'Checkout';

$pdo = getDB();

// -------------------------
// Get user info (safe)
// -------------------------
$user = [
    'full_name' => '',
    'address'   => '',
    'phone'     => ''
];

try {
    $stmtUser = $pdo->prepare(
        "SELECT full_name, address, phone 
         FROM users 
         WHERE id = ?"
    );
    $stmtUser->execute([$_SESSION['user_id']]);
    $dbUser = $stmtUser->fetch(PDO::FETCH_ASSOC);

    if ($dbUser) {
        $user['full_name'] = $dbUser['full_name'] ?? '';
        $user['address']   = $dbUser['address']   ?? '';
        $user['phone']     = $dbUser['phone']     ?? '';
    }
} catch (PDOException $e) {
    // If something goes wrong, just leave fields empty
}

// -------------------------
// Get cart items
// -------------------------
$stmt = $pdo->prepare(
    "SELECT c.id AS cart_id, c.quantity,
            p.id, p.name, p.price, p.stock 
     FROM cart c 
     INNER JOIN products p ON c.product_id = p.id 
     WHERE c.user_id = ?"
);
$stmt->execute([$_SESSION['user_id']]);
$cartItems = $stmt->fetchAll();

if (empty($cartItems)) {
    $_SESSION['error'] = 'Your cart is empty.';
    redirect('cart.php');
}

// -------------------------
// Calculate total & check stock
// -------------------------
$total  = 0;
$errors = [];

foreach ($cartItems as $item) {
    if ($item['quantity'] > $item['stock']) {
        $errors[] = $item['name'] . ' - Only ' . $item['stock'] . ' available in stock.';
    }
    $total += $item['price'] * $item['quantity'];
}

if (!empty($errors)) {
    $_SESSION['error'] = implode('<br>', $errors);
    redirect('cart.php');
}

include 'includes/header.php';
?>

<h2>Checkout</h2>

<div class="row">
    <!-- Shipping & Payment -->
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header">
                <h5>Shipping Information</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="place-order.php">
                    <!-- SHIPPING INFO -->
                    <div class="mb-3">
                        <label for="full_name" class="form-label">Full Name</label>
                        <input
                            type="text"
                            class="form-control"
                            id="full_name"
                            name="full_name"
                            value="<?php echo h($user['full_name'] ?? ''); ?>"
                            required
                        >
                    </div>
                    <div class="mb-3">
                        <label for="shipping_address" class="form-label">Shipping Address</label>
                        <textarea
                            class="form-control"
                            id="shipping_address"
                            name="shipping_address"
                            rows="4"
                            required
                        ><?php echo h($user['address'] ?? ''); ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone</label>
                        <input
                            type="text"
                            class="form-control"
                            id="phone"
                            name="phone"
                            value="<?php echo h($user['phone'] ?? ''); ?>"
                            required
                        >
                    </div>

                    <!-- PAYMENT INFO -->
                    <hr>
                    <h5 class="mb-3">Payment Information</h5>

                    <div class="mb-3">
                        <label for="card_name" class="form-label">Name on Card</label>
                        <input
                            type="text"
                            class="form-control"
                            id="card_name"
                            name="card_name"
                            required
                        >
                    </div>

                    <div class="mb-3">
                        <label for="card_number" class="form-label">Card Number</label>
                        <input
                            type="text"
                            class="form-control"
                            id="card_number"
                            name="card_number"
                            maxlength="19"
                            placeholder="1111 2222 3333 4444"
                            required
                        >
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label for="expiry_month" class="form-label">Expiry Month</label>
                            <input
                                type="text"
                                class="form-control"
                                id="expiry_month"
                                name="expiry_month"
                                placeholder="MM"
                                maxlength="2"
                                required
                            >
                        </div>
                        <div class="col-md-4">
                            <label for="expiry_year" class="form-label">Expiry Year</label>
                            <input
                                type="text"
                                class="form-control"
                                id="expiry_year"
                                name="expiry_year"
                                placeholder="YY"
                                maxlength="2"
                                required
                            >
                        </div>
                        <div class="col-md-4">
                            <label for="cvv" class="form-label">CVV</label>
                            <input
                                type="password"
                                class="form-control"
                                id="cvv"
                                name="cvv"
                                maxlength="4"
                                required
                            >
                        </div>
                    </div>

                    <!-- NOTE: for a real app you would never store raw card data;
                         this is just a *dummy* form for your lab project. -->

                    <button type="submit" class="btn btn-primary btn-lg">Place Order</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Order Summary -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5>Order Summary</h5>
            </div>
            <div class="card-body">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Qty</th>
                            <th>Price</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cartItems as $item): ?>
                            <tr>
                                <td><?php echo h($item['name']); ?></td>
                                <td><?php echo (int)$item['quantity']; ?></td>
                                <td><?php echo formatPrice($item['price'] * $item['quantity']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="2">Total:</th>
                            <th class="text-primary"><?php echo formatPrice($total); ?></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
