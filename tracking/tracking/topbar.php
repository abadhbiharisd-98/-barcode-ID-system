<style>
	.logo {
    margin: auto;
    font-size: 20px;
    background: white;
    padding: 7px 11px;
    border-radius: 50% 50%;
    color: #000000b3;
}
  .app-topbar {
    background: linear-gradient(90deg, #0f172a 0%, #1e3a8a 55%, #0284c7 100%) !important;
    box-shadow: 0 4px 18px rgba(15, 23, 42, 0.22);
    padding: 0;
    min-height: 3.6rem;
  }
  .user-pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(255, 255, 255, 0.14);
    border: 1px solid rgba(255, 255, 255, 0.25);
    padding: 5px 14px;
    border-radius: 999px;
    font-size: 0.88rem;
    font-weight: 600;
    transition: background 0.2s ease;
  }
  .user-pill:hover {
    background: rgba(255, 255, 255, 0.25);
    text-decoration: none;
  }
</style>

<nav class="navbar navbar-dark fixed-top app-topbar">
  <div class="container-fluid px-4 py-2 d-flex justify-content-between align-items-center">
      <div class="d-flex align-items-center text-white">
        <span class="mr-2" style="display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:8px;background:rgba(56,189,248,0.22);color:#38bdf8;">
          <i class="fa fa-qrcode"></i>
        </span>
        <span style="font-size:1.05rem;letter-spacing:0.2px;"><b>Barcode ID Tracking System</b></span>
      </div>
      <div class="text-white">
        <a href="ajax.php?action=logout" class="text-white user-pill" title="Logout">
          <i class="fa fa-user-circle"></i>
          <span><?php echo htmlspecialchars((string)($_SESSION['login_name'] ?? 'User')); ?></span>
          <i class="fa fa-power-off ml-1 text-warning"></i>
        </a>
      </div>
  </div>
</nav>
