<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>FXLink</title>
  <!-- Add your CSS and JS links here -->
</head>
<body>

<header class="site-header">
  <div class="wrap">
    <a class="brand" href="index.php">FXLink</a>
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm sticky-top">
      <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="index.php">
          <div style="width:32px;height:32px;border-radius:6px;background:linear-gradient(135deg,#4f46e5,#8b5cf6);margin-right:10px"></div>
          <span class="fw-bold">FXLink</span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain" aria-controls="navMain" aria-expanded="false" aria-label="Toggle navigation">
          <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navMain">
          <ul class="navbar-nav me-auto mb-2 mb-lg-0">
            <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
            <li class="nav-item"><a class="nav-link" href="index.php#bureauList">Bureaus</a></li>
            <li class="nav-item"><a class="nav-link" href="exchange.php">Exchange</a></li>
          </ul>

          <form class="d-flex align-items-center me-3" onsubmit="event.preventDefault(); window.applyAdvancedFilters(true);">
            <input id="navSearch" class="form-control form-control-sm me-2" placeholder="Search bureaus..." aria-label="Search">
            <div class="dropdown me-2">
              <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" id="advancedFiltersBtn" data-bs-toggle="dropdown" aria-expanded="false">
                Advanced
              </button>
              <div class="dropdown-menu dropdown-menu-end p-3" style="min-width:260px;">
                <div class="mb-2">
                  <label class="form-label small mb-1">Rate between</label>
                  <div class="d-flex gap-2">
                    <input id="minRate" type="number" step="0.01" class="form-control form-control-sm" placeholder="Min">
                    <input id="maxRate" type="number" step="0.01" class="form-control form-control-sm" placeholder="Max">
                  </div>
                </div>
                <div class="form-check mb-1">
                  <input id="feeFree" class="form-check-input" type="checkbox">
                  <label class="form-check-label small" for="feeFree">Fee free only</label>
                </div>
                <div class="form-check mb-2">
                  <input id="fastPickup" class="form-check-input" type="checkbox">
                  <label class="form-check-label small" for="fastPickup">Fast pickup only</label>
                </div>
                <div class="d-flex justify-content-end gap-2">
                  <button type="button" class="btn btn-sm btn-secondary" onclick="window.clearAdvancedFilters()">Reset</button>
                  <button type="submit" class="btn btn-sm btn-primary">Apply</button>
                </div>
              </div>
            </div>

            <button class="btn btn-sm btn-outline-primary" type="button" onclick="window.applyAdvancedFilters(true)" aria-label="Search"><i class="fa fa-search"></i></button>
          </form>

          <div class="d-flex align-items-center">
            <select id="currencySelect" class="form-select form-select-sm me-2" title="Display currency">
              <option value="USD">USD</option>
              <option value="EUR">EUR</option>
              <option value="KES" selected>KES</option>
            </select>

            <button id="themeToggle" class="btn btn-sm btn-light me-2" title="Toggle theme" aria-pressed="false">
              <i id="themeIcon" class="fa fa-sun"></i>
            </button>

            <div class="dropdown">
              <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">Account</button>
              <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="admin.php">Admin</a></li>
                <li><a class="dropdown-item" href="#">Login (demo)</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="mailto:contact@example.com">Contact</a></li>
              </ul>
            </div>
          </div>
        </div>
      </div>
    </nav>
  </div>
</header>

<!-- Add your page content here -->

</body>
</html>
