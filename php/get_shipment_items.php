<?php
require 'db.php';
$id = intval($_GET['id']);

$items = mysqli_query($conn, "
    SELECT si.*, p.name as product_name 
    FROM shipment_items si
    JOIN products p ON si.product_id = p.id
    WHERE si.shipment_id = $id
");

if(mysqli_num_rows($items) > 0): ?>
    <table class="data-table">
        <thead>
            <tr>
                <th>Product</th>
                <th>Quantity</th>
            </tr>
        </thead>
        <tbody>
            <?php while($item = mysqli_fetch_assoc($items)): ?>
            <tr>
                <td><?php echo $item['product_name']; ?></td>
                <td>
                    <span class="badge green">
                        <?php echo $item['quantity']; ?> units
                    </span>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
<?php else: ?>
    <p style="text-align:center; color:#888;">No items found.</p>
<?php endif; ?>