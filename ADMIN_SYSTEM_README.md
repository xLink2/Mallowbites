# MallowBites Admin & Loyalty System Documentation

## Overview

This document outlines the complete admin panel and loyalty system implementation for MallowBites. The system includes order management, transaction tracking, customer loyalty rewards, and discount management.

---

## 🎯 System Components

### 1. **Admin Panel** (`admin.php`)

The main dashboard for administrators to manage all orders and transactions.

**Features:**

- ✅ View all customer orders and transactions
- ✅ Real-time business statistics (revenue, orders, customers, discounts)
- ✅ Order status management (Pending → Processing → Shipped → Delivered)
- ✅ Customer information display
- ✅ Detailed order breakdown with items
- ✅ Discount tracking showing loyalty rewards applied
- ✅ Expandable order details view

**Access:** `/admin.php`
**Required:** Admin privileges (is_admin = 1)

---

### 2. **Admin Setup** (`admin-setup.php`)

User and admin management interface.

**Features:**

- ✅ Promote users to admin status
- ✅ View all users and their roles
- ✅ Role identification (Admin vs Customer)
- ✅ User management interface

**Access:** `/admin-setup.php`
**Required:** Logged in user (admin can promote others)

---

### 3. **Admin Guide** (`admin-guide.php`)

Comprehensive documentation and training guide for administrators.

**Features:**

- ✅ Getting started instructions
- ✅ Dashboard feature explanations
- ✅ Transaction management guide
- ✅ Loyalty program details
- ✅ Order status workflows
- ✅ Quick links and best practices

**Access:** `/admin-guide.php`
**Required:** Logged in user

---

### 4. **Loyalty Dashboard** (`loyalty-dashboard.php`)

Customer-facing loyalty and order tracking interface.

**Features:**

- ✅ Customer loyalty status display
- ✅ Stamps and discount tracking
- ✅ Active discounts from spin wheel
- ✅ Recent order history
- ✅ Total spending summary
- ✅ Savings calculation
- ✅ Loyalty earnings info

**Access:** `/loyalty-dashboard.php`
**Required:** Logged in (customer)

---

## 📊 Database Schema Updates

### New Database Columns Added:

#### `users` table:

```sql
ALTER TABLE users ADD COLUMN is_admin TINYINT(1) DEFAULT 0;
```

#### `loyalty` table (existing, with discount_percent):

```sql
CREATE TABLE loyalty (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    stamps INT DEFAULT 0,
    discount_percent INT DEFAULT 0,  -- Stores spin wheel discount percentage
    last_spin TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

#### `orders` table (existing):

```sql
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    fullname VARCHAR(100) NOT NULL,
    contact_number VARCHAR(20) NOT NULL,
    address VARCHAR(255) NOT NULL,
    payment_method VARCHAR(50) NOT NULL,
    cart_items JSON NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    discount_amount DECIMAL(10, 2) DEFAULT 0,  -- Stores peso amount of discount
    total DECIMAL(10, 2) NOT NULL,
    status VARCHAR(50) DEFAULT 'pending',  -- pending, processing, shipped, delivered, cancelled
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

---

## 💰 How Discounts Work

### Discount Flow:

1. **Customer Spins Wheel** (index.php)
   - User wins 10% discount from spin wheel
   - `loyalty.discount_percent` is set to 10
   - User can only spin once every 24 hours

2. **Customer Checkouts** (checkout.php)
   - System checks if customer has active discount
   - Calculates discount on **first item only**
   - Example: 10% off on first ₱500 item = ₱50 discount
   - Discount amount stored in `orders.discount_amount`

3. **After Checkout** (checkout_handler.php)
   - `loyalty.discount_percent` is automatically cleared (set to 0)
   - Discount can only be used once
   - Customer can spin wheel again tomorrow for another chance

4. **Admin View** (admin.php)
   - "Discount" column shows peso amount saved
   - Displays discount percentage from loyalty status
   - Order details show complete discount information

---

## 👨‍💼 Admin Features

### Dashboard Statistics:

- **Total Revenue**: Sum of all order totals
- **Total Orders**: Count of all orders placed
- **Total Customers**: Count of non-admin users
- **Total Discounts Given**: Sum of all discount amounts

### Transaction Management:

Admin can view and manage each order with:

- Order ID and customer info
- Order date and time
- Number of items
- Subtotal and discount applied
- Final total and payment method
- Current order status
- Customer contact details and address
- Complete item list with quantities
- Loyalty discount information

### Status Workflow:

```
Pending → Processing → Shipped → Delivered
                    ↓
                Cancelled (optional)
```

---

## 🔐 Admin Authentication

### Making the First Admin:

**Option 1: Through Admin Setup (if first admin exists)**

1. Login with any user account
2. Go to `/admin-setup.php`
3. Enter username to promote
4. Click "Promote to Admin"

**Option 2: Direct Database Update (for first admin)**

```sql
UPDATE users SET is_admin = 1 WHERE username = 'admin_username';
```

### Admin Access:

- Only users with `is_admin = 1` can access `/admin.php`
- Only admins can promote other users
- Admins have full transaction visibility

---

## 📱 Customer Features

### Loyalty Dashboard (`loyalty-dashboard.php`):

- View current stamps balance
- See active discounts
- Track total spending
- View savings (discounts received)
- Browse recent orders
- Monitor order status

### Spin Wheel (`index.php`):

- Daily spin (once per 24 hours)
- Win stamps or discounts
- Track countdown to next spin
- Display current loyalty status

---

## 🔄 Checkout Process with Discounts

### Updated `checkout_handler.php`:

1. **Receives checkout data:**
   - Cart items
   - Customer info
   - Subtotal
   - Discount amount (calculated frontend)
   - Total

2. **Stores order:**
   - Saves all order information
   - Records discount amount applied
   - Sets status to "pending"

3. **Clears discount:**
   - Sets `loyalty.discount_percent = 0`
   - Allows customer to spin again tomorrow

4. **Sends confirmation:**
   - Email includes discount amount
   - Shows final total

---

## 📋 Quick Access Links

| Page              | URL                      | Description           |
| ----------------- | ------------------------ | --------------------- |
| Admin Dashboard   | `/admin.php`             | Main order management |
| Admin Setup       | `/admin-setup.php`       | User promotion        |
| Admin Guide       | `/admin-guide.php`       | Help & documentation  |
| Loyalty Dashboard | `/loyalty-dashboard.php` | Customer loyalty view |
| Home              | `/index.php`             | Shop & spin wheel     |
| Profile           | `/profile.php`           | User profile          |

---

## ⚙️ Configuration Files

### `config.php` Updates:

- Creates `is_admin` column in users table
- Sets up all required database tables
- Initializes order management system

### Database Initialization:

All tables and columns are created automatically on first page load. No manual database setup required!

---

## 🎨 Design Features

### Admin Panel Styling:

- Modern gradient background
- Card-based layout
- Responsive design (mobile-friendly)
- Color-coded status badges
- Expandable order details
- Interactive dashboard cards

### User Experience:

- Intuitive navigation
- Clear status indicators
- Detailed order information
- Easy discount tracking
- Professional appearance

---

## 📈 Business Analytics

### Available Metrics:

1. **Total Revenue**: Complete business income
2. **Order Volume**: Number of transactions
3. **Customer Base**: Active customers
4. **Discount Impact**: ROI on loyalty program
5. **Order Trends**: Via status distribution
6. **Customer Spending**: Total spent per customer

---

## 🔧 Technical Stack

- **Backend**: PHP with MySQLi
- **Database**: MySQL
- **Frontend**: HTML5, CSS3, JavaScript
- **Icons**: Font Awesome 6
- **Fonts**: Google Fonts (Montserrat, Roboto)
- **Responsive**: Mobile-first design

---

## ✨ Key Features Summary

### For Administrators:

✅ Complete order visibility
✅ Real-time statistics
✅ Order status management
✅ Customer tracking
✅ Discount monitoring
✅ User role management
✅ Comprehensive reporting

### For Customers:

✅ Loyalty rewards program
✅ Spin wheel daily spin
✅ Discount tracking
✅ Order history
✅ Spending analytics
✅ Loyalty dashboard

---

## 📝 Notes

- Discounts are **one-time use** per spin wheel win
- Customers can only **spin once per 24 hours**
- Discount is applied to **first item only**
- Discount is **automatically cleared** after checkout
- All transactions are **permanently recorded**
- Admin status requires **manual promotion**
- Database tables are **auto-created** on first load

---

## 🚀 Getting Started

1. **Create First Admin**:
   - Register a customer account
   - Update user in database: `UPDATE users SET is_admin = 1 WHERE username = 'yourname';`

2. **Access Admin Panel**:
   - Login with admin account
   - Navigate to `/admin.php`

3. **Manage Orders**:
   - View all transactions
   - Update order statuses
   - Track customer discounts

4. **Monitor Statistics**:
   - Track revenue
   - Monitor customer base
   - Analyze discount usage

---

## 📞 Support

For issues or questions:

- Check the Admin Guide at `/admin-guide.php`
- Review database schema updates
- Verify admin status: `SELECT is_admin FROM users WHERE id = ?;`
- Check order records: `SELECT * FROM orders;`

---

**Version**: 1.0
**Last Updated**: 2026-05-17
**Created For**: MallowBites - Loyalty & Admin System
