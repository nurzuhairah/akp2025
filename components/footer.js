  class CustomFooter extends HTMLElement {
    connectedCallback() {
      this.attachShadow({ mode: "open" });
      this.shadowRoot.innerHTML = `
        <style>
          @import url('https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css');

          footer {
            background-color: #f59e0b; /* Tailwind bg-red-800 */
            color: #000000ff; /* yellow-400 */
            text-align: center;
            padding: 1.5rem 1rem;
            font-size: 0.9rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            position: relative;
            z-index: 20;
          }

          .footer-logo {
            width: 80px;
            height: auto;
            margin: 0 auto 0.5rem;
            display: block;
            filter: drop-shadow(0 0 4px rgba(255, 255, 255, 0.5));
            transition: transform 0.3s ease;
          }

          .footer-logo:hover {
            transform: scale(1.05);
          }

          footer p {
            margin: 0.25rem 0;
          }

          footer a {
            color: #ffffffff;
            transition: color 0.3s ease;
          }

          footer a:hover {
            color: #fff;
          }
        </style>

        <footer>
          <img src="assets/logo.svg" alt="Anugerah Karya Penyiaran Logo" class="footer-logo">
          <p>© <span id="year"></span> Anugerah Karya Penyiaran 2025. All Rights Reserved.</p>
          <p>Made by <span class="text-black-300 font-semibold">Radio Televisyen Brunei</span></p>
        </footer>

        <script>
          this.shadowRoot.querySelector('#year').textContent = new Date().getFullYear();
        </script>
      `;
    }
  }

  customElements.define('custom-footer', CustomFooter);
