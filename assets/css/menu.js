// LEAFORA - Menu page JavaScript (Member 1)
// Handles category tabs, live search and the customisation popup.

document.addEventListener('DOMContentLoaded', function () {

  // ===== 1. Category tabs and search (no page refresh) =====
  var tabs = document.querySelectorAll('.tab-btn');
  var searchBox = document.getElementById('searchBox');
  var cards = document.querySelectorAll('.drink-card');
  var emptyMessage = document.getElementById('emptyMessage');
  var currentSeries = 'all';

  function applyFilters() {
    var term = searchBox.value.trim().toLowerCase();
    var visibleCount = 0;

    cards.forEach(function (card) {
      var matchesSeries = currentSeries === 'all' || card.dataset.series === currentSeries;
      var matchesName = card.dataset.name.indexOf(term) !== -1;
      var show = matchesSeries && matchesName;

      card.style.display = show ? '' : 'none';
      if (show) {
        visibleCount++;
      }
    });

    emptyMessage.hidden = visibleCount !== 0;
  }

  function setActiveTab(series) {
    currentSeries = series;
    tabs.forEach(function (tab) {
      tab.classList.toggle('active', tab.dataset.series === series);
    });
    applyFilters();
  }

  tabs.forEach(function (tab) {
    tab.addEventListener('click', function () {
      setActiveTab(tab.dataset.series);
    });
  });

  searchBox.addEventListener('input', applyFilters);

  // Open the right tab when coming from the homepage (menu.php?series=fruit)
  var seriesParam = new URLSearchParams(window.location.search).get('series');
  if (seriesParam) {
    var tabExists = Array.prototype.some.call(tabs, function (tab) {
      return tab.dataset.series === seriesParam;
    });
    if (tabExists) {
      setActiveTab(seriesParam);
    }
  }

  // ===== 2. Customisation popup =====
  var modal = document.getElementById('customiseModal');
  var modalIcon = document.getElementById('modalIcon');
  var modalTitle = document.getElementById('modalTitle');
  var modalDesc = document.getElementById('modalDesc');
  var modalPrice = document.getElementById('modalPrice');
  var qtyValue = document.getElementById('qtyValue');
  var optionGroups = document.querySelectorAll('.option-group');

  var state = { name: '', basePrice: 0, extra: 0, qty: 1 };

  function updatePrice() {
    var total = (state.basePrice + state.extra) * state.qty;
    modalPrice.textContent = 'RM ' + total.toFixed(2);
    qtyValue.textContent = state.qty;
  }

  function resetOptions() {
    optionGroups.forEach(function (group) {
      group.querySelectorAll('.option-btn').forEach(function (btn) {
        btn.classList.toggle('active', btn.dataset.default === 'true');
      });
    });
    state.extra = 0;
    state.qty = 1;
  }

  function openModal(button) {
    state.name = button.dataset.name;
    state.basePrice = parseFloat(button.dataset.price);

    modalIcon.textContent = button.dataset.icon;
    modalTitle.textContent = button.dataset.name;
    modalDesc.textContent = button.dataset.desc;

    resetOptions();
    updatePrice();

    modal.classList.add('open');
    document.body.style.overflow = 'hidden';

    if (typeof anime !== 'undefined') {
      anime({
        targets: '.modal-box',
        scale: [0.92, 1],
        opacity: [0, 1],
        duration: 250,
        easing: 'easeOutQuad'
      });
    }
  }

  function closeModal() {
    modal.classList.remove('open');
    document.body.style.overflow = '';
  }

  document.querySelectorAll('.customise-btn').forEach(function (button) {
    button.addEventListener('click', function () {
      openModal(button);
    });
  });

  document.getElementById('modalClose').addEventListener('click', closeModal);

  // Close when clicking the dark background
  modal.addEventListener('click', function (event) {
    if (event.target === modal) {
      closeModal();
    }
  });

  // Close with the Escape key
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
      closeModal();
    }
  });

  // Choose size, sugar and ice (one active option per group)
  optionGroups.forEach(function (group) {
    group.querySelectorAll('.option-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        group.querySelectorAll('.option-btn').forEach(function (other) {
          other.classList.remove('active');
        });
        btn.classList.add('active');

        // Only the size group changes the price
        if (group.id === 'sizeGroup') {
          state.extra = parseFloat(btn.dataset.extra);
          updatePrice();
        }
      });
    });
  });

  // Quantity buttons
  document.getElementById('qtyMinus').addEventListener('click', function () {
    if (state.qty > 1) {
      state.qty--;
      updatePrice();
    }
  });

  document.getElementById('qtyPlus').addEventListener('click', function () {
    if (state.qty < 20) {
      state.qty++;
      updatePrice();
    }
  });

  // ===== 3. Add to cart (demo only, Member 3 will connect the real cart) =====
  var toast = document.getElementById('toast');
  var toastTimer;

  function showToast(message) {
    toast.textContent = message;
    toast.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () {
      toast.classList.remove('show');
    }, 2500);
  }

  document.getElementById('addToCartBtn').addEventListener('click', function () {
    var badge = document.getElementById('cartBadge');
    var current = parseInt(badge.textContent, 10) || 0;

    if (typeof updateCartBadge === 'function') {
      updateCartBadge(current + state.qty);
    }

    closeModal();
    showToast(state.qty + ' x ' + state.name + ' added to cart');
  });
});