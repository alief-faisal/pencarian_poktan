// ================================================================
// header.js – Logika interaktif untuk komponen header
// (dropdown wilayah, geolokasi, hamburger menu mobile)
// ================================================================

document.addEventListener("DOMContentLoaded", function () {
  // ini untuk mengambil elemen dom penting
  const dropdownBtn = document.getElementById("dropdownBtn");
  const dropdownMenu = document.getElementById("dropdownMenu");
  const arrowIcon = document.getElementById("arrowIcon");
  const hiddenKecamatan = document.getElementById("hiddenKecamatan");
  const searchForm = document.getElementById("searchForm");
  const searchInput = document.getElementById("searchInput");
  const hamburgerBtn = document.querySelector(".header__hamburger");
  const mobileMenu = document.getElementById("mobileMenu");

  // ini untuk membuka dan menutup dropdown wilayah
  if (dropdownBtn) {
    dropdownBtn.addEventListener("click", (e) => {
      e.stopPropagation();
      const isOpen = dropdownMenu.classList.contains("show");
      if (!isOpen) {
        dropdownMenu.classList.add("show");
        arrowIcon.style.transform = "rotate(180deg)";
      } else {
        closeDropdown();
      }
    });
  }

  // ini untuk menutup dropdown ketika klik di luar area
  document.addEventListener("click", closeDropdown);

  // ini untuk mereset tampilan box dropdown
  function closeDropdown() {
    if (dropdownMenu) dropdownMenu.classList.remove("show");
    if (arrowIcon) arrowIcon.style.transform = "rotate(0deg)";
  }

  // ini untuk memilih kecamatan dan auto-submit form
  window.selectKecamatan = function (value) {
    hiddenKecamatan.value = value;
    if (value === "") {
      document.getElementById("hiddenLat").value = "";
      document.getElementById("hiddenLng").value = "";
      document.getElementById("labelText").innerText = "Semua Wilayah";
    } else {
      document.getElementById("labelText").innerText = "Kec. " + value;
    }
    searchForm.submit();
  };

  // ini untuk melacak gps geolokasi pengguna
  window.triggerGeolocation = function () {
    const gpsActionIcon = document.getElementById("gpsActionIcon");
    const gpsIcon = document.getElementById("gpsIcon");

    if (gpsActionIcon) gpsActionIcon.classList.add("gps-loading-spin");
    if (gpsIcon) gpsIcon.classList.add("gps-loading-spin");

    if (navigator.geolocation) {
      navigator.geolocation.getCurrentPosition(
        function (p) {
          document.getElementById("hiddenLat").value = p.coords.latitude;
          document.getElementById("hiddenLng").value = p.coords.longitude;
          hiddenKecamatan.value = "terdekat";
          searchForm.submit();
        },
        function () {
          alert("Akses lokasi ditolak.");
          if (gpsActionIcon) gpsActionIcon.classList.remove("gps-loading-spin");
          if (gpsIcon) gpsIcon.classList.remove("gps-loading-spin");
        },
      );
    }
  };

  // ini untuk auto-submit form jika input teks kosong
  if (searchInput) {
    searchInput.addEventListener("input", function () {
      if (this.value.trim() === "") {
        searchForm.submit();
      }
    });
  }

  // ini untuk toggle menu pada tampilan mobile
  window.toggleMenu = function () {
    if (mobileMenu) mobileMenu.classList.toggle("active");
    if (hamburgerBtn) hamburgerBtn.classList.toggle("active");
  };
});
