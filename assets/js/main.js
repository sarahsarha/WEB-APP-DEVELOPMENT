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