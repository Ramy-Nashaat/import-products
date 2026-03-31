(function () {
    'use strict';

    /* ── Carousel ── */
    document.querySelectorAll('.pai-carousel').forEach(function (carousel) {
        var track   = carousel.querySelector('.pai-carousel-track');
        var slides  = carousel.querySelectorAll('.pai-carousel-slide');
        var dots    = carousel.querySelectorAll('.pai-dot');
        var prev    = carousel.querySelector('.pai-prev');
        var next    = carousel.querySelector('.pai-next');
        var current = 0;
        var total   = slides.length;

        function goTo(index) {
            if (index < 0) index = total - 1;
            if (index >= total) index = 0;
            current = index;
            track.style.transform = 'translateX(-' + (current * 100) + '%)';
            dots.forEach(function (d, i) { d.classList.toggle('active', i === current); });
        }

        if (prev) prev.addEventListener('click', function (e) { e.stopPropagation(); goTo(current - 1); });
        if (next) next.addEventListener('click', function (e) { e.stopPropagation(); goTo(current + 1); });
        dots.forEach(function (d) {
            d.addEventListener('click', function (e) { e.stopPropagation(); goTo(parseInt(d.dataset.index)); });
        });

        /* Touch/Swipe */
        var startX = 0;
        carousel.addEventListener('touchstart', function (e) { startX = e.touches[0].clientX; }, { passive: true });
        carousel.addEventListener('touchend', function (e) {
            var diff = startX - e.changedTouches[0].clientX;
            if (Math.abs(diff) > 40) goTo(current + (diff > 0 ? 1 : -1));
        });
    });

    /* ── Lightbox ── */
    var lightbox      = document.getElementById('pai-lightbox');
    var lightboxImg   = document.getElementById('pai-lightbox-img');
    var lightboxSlides = [];
    var lightboxIndex  = 0;

    if (lightbox && lightboxImg) {
        lightbox.querySelector('.pai-lightbox-close').addEventListener('click', closeLightbox);
        lightbox.querySelector('.pai-lightbox-prev').addEventListener('click', function () { showLightboxImage(lightboxIndex - 1); });
        lightbox.querySelector('.pai-lightbox-next').addEventListener('click', function () { showLightboxImage(lightboxIndex + 1); });
        lightbox.addEventListener('click', function (e) { if (e.target === lightbox) closeLightbox(); });

        document.addEventListener('keydown', function (e) {
            if (!lightbox.classList.contains('open')) return;
            if (e.key === 'Escape') closeLightbox();
            if (e.key === 'ArrowLeft')  showLightboxImage(lightboxIndex + 1);
            if (e.key === 'ArrowRight') showLightboxImage(lightboxIndex - 1);
        });
    }

    function openLightbox(productEl, slideIndex) {
        if (!lightbox) return;
        lightboxSlides = [];
        productEl.querySelectorAll('.pai-carousel-slide img').forEach(function (img) {
            lightboxSlides.push(img.src);
        });
        var single = productEl.querySelector('.pai-product-images > img');
        if (lightboxSlides.length === 0 && single) lightboxSlides.push(single.src);
        if (lightboxSlides.length === 0) return;
        showLightboxImage(slideIndex || 0);
        requestAnimationFrame(function () { lightbox.classList.add('open'); });
        document.body.style.overflow = 'hidden';
    }

    function closeLightbox() {
        if (lightbox) lightbox.classList.remove('open');
        document.body.style.overflow = '';
    }

    function showLightboxImage(index) {
        if (index < 0) index = lightboxSlides.length - 1;
        if (index >= lightboxSlides.length) index = 0;
        lightboxIndex = index;
        lightboxImg.src = lightboxSlides[index];
    }

    /* Bind: click on carousel image → open lightbox */
    document.querySelectorAll('.pai-carousel-slide img').forEach(function (img) {
        img.addEventListener('click', function () {
            var product = img.closest('.pai-product');
            var slides  = Array.from(product.querySelectorAll('.pai-carousel-slide img'));
            openLightbox(product, slides.indexOf(img));
        });
    });

    /* Bind: click on single image → open lightbox */
    document.querySelectorAll('.pai-product-images > img').forEach(function (img) {
        img.style.cursor = 'zoom-in';
        img.addEventListener('click', function () {
            openLightbox(img.closest('.pai-product'), 0);
        });
    });

    /* ── Search & Filter ── */
    var searchInput = document.getElementById('pai-search-input');
    var filterBtns  = document.querySelectorAll('.pai-filter-btn');
    var products    = document.querySelectorAll('#pai-products-grid .pai-product');
    var noResults   = document.querySelector('.pai-no-results');
    var countEl     = document.getElementById('pai-count');
    var activeFilter = 'all';
    var searchQuery  = '';

    function applyFiltersAndSearch() {
        var visible = 0;
        products.forEach(function (card) {
            var title    = card.dataset.title  || '';
            var brand    = card.dataset.brand  || '';
            var cat      = card.dataset.cat    || '';
            var matchSearch = !searchQuery || title.includes(searchQuery) || brand.includes(searchQuery);
            var matchFilter = activeFilter === 'all'
                || (activeFilter.startsWith('cat:')   && cat   === activeFilter.slice(4))
                || (activeFilter.startsWith('brand:') && brand === activeFilter.slice(6).toLowerCase());

            if (matchSearch && matchFilter) {
                card.classList.remove('pai-hidden');
                visible++;
            } else {
                card.classList.add('pai-hidden');
            }
        });
        if (countEl)   countEl.textContent = visible;
        if (noResults) noResults.style.display = visible === 0 ? 'block' : 'none';
    }

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            searchQuery = searchInput.value.trim().toLowerCase();
            applyFiltersAndSearch();
        });
    }

    filterBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            filterBtns.forEach(function (b) { b.classList.remove('active'); });
            btn.classList.add('active');
            activeFilter = btn.dataset.filter;
            applyFiltersAndSearch();
        });
    });

    /* ── Details button (scroll to top / alert placeholder) ── */
    document.querySelectorAll('.pai-btn-details').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var card    = btn.closest('.pai-product');
            var product = card.querySelectorAll('.pai-carousel-slide img');
            openLightbox(card, 0);
        });
    });

})();
