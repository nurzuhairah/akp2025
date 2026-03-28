class CustomNavbar extends HTMLElement {
  connectedCallback() {
    this.attachShadow({ mode: "open" });

    this.shadowRoot.innerHTML = `
      <style>
        @import url('https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css');

        .nav-link {
          transition: all 0.3s ease;
        }
        .nav-link:hover {
          transform: translateY(-2px);
        }

        .logo-text {
          font-size: 1.5rem;
          white-space: nowrap;
        }

        @media (max-width: 1024px) {
          .logo-text { font-size: 1.25rem; }
        }
        @media (max-width: 768px) {
          .logo-text { font-size: 1rem; }
          .desktop-menu a { padding: 0.25rem 0.5rem; font-size: 0.875rem; }
        }
        @media (max-width: 640px) {
          .logo-text { font-size: 0.9rem; }
          .desktop-menu { gap: 0.25rem; }
        }

        /* MOBILE MENU STYLES */
        .mobile-menu {
          display: none;
          flex-direction: column;
          background-color: #f59e0b; /* Tailwind red-800 */
          position: absolute;
          top: 100%;
          right: 0;
          width: 200px;
          border-radius: 0.5rem;
          overflow: hidden;
          z-index: 50;
        }
        .mobile-menu a {
          padding: 0.75rem 1rem;
          color: white;
          display: flex;
          align-items: center;
          gap: 0.5rem;
        }
        .mobile-menu a:hover {
          background-color: white;
          color: #f59e0b;
        }
          .logo-text {
  font-size: 1.5rem;
  white-space: nowrap;
}

a img {
  height: 3rem; /* smaller logo image */
  width: 3rem;
}
a img:hover {
  transform: scale(1.05);
}

.logo-text {
  font-size: 1.5rem;
  white-space: nowrap;
  flex-shrink: 1; /* allow shrinking to avoid overlap */
  overflow: hidden;
  text-overflow: ellipsis;
}



@media (max-width: 1024px) {
  .logo-text { font-size: 1.25rem; }
  a img { height: 2.8rem; width: 2.8rem; }
}
@media (max-width: 768px) {
  .logo-text { font-size: 1rem; }
  a img { height: 2.5rem; width: 2.5rem; }
  .desktop-menu a { padding: 0.25rem 0.5rem; font-size: 0.875rem; }
}
@media (max-width: 640px) {
  .logo-text { font-size: 0.85rem; }
  a img { height: 2.2rem; width: 2.2rem; }
  .desktop-menu { gap: 0.25rem; }
}


      </style>

      <nav class="bg-yellow-500 shadow-lg w-full relative">
        <div class="flex justify-between items-center py-3 px-4 w-full">
          <!-- LOGO -->
<a href="categories.php" class="text-white font-bold flex items-center space-x-2">
  <img src="assets/akp-logo.png" alt="AKP Logo" class="h-12 w-12 object-contain">
  <span class="logo-text">Anugerah Karya Penyiaran 2025</span>
</a>


          <!-- DESKTOP MENU -->
          <div class="desktop-menu hidden sm:flex flex-wrap space-x-2">
            <a href="categories.php" class="nav-link bg-yellow-500 text-white px-3 py-2 rounded-md hover:bg-white hover:text-yellow-800 flex items-center">
              <i data-feather="home" class="mr-1"></i> Home
            </a>
            <a href="overview.php" class="nav-link bg-yellow-500 text-white px-3 py-2 rounded-md hover:bg-white hover:text-yellow-800 flex items-center">
              <i data-feather="info" class="mr-1"></i> Overview
            </a>
            <a href="about.php" class="nav-link bg-yellow-500 text-white px-3 py-2 rounded-md hover:bg-white hover:text-yellow-800 flex items-center">
              <i data-feather="info" class="mr-1"></i> About AKP2025
            </a>
            <a href="admin_login.php" class="nav-link bg-yellow-500 text-white px-3 py-2 rounded-md hover:bg-white hover:text-yellow-800 flex items-center">
              <i data-feather="settings" class="mr-1"></i> Admin
            </a>
          </div>

<!-- MOBILE MENU BUTTON -->
<button id="burgerBtn" class="sm:hidden text-white w-8 h-8 flex items-center justify-center z-50 rounded hover:bg-yellow-700 focus:outline-none">
  &#9776; <!-- ☰ -->
</button>



          <!-- MOBILE MENU -->
          <div class="mobile-menu" id="mobileMenu">
            <a href="categories.php"><i data-feather="home"></i> Home</a>
            <a href="overview.php"><i data-feather="info"></i> Overview</a>
            <a href="about.php"><i data-feather="info"></i> About AKP2025</a>
            <a href="admin_login.php"><i data-feather="settings"></i> Admin</a>
          </div>
        </div>
      </nav>
    `;

    // Feather icons
const loadIcons = () => {
  if (window.feather) {
    window.feather.replace({ parent: this.shadowRoot });
  } else {
    setTimeout(loadIcons, 100);
  }
};
loadIcons();


    // Mobile menu toggle
    const burgerBtn = this.shadowRoot.querySelector("#burgerBtn");
    const mobileMenu = this.shadowRoot.querySelector("#mobileMenu");
    burgerBtn.addEventListener("click", () => {
      mobileMenu.style.display = mobileMenu.style.display === "flex" ? "none" : "flex";
    });
  }
}

customElements.define("custom-navbar", CustomNavbar);
