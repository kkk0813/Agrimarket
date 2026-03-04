# Agrimarket 🌾

A web-based agricultural marketplace that connects vendors selling agricultural products with customers. Admin and staff manage the platform through dedicated dashboards.

## Features

### Customer
- Browse and search products by category
- View product details and reviews
- Add to cart and checkout
- Track orders and request refunds
- Manage profile and addresses
- Subscription plans available

### Vendor
- List and manage products
- View and manage incoming orders
- Access vendor dashboard and sales data

### Admin & Staff
- Admin dashboard with reporting and analytics
- Staff dashboard with task management
- Manage users, vendors, categories, and orders
- Upload promotion banners and announcements
- Manage knowledge hub articles
- Website settings control

## Tech Stack

- **Backend:** PHP (OOP with class-based structure)
- **Database:** MySQL (via PDO)
- **Frontend:** HTML, CSS, JavaScript, jQuery
- **Email:** PHPMailer
- **Local Server:** XAMPP

## Project Structure

```
Agrimarket/
├── classes/          # Core PHP classes (User, Product, Order, Cart, etc.)
├── components/       # Reusable UI components and AJAX handlers
├── js/               # Frontend JavaScript files
├── pictures/         # Uploaded images (products, banners, profiles)
├── Mail/             # PHPMailer library
└── *.php             # Page entry points
```

## Setup

1. Clone the repository into your XAMPP `htdocs` folder
2. Import the database schema using the provided `.sql` file
3. Copy `Database_example.php` to `Database.php` and fill in your database credentials
4. Start Apache and MySQL in XAMPP
5. Visit `http://localhost/project/Agrimarket`

## User Roles

| Role     | Access                                      |
|----------|---------------------------------------------|
| Customer | Shop, cart, orders, profile, subscriptions  |
| Vendor   | Product listings, order management          |
| Staff    | Task management, order and user support     |
| Admin    | Full system access, analytics, settings     |

## Screenshots
![Home Page](screenshots/homepage.png)
![Admin Dashboard](screenshots/admindashboard.png)