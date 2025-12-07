<?php
/**
 * Admin - View Booking Details
 * London Community Park Christmas Event Booking System
 */

$pageTitle = 'Booking Details';
require_once '../includes/header.php';

// Require admin access
requireLogin();
requireAdmin();

$bookingId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($bookingId <= 0) {
    $_SESSION['error'] = 'Invalid booking selected';
    redirect(SITE_URL . '/admin/bookings.php');
}

// Get booking details with all related information
$stmt = $pdo->prepare("
    SELECT b.*, u.first_name, u.last_name, u.email, u.phone, u.address, u.postcode,
           e.event_name, e.event_date, e.event_time, e.venue, e.description
    FROM bookings b
    JOIN users u ON b.user_id = u.user_id
    JOIN events e ON b.event_id = e.event_id
    WHERE b.booking_id = ?
");
$stmt->execute([$bookingId]);
$booking = $stmt->fetch();

if (!$booking) {
    $_SESSION['error'] = 'Booking not found';
    redirect(SITE_URL . '/admin/bookings.php');
}

// Get booking details breakdown
$stmt = $pdo->prepare("SELECT * FROM booking_details WHERE booking_id = ?");
$stmt->execute([$bookingId]);
$details = $stmt->fetchAll();

// Status badge class
$statusClass = 'badge-info';
if ($booking['booking_status'] === 'confirmed') $statusClass = 'badge-success';
elseif ($booking['booking_status'] === 'cancelled') $statusClass = 'badge-danger';

// Payment status badge class
$paymentClass = 'badge-danger';
if ($booking['payment_status'] === 'paid') $paymentClass = 'badge-success';
elseif ($booking['payment_status'] === 'pending') $paymentClass = 'badge-warning';
?>

<!-- Page Header -->
<section class="hero" style="padding: 40px 20px;">
    <div class="container">
        <h1>📋 Booking Details</h1>
        <p>Reference: <strong><?php echo sanitize($booking['booking_reference']); ?></strong></p>
    </div>
</section>

<div class="container">
    
    <?php echo displayMessage(); ?>
    
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px;">
        
        <!-- Main Booking Information -->
        <div>
            
            <!-- Event Information -->
            <div class="card" style="margin-bottom: 30px;">
                <div class="card-header">
                    <h2>🎄 Event Information</h2>
                </div>
                <div class="card-body">
                    <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px;">
                        <div>
                            <p style="color: #666; margin-bottom: 5px;"><strong>Event Name:</strong></p>
                            <p style="font-size: 1.1rem;"><?php echo sanitize($booking['event_name']); ?></p>
                        </div>
                        <div>
                            <p style="color: #666; margin-bottom: 5px;"><strong>Venue:</strong></p>
                            <p style="font-size: 1.1rem;">📍 <?php echo sanitize($booking['venue']); ?></p>
                        </div>
                        <div>
                            <p style="color: #666; margin-bottom: 5px;"><strong>Date:</strong></p>
                            <p style="font-size: 1.1rem;">📅 <?php echo formatDate($booking['event_date']); ?></p>
                        </div>
                        <div>
                            <p style="color: #666; margin-bottom: 5px;"><strong>Time:</strong></p>
                            <p style="font-size: 1.1rem;">⏰ <?php echo formatTime($booking['event_time']); ?></p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Customer Information -->
            <div class="card" style="margin-bottom: 30px;">
                <div class="card-header">
                    <h2>👤 Customer Information</h2>
                </div>
                <div class="card-body">
                    <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px;">
                        <div>
                            <p style="color: #666; margin-bottom: 5px;"><strong>Full Name:</strong></p>
                            <p style="font-size: 1.1rem;"><?php echo sanitize($booking['first_name'] . ' ' . $booking['last_name']); ?></p>
                        </div>
                        <div>
                            <p style="color: #666; margin-bottom: 5px;"><strong>Email:</strong></p>
                            <p style="font-size: 1.1rem;">✉️ <?php echo sanitize($booking['email']); ?></p>
                        </div>
                        <div>
                            <p style="color: #666; margin-bottom: 5px;"><strong>Phone:</strong></p>
                            <p style="font-size: 1.1rem;">📞 <?php echo $booking['phone'] ? sanitize($booking['phone']) : 'N/A'; ?></p>
                        </div>
                        <div>
                            <p style="color: #666; margin-bottom: 5px;"><strong>Postcode:</strong></p>
                            <p style="font-size: 1.1rem;"><?php echo $booking['postcode'] ? sanitize($booking['postcode']) : 'N/A'; ?></p>
                        </div>
                        <?php if ($booking['address']): ?>
                        <div style="grid-column: 1 / -1;">
                            <p style="color: #666; margin-bottom: 5px;"><strong>Address:</strong></p>
                            <p style="font-size: 1.1rem;"><?php echo sanitize($booking['address']); ?></p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Ticket Breakdown -->
            <div class="card">
                <div class="card-header">
                    <h2>🎫 Ticket Breakdown</h2>
                </div>
                <div class="card-body">
                    <table style="width: 100%;">
                        <thead>
                            <tr style="border-bottom: 2px solid #ddd;">
                                <th style="padding: 10px; text-align: left;">Ticket Type</th>
                                <th style="padding: 10px; text-align: left;">Seat Type</th>
                                <th style="padding: 10px; text-align: center;">Quantity</th>
                                <th style="padding: 10px; text-align: right;">Unit Price</th>
                                <th style="padding: 10px; text-align: right;">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($details as $detail): ?>
                                <tr style="border-bottom: 1px solid #eee;">
                                    <td style="padding: 10px;"><?php echo ucfirst($detail['ticket_type']); ?></td>
                                    <td style="padding: 10px;"><?php echo $detail['seat_type'] === 'with_table' ? 'With Table' : 'Without Table'; ?></td>
                                    <td style="padding: 10px; text-align: center;"><strong><?php echo $detail['quantity']; ?></strong></td>
                                    <td style="padding: 10px; text-align: right;"><?php echo formatCurrency($detail['unit_price']); ?></td>
                                    <td style="padding: 10px; text-align: right;"><strong><?php echo formatCurrency($detail['subtotal']); ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr style="border-top: 2px solid #ddd;">
                                <td colspan="4" style="padding: 15px; text-align: right; font-size: 1.2rem;"><strong>Total Amount:</strong></td>
                                <td style="padding: 15px; text-align: right; font-size: 1.3rem; color: var(--christmas-green);"><strong><?php echo formatCurrency($booking['total_amount']); ?></strong></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            
        </div>
        
        <!-- Sidebar with Status and Photo -->
        <div>
            
            <!-- Booking Status -->
            <div class="card" style="margin-bottom: 30px;">
                <div class="card-header">
                    <h2>📊 Status</h2>
                </div>
                <div class="card-body">
                    <div style="margin-bottom: 20px;">
                        <p style="color: #666; margin-bottom: 8px;"><strong>Booking Status:</strong></p>
                        <span class="badge <?php echo $statusClass; ?>" style="font-size: 1rem; padding: 8px 15px;">
                            <?php echo ucfirst($booking['booking_status']); ?>
                        </span>
                    </div>
                    <div style="margin-bottom: 20px;">
                        <p style="color: #666; margin-bottom: 8px;"><strong>Payment Status:</strong></p>
                        <span class="badge <?php echo $paymentClass; ?>" style="font-size: 1rem; padding: 8px 15px;">
                            <?php echo ucfirst($booking['payment_status']); ?>
                        </span>
                    </div>
                    <div style="margin-bottom: 20px;">
                        <p style="color: #666; margin-bottom: 8px;"><strong>Total Tickets:</strong></p>
                        <p style="font-size: 1.5rem; font-weight: bold; color: var(--christmas-green);"><?php echo $booking['total_tickets']; ?></p>
                    </div>
                    <div>
                        <p style="color: #666; margin-bottom: 8px;"><strong>Booking Date:</strong></p>
                        <p><?php echo formatDate($booking['booking_date']); ?></p>
                        <p><small><?php echo date('g:i A', strtotime($booking['booking_date'])); ?></small></p>
                    </div>
                </div>
            </div>
            
            <!-- Adult Photo -->
            <?php if ($booking['adult_photo']): ?>
            <div class="card">
                <div class="card-header">
                    <h2>📷 Adult Photo</h2>
                </div>
                <div class="card-body" style="text-align: center;">
                    <p style="color: #666; margin-bottom: 15px; font-size: 0.9rem;">
                        Photo for identification purposes
                    </p>
                    <img src="<?php echo SITE_URL; ?>/uploads/photos/<?php echo sanitize($booking['adult_photo']); ?>" 
                         alt="Adult Photo" 
                         style="width: 100%; max-width: 300px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.2); cursor: pointer;"
                         onclick="window.open(this.src, '_blank')">
                    <p style="margin-top: 15px;">
                        <small style="color: #666;">Click photo to view full size</small>
                    </p>
                </div>
            </div>
            <?php else: ?>
            <div class="card">
                <div class="card-header">
                    <h2>📷 Adult Photo</h2>
                </div>
                <div class="card-body" style="text-align: center; padding: 40px;">
                    <p style="color: #999;">No photo on file for this booking</p>
                </div>
            </div>
            <?php endif; ?>
            
        </div>
        
    </div>
    
    <!-- Action Buttons -->
    <div style="margin-top: 30px; display: flex; gap: 15px;">
        <a href="<?php echo SITE_URL; ?>/admin/bookings.php" class="btn btn-gold">
            ← Back to Bookings
        </a>
    </div>
    
</div>

<?php require_once '../includes/footer.php'; ?>