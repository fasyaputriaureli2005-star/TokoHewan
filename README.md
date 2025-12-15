# TokoHewan - Pet Shop Management System

Sistem manajemen toko hewan yang komprehensif dengan fitur admin, kasir, manager, dan customer.

## Fitur Utama

- **Admin Dashboard**: Kelola produk, pesanan, dan pengguna
- **Cashier System**: Point of Sale (POS) dengan laporan penjualan
- **Manager Reports**: Monitoring dan laporan bisnis
- **Customer Shop**: Platform belanja online untuk pelanggan
- **Dark Mode**: Tema gelap untuk kenyamanan pengguna
- **Product Management**: Manajemen inventori produk
- **Order Tracking**: Pelacakan pesanan real-time

## Tech Stack

- **Backend**: PHP 7.4+
- **Database**: MySQL
- **Frontend**: HTML, CSS, JavaScript
- **Server**: XAMPP / Apache

## Instalasi

### Prerequisites
- PHP 7.4 atau lebih tinggi
- MySQL 5.7+
- Apache dengan mod_rewrite enabled
- Composer (opsional)

### Setup

1. Clone repository:
```bash
git clone <your-repo-url> TokoHewan
cd TokoHewan
```

2. Setup database:
   - Buat database baru di MySQL
   - Import file SQL (jika ada)
   - Update konfigurasi di `config/database.php`

3. Konfigurasi:
   - Copy `.env.example` ke `.env`
   - Sesuaikan konfigurasi database
   - Sesuaikan URL aplikasi

4. Jalankan aplikasi:
   - Akses via `http://localhost/TokoHewan`

## Struktur Folder

```
TokoHewan/
├── api/                    # API endpoints
│   └── cashier/           # Cashier API
├── assets/                 # CSS, JS, Images
├── config/                 # Konfigurasi aplikasi
├── views/                  # Template views
│   ├── admin/             # Admin panel
│   ├── auth/              # Login & Register
│   ├── cashier/           # Cashier interface
│   ├── customer/          # Customer area
│   ├── manager/           # Manager dashboard
│   └── layouts/           # Layout templates
├── index.php              # Entry point
├── login.php              # Login page
├── register.php           # Register page
└── logout.php             # Logout handler
```

## User Roles

- **Admin**: Full system control
- **Manager**: Reports dan analytics
- **Cashier**: Point of Sale operations
- **Customer**: Online shopping

## Deployment di Railway

1. Push repository ke GitHub
2. Connect GitHub repository ke Railway
3. Set environment variables di Railway:
   - `DB_HOST`
   - `DB_USER`
   - `DB_PASSWORD`
   - `DB_NAME`
4. Deploy

## Environment Variables

Buat file `.env`:
```
DB_HOST=localhost
DB_USER=root
DB_PASSWORD=
DB_NAME=tokohewan
APP_URL=http://localhost
```

## License

MIT

## Support

Untuk bantuan, hubungi tim development.
