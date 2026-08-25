# PangkalMart — Marketplace UMKM C2C dengan Klasifikasi Kategori Otomatis (Decision Tree ML)

**PangkalMart** adalah aplikasi web marketplace *Consumer-to-Consumer* (C2C) untuk produk UMKM dan masyarakat umum yang dibangun menggunakan **Laravel 10**, **React 19**, dan microservice **Python FastAPI** berbasis **Machine Learning (TF-IDF + Decision Tree)** untuk mendeteksi kategori produk secara otomatis.

> Repository ini merupakan tahap pengembangan lanjutan (mulai 14 Juni 2026) yang berfokus pada transformasi ke PangkalMart UMKM, integrasi klasifikasi kategori otomatis Decision Tree, serta fitur Super Admin Override. Untuk riwayat tahap awal versi kampus, lihat repository [Marketplace_C2C_Campus](https://github.com/rfky01/Marketplace_C2C_Campus).

---

## Fitur Utama

### 1. Sisi Pembeli & Penjual (React SPA)
- **Model C2C Terpadu:** Satu akun dapat berperan sebagai pembeli sekaligus penjual setelah melengkapi profil.
- **Klasifikasi Kategori Otomatis:** Saat penjual mengunggah atau mengedit produk, sistem mengirimkan nama dan deskripsi produk ke ML API untuk menentukan kategori secara otomatis tanpa perlu memilih dropdown manual (dilengkapi mekanisme fallback jika ML API tidak tersedia).
- **Manajemen Produk & Media:** Upload multi-foto, crop/penyesuaian gambar (`react-easy-crop`), image slider & zoom, serta URL berbasis `slug`.
- **Alur Transaksi Lengkap:** Keranjang belanja, checkout, halaman *Pesanan Saya* & *Pesanan Masuk* penjual lengkap dengan badge notifikasi pesanan baru, penentuan waktu pengiriman oleh penjual, fitur **Return**, pembatalan dengan pengembalian stok otomatis, serta ulasan & rating produk.
- **Komunikasi & Profil:** Chat internal antar pengguna, *Guest Chat* dan *Admin Help Chat*, profil publik penjual/pengguna, serta mode akses tamu untuk melihat katalog sebelum login.
- **Autentikasi & OTP WhatsApp:** Registrasi, verifikasi nomor WhatsApp, dan fitur *Lupa Password* menggunakan OTP melalui integrasi WhatsApp (`WhatsappService` / Fonnte).

### 2. Machine Learning — Klasifikasi Kategori Produk (`ml-api/`)
- **Algoritma:** `TF-IDF` (preprocessing teks Bahasa Indonesia dengan `Sastrawi`) + `DecisionTreeClassifier` (`criterion="entropy"`, `max_depth=12`).
- **Kategori Produk UMKM (`config/product_categories.php`):**
  - `makanan`
  - `kerajinan`
  - `pertanian`
  - `perikanan`
- **Evaluasi Model (`ml-api/training_report.json`):**
  - Dataset: `ml-api/data/dataset_produk_umkm.xlsx` (1.000 data seimbang, 250 per kategori, 248 nama produk unik)
  - Cross-Validation Macro F1: **98,84%**
  - Holdout Accuracy: **99,00%** (Holdout Macro F1: **98,98%**)
  - Uji Input Bebas: **100%** (11/11 benar)

### 3. Panel Admin & Super Admin (Laravel Blade)
- **Dashboard & Monitoring:** Statistik pengguna (pembeli/penjual), produk, kategori, transaksi, status **Online/Offline** pengguna secara real-time (`LogUserActivity`), serta ringkasan performa model Decision Tree.
- **Manajemen Menyeluruh:** Kelola admin, pengguna (dengan proteksi hapus jika ada pesanan aktif), etalase toko per penjual, seluruh produk, riwayat transaksi/invoice dengan filter tanggal & pencarian, serta pusat **Popup Chat Admin** & **Guest Chat**.
- **Super Admin Override + Audit Log:** Super Admin dapat membantu aksi penting atas nama user secara terkontrol dan tercatat di tabel `admin_override_logs` (beserta notifikasi chat otomatis ke pengguna terkait):
  - Reset password sementara user
  - Upload atau hapus produk untuk seller
  - Pembuatan pesanan untuk buyer
  - Override status pesanan

---

## Tech Stack

| Lapisan | Teknologi |
|---|---|
| **Backend** | PHP >= 8.1, Laravel 10, Laravel Sanctum, Spatie Laravel Permission (RBAC), L5-Swagger |
| **Frontend** | React 19, React Router 7, Vite, Tailwind CSS, SweetAlert2, `react-easy-crop` |
| **Machine Learning API** | Python 3.10+, FastAPI, Uvicorn, scikit-learn, Sastrawi, joblib, openpyxl |
| **Database** | MySQL *(tersedia skrip migrasi dari PostgreSQL di `scripts/copy_pg_to_mysql.php`)* |
| **Notifikasi WhatsApp** | Fonnte API (`App\Services\WhatsappService`) |

---

## Struktur Direktori Utama

```text
.
├── app/
│   ├── Http/Controllers/     # Controller Laravel (Admin, Auth, Produk, Order, Chat, API)
│   ├── Models/               # Model Eloquent (User, Produk, Pesanan, AdminOverrideLog, dll.)
│   └── Services/             # WhatsappService (notifikasi & OTP WhatsApp)
├── config/
│   ├── product_categories.php # Daftar kategori resmi produk UMKM
│   └── services.php          # Konfigurasi ML API & layanan WhatsApp
├── database/migrations/      # Migrasi database lengkap (termasuk citizen fields & super admin)
├── docs/                     # Dokumentasi skripsi, use case diagram, dan instrumen UAT
├── ml-api/                   # Service FastAPI, preprocessing teks, script training & model .pkl
├── resources/
│   ├── js/                   # Aplikasi React SPA (components & pages)
│   └── views/admin/          # Tampilan Blade untuk Panel Admin & Super Admin
├── routes/                   # web.php & api.php
└── scripts/                  # Utilitas bantu (copy_pg_to_mysql.php)
```

---

## Panduan Instalasi & Menjalankan Secara Lokal

### Persyaratan Sistem
- PHP >= 8.1 & Composer
- Node.js & npm
- Python >= 3.10 & `pip`
- MySQL (atau MariaDB)

### 1. Setup Backend Laravel & Frontend React

```powershell
# Clone repository
git clone https://github.com/rfky01/Marketplace_MachineLearning-DecisionTree-.git
cd Marketplace_MachineLearning-DecisionTree-

# Install dependensi PHP & JavaScript
composer install
npm install

# Salin file environment dan generate app key
copy .env.example .env
php artisan key:generate
```

Sesuaikan konfigurasi penting pada file `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pangkalmart
DB_USERNAME=root
DB_PASSWORD=

ML_API_URL=http://127.0.0.1:8002/predict
FONNTE_TOKEN=your_fonnte_token_here
```

Jalankan migrasi, seeder, storage link, dan server:

```powershell
php artisan migrate --seed
php artisan storage:link

# Terminal 1: Backend Laravel
php artisan serve

# Terminal 2: Frontend Vite
npm run dev
```

### 2. Setup & Menjalankan ML API (`ml-api/`)

```powershell
cd ml-api
python -m venv venv
.\venv\Scripts\pip.exe install -r requirements.txt

# Jalankan server FastAPI (sesuaikan port dengan ML_API_URL di .env)
.\venv\Scripts\python.exe -m uvicorn app:app --host 127.0.0.1 --port 8002 --reload
```

Endpoint utama ML API:
- `GET /` — Status API & metadata model aktif
- `GET /model-info` — Informasi dataset, parameter, dan metrik evaluasi
- `POST /predict` — Prediksi kategori produk berdasarkan `nama_produk` dan `deskripsi_produk`

Untuk panduan mengganti dataset dan melatih ulang model (`train_model.py`), lihat detail lengkap di [`ml-api/README.md`](ml-api/README.md).

---

## Dokumentasi Tambahan
- **ML API & Retraining Model:** [`ml-api/README.md`](ml-api/README.md)
- **Kriteria Evaluasi Model & UAT:** folder [`docs/`](docs/)
- **API Docs (Swagger):** `storage/api-docs/api-docs.json` (L5-Swagger)
