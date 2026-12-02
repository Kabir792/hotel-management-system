<?php
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/config/brand.php';
$username = htmlspecialchars($_SESSION['user']['username'], ENT_QUOTES, 'UTF-8');
$avatarInitial = strtoupper(substr($username, 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Suite & Room Management — <?php echo htmlspecialchars($HOTEL_NAME); ?></title>
  <link rel="stylesheet" href="css/style.css" />
</head>
<body>
  <div id="toastContainer" class="toast-container"></div>

  <!-- Top Navigation -->
  <nav class="navbar">
    <a href="dashboard.php" class="brand-wrapper">
      <div class="brand-logo"><?php echo $HOTEL_ICON; ?></div>
      <div class="brand-text">
        <h1><?php echo htmlspecialchars($HOTEL_NAME); ?></h1>
        <p><?php echo htmlspecialchars($HOTEL_TAGLINE); ?></p>
      </div>
    </a>

    <div class="nav-right">
      <div class="user-pill">
        <div class="user-avatar" id="avatarInitial"><?php echo $avatarInitial; ?></div>
        <div>
          <span style="font-size: 10.5px; color: var(--slate-500); display: block; line-height: 1.1;">Staff Member</span>
          <strong id="navUsername"><?php echo $username; ?></strong>
        </div>
      </div>
      <button id="logoutBtn" class="btn btn-outline btn-sm">
        <span>🚪 Sign Out</span>
      </button>
    </div>
  </nav>

  <div class="container">
    <!-- Luxury Hero Banner -->
    <div class="hero-banner">
      <div class="hero-content">
        <div class="hero-eyebrow">
          <span>✨ Live Operations Overview</span>
        </div>
        <h2>Suite Inventory & Availability</h2>
        <p>Manage luxury rooms, nightly pricing, floor assignments, and real-time guest readiness across all branches.</p>
      </div>
      <div class="hero-actions">
        <button id="refreshBtn" class="btn btn-glass" title="Refresh room inventory">
          <span id="refreshIcon">↻</span>
          <span>Refresh</span>
        </button>
        <button id="openAddModalBtn" class="btn btn-gold">
          <span>+ Add New Room</span>
        </button>
      </div>
    </div>

    <!-- Statistics Cards -->
    <div class="stats-grid">
      <div class="stat-card card-total">
        <div class="stat-info">
          <div class="stat-label">Total Rooms</div>
          <div class="stat-value" id="statTotal">-</div>
          <div class="stat-sub">Across all branches</div>
        </div>
        <div class="stat-icon bg-blue">🚪</div>
      </div>

      <div class="stat-card card-avail">
        <div class="stat-info">
          <div class="stat-label">Ready for Check-In</div>
          <div class="stat-value" id="statAvailable">-</div>
          <div class="stat-sub">Available immediately</div>
        </div>
        <div class="stat-icon bg-green">✨</div>
      </div>

      <div class="stat-card card-occup">
        <div class="stat-info">
          <div class="stat-label">Occupied / Reserved</div>
          <div class="stat-value" id="statOccupied">-</div>
          <div class="stat-sub" id="statOccupancyRate">Occupancy rate: -</div>
        </div>
        <div class="stat-icon bg-rose">🛌</div>
      </div>

      <div class="stat-card card-rate">
        <div class="stat-info">
          <div class="stat-label">Average Nightly Rate</div>
          <div class="stat-value" id="statAvgRate">-</div>
          <div class="stat-sub">Standardized BDT tariff</div>
        </div>
        <div class="stat-icon bg-gold">৳</div>
      </div>
    </div>

    <!-- Controls Bar -->
    <div class="controls-card">
      <div class="search-box">
        <span class="search-icon">🔍</span>
        <input
          type="text"
          id="searchInput"
          placeholder="Search room number, suite type, or city..."
          autocomplete="off"
        />
        <button id="clearSearchBtn" class="clear-btn" title="Clear search">&times;</button>
      </div>

      <select id="branchFilter" class="branch-select" title="Filter by hotel branch">
        <option value="All">All Branches</option>
      </select>

      <div class="filter-pills">
        <button class="filter-pill active" data-status="All">All (<span id="countAll">0</span>)</button>
        <button class="filter-pill" data-status="Available">Available (<span id="countAvail">0</span>)</button>
        <button class="filter-pill" data-status="OccupiedGroup">Occupied (<span id="countOccup">0</span>)</button>
        <button class="filter-pill" data-status="Maintenance">Maintenance (<span id="countMaint">0</span>)</button>
      </div>

      <div class="view-toggle">
        <button id="viewGridBtn" class="view-btn active" title="Switch to Card Grid View">
          <span>⊞ Grid</span>
        </button>
        <button id="viewTableBtn" class="view-btn" title="Switch to Tabular View">
          <span>☷ Table</span>
        </button>
      </div>
    </div>

    <!-- Room Cards Grid -->
    <div id="gridContainer" class="room-grid"></div>

    <!-- Room Data Table -->
    <div id="tableContainer" class="table-card" style="display: none;">
      <div class="table-responsive">
        <table class="luxury-table">
          <thead>
            <tr>
              <th style="width: 80px;">ID</th>
              <th>Hotel Branch</th>
              <th>Room No</th>
              <th>Suite Type</th>
              <th>Floor</th>
              <th>Capacity</th>
              <th>Nightly Rate</th>
              <th>Status</th>
              <th style="text-align: center; width: 220px;">Actions</th>
            </tr>
          </thead>
          <tbody id="tableBody"></tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Add / Edit Room Modal -->
  <div id="roomModal" class="modal-overlay">
    <div class="modal-card">
      <div class="modal-header">
        <div>
          <h3 id="modalTitle">Add New Room</h3>
          <p id="modalSubtitle">Enter room specifications and tariff details</p>
        </div>
        <button id="modalCloseBtn" class="modal-close-btn">&times;</button>
      </div>

      <form id="roomForm">
        <input type="hidden" id="editRoomId" value="" />
        <div class="modal-body">
          <div class="form-group">
            <label for="hotelId">Hotel Branch *</label>
            <select id="hotelId" class="form-control" required>
              <option value="1">Grand Hotel (Dhaka)</option>
            </select>
          </div>

          <div class="form-grid">
            <div class="form-group">
              <label for="roomNumber">Room Number *</label>
              <input
                type="text"
                id="roomNumber"
                class="form-control"
                placeholder="e.g. 201A"
                required
                maxlength="10"
              />
            </div>

            <div class="form-group">
              <label for="roomType">Suite Type *</label>
              <select id="roomType" class="form-control" required>
                <option value="Standard">Standard</option>
                <option value="Deluxe">Deluxe</option>
                <option value="Suite">Suite</option>
                <option value="Executive Suite">Executive Suite</option>
                <option value="Presidential">Presidential</option>
              </select>
            </div>
          </div>

          <div class="form-grid">
            <div class="form-group">
              <label for="floorNumber">Floor Number *</label>
              <input
                type="number"
                id="floorNumber"
                class="form-control"
                placeholder="1 - 50"
                min="1"
                max="50"
                required
              />
            </div>

            <div class="form-group">
              <label for="capacity">Guest Capacity (Persons) *</label>
              <input
                type="number"
                id="capacity"
                class="form-control"
                placeholder="1 - 10"
                min="1"
                max="10"
                required
              />
            </div>
          </div>

          <div class="form-grid">
            <div class="form-group">
              <label for="nightlyRate">Nightly Rate (BDT ৳) *</label>
              <input
                type="number"
                id="nightlyRate"
                class="form-control"
                placeholder="e.g. 7500"
                min="0"
                step="100"
                required
              />
            </div>

            <div class="form-group">
              <label for="availabilityStatus">Availability Status *</label>
              <select id="availabilityStatus" class="form-control" required>
                <option value="Available">Available</option>
                <option value="Occupied">Occupied</option>
                <option value="Unavailable">Unavailable</option>
                <option value="Maintenance">Maintenance</option>
              </select>
            </div>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" id="modalCancelBtn" class="btn btn-outline">Cancel</button>
          <button type="submit" id="saveRoomBtn" class="btn btn-primary">
            <span id="saveBtnText">Save Room Record</span>
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- Custom Delete Confirmation Modal -->
  <div id="deleteModal" class="modal-overlay">
    <div class="modal-card" style="max-width: 440px;">
      <div class="modal-header" style="background: linear-gradient(135deg, #881337, #4c0519);">
        <div>
          <h3>Confirm Room Removal</h3>
          <p>This action cannot be undone</p>
        </div>
        <button id="deleteModalClose" class="modal-close-btn">&times;</button>
      </div>
      <div class="modal-body" style="padding: 26px; text-align: center;">
        <div style="font-size: 42px; margin-bottom: 12px;">⚠️</div>
        <p style="font-size: 15px; color: var(--slate-700);">
          Are you sure you want to permanently remove <strong id="deleteRoomNumText">Room</strong>?
        </p>
        <p style="font-size: 12.5px; color: var(--slate-500); margin-top: 6px;">
          Rooms currently linked to guest reservations are protected against accidental removal.
        </p>
      </div>
      <div class="modal-footer" style="justify-content: center; gap: 14px;">
        <button type="button" id="cancelDeleteBtn" class="btn btn-outline" style="min-width: 120px;">Cancel</button>
        <button type="button" id="confirmDeleteBtn" class="btn btn-gold" style="background: var(--rose-600); min-width: 140px;">
          <span>🗑️ Yes, Delete</span>
        </button>
      </div>
    </div>
  </div>

  <script src="js/app.js"></script>
</body>
</html>
