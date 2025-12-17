<?php

session_start();

// Include config untuk koneksi database
include __DIR__ . "/../../config/config.php";

// Simple routing
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

// Daftar halaman yang tersedia
$allowedPages = [
    'dashboard',
    'barang',
    'barang_edit',
    'margin',
    'margin_edit',
    'role',
    'role_edit',
    'user',
    'user_edit',
    'satuan',
    'satuan_edit',
    'vendor',
    'vendor_edit',
    'pengadaan',
    'pengadaan_detail',
    'pengadaan_add',
    'penerimaan',
    'penerimaan_edit',
    'penerimaan_add',
    'detail_penerimaan',
    'retur',
    'kartu_stok',
    'penjualan',
    'detail_penjualan_view',
    'detail_penjualan',
    'laporan',
    'settings'
];

// Validasi page
if (!in_array($page, $allowedPages)) {
    $page = 'dashboard';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sistem Gudang - Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
  <link rel="stylesheet" href="../../asset/dashboard.css">
</head>
<body>
  <div class="dashboard">
    <!-- SIDEBAR -->
    <aside class="sidebar">
      <div class="brand">
        <div class="logo">
          <i class="bi bi-box-seam" style="font-size: 36px; color: var(--accent);"></i>
        </div>
        <div class="brand-text">
          <div class="title">sistem gudang</div>
          <div class="subtitle">dashboard</div>
        </div>
      </div>

      <nav class="nav">
        <div class="nav-section">main</div>
        <a class="nav-item <?= ($page == 'dashboard') ? 'active' : '' ?>" href="?page=dashboard">
          <i class="bi bi-house-door ico"></i><span>Dashboard</span>
        </a>

        <div class="nav-section">master</div>
        <a class="nav-item <?= ($page == 'barang' || $page == 'barang_edit') ? 'active' : '' ?>" href="?page=barang">
          <i class="bi bi-box ico"></i><span>Barang</span>
        </a>
        <a class="nav-item <?= ($page == 'satuan' || $page == 'satuan_edit') ? 'active' : '' ?>" href="?page=satuan">
          <i class="bi bi-rulers ico"></i><span>Satuan</span>
        </a>
        <a class="nav-item <?= ($page == 'vendor' || $page == 'vendor_edit') ? 'active' : '' ?>" href="?page=vendor">
          <i class="bi bi-building ico"></i><span>Vendor</span>
        </a>
        <a class="nav-item <?= ($page == 'margin' || $page == 'margin_edit') ? 'active' : '' ?>" href="?page=margin">
          <i class="bi bi-percent ico"></i><span>Margin Penjualan</span>
        </a>
        <a class="nav-item <?= ($page == 'role' || $page == 'role_edit') ? 'active' : '' ?>" href="?page=role">
          <i class="bi bi-people ico"></i><span>Role</span>
        </a>
        <a class="nav-item <?= ($page == 'user' || $page == 'user_edit') ? 'active' : '' ?>" href="?page=user">
          <i class="bi bi-person ico"></i><span>User</span>
        </a>

        <div class="nav-section">transaksi</div>
        <a class="nav-item <?= ($page == 'pengadaan' || $page == 'pengadaan_edit' || $page == 'pengadaan_add' || $page == 'pengadaan_detail') ? 'active' : '' ?>" href="?page=pengadaan">
          <i class="bi bi-cart-plus ico"></i><span>Pengadaan</span>
        </a>
        <a class="nav-item <?= ($page == 'penerimaan' || $page == 'penerimaan_edit' || $page == 'detail_penerimaan' || $page == 'detail_penerimaan_list') ? 'active' : '' ?>" href="?page=penerimaan">
          <i class="bi bi-inbox ico"></i><span>Penerimaan</span>
        </a>
        <a class="nav-item <?= ($page == 'penjualan' || $page == 'detail_penjualan_view' || $page == 'detail_penjualan') ? 'active' : '' ?>" href="?page=penjualan">
          <i class="bi bi-cash-coin ico"></i><span>Penjualan</span>
        </a>
        <a class="nav-item <?= ($page == 'kartu_stok') ? 'active' : '' ?>" href="?page=kartu_stok">
          <i class="bi bi-graph-up ico"></i><span>Kartu Stock</span>
        </a>
        <a class="nav-item <?= ($page == 'retur') ? 'active' : '' ?>" href="?page=retur">
          <i class="bi bi-arrow-return-left ico"></i><span>Retur</span>
        </a>

        <div class="nav-section">sistem</div>
        <a class="nav-item <?= ($page == 'laporan') ? 'active' : '' ?>" href="?page=laporan">
          <i class="bi bi-file-text ico"></i><span>Laporan</span>
        </a>
        <a class="nav-item <?= ($page == 'settings') ? 'active' : '' ?>" href="?page=settings">
          <i class="bi bi-gear ico"></i><span>Settings</span>
        </a>
      </nav>

      <div class="sidebar-footer">
        <div class="user">
          <div class="avatar">AD</div>
          <?php
          $username = $_SESSION['username'] ?? 'Guest';
          $role = $_SESSION['role'] ?? 'User';
          ?>
          <div>
            <div class="user-name"><?php echo $username; ?></div>
            <div class="user-role"><?php echo $role; ?></div>
          </div>
        </div>
        <a href="../../logout.php" class="btn-ghost" onclick="return confirm('Yakin ingin logout?')">
          <i class="bi bi-box-arrow-right"></i> logout
        </a>
      </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="content">
      <?php
      // Load halaman sesuai routing
      switch($page) {
          case 'dashboard':
              include 'pages/dashboard.php';
              break;
          case 'barang':
              include 'table_master/barang/barang_list.php';
              break;
          case 'barang_edit':
              include 'table_master/barang/barang_edit.php';
              break;
          case 'margin':
              include 'table_master/margin_penjualan/margin_list.php';
              break;
          case 'margin_edit':
              include 'table_master/margin_penjualan/margin_edit.php';
              break;
          case 'role':
              include 'table_master/role/role_list.php';
              break;
          case 'role_edit':
              include 'table_master/role/role_edit.php';
              break;
          case 'user':
              include 'table_master/user/user_list.php';
              break;
          case 'user_edit':
              include 'table_master/user/user_edit.php';
              break;
          case 'satuan':
              include 'table_master/satuan/satuan_list.php';
              break;
          case 'satuan_edit':
              include 'table_master/satuan/satuan_edit.php';
              break;
          case 'vendor':
              include 'table_master/vendor/vendor_list.php';
              break;
          case 'vendor_edit':
              include 'table_master/vendor/vendor_edit.php';
              break;
          case 'penjualan':
              include 'table_transaksi/penjualan/penjualan.php';
              break;
          case 'detail_penjualan_view':
              include 'table_transaksi/detail_penjualan/detail_penjualan_view.php';
              break;
          case 'detail_penjualan':
              include 'table_transaksi/detail_penjualan/detail_penjualan_list.php';
              break;
          case 'pengadaan':
              include 'table_transaksi/pengadaan/pengadaan.php';
              break;
          case 'pengadaan_add':
              include 'table_transaksi/pengadaan/pengadaan_add.php';
              break;
          case 'pengadaan_detail':
              include 'table_transaksi/detail_pengadaan/pengadaan_detail.php';
              break;
          case 'penerimaan':
              include 'table_transaksi/penerimaan/penerimaan.php';
              break;
          case 'penerimaan_add':
              include 'table_transaksi/penerimaan/penerimaan_add.php';
              break;
          case 'detail_penerimaan':
              include 'table_transaksi/detail_penerimaan/detail_penerimaan_list.php';
              break;
          case 'kartu_stok':
              include 'table_transaksi/kartu_stok/kartu_stok.php';
              break;
          case 'retur':
          case 'laporan':
          case 'settings':
              include 'pages/coming_soon.php';
              break;
          default:
              include 'pages/dashboard.php';
      }
      ?>
    </main>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script>
    // AJAX navigation untuk keep sidebar position
    document.querySelectorAll('.sidebar .nav-item').forEach(link => {
      link.addEventListener('click', function(e) {
        e.preventDefault();
        
        // Update active class
        document.querySelectorAll('.sidebar .nav-item').forEach(item => item.classList.remove('active'));
        this.classList.add('active');
        
        // Load konten baru via AJAX
        const url = this.getAttribute('href');
        fetch(url)
          .then(response => response.text())
          .then(html => {
            // Extract konten dari response
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const newContent = doc.querySelector('.content');
            
            if (newContent) {
              // Replace content
              document.querySelector('.content').innerHTML = newContent.innerHTML;
              
              // Update URL tanpa reload
              window.history.pushState({}, '', url);
              
              // Trigger custom event untuk init chart
              window.dispatchEvent(new Event('contentLoaded'));
              
              // Execute inline scripts
              const scripts = newContent.querySelectorAll('script');
              scripts.forEach(script => {
                if (!script.src) { // Hanya execute inline script
                  try {
                    eval(script.textContent);
                  } catch (e) {
                    console.error('Script execution error:', e);
                  }
                }
              });
            }
          })
          .catch(error => {
            console.error('Error loading content:', error);
            // Fallback to normal navigation
            window.location.href = url;
          });
      });
    });
    
    // Handle browser back/forward
    window.addEventListener('popstate', function() {
      location.reload();
    });
  </script>
</body>
</html>