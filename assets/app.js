const toast = document.querySelector('#toast');
const productSearch = document.querySelector('#productSearch');
const searchButton = document.querySelector('#searchButton');
const categoryFilter = document.querySelector('#categoryFilter');
const productCards = document.querySelectorAll('.product-card');
let toastTimer;

function showToast(message) {
    if (!toast) {
        return;
    }

    toast.textContent = message;
    toast.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () {
        toast.classList.remove('show');
    }, 3000);
}

function filterProducts(query) {
    const value = query.trim().toLowerCase();
    const category = categoryFilter ? categoryFilter.value : '';
    let visibleCount = 0;

    productCards.forEach(function (card) {
        const name = card.dataset.name || '';
        const categoryName = card.dataset.category || '';
        const type = card.dataset.type || '';
        const text = name + ' ' + categoryName + ' ' + type;
        const matches = (!value || text.includes(value)) && (!category || card.dataset.category === category);
        card.classList.toggle('hidden', !matches);

        if (matches) {
            visibleCount += 1;
        }
    });

    const emptyResults = document.querySelector('#emptyResults');
    if (emptyResults) {
        emptyResults.hidden = visibleCount > 0;
    }
}

if (productSearch) {
    productSearch.addEventListener('input', function () {
        filterProducts(productSearch.value);
    });
}

if (categoryFilter) {
    categoryFilter.addEventListener('change', function () {
        const query = productSearch ? productSearch.value : '';
        filterProducts(query);
    });
}

if (searchButton) {
    searchButton.addEventListener('click', function () {
        const query = productSearch ? productSearch.value : '';
        const productsSection = document.querySelector('#products');

        filterProducts(query);

        if (query) {
            showToast('Showing results for "' + query + '"');
        } else {
            showToast('Showing all products');
        }

        if (productsSection) {
            productsSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    });
}

const brochureForm = document.querySelector('#brochureForm');
if (brochureForm) {
    brochureForm.addEventListener('submit', function (event) {
        event.preventDefault();

        const formData = new FormData(brochureForm);
        const name = formData.get('name') || 'Buyer';

        showToast('Thank you, ' + name + '. Your catalog request has been received.');
        brochureForm.reset();
    });
}

const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
if ('IntersectionObserver' in window && !prefersReducedMotion) {
    const revealItems = document.querySelectorAll(
        'main > section, .product-card, .step-card, .benefit-card, .shop-card, .account-card'
    );

    revealItems.forEach(function (item) {
        item.classList.add('reveal-item');
    });

    const revealObserver = new IntersectionObserver(function (entries, observer) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12 });

    revealItems.forEach(function (item) {
        revealObserver.observe(item);
    });
}

const loginModal = document.querySelector('#loginModal');
if (loginModal && new URLSearchParams(window.location.search).get('login') === '1' && window.bootstrap) {
    window.bootstrap.Modal.getOrCreateInstance(loginModal).show();
}
