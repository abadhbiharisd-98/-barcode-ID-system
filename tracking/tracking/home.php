<?php
include 'db_connect.php';

$totalPersons = 0;
$totalEstablishments = 0;
$totalTracks = 0;
$todayTracks = 0;

if ($conn instanceof mysqli && !$conn->connect_errno) {
    $q1 = $conn->query("SELECT COUNT(*) AS cnt FROM persons");
    if ($q1 && $q1 instanceof mysqli_result) {
        $totalPersons = (int) (($q1->fetch_assoc()['cnt']) ?? 0);
    }
    $q2 = $conn->query("SELECT COUNT(*) AS cnt FROM establishments");
    if ($q2 && $q2 instanceof mysqli_result) {
        $totalEstablishments = (int) (($q2->fetch_assoc()['cnt']) ?? 0);
    }
    $q3 = $conn->query("SELECT COUNT(*) AS cnt FROM person_tracks");
    if ($q3 && $q3 instanceof mysqli_result) {
        $totalTracks = (int) (($q3->fetch_assoc()['cnt']) ?? 0);
    }
    $q4 = $conn->query("SELECT COUNT(*) AS cnt FROM person_tracks WHERE DATE(date_created) = CURDATE()");
    if ($q4 && $q4 instanceof mysqli_result) {
        $todayTracks = (int) (($q4->fetch_assoc()['cnt']) ?? 0);
    }
}
?>
<style>
  .hero-banner-card {
    position: relative;
    border-radius: 16px;
    overflow: hidden;
    background: linear-gradient(120deg, #0f172a 0%, #1e3a8a 55%, #0f766e 100%);
    color: #ffffff;
    box-shadow: 0 12px 30px rgba(15, 23, 42, 0.16);
    border: none;
  }
  .hero-banner-img {
    width: 100%;
    height: 100%;
    min-height: 210px;
    max-height: 240px;
    object-fit: cover;
    border-radius: 12px;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.35);
    border: 1px solid rgba(255, 255, 255, 0.18);
  }
  .hero-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: rgba(56, 189, 248, 0.18);
    border: 1px solid rgba(56, 189, 248, 0.45);
    color: #e0f2fe;
    padding: 4px 12px;
    border-radius: 999px;
    font-size: 0.78rem;
    font-weight: 600;
    letter-spacing: 0.3px;
  }
  .stat-card {
    border-radius: 14px;
    color: #fff;
    padding: 18px 20px;
    position: relative;
    overflow: hidden;
    box-shadow: 0 8px 20px rgba(15, 23, 42, 0.10);
    transition: transform 0.18s ease, box-shadow 0.18s ease;
  }
  .stat-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 26px rgba(15, 23, 42, 0.16);
  }
  .stat-card .stat-icon {
    position: absolute;
    right: 16px;
    bottom: 10px;
    font-size: 2.6rem;
    opacity: 0.22;
  }
  .stat-blue { background: linear-gradient(135deg, #2563eb 0%, #0ea5e9 100%); }
  .stat-teal { background: linear-gradient(135deg, #0d9488 0%, #14b8a6 100%); }
  .stat-indigo { background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%); }
  .stat-amber { background: linear-gradient(135deg, #d97706 0%, #f59e0b 100%); }
  .sample-chip {
    cursor: pointer;
    display: inline-block;
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #bfdbfe;
    border-radius: 999px;
    padding: 3px 11px;
    font-size: 0.8rem;
    font-weight: 600;
    margin-right: 6px;
    transition: all 0.15s ease;
  }
  .sample-chip:hover {
    background: #2563eb;
    color: #fff;
    border-color: #2563eb;
  }
</style>

<div class="container-fluid py-2">
  <!-- Hero Banner Section -->
  <div class="row mb-4">
    <div class="col-lg-12">
      <div class="card hero-banner-card">
        <div class="card-body p-4">
          <div class="row align-items-center">
            <div class="col-lg-7 mb-3 mb-lg-0">
              <span class="hero-pill mb-2">
                <i class="fa fa-shield-alt"></i> Live Cloud Monitoring &bull; SSL Connected
              </span>
              <h3 class="font-weight-bold text-white mt-2 mb-2">
                Welcome back, <?php echo htmlspecialchars((string)($_SESSION['login_name'] ?? 'Administrator')); ?>!
              </h3>
              <p class="mb-3" style="color: #cbd5e1; font-size: 0.96rem;">
                Scan or enter a person's Barcode Tracking ID below to verify identity, log body temperature, and record establishment entry in real time.
              </p>
              <div class="d-flex flex-wrap" style="gap:10px;">
                <a href="index.php?page=records" class="btn btn-info btn-sm font-weight-bold px-3">
                  <i class="fa fa-th-list mr-1"></i> View Monitoring Records
                </a>
                <?php if (($_SESSION['login_type'] ?? 2) == 1): ?>
                <a href="index.php?page=persons" class="btn btn-outline-light btn-sm font-weight-bold px-3">
                  <i class="fa fa-user-friends mr-1"></i> Manage Persons &amp; Barcodes
                </a>
                <?php endif; ?>
              </div>
            </div>
            <div class="col-lg-5">
              <img src="assets/img/home-banner.jpg" alt="Barcode ID Tracking System Banner" class="hero-banner-img">
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Live Stats Cards -->
  <div class="row mb-4">
    <div class="col-md-3 col-sm-6 mb-3 mb-md-0">
      <div class="stat-card stat-blue">
        <div class="small text-uppercase font-weight-bold" style="opacity:0.85;">Registered Persons</div>
        <div class="h2 font-weight-bold mb-0 mt-1"><?php echo $totalPersons; ?></div>
        <i class="fa fa-user-friends stat-icon"></i>
      </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3 mb-md-0">
      <div class="stat-card stat-teal">
        <div class="small text-uppercase font-weight-bold" style="opacity:0.85;">Establishments</div>
        <div class="h2 font-weight-bold mb-0 mt-1"><?php echo $totalEstablishments; ?></div>
        <i class="fa fa-building stat-icon"></i>
      </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3 mb-sm-0">
      <div class="stat-card stat-indigo">
        <div class="small text-uppercase font-weight-bold" style="opacity:0.85;">Total Tracking Logs</div>
        <div class="h2 font-weight-bold mb-0 mt-1"><?php echo $totalTracks; ?></div>
        <i class="fa fa-clipboard-list stat-icon"></i>
      </div>
    </div>
    <div class="col-md-3 col-sm-6">
      <div class="stat-card stat-amber">
        <div class="small text-uppercase font-weight-bold" style="opacity:0.85;">Today's Check-Ins</div>
        <div class="h2 font-weight-bold mb-0 mt-1"><?php echo $todayTracks; ?></div>
        <i class="fa fa-thermometer-half stat-icon"></i>
      </div>
    </div>
  </div>

  <!-- Scanner & Recent Activity Row -->
  <div class="row">
    <div class="col-lg-5 mb-4">
      <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
          <span><i class="fa fa-barcode text-primary mr-2"></i>Quick Check-In Scanner</span>
        </div>
        <div class="card-body">
          <form action="" id="manage-records">
            <input type="hidden" name="id" value="<?php echo isset($id) ? $id : '' ?>">
            <div class="form-group">
              <label for="tracking_id" class="control-label font-weight-bold">Tracking ID</label>
              <div class="input-group">
                <input type="number" class="form-control" id="tracking_id" name="tracking_id" placeholder="Enter 10-digit Tracking ID" value="<?php echo isset($tracking_id) ? $tracking_id : '' ?>" required autocomplete="off">
                <div class="input-group-append">
                  <button class="btn btn-primary font-weight-bold" type="button" id="check">
                    <i class="fa fa-search mr-1"></i> Check
                  </button>
                </div>
              </div>
              <div class="mt-2">
                <small class="text-muted mr-1">Quick Try:</small>
                <span class="sample-chip" data-tid="2101911383">2101911383 (John)</span>
                <span class="sample-chip" data-tid="0315270880">0315270880 (George)</span>
              </div>
            </div>

            <div id="details" <?php echo isset($id) ? "style='display:block'" : 'style="display:none"' ?>>
              <div class="alert alert-info py-2 px-3 mb-3">
                <p class="mb-1"><b>Name:</b> <span id="name"><?php echo isset($id) ? ucwords($name) : '' ?></span></p>
                <p class="mb-0 small"><b>Address:</b> <span id="address"><?php echo isset($id) ? $caddress : '' ?></span></p>
              </div>
              <input type="hidden" name="person_id" value="<?php echo isset($person_id) ? $person_id : '' ?>">

              <div class="form-group">
                <label for="" class="control-label font-weight-bold">Temperature (&deg;C)</label>
                <input type="text" class="form-control" name="temperature" placeholder="e.g. 36.6" value="<?php echo isset($temperature) ? $temperature : '' ?>" required>
              </div>

              <?php if (($_SESSION['login_type'] ?? 2) == 1): ?>
              <div class="form-group">
                <label for="" class="control-label font-weight-bold">Establishment</label>
                <select name="establishment_id" id="" class="custom-select select2">
                  <option value=""></option>
                  <?php
                    $establishment = ($conn instanceof mysqli) ? $conn->query("SELECT * FROM establishments ORDER BY name ASC") : false;
                    if ($establishment && $establishment instanceof mysqli_result):
                      while ($row = $establishment->fetch_assoc()):
                  ?>
                    <option value="<?php echo $row['id'] ?>" <?php echo isset($establishment_id) && $row['id'] == $establishment_id ? 'selected' : '' ?>><?php echo $row['name'] ?></option>
                  <?php endwhile; endif; ?>
                </select>
              </div>
              <?php else: ?>
              <input type="hidden" name="establishment_id" value="<?php echo isset($establishment_id) ? $establishment_id : ($_SESSION['login_establishment_id'] ?? 0) ?>">
              <?php endif; ?>

              <hr>
              <div class="d-flex justify-content-end" style="gap:8px;">
                <button class="btn btn-sm btn-secondary" type="button" onclick="reset_form()">Cancel</button>
                <button class="btn btn-sm btn-primary font-weight-bold px-3">Save Check-In</button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="col-lg-7 mb-4">
      <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
          <span><i class="fa fa-history text-info mr-2"></i>Recent Monitoring Activity</span>
          <a href="index.php?page=records" class="btn btn-sm btn-outline-primary">View All</a>
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover mb-0">
              <thead class="thead-light">
                <tr>
                  <th>Date</th>
                  <th>Tracking ID</th>
                  <th>Person</th>
                  <th>Establishment</th>
                  <th class="text-right">Temp</th>
                </tr>
              </thead>
              <tbody>
                <?php
                $ewhere = '';
                if ((int)($_SESSION['login_establishment_id'] ?? 0) > 0) {
                    $ewhere = " AND t.establishment_id = '" . (int)$_SESSION['login_establishment_id'] . "' ";
                }
                $recent = ($conn instanceof mysqli)
                    ? $conn->query("SELECT t.*, CONCAT(p.lastname, ', ', p.firstname, ' ', p.middlename) AS name, e.name AS ename, p.tracking_id FROM person_tracks t INNER JOIN persons p ON p.id = t.person_id INNER JOIN establishments e ON e.id = t.establishment_id WHERE 1=1 $ewhere ORDER BY t.id DESC LIMIT 6")
                    : false;
                if ($recent && $recent instanceof mysqli_result && $recent->num_rows > 0):
                    while ($r = $recent->fetch_assoc()):
                ?>
                <tr>
                  <td class="small text-muted"><?php echo date("M d, Y h:i A", strtotime($r['date_created'])); ?></td>
                  <td><span class="badge badge-light border"><?php echo htmlspecialchars($r['tracking_id']); ?></span></td>
                  <td class="font-weight-bold"><?php echo htmlspecialchars(ucwords($r['name'])); ?></td>
                  <td><?php echo htmlspecialchars(ucwords($r['ename'])); ?></td>
                  <td class="text-right font-weight-bold text-primary"><?php echo htmlspecialchars($r['temperature']); ?>&deg;C</td>
                </tr>
                <?php endwhile; else: ?>
                <tr>
                  <td colspan="5" class="text-center text-muted py-4">No monitoring records found yet.</td>
                </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
  function reset_form(){
    $('#manage-records')[0].reset();
    $('[name="person_id"]').val('');
    $('#details').hide();
  }
  $('.sample-chip').on('click', function(){
    $('#tracking_id').val($(this).data('tid'));
    get_person();
  });
  $('#manage-records').submit(function(e){
    e.preventDefault()
    start_load()
    $.ajax({
      url:'ajax.php?action=save_track',
      data: new FormData($(this)[0]),
      cache: false,
      contentType: false,
      processData: false,
      method: 'POST',
      type: 'POST',
      success:function(resp){
        resp=JSON.parse(resp)
        if(resp.status==1){
          alert_toast("Data successfully saved",'success')
          setTimeout(function(){
            location.reload()
          },800)
        }
      }
    })
  })
  $('#tracking_id').on('keypress',function(e){
    if(e.which == 13){
      e.preventDefault();
      get_person()
    }
  })
  $('#check').on('click',function(e){
    get_person()
  })
  function get_person(){
    start_load()
    $.ajax({
      url:'ajax.php?action=get_pdetails',
      method:"POST",
      data:{tracking_id : $('#tracking_id').val()},
      success:function(resp){
        if(resp){
          resp = JSON.parse(resp)
          if(resp.status == 1){
            $('#name').html(resp.name)
            $('#address').html(resp.caddress || resp.address)
            $('[name="person_id"]').val(resp.id)
            $('#details').show()
            end_load()
          }else if(resp.status == 2){
            alert_toast("Unknown tracking id.",'danger');
            end_load();
          }
        }
      }
    })
  }
</script>
