// HOTEL MANAGEMENT DASHBOARD CONTROLLER

let allRooms = [];
let allHotels = [];
let activeFilter = 'All';
let activeBranch = 'All';
let currentView = 'grid';
let pendingDeleteId = null;

document.addEventListener('DOMContentLoaded', async () => {
  await verifySession();
  setupEventListeners();
  await fetchRooms();
});

async function verifySession() {
  try {
    const res = await fetch('api/me.php');
    if (!res.ok) {
      window.location.replace('login.php');
      return;
    }
    const data = await res.json();
    if (data.success && data.user) {
      const username = data.user.username;
      document.getElementById('navUsername').textContent = username;
      document.getElementById('avatarInitial').textContent = username.charAt(0).toUpperCase();
    }
  } catch (err) {
    window.location.replace('login.php');
  }
}

async function fetchRooms() {
  const refreshIcon = document.getElementById('refreshIcon');
  if (refreshIcon) refreshIcon.style.transform = 'rotate(360deg)';

  try {
    const res = await fetch('api/rooms.php');
    if (res.status === 401) {
      window.location.replace('login.php');
      return;
    }
    const data = await res.json();
    if (data.success) {
      allRooms = data.rooms || [];
      allHotels = data.hotels || [];
      populateHotelDropdowns(allHotels);
      renderStats(data.stats);
      applyFilterAndSearch();
    } else {
      showToast('Error', data.error || 'Failed to load room inventory', 'error');
    }
  } catch (err) {
    showToast('Connection Error', 'Could not reach the hotel server', 'error');
  } finally {
    if (refreshIcon) {
      setTimeout(() => { refreshIcon.style.transform = 'none'; }, 300);
    }
  }
}

function populateHotelDropdowns(hotels) {
  const modalSel = document.getElementById('hotelId');
  const filterSel = document.getElementById('branchFilter');
  if (!hotels.length) return;

  if (modalSel) {
    const curr = modalSel.value;
    modalSel.innerHTML = hotels.map(h =>
      `<option value="${h.hotel_id}">${escapeHtml(h.hotel_name)} (${escapeHtml(h.city)})</option>`
    ).join('');
    if (curr && hotels.some(h => String(h.hotel_id) === String(curr))) {
      modalSel.value = curr;
    }
  }

  if (filterSel) {
    const currF = filterSel.value;
    filterSel.innerHTML = `<option value="All">All Branches</option>` + hotels.map(h =>
      `<option value="${h.hotel_id}">${escapeHtml(h.hotel_name)} • ${escapeHtml(h.city)}</option>`
    ).join('');
    if (currF) filterSel.value = currF;
  }
}

function renderStats(stats) {
  if (!stats) return;
  const total = stats.total || 0;
  const occupied = stats.occupied || 0;
  const occPct = total > 0 ? Math.round((occupied / total) * 100) : 0;

  document.getElementById('statTotal').textContent = total;
  document.getElementById('statAvailable').textContent = stats.available || 0;
  document.getElementById('statOccupied').textContent = occupied;
  document.getElementById('statOccupancyRate').textContent = `Occupancy rate: ${occPct}%`;

  const avg = Number(stats.avgRate || 0);
  document.getElementById('statAvgRate').textContent = '৳ ' + avg.toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 0 });

  document.getElementById('countAll').textContent = total;
  document.getElementById('countAvail').textContent = stats.available || 0;
  document.getElementById('countOccup').textContent = occupied;
  document.getElementById('countMaint').textContent = stats.maintenance || 0;
}

function applyFilterAndSearch() {
  const searchTerm = document.getElementById('searchInput').value.trim().toLowerCase();

  const filtered = allRooms.filter(room => {
    let matchesStatus = false;
    if (activeFilter === 'All') matchesStatus = true;
    else if (activeFilter === 'OccupiedGroup') {
      matchesStatus = room.availability_status === 'Occupied' || room.availability_status === 'Unavailable';
    } else {
      matchesStatus = room.availability_status === activeFilter;
    }

    const matchesBranch = activeBranch === 'All' || String(room.hotel_id) === String(activeBranch);

    const matchesSearch = !searchTerm ||
      room.room_number.toLowerCase().includes(searchTerm) ||
      room.room_type.toLowerCase().includes(searchTerm) ||
      (room.hotel_name && room.hotel_name.toLowerCase().includes(searchTerm)) ||
      (room.city && room.city.toLowerCase().includes(searchTerm));

    return matchesStatus && matchesBranch && matchesSearch;
  });

  if (currentView === 'grid') {
    renderGridView(filtered);
  } else {
    renderTableView(filtered);
  }
}

function getStatusBadgeClass(status) {
  if (status === 'Occupied' || status === 'Unavailable') return 'badge-occupied';
  if (status === 'Maintenance') return 'badge-maintenance';
  return 'badge-available';
}

function getTierClass(roomType) {
  const t = (roomType || '').toLowerCase();
  if (t.includes('presidential')) return 'tier-presidential';
  if (t.includes('executive')) return 'tier-executive';
  if (t.includes('suite')) return 'tier-suite';
  if (t.includes('deluxe')) return 'tier-deluxe';
  return 'tier-standard';
}

function renderGridView(rooms) {
  const container = document.getElementById('gridContainer');
  if (!rooms || rooms.length === 0) {
    container.innerHTML = `
      <div class="empty-state" style="grid-column: 1 / -1;">
        <div class="icon">🔍</div>
        <h4>No Room Records Found</h4>
        <p>Try adjusting your search criteria, branch filter, or status filter.</p>
      </div>
    `;
    return;
  }

  container.innerHTML = rooms.map(room => {
    const badgeClass = getStatusBadgeClass(room.availability_status);
    const tierClass = getTierClass(room.room_type);
    const citySuffix = room.city ? ` • ${escapeHtml(room.city)}` : '';

    return `
      <div class="room-card ${tierClass}" id="card-${room.room_id}">
        <div>
          <div class="room-card-header">
            <div>
              <div class="room-num-badge">Room ${escapeHtml(room.room_number)}</div>
              <div class="room-type-tag">✨ ${escapeHtml(room.room_type)}</div>
              <div class="room-branch-pill">📍 ${escapeHtml(room.hotel_name)}${citySuffix}</div>
            </div>
            <span class="badge-status ${badgeClass}">${escapeHtml(room.availability_status)}</span>
          </div>

          <div class="room-details-chips">
            <span class="chip">🏢 Floor ${room.floor_number}</span>
            <span class="chip">👥 Max ${room.capacity} Guests</span>
            <span class="chip">🔑 #${room.room_id}</span>
          </div>
        </div>

        <div>
          <div class="room-price-row">
            <div>
              <div class="price-label">Nightly Tariff</div>
              <div class="price-val">৳ ${Number(room.nightly_rate).toLocaleString('en-US', { minimumFractionDigits: 2 })}</div>
            </div>
            <div class="price-period">per night</div>
          </div>

          <div class="room-card-actions">
            <button class="btn btn-outline btn-sm" onclick="openEditModal(${room.room_id})" title="Edit room details">
              ✏️ Edit
            </button>
            <button class="btn btn-outline btn-sm" onclick="cycleStatus(${room.room_id}, '${escapeHtml(room.availability_status)}')" title="Quick toggle availability status">
              🔄 Status
            </button>
            <button class="btn btn-danger-outline btn-sm btn-icon-only" onclick="promptDelete(${room.room_id}, '${escapeHtml(room.room_number)}')" title="Remove room">
              🗑️
            </button>
          </div>
        </div>
      </div>
    `;
  }).join('');
}

function renderTableView(rooms) {
  const tbody = document.getElementById('tableBody');
  if (!rooms || rooms.length === 0) {
    tbody.innerHTML = `
      <tr>
        <td colspan="9" style="text-align: center; padding: 50px 20px;">
          <div class="empty-state">
            <div class="icon">🔍</div>
            <h4>No Matching Rooms Found</h4>
            <p>Try clearing your search query or switching filters.</p>
          </div>
        </td>
      </tr>
    `;
    return;
  }

  tbody.innerHTML = rooms.map(room => {
    const badgeClass = getStatusBadgeClass(room.availability_status);
    const branchText = room.city ? `${escapeHtml(room.hotel_name)} (${escapeHtml(room.city)})` : escapeHtml(room.hotel_name);

    return `
      <tr>
        <td><strong>#${room.room_id}</strong></td>
        <td>${branchText}</td>
        <td>
          <strong style="color: var(--primary-900); font-size: 15px;">
            ${escapeHtml(room.room_number)}
          </strong>
        </td>
        <td><strong>${escapeHtml(room.room_type)}</strong></td>
        <td>Floor ${room.floor_number}</td>
        <td>${room.capacity} Person(s)</td>
        <td><strong style="color: var(--primary-700);">৳ ${Number(room.nightly_rate).toLocaleString('en-US', { minimumFractionDigits: 2 })}</strong></td>
        <td>
          <span class="badge-status ${badgeClass}">${escapeHtml(room.availability_status)}</span>
        </td>
        <td style="text-align: center;">
          <div style="display: flex; gap: 6px; justify-content: center;">
            <button class="btn btn-outline btn-sm" onclick="openEditModal(${room.room_id})" title="Edit Room">
              ✏️ Edit
            </button>
            <button class="btn btn-outline btn-sm" onclick="cycleStatus(${room.room_id}, '${escapeHtml(room.availability_status)}')" title="Toggle Status">
              🔄
            </button>
            <button class="btn btn-danger-outline btn-sm" onclick="promptDelete(${room.room_id}, '${escapeHtml(room.room_number)}')" title="Delete Room">
              🗑️
            </button>
          </div>
        </td>
      </tr>
    `;
  }).join('');
}

async function cycleStatus(roomId, currentStatus) {
  const nextStatusMap = {
    'Available': 'Occupied',
    'Occupied': 'Maintenance',
    'Unavailable': 'Available',
    'Maintenance': 'Available'
  };
  const newStatus = nextStatusMap[currentStatus] || 'Available';

  try {
    const res = await fetch(`api/rooms.php?id=${roomId}`, {
      method: 'PATCH',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ availability_status: newStatus })
    });
    const data = await res.json();
    if (data.success) {
      showToast('Status Updated', data.message || `Room marked as ${newStatus}`, 'success');
      await fetchRooms();
    } else {
      showToast('Error', data.error || 'Failed to update status', 'error');
    }
  } catch (err) {
    showToast('Error', 'Network error updating room status', 'error');
  }
}

function openAddModal() {
  document.getElementById('modalTitle').textContent = 'Add New Suite or Room';
  document.getElementById('modalSubtitle').textContent = 'Enter room specifications, branch, and nightly tariff';
  document.getElementById('saveBtnText').textContent = 'Save Room';
  document.getElementById('editRoomId').value = '';
  document.getElementById('roomForm').reset();
  if (allHotels.length) document.getElementById('hotelId').value = allHotels[0].hotel_id;
  document.getElementById('roomModal').classList.add('active');
  setTimeout(() => document.getElementById('roomNumber').focus(), 100);
}

function openEditModal(roomId) {
  const room = allRooms.find(r => r.room_id === roomId);
  if (!room) return;

  document.getElementById('modalTitle').textContent = `Edit Room ${room.room_number}`;
  document.getElementById('modalSubtitle').textContent = `Update details and pricing for Room #${room.room_id}`;
  document.getElementById('saveBtnText').textContent = 'Update Room';
  document.getElementById('editRoomId').value = room.room_id;
  document.getElementById('hotelId').value = room.hotel_id;
  document.getElementById('roomNumber').value = room.room_number;
  document.getElementById('roomType').value = room.room_type;
  document.getElementById('floorNumber').value = room.floor_number;
  document.getElementById('capacity').value = room.capacity;
  document.getElementById('nightlyRate').value = room.nightly_rate;
  document.getElementById('availabilityStatus').value = room.availability_status;

  document.getElementById('roomModal').classList.add('active');
}

function closeRoomModal() {
  document.getElementById('roomModal').classList.remove('active');
}

async function handleRoomFormSubmit(e) {
  e.preventDefault();
  const saveBtn = document.getElementById('saveRoomBtn');
  const btnText = document.getElementById('saveBtnText');
  const editId = document.getElementById('editRoomId').value;
  const isEdit = Boolean(editId);

  const payload = {
    hotel_id: parseInt(document.getElementById('hotelId').value, 10),
    room_number: document.getElementById('roomNumber').value.trim().toUpperCase(),
    room_type: document.getElementById('roomType').value,
    floor_number: parseInt(document.getElementById('floorNumber').value, 10),
    capacity: parseInt(document.getElementById('capacity').value, 10),
    nightly_rate: parseFloat(document.getElementById('nightlyRate').value),
    availability_status: document.getElementById('availabilityStatus').value
  };

  saveBtn.disabled = true;
  btnText.textContent = isEdit ? 'Updating...' : 'Saving...';

  try {
    const url = isEdit ? `api/rooms.php?id=${editId}` : 'api/rooms.php';
    const method = isEdit ? 'PUT' : 'POST';

    const res = await fetch(url, {
      method,
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const data = await res.json();

    if (data.success) {
      closeRoomModal();
      showToast('Success', data.message, 'success');
      await fetchRooms();
    } else {
      showToast('Error', data.error || 'Failed to save room', 'error');
    }
  } catch (err) {
    showToast('Error', 'Server or network error', 'error');
  } finally {
    saveBtn.disabled = false;
    btnText.textContent = isEdit ? 'Update Room' : 'Save Room';
  }
}

function promptDelete(roomId, roomNumber) {
  pendingDeleteId = roomId;
  document.getElementById('deleteRoomNumText').textContent = `Room ${roomNumber} (#${roomId})`;
  document.getElementById('deleteModal').classList.add('active');
}

function closeDeleteModal() {
  pendingDeleteId = null;
  document.getElementById('deleteModal').classList.remove('active');
}

async function executeDelete() {
  if (!pendingDeleteId) return;
  const confirmBtn = document.getElementById('confirmDeleteBtn');
  confirmBtn.disabled = true;
  confirmBtn.textContent = 'Removing...';

  try {
    const res = await fetch(`api/rooms.php?id=${pendingDeleteId}`, { method: 'DELETE' });
    const data = await res.json();
    if (data.success) {
      closeDeleteModal();
      showToast('Removed', data.message || 'Room record deleted.', 'success');
      await fetchRooms();
    } else {
      closeDeleteModal();
      showToast('Notice', data.error || 'Could not remove room.', 'error');
    }
  } catch (err) {
    showToast('Error', 'Network error deleting room', 'error');
  } finally {
    confirmBtn.disabled = false;
    confirmBtn.innerHTML = '<span>🗑️ Yes, Delete</span>';
  }
}

function showToast(title, message, type = 'info') {
  const container = document.getElementById('toastContainer');
  const toast = document.createElement('div');
  toast.className = `toast toast-${type}`;

  const iconMap = { success: '✅', error: '❌', info: 'ℹ️' };

  toast.innerHTML = `
    <div class="toast-icon">${iconMap[type] || 'ℹ️'}</div>
    <div class="toast-content">
      <div class="toast-title">${escapeHtml(title)}</div>
      <div class="toast-msg">${escapeHtml(message)}</div>
    </div>
  `;

  container.appendChild(toast);
  requestAnimationFrame(() => toast.classList.add('show'));
  setTimeout(() => {
    toast.classList.remove('show');
    setTimeout(() => toast.remove(), 300);
  }, 4200);
}

function setupEventListeners() {
  document.getElementById('openAddModalBtn').addEventListener('click', openAddModal);
  document.getElementById('modalCloseBtn').addEventListener('click', closeRoomModal);
  document.getElementById('modalCancelBtn').addEventListener('click', closeRoomModal);

  document.getElementById('roomForm').addEventListener('submit', handleRoomFormSubmit);

  document.getElementById('deleteModalClose').addEventListener('click', closeDeleteModal);
  document.getElementById('cancelDeleteBtn').addEventListener('click', closeDeleteModal);
  document.getElementById('confirmDeleteBtn').addEventListener('click', executeDelete);

  document.getElementById('roomModal').addEventListener('click', (e) => {
    if (e.target.id === 'roomModal') closeRoomModal();
  });
  document.getElementById('deleteModal').addEventListener('click', (e) => {
    if (e.target.id === 'deleteModal') closeDeleteModal();
  });

  document.getElementById('refreshBtn').addEventListener('click', fetchRooms);

  const searchInput = document.getElementById('searchInput');
  const clearSearchBtn = document.getElementById('clearSearchBtn');

  searchInput.addEventListener('input', () => {
    clearSearchBtn.style.display = searchInput.value ? 'block' : 'none';
    applyFilterAndSearch();
  });

  clearSearchBtn.addEventListener('click', () => {
    searchInput.value = '';
    clearSearchBtn.style.display = 'none';
    searchInput.focus();
    applyFilterAndSearch();
  });

  document.getElementById('branchFilter').addEventListener('change', (e) => {
    activeBranch = e.target.value;
    applyFilterAndSearch();
  });

  document.querySelectorAll('.filter-pill').forEach(pill => {
    pill.addEventListener('click', () => {
      document.querySelectorAll('.filter-pill').forEach(p => p.classList.remove('active'));
      pill.classList.add('active');
      activeFilter = pill.getAttribute('data-status');
      applyFilterAndSearch();
    });
  });

  const viewGridBtn = document.getElementById('viewGridBtn');
  const viewTableBtn = document.getElementById('viewTableBtn');
  const gridContainer = document.getElementById('gridContainer');
  const tableContainer = document.getElementById('tableContainer');

  viewGridBtn.addEventListener('click', () => {
    viewGridBtn.classList.add('active');
    viewTableBtn.classList.remove('active');
    currentView = 'grid';
    gridContainer.style.display = 'grid';
    tableContainer.style.display = 'none';
    applyFilterAndSearch();
  });

  viewTableBtn.addEventListener('click', () => {
    viewTableBtn.classList.add('active');
    viewGridBtn.classList.remove('active');
    currentView = 'table';
    gridContainer.style.display = 'none';
    tableContainer.style.display = 'block';
    applyFilterAndSearch();
  });

  document.getElementById('logoutBtn').addEventListener('click', async () => {
    try {
      await fetch('api/logout.php', { method: 'POST' });
    } finally {
      window.location.replace('login.php');
    }
  });

  window.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      closeRoomModal();
      closeDeleteModal();
    }
  });
}

function escapeHtml(str) {
  if (typeof str !== 'string') return str;
  return str.replace(/[&<>'"]/g, tag => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    "'": '&#39;',
    '"': '&quot;'
  }[tag] || tag));
}
