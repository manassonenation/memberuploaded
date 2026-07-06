(function() {
    'use strict';

    // ----- USER AUTH / ADMIN STATE (unchanged logic, cosmetic) -----
    function updateNavigation() {
        const currentUser = localStorage.getItem('manass_current_user');
        const loginLink = document.getElementById('loginLink');
        const registerLink = document.getElementById('registerLink');
        const applyLink = document.getElementById('applyLink');
        const logoutLink = document.getElementById('logoutLink');
        const adminLink = document.getElementById('adminLink');
        const logoutBtn = document.getElementById('logoutBtn');

        if (currentUser) {
            if (loginLink) loginLink.style.display = 'none';
            if (registerLink) registerLink.style.display = 'none';
            if (applyLink) applyLink.style.display = 'block';
            if (logoutLink) logoutLink.style.display = 'block';

            try {
                const user = JSON.parse(currentUser);
                if (user && (user.role === 'admin' || (user.email && user.email.includes('admin')))) {
                    if (adminLink) adminLink.style.display = 'block';
                } else {
                    if (adminLink) adminLink.style.display = 'none';
                }
            } catch(e) { 
                if (adminLink) adminLink.style.display = 'none'; 
            }

            if (logoutBtn) {
                logoutBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    if (confirm('Logout from MANASS?')) {
                        localStorage.removeItem('manass_current_user');
                        window.location.reload();
                    }
                });
            }
        } else {
            if (loginLink) loginLink.style.display = 'block';
            if (registerLink) registerLink.style.display = 'block';
            if (applyLink) applyLink.style.display = 'none';
            if (logoutLink) logoutLink.style.display = 'none';
            if (adminLink) adminLink.style.display = 'none';
        }
    }

    // ----- COUNTERS (updated numbers) -----
    function initCounters() {
        const counters = document.querySelectorAll('.stat-number');
        counters.forEach(counter => {
            const target = parseInt(counter.getAttribute('data-count'), 10);
            let count = 0;
            const increment = Math.ceil(target / 70);
            const updateCounter = () => {
                if (count < target) {
                    count += increment;
                    if (count > target) count = target;
                    counter.innerText = count.toLocaleString();
                    requestAnimationFrame(updateCounter);
                } else {
                    counter.innerText = target.toLocaleString();
                }
            };
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        updateCounter();
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.3 });
            observer.observe(counter);
        });
    }

    function handleNavbarScroll() {
        const navbar = document.querySelector('.navbar');
        window.addEventListener('scroll', () => {
            if (window.scrollY > 50) navbar.classList.add('scrolled');
            else navbar.classList.remove('scrolled');
        });
    }

    function initBackToTop() {
        const btn = document.getElementById('backToTop');
        window.addEventListener('scroll', () => {
            if (window.scrollY > 600) btn.classList.add('show');
            else btn.classList.remove('show');
        });
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    function smoothScrollAnchors() {
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                const href = this.getAttribute('href');
                if (href === '#') return;
                const target = document.querySelector(href);
                if (target) {
                    e.preventDefault();
                    target.scrollIntoView({ behavior: 'smooth', block: 'start', inline: 'nearest' });
                }
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function() {
        updateNavigation();
        handleNavbarScroll();
        initCounters();
        initBackToTop();
        smoothScrollAnchors();

        const animatedElements = document.querySelectorAll('.feature-card, .program-card, .testimonial-card, .section-title');
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('fade-in-up');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.15, rootMargin: '0px 0px -50px 0px' });
        animatedElements.forEach(el => observer.observe(el));
    });
})();