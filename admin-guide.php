<?php
session_start();
include 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700;900&family=Roboto:wght@300;400;500;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <title>Admin Guide - MallowBites</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Roboto', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
        }

        .header {
            background: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .title {
            font-size: 2rem;
            font-weight: 900;
            color: #0a2a47;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .title i {
            color: #667eea;
        }

        .nav-buttons {
            display: flex;
            gap: 15px;
        }

        .btn {
            padding: 10px 20px;
            border-radius: 10px;
            border: none;
            cursor: pointer;
            font-size: 1rem;
            text-decoration: none;
            color: white;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: #667eea;
        }

        .btn-primary:hover {
            background: #764ba2;
        }

        .btn-secondary {
            background: #2bb6e6;
        }

        .btn-secondary:hover {
            background: #1a9ccf;
        }

        .guide-content {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .guide-section {
            padding: 30px;
            border-bottom: 1px solid #ecf0f1;
        }

        .guide-section:last-child {
            border-bottom: none;
        }

        .section-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: #0a2a47;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-title i {
            color: #667eea;
            font-size: 1.3rem;
        }

        .section-content {
            color: #555;
            line-height: 1.8;
        }

        .step-list {
            list-style: none;
            margin-top: 15px;
        }

        .step-list li {
            padding: 12px;
            margin-bottom: 10px;
            background: #f8f9fa;
            border-left: 4px solid #667eea;
            border-radius: 5px;
            display: flex;
            gap: 12px;
        }

        .step-number {
            background: #667eea;
            color: white;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            flex-shrink: 0;
        }

        .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .feature-card {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            border-left: 4px solid #667eea;
        }

        .feature-name {
            font-weight: 700;
            color: #0a2a47;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .feature-description {
            font-size: 0.9rem;
            color: #7f8c8d;
        }

        .code-block {
            background: #2c3e50;
            color: #ecf0f1;
            padding: 15px;
            border-radius: 8px;
            overflow-x: auto;
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
            margin-top: 10px;
        }

        .highlight {
            background: #fff3cd;
            padding: 3px 8px;
            border-radius: 4px;
            font-weight: 600;
            color: #856404;
        }

        .info-box {
            background: #d1ecf1;
            border-left: 4px solid #0c5460;
            padding: 15px;
            border-radius: 8px;
            color: #0c5460;
            margin-top: 15px;
        }

        .success-box {
            background: #d1e7dd;
            border-left: 4px solid #0f5132;
            padding: 15px;
            border-radius: 8px;
            color: #0f5132;
            margin-top: 15px;
        }

        .warning-box {
            background: #fff3cd;
            border-left: 4px solid #f39c12;
            padding: 15px;
            border-radius: 8px;
            color: #856404;
            margin-top: 15px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        th,
        td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ecf0f1;
        }

        th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            font-weight: 600;
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 15px;
            }

            .nav-buttons {
                justify-content: center;
            }

            .feature-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1 class="title">
                <i class="fas fa-book"></i>
                Admin Guide
            </h1>
            <div class="nav-buttons">
                <a href="admin-setup.php" class="btn btn-primary">
                    <i class="fas fa-arrow-left"></i> Back
                </a>
                <a href="profile.php" class="btn btn-secondary">
                    <i class="fas fa-user"></i> Profile
                </a>
            </div>
        </div>

        <!-- Guide Content -->
        <div class="guide-content">
            <!-- Getting Started -->
            <div class="guide-section">
                <h2 class="section-title">
                    <i class="fas fa-rocket"></i>
                    Getting Started
                </h2>
                <div class="section-content">
                    <p>Welcome to the MallowBites Admin Panel! This comprehensive guide will help you manage orders,
                        track transactions, and monitor customer loyalty programs.</p>

                    <div class="warning-box">
                        <strong><i class="fas fa-exclamation-triangle"></i> Important:</strong> Only administrators have
                        access to the admin panel. To become an admin, visit the Admin Setup page and enter your
                        username to be promoted.
                    </div>
                </div>
            </div>

            <!-- Admin Dashboard Features -->
            <div class="guide-section">
                <h2 class="section-title">
                    <i class="fas fa-chart-line"></i>
                    Admin Dashboard Features
                </h2>
                <div class="section-content">
                    <p>The admin dashboard provides you with real-time insights into your business:</p>

                    <div class="feature-grid">
                        <div class="feature-card">
                            <div class="feature-name">
                                <i class="fas fa-peso-sign"></i>
                                Total Revenue
                            </div>
                            <div class="feature-description">View your complete revenue from all orders and track
                                business growth over time.</div>
                        </div>

                        <div class="feature-card">
                            <div class="feature-name">
                                <i class="fas fa-shopping-cart"></i>
                                Total Orders
                            </div>
                            <div class="feature-description">Monitor the total number of orders placed by customers in
                                your system.</div>
                        </div>

                        <div class="feature-card">
                            <div class="feature-name">
                                <i class="fas fa-users"></i>
                                Total Customers
                            </div>
                            <div class="feature-description">Keep track of your customer base and see how many unique
                                customers you have.</div>
                        </div>

                        <div class="feature-card">
                            <div class="feature-name">
                                <i class="fas fa-tag"></i>
                                Total Discounts
                            </div>
                            <div class="feature-description">See the total amount of discounts given to customers
                                through loyalty rewards.</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Transaction Management -->
            <div class="guide-section">
                <h2 class="section-title">
                    <i class="fas fa-list"></i>
                    Transaction Management
                </h2>
                <div class="section-content">
                    <p>The transactions table shows all customer orders with detailed information:</p>

                    <table>
                        <thead>
                            <tr>
                                <th>Column</th>
                                <th>Description</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>Order ID</strong></td>
                                <td>Unique identifier for each order</td>
                            </tr>
                            <tr>
                                <td><strong>Customer</strong></td>
                                <td>Customer name and email address</td>
                            </tr>
                            <tr>
                                <td><strong>Date</strong></td>
                                <td>When the order was placed</td>
                            </tr>
                            <tr>
                                <td><strong>Items</strong></td>
                                <td>Number of different items in the order</td>
                            </tr>
                            <tr>
                                <td><strong>Subtotal</strong></td>
                                <td>Total price before discount</td>
                            </tr>
                            <tr>
                                <td><strong>Discount</strong></td>
                                <td>Amount saved through loyalty program</td>
                            </tr>
                            <tr>
                                <td><strong>Total</strong></td>
                                <td>Final amount paid by customer</td>
                            </tr>
                            <tr>
                                <td><strong>Payment</strong></td>
                                <td>Payment method used (Cash, Card, etc.)</td>
                            </tr>
                            <tr>
                                <td><strong>Status</strong></td>
                                <td>Current order status (can be updated)</td>
                            </tr>
                        </tbody>
                    </table>

                    <div class="info-box">
                        <strong><i class="fas fa-info-circle"></i> Tip:</strong> You can update order status directly
                        from the status dropdown. Click the "Details" button to view full order information including
                        items and customer loyalty status.
                    </div>
                </div>
            </div>

            <!-- Order Status -->
            <div class="guide-section">
                <h2 class="section-title">
                    <i class="fas fa-tasks"></i>
                    Order Status Management
                </h2>
                <div class="section-content">
                    <p>Each order can have one of the following statuses:</p>

                    <ul class="step-list">
                        <li>
                            <div class="step-number">1</div>
                            <div>
                                <strong>Pending</strong> - Order just placed, awaiting processing
                            </div>
                        </li>
                        <li>
                            <div class="step-number">2</div>
                            <div>
                                <strong>Processing</strong> - Order is being prepared for shipment
                            </div>
                        </li>
                        <li>
                            <div class="step-number">3</div>
                            <div>
                                <strong>Shipped</strong> - Order has been sent out for delivery
                            </div>
                        </li>
                        <li>
                            <div class="step-number">4</div>
                            <div>
                                <strong>Delivered</strong> - Order has been delivered to customer
                            </div>
                        </li>
                        <li>
                            <div class="step-number">5</div>
                            <div>
                                <strong>Cancelled</strong> - Order has been cancelled
                            </div>
                        </li>
                    </ul>

                    <div class="success-box">
                        <strong><i class="fas fa-check-circle"></i> Best Practice:</strong> Update order statuses
                        regularly so customers get accurate delivery information through their email confirmations.
                    </div>
                </div>
            </div>

            <!-- Loyalty Program & Discounts -->
            <div class="guide-section">
                <h2 class="section-title">
                    <i class="fas fa-gift"></i>
                    Loyalty Program & Discounts
                </h2>
                <div class="section-content">
                    <p>The MallowBites loyalty program allows customers to earn rewards through a daily spin wheel:</p>

                    <div class="feature-grid">
                        <div class="feature-card">
                            <div class="feature-name">
                                <i class="fas fa-coins"></i>
                                Stamps
                            </div>
                            <div class="feature-description">Customers can win 1, 2, or 3 stamps per spin. Stamps
                                represent loyalty points.</div>
                        </div>

                        <div class="feature-card">
                            <div class="feature-name">
                                <i class="fas fa-percent"></i>
                                Discounts
                            </div>
                            <div class="feature-description">Customers can win 10% discount on their next purchase from
                                the spin wheel.</div>
                        </div>
                    </div>

                    <h3 style="margin-top: 20px; color: #0a2a47; font-size: 1.1rem;">How Discounts Work:</h3>
                    <ul class="step-list">
                        <li>
                            <div class="step-number">1</div>
                            <div>
                                Customer spins the wheel and wins a <span class="highlight">10% discount</span>
                            </div>
                        </li>
                        <li>
                            <div class="step-number">2</div>
                            <div>
                                The discount is stored in their loyalty profile
                            </div>
                        </li>
                        <li>
                            <div class="step-number">3</div>
                            <div>
                                When they make a purchase, the discount is applied to the <span class="highlight">first
                                    item</span>
                            </div>
                        </li>
                        <li>
                            <div class="step-number">4</div>
                            <div>
                                After checkout, the discount is automatically cleared from their profile
                            </div>
                        </li>
                        <li>
                            <div class="step-number">5</div>
                            <div>
                                They can spin again tomorrow for another chance to win
                            </div>
                        </li>
                    </ul>

                    <div class="info-box">
                        <strong><i class="fas fa-info-circle"></i> In Admin Panel:</strong> You can see the discount
                        percentage in the order details. The "Discount" column shows the actual peso amount saved by the
                        customer.
                    </div>
                </div>
            </div>

            <!-- Viewing Order Details -->
            <div class="guide-section">
                <h2 class="section-title">
                    <i class="fas fa-search"></i>
                    Viewing Order Details
                </h2>
                <div class="section-content">
                    <p>Click the <span class="highlight">Details</span> button on any order to expand and view complete
                        information:</p>

                    <ul class="step-list">
                        <li>
                            <div class="step-number">1</div>
                            <div>
                                <strong>Contact Information</strong> - Customer's phone number and delivery address
                            </div>
                        </li>
                        <li>
                            <div class="step-number">2</div>
                            <div>
                                <strong>Customer Loyalty Info</strong> - Shows active spin wheel discounts
                            </div>
                        </li>
                        <li>
                            <div class="step-number">3</div>
                            <div>
                                <strong>Order Items</strong> - Full list of items with quantities and prices
                            </div>
                        </li>
                        <li>
                            <div class="step-number">4</div>
                            <div>
                                <strong>Order Summary</strong> - Subtotal, discount amount, and final total
                            </div>
                        </li>
                    </ul>

                    <div class="success-box">
                        <strong><i class="fas fa-check-circle"></i> Example:</strong> If a customer won a 10% discount
                        from the spin wheel on a ₱1,000 order with the discount applied to the first ₱500 item, they
                        would see a -₱50 discount in the order details.
                    </div>
                </div>
            </div>

            <!-- Admin Setup -->
            <div class="guide-section">
                <h2 class="section-title">
                    <i class="fas fa-user-shield"></i>
                    Admin Setup & Management
                </h2>
                <div class="section-content">
                    <p>To promote a user to admin status:</p>

                    <ul class="step-list">
                        <li>
                            <div class="step-number">1</div>
                            <div>
                                Visit <span class="highlight">admin-setup.php</span>
                            </div>
                        </li>
                        <li>
                            <div class="step-number">2</div>
                            <div>
                                Enter the username you want to promote in the form
                            </div>
                        </li>
                        <li>
                            <div class="step-number">3</div>
                            <div>
                                Click "Promote to Admin" button
                            </div>
                        </li>
                        <li>
                            <div class="step-number">4</div>
                            <div>
                                The user can now access the admin panel at <span class="highlight">admin.php</span>
                            </div>
                        </li>
                    </ul>

                    <div class="warning-box">
                        <strong><i class="fas fa-exclamation-triangle"></i> Warning:</strong> Only existing
                        administrators can promote new admins. Make sure to promote at least one initial admin first.
                        You can manually update the database by setting the <span class="highlight">is_admin</span>
                        field to 1 for the first admin user.
                    </div>
                </div>
            </div>

            <!-- Quick Links -->
            <div class="guide-section">
                <h2 class="section-title">
                    <i class="fas fa-link"></i>
                    Quick Links
                </h2>
                <div class="section-content">
                    <p>Here are the important URLs for admin and customer functions:</p>

                    <table>
                        <thead>
                            <tr>
                                <th>Page</th>
                                <th>URL</th>
                                <th>Description</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>Admin Dashboard</strong></td>
                                <td><code
                                        style="background: #f0f0f0; padding: 4px 8px; border-radius: 4px;">/admin.php</code>
                                </td>
                                <td>Main admin panel for viewing all transactions</td>
                            </tr>
                            <tr>
                                <td><strong>Admin Setup</strong></td>
                                <td><code
                                        style="background: #f0f0f0; padding: 4px 8px; border-radius: 4px;">/admin-setup.php</code>
                                </td>
                                <td>Manage admin access and user promotion</td>
                            </tr>
                            <tr>
                                <td><strong>Loyalty Dashboard</strong></td>
                                <td><code
                                        style="background: #f0f0f0; padding: 4px 8px; border-radius: 4px;">/loyalty-dashboard.php</code>
                                </td>
                                <td>Customer view of their loyalty status and orders</td>
                            </tr>
                            <tr>
                                <td><strong>Home Page</strong></td>
                                <td><code
                                        style="background: #f0f0f0; padding: 4px 8px; border-radius: 4px;">/index.php</code>
                                </td>
                                <td>Main shop page with spin wheel</td>
                            </tr>
                            <tr>
                                <td><strong>Profile</strong></td>
                                <td><code
                                        style="background: #f0f0f0; padding: 4px 8px; border-radius: 4px;">/profile.php</code>
                                </td>
                                <td>User profile page</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tips & Best Practices -->
            <div class="guide-section">
                <h2 class="section-title">
                    <i class="fas fa-lightbulb"></i>
                    Tips & Best Practices
                </h2>
                <div class="section-content">
                    <ul class="step-list">
                        <li>
                            <div class="step-number">✓</div>
                            <div>
                                <strong>Update Status Regularly</strong> - Keep order statuses updated so customers know
                                exactly where their orders are
                            </div>
                        </li>
                        <li>
                            <div class="step-number">✓</div>
                            <div>
                                <strong>Monitor Discounts</strong> - Use the admin dashboard to track how much you're
                                spending on discounts
                            </div>
                        </li>
                        <li>
                            <div class="step-number">✓</div>
                            <div>
                                <strong>Expand Order Details</strong> - Always check order details for special
                                instructions or customer notes
                            </div>
                        </li>
                        <li>
                            <div class="step-number">✓</div>
                            <div>
                                <strong>Track Trends</strong> - Review the statistics regularly to understand customer
                                behavior and sales trends
                            </div>
                        </li>
                        <li>
                            <div class="step-number">✓</div>
                            <div>
                                <strong>Admin Promotion</strong> - Only promote trusted users to admin status as they
                                have full access to data
                            </div>
                        </li>
                    </ul>

                    <div class="success-box">
                        <strong><i class="fas fa-star"></i> Need Help?</strong> Refer back to this guide or contact the
                        development team for assistance.
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>

</html>