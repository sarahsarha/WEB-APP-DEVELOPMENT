// LEAFORA - Global JavaScript (Member 1)

document.addEventListener('DOMContentLoaded', function () {

  // 1. Mobile menu: show/hide the navigation links
  var navToggle = document.getElementById('navToggle');
  var navLinks = document.getElementById('navLinks');

  if (navToggle && navLinks) {
    navToggle.addEventListener('click', function () {
      navLinks.classList.toggle('open');
    });
  }

  // 2. Fade-in animation for every element with the class "animate-in"
  var animatedItems = document.querySelectorAll('.animate-in');

  if (animatedItems.length > 0) {
    if (typeof anime !== 'undefined') {
      anime({
        targets: '.animate-in',
        opacity: [0, 1],
        translateY: [20, 0],
        duration: 800,
        delay: anime.stagger(150),
        easing: 'easeOutQuad'
      });
    } else {
      // Fallback: if anime.js fails to load, just show the elements
      animatedItems.forEach(function (item) {
        item.style.opacity = 1;
      });
    }
  }
});

// 3. Update the cart badge with a small "pop" animation.
// Member 3 can call updateCartBadge(newCount) after adding an item.
function updateCartBadge(count) {
  var badge = document.getElementById('cartBadge');
  if (!badge) return;

  badge.textContent = count;

  if (typeof anime !== 'undefined') {
    anime({
      targets: badge,
      scale: [1, 1.5, 1],
      duration: 400,
      easing: 'easeInOutQuad'
    });
  }
}

// Toggle password visibility (Member 2)
document.addEventListener('DOMContentLoaded', function () {
  var toggleButtons = document.querySelectorAll('.toggle-password');

  toggleButtons.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = document.getElementById(btn.getAttribute('data-target'));
      if (!input) return;

      var isHidden = input.type === 'password';
      input.type = isHidden ? 'text' : 'password';
      btn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');

      btn.innerHTML = isHidden
        ? '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"></path><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>'
        : '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>';
    });
  });
});