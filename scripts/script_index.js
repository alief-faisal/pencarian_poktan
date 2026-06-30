/**
 * script_index.js
 * Poktan Pandeglang – halaman utama
 *
 * Tanggung jawab:
 *  1. Reveal skeleton → konten asli setelah 350 ms
 *  2. Autocomplete pada input pencarian
 */

(function () {
  "use strict";

  /* ================================================================
       1. SKELETON REVEAL
       ================================================================ */

  /**
   * Sembunyikan skeleton loader dan tampilkan konten asli.
   * Delay kecil agar browser sempat render skeleton terlebih dahulu.
   */
  function revealContent() {
    var skeleton = document.getElementById("skeletonContainer");
    var realContent = document.getElementById("realCardsContainer");

    if (skeleton) {
      skeleton.setAttribute("aria-busy", "false");
      skeleton.hidden = true;
    }

    if (realContent) {
      realContent.hidden = false;
    }
  }

  /* ================================================================
       2. AUTOCOMPLETE PENCARIAN
       ================================================================ */

  /**
   * Konversi angka ke format Rupiah tanpa simbol.
   * @param {number} value
   * @returns {string}
   */
  function formatRupiah(value) {
    return parseInt(value, 10).toLocaleString("id-ID");
  }

  /**
   * Buat satu elemen <li> untuk saran pencarian.
   * @param {{ id: number, nama_kelompok: string, harga_sewa: number }} poktan
   * @returns {HTMLLIElement}
   */
  function createSuggestionItem(poktan) {
    var li = document.createElement("li");
    li.className = "suggestion-item";
    li.setAttribute("role", "option");
    li.setAttribute("tabindex", "0");
    li.setAttribute(
      "aria-label",
      poktan.nama_kelompok +
        " – Rp " +
        formatRupiah(poktan.harga_sewa) +
        " per hari",
    );

    var nameSpan = document.createElement("span");
    nameSpan.className = "suggestion-item__name";
    nameSpan.textContent = poktan.nama_kelompok;

    var priceSpan = document.createElement("span");
    priceSpan.className = "suggestion-item__price";
    priceSpan.textContent = "Rp " + formatRupiah(poktan.harga_sewa);

    li.appendChild(nameSpan);
    li.appendChild(priceSpan);

    /* Navigasi ke halaman detail saat diklik atau tekan Enter */
    function navigate() {
      window.location.href = "detail.php?id=" + encodeURIComponent(poktan.id);
    }

    li.addEventListener("click", navigate);
    li.addEventListener("keydown", function (e) {
      if (e.key === "Enter" || e.key === " ") {
        e.preventDefault();
        navigate();
      }
    });

    return li;
  }

  /**
   * Inisialisasi autocomplete pada #searchInput.
   */
  function initAutocomplete() {
    var searchInput = document.getElementById("searchInput");
    var suggestionBox = document.getElementById("suggestionBox");
    var suggestionList = document.getElementById("suggestionList");

    /* Jika elemen tidak ada di halaman ini, keluar diam-diam */
    if (!searchInput || !suggestionBox || !suggestionList) return;

    /* Pastikan POKTAN_DATA sudah dideklarasikan oleh PHP */
    var dataSource = typeof POKTAN_DATA !== "undefined" ? POKTAN_DATA : [];

    /**
     * Render maksimal 5 saran yang cocok dengan query.
     * @param {string} query
     */
    function renderSuggestions(query) {
      var q = query.toLowerCase().trim();
      suggestionList.innerHTML = "";

      if (q.length < 2) {
        suggestionBox.classList.add("hidden");
        suggestionBox.setAttribute("aria-hidden", "true");
        return;
      }

      var matches = dataSource
        .filter(function (poktan) {
          return poktan.nama_kelompok.toLowerCase().indexOf(q) !== -1;
        })
        .slice(0, 5);

      if (matches.length === 0) {
        suggestionBox.classList.add("hidden");
        suggestionBox.setAttribute("aria-hidden", "true");
        return;
      }

      matches.forEach(function (poktan) {
        suggestionList.appendChild(createSuggestionItem(poktan));
      });

      suggestionBox.classList.remove("hidden");
      suggestionBox.setAttribute("aria-hidden", "false");
    }

    /* Event: ketik di input */
    searchInput.addEventListener("input", function () {
      renderSuggestions(this.value);
    });

    /* Event: tutup saran saat klik di luar */
    document.addEventListener("click", function (e) {
      if (!suggestionBox.contains(e.target) && e.target !== searchInput) {
        suggestionBox.classList.add("hidden");
        suggestionBox.setAttribute("aria-hidden", "true");
      }
    });

    /* Event: navigasi keyboard di dalam suggestion box */
    searchInput.addEventListener("keydown", function (e) {
      if (e.key === "ArrowDown") {
        e.preventDefault();
        var firstItem = suggestionList.querySelector(".suggestion-item");
        if (firstItem) firstItem.focus();
      }

      if (e.key === "Escape") {
        suggestionBox.classList.add("hidden");
        suggestionBox.setAttribute("aria-hidden", "true");
      }
    });

    /* Navigasi antar item dengan tombol panah */
    suggestionList.addEventListener("keydown", function (e) {
      var items = Array.from(
        suggestionList.querySelectorAll(".suggestion-item"),
      );
      var focused = document.activeElement;
      var idx = items.indexOf(focused);

      if (e.key === "ArrowDown") {
        e.preventDefault();
        if (idx < items.length - 1) items[idx + 1].focus();
      } else if (e.key === "ArrowUp") {
        e.preventDefault();
        if (idx > 0) {
          items[idx - 1].focus();
        } else {
          searchInput.focus();
        }
      } else if (e.key === "Escape") {
        suggestionBox.classList.add("hidden");
        suggestionBox.setAttribute("aria-hidden", "true");
        searchInput.focus();
      }
    });
  }

  /* ================================================================
       INIT
       ================================================================ */
  document.addEventListener("DOMContentLoaded", function () {
    /* Tunda reveal agar shimmer animation sempat terlihat */
    setTimeout(revealContent, 350);

    initAutocomplete();
  });
})();
