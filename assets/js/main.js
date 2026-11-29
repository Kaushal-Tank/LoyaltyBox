// LoyaltyBox - basic UI interactions only (no backend, nothing is saved)

function showToast(message) {
  var toast = document.getElementById('toast');
  if (!toast) return;
  toast.textContent = message;
  toast.classList.add('show');
  setTimeout(function () { toast.classList.remove('show'); }, 2800);
}

function openModal(id, button) {
  var modal = document.getElementById(id);
  if (!modal) return;
  var form = modal.querySelector('form');
  if (form) form.reset();

  // Fill fields/text using the button's data-* attributes
  if (button) {
    for (var key in button.dataset) {
      var value = button.dataset[key];
      var input = modal.querySelector('[name="' + key + '"]');
      if (input) input.value = value;
      var field = modal.querySelector('[data-field="' + key + '"]');
      if (field) field.textContent = value;
    }
    var title = modal.querySelector('.modal-title');
    if (title && button.dataset.title) title.textContent = button.dataset.title;
  }
  modal.classList.add('show');
}

function closeModals() {
  var modals = document.querySelectorAll('.modal');
  for (var i = 0; i < modals.length; i++) modals[i].classList.remove('show');
}

// Search box + filter dropdown for tables
function applyTableFilter(tableId) {
  var table = document.getElementById(tableId);
  if (!table) return;
  var searchBox = document.querySelector('[data-table-search="' + tableId + '"]');
  var filterBox = document.querySelector('[data-table-filter="' + tableId + '"]');
  var text = searchBox ? searchBox.value.toLowerCase() : '';
  var filter = filterBox ? filterBox.value : 'all';
  var rows = table.querySelectorAll('tbody tr');
  for (var i = 0; i < rows.length; i++) {
    var matchText = rows[i].textContent.toLowerCase().indexOf(text) !== -1;
    var matchFilter = filter === 'all' || rows[i].dataset.filter === filter;
    rows[i].style.display = (matchText && matchFilter) ? '' : 'none';
  }
}

document.addEventListener('DOMContentLoaded', function () {

  // Mobile sidebar
  var sidebar = document.querySelector('.sidebar');
  var overlay = document.querySelector('.overlay');
  var menuBtn = document.querySelector('.menu-btn');
  function toggleSidebar() {
    sidebar.classList.toggle('open');
    overlay.classList.toggle('show');
  }
  if (menuBtn && sidebar) menuBtn.addEventListener('click', toggleSidebar);
  if (overlay) overlay.addEventListener('click', toggleSidebar);

  // Click handling for modals, toasts, confirms and password eye
  document.addEventListener('click', function (e) {
    var openBtn = e.target.closest('[data-open-modal]');
    if (openBtn) { openModal(openBtn.dataset.openModal, openBtn); return; }

    if (e.target.closest('[data-close-modal]') || e.target.classList.contains('modal')) {
      closeModals(); return;
    }

    var toastBtn = e.target.closest('[data-toast]');
    if (toastBtn) {
      var ok = true;
      if (toastBtn.dataset.confirm) ok = confirm(toastBtn.dataset.confirm);
      if (ok) showToast(toastBtn.dataset.toast);
      return;
    }

    var eye = e.target.closest('.toggle-pass');
    if (eye) {
      var field = eye.previousElementSibling;
      field.type = field.type === 'password' ? 'text' : 'password';
    }
  });

  // Search and filter for tables
  var searchBoxes = document.querySelectorAll('[data-table-search]');
  for (var i = 0; i < searchBoxes.length; i++) {
    searchBoxes[i].addEventListener('input', function () { applyTableFilter(this.dataset.tableSearch); });
  }
  var filterBoxes = document.querySelectorAll('[data-table-filter]');
  for (var j = 0; j < filterBoxes.length; j++) {
    filterBoxes[j].addEventListener('change', function () { applyTableFilter(this.dataset.tableFilter); });
  }

  // Forms that only show a preview message (nothing is submitted)
  var demoForms = document.querySelectorAll('form[data-demo]');
  for (var k = 0; k < demoForms.length; k++) {
    demoForms[k].addEventListener('submit', function (e) {
      e.preventDefault();
      showToast(this.dataset.demo);
      closeModals();
    });
  }

  // Customer + admin profile: edit / cancel
  var editBtn = document.getElementById('editProfileBtn');
  var cancelBtn = document.getElementById('cancelEditBtn');
  var profileForm = document.getElementById('profileForm');
  if (editBtn && profileForm) {
    var fields = profileForm.querySelector('fieldset');
    var actions = document.getElementById('profileActions');
    editBtn.addEventListener('click', function () {
      fields.disabled = false; actions.classList.remove('hidden'); editBtn.classList.add('hidden');
    });
    cancelBtn.addEventListener('click', function () {
      profileForm.reset(); fields.disabled = true; actions.classList.add('hidden'); editBtn.classList.remove('hidden');
    });
  }
});
