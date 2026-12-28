import * as bootstrap from 'bootstrap';
import { initOccasionSearch, initMyOccasionPicker } from './modules/occasions';
import { initStorefrontSnow } from './modules/storefront-snow';
import { initGiftAssistant } from './modules/gift-assistant';
import { initWishAssistantWidget } from './modules/wish-assistant-widget';
import { initGlobalSearch } from './modules/search';
import { initSuggestedPeople } from './modules/suggested-people';
import { initReveal } from './modules/reveal';
import { initSliders } from './modules/slider';
import { initCounters } from './modules/counters';
import { initCelebrations } from './modules/celebrate';
import { initSidebar } from './modules/sidebar';
import { initToasts, initConfirmations } from './modules/feedback';
import { initFeedbackForm } from './modules/feedback-form';
import { initMessaging } from './modules/messaging';
import { initNotifications } from './modules/notifications';
import { initOccasionCarousel } from './modules/occasion-carousel';
import { initHomeNews } from './modules/home-news';
import { initWishlist } from './modules/wishlist';
import { initOccasionMedia } from './modules/occasion-media';
import { initProductGallery } from './modules/product-gallery';

window.bootstrap = bootstrap;

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
if (!reduceMotion) document.documentElement.classList.add('js-motion');

document.addEventListener('DOMContentLoaded', () => {
    initStorefrontSnow();
    initGlobalSearch();
    initDiscoverBudget();
    initSuggestedPeople();
    initGiftAssistant();
    initWishAssistantWidget();
    initOccasionSearch();
    initMyOccasionPicker();
    initPasswordVisibility();
    initAdaptiveNavbar();
    initHeroVideo();
    initReveal();
    initSliders(reduceMotion);
    initCounters(reduceMotion);
    initCelebrations(reduceMotion);
    initSidebar();
    initToasts();
    initConfirmations();
    initFeedbackForm();
    initMessaging();
    initNotifications();
    initOccasionMedia();
    initOccasionCarousel();
    initProductGallery();
    initStoreSustainabilityTooltip();
    initWishlist();
    initHomeNews();
});

function initStoreSustainabilityTooltip() {
    document.querySelectorAll('[data-store-sustainability]').forEach(mark => {
        const isButton = mark.tagName === 'BUTTON';
        const tooltip = new bootstrap.Tooltip(mark, {
            trigger: isButton ? 'hover focus click' : 'hover',
            container: 'body',
            placement: 'top',
            customClass: 'store-sustainability-tooltip',
        });

        if (isButton) {
            document.addEventListener('click', event => {
                if (!mark.contains(event.target)) tooltip.hide();
            });
            mark.addEventListener('keydown', event => {
                if (event.key === 'Escape') tooltip.hide();
            });
        } else {
            // The store card stays one link, with no nested interactive control.
            const card = mark.closest('a');
            card?.addEventListener('focus', () => {
                if (card.matches(':focus-visible')) tooltip.show();
            });
            card?.addEventListener('blur', () => tooltip.hide());
            card?.addEventListener('keydown', event => {
                if (event.key === 'Escape') tooltip.hide();
            });
        }
    });
}

function initHeroVideo() {
    const video = document.querySelector('[data-hero-video]');
    const button = document.querySelector('[data-hero-video-toggle]');

    if (!video) return;

    const icon = button?.querySelector('i');

    function updateButton() {
        if (!button || !icon) return;
        const playing = !video.paused && !video.ended;
        button.setAttribute('aria-label', playing ? button.dataset.pauseLabel : button.dataset.playLabel);
        icon.className = playing ? 'bi bi-pause-fill' : 'bi bi-play-fill';
    }

    function playVideo() {
        video.play().catch(() => updateButton());
    }

    video.addEventListener('playing', () => {
        video.classList.add('is-ready');
        updateButton();
    });
    video.addEventListener('pause', updateButton);
    video.addEventListener('error', () => {
        video.classList.remove('is-ready');
        button?.classList.add('d-none');
    });

    button?.addEventListener('click', () => {
        if (video.paused) playVideo();
        else video.pause();
    });

    const motionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');
    motionPreference.addEventListener('change', event => {
        if (event.matches) video.pause();
        else playVideo();
    });

    updateButton();
    button?.classList.remove('d-none');
    if (!motionPreference.matches) playVideo();
}

function initAdaptiveNavbar() {
    const navbar = document.querySelector('[data-hero-navbar]');
    const hero = document.querySelector('[data-nav-hero]');

    if (!navbar || !hero) return;

    function updateNavbar() {
        // Wait until the entire hero has scrolled out of the viewport.
        const pastHero = hero.getBoundingClientRect().bottom <= 0;

        navbar.classList.toggle('is-over-hero', !pastHero);
        navbar.classList.toggle('is-past-hero', pastHero);
    }

    window.addEventListener('scroll', updateNavbar, { passive: true });
    window.addEventListener('resize', updateNavbar);
    navbar.addEventListener('shown.bs.collapse', updateNavbar);
    navbar.addEventListener('hidden.bs.collapse', updateNavbar);
    updateNavbar();
}

function initPasswordVisibility() {
    document.querySelectorAll('[data-password-toggle]').forEach(button => {
        const input = document.getElementById(button.getAttribute('aria-controls'));
        const icon = button.querySelector('i');
        if (!input || !icon) return;

        button.hidden = false;
        button.addEventListener('click', () => {
            const showing = input.type === 'password';
            input.type = showing ? 'text' : 'password';
            icon.className = showing ? 'bi bi-eye-slash' : 'bi bi-eye';
            button.setAttribute('aria-label', showing ? button.dataset.hideLabel : button.dataset.showLabel);
        });

        input.form?.addEventListener('submit', () => {
            input.type = 'password';
            icon.className = 'bi bi-eye';
            button.setAttribute('aria-label', button.dataset.showLabel);
        });
    });
}

function initDiscoverBudget() {
    const budget = document.querySelector('[data-budget-slider]');
    if (!budget) return;
    const input = budget.querySelector('input');
    const output = budget.closest('details').querySelector('[data-budget-value]');
    function render() {
        const value = Number(input.value);
        const percent = value / Number(input.max) * 100;
        budget.style.setProperty('--budget-progress', percent + '%');
        output.textContent = value === Number(input.max) ? budget.dataset.anyPrice : Number(value.toFixed(3)) + ' JOD';
        input.setAttribute('aria-valuetext', output.textContent);
    }
    input.addEventListener('input', () => {
        input.value = Math.round(Number(input.value));
        render();
    });
    input.form.addEventListener('submit', () => {
        // An unrestricted budget should not add a price filter to the URL.
        if (Number(input.value) === Number(input.max)) input.disabled = true;
    });
    window.addEventListener('pageshow', () => { input.disabled = false; render(); });
    render();
}
