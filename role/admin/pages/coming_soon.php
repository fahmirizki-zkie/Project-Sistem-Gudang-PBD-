<?php
// Coming Soon Page
$pageNames = [
    'penerimaan' => 'Penerimaan',
    'retur' => 'Retur',
    'laporan' => 'Laporan',
    'settings' => 'Settings'
];

$currentPage = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
$pageName = isset($pageNames[$currentPage]) ? $pageNames[$currentPage] : ucfirst($currentPage);
?>

<div class="page-header">
  <h2><?= $pageName ?></h2>
  <a href="?page=dashboard" class="btn-back">← Kembali ke Dashboard</a>
</div>

<div class="form-section" style="text-align: center; padding: 60px 20px;">
  <h1 style="font-size: 48px; margin-bottom: 20px;">🚧</h1>
  <h3 style="margin-bottom: 12px;">Halaman <?= $pageName ?> Sedang Dikembangkan</h3>
  <p style="color: #999; margin-bottom: 24px;">Fitur ini akan segera tersedia.</p>
  <a href="?page=dashboard" class="btn btn-submit">Kembali ke Dashboard</a>
</div>
