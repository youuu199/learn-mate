// Toggle modal visibility
function toggleModal(modalId) {
  const modal = document.getElementById(modalId);
  modal.classList.toggle("hidden");
}

// Toggle mobile menu visibility
document.getElementById("menu-toggle").addEventListener("click", () => {
  const mobileMenu = document.getElementById("mobile-menu");
  mobileMenu.classList.toggle("hidden");
});

// Add active class to the current menu item based on the current page
window.addEventListener("DOMContentLoaded", () => {
  const currentPage = window.location.pathname.split("/").pop(); // Get the current page
  const menuLinks = document.querySelectorAll(
    "#desktop-menu a, #mobile-menu a"
  ); // Select all links

  menuLinks.forEach((link) => {
    const linkHref = link.getAttribute("href").split("/").pop();
    if (linkHref === currentPage) {
      link.classList.add("active");
    }
  });
});


