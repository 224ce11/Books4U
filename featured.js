// featured.js - Optimized for Performance

class BookStore {
    constructor() {
        this.cartCount = document.querySelector('.cart-count');
        this.productsGrid = document.querySelector('.products-grid');
        this.searchInput = document.getElementById('searchBooks');
        this.searchBtn = document.getElementById('searchBtn');
        this.sortSelect = document.getElementById('sort');
        this.quickViewModal = document.getElementById('quickViewModal');
        this.modalContent = document.getElementById('quickViewContent');
        this.closeModalBtn = document.querySelector('.close-modal');
        this.priceRange = document.getElementById('priceRange');
        this.priceValue = document.getElementById('priceValue');

        // Get total books from initial DOM state
        const resultsCountEl = document.querySelector('.results-count');
        this.totalBooks = resultsCountEl ? parseInt(resultsCountEl.dataset.totalBooks || 0) : 0;

        this.debounceTimer = null;
        this.isLoading = false;

        this.init();
    }

    init() {
        // Initialize event listeners
        this.initEventListeners();

        // Update cart count from session
        this.updateCartCountFromSession();

        // Initialize lazy loading for images
        this.initLazyLoading();
    }

    initEventListeners() {
        // Add to cart buttons (delegated)
        if (this.productsGrid) {
            this.productsGrid.addEventListener('click', (e) => {
                const addToCartBtn = e.target.closest('.add-to-cart-btn');
                if (addToCartBtn) {
                    e.preventDefault();
                    this.addToCart(addToCartBtn);
                    return;
                }

                const quickViewBtn = e.target.closest('.quick-view');
                if (quickViewBtn) {
                    e.preventDefault();
                    this.showQuickView(quickViewBtn);
                    return;
                }

                const wishlistBtn = e.target.closest('.wishlist-btn');
                if (wishlistBtn) {
                    e.preventDefault();
                    this.toggleWishlist(wishlistBtn);
                    return;
                }

                const compareBtn = e.target.closest('.compare-btn');
                if (compareBtn) {
                    e.preventDefault();
                    this.addToCompare(compareBtn);
                    return;
                }

                const buyNowBtn = e.target.closest('.buy-now-btn');
                if (buyNowBtn) {
                    e.preventDefault();
                    this.buyNow(buyNowBtn);
                    return;
                }

                // Navigate to product detail on card click (excluding buttons)
                // In the initEventListeners() method of BookStore class:
                const productCard = e.target.closest('.product-card');
                if (productCard && !e.target.closest('button')) {
                    const bookId = productCard.querySelector('.add-to-cart-btn')?.dataset.bookId;
                    if (bookId) {
                        window.location.href = `book_detail.php?id=${bookId}`;
                    }
                }
            });
        }

        // Search with debounce
        if (this.searchInput) {
            this.searchInput.addEventListener('input', (e) => {
                this.debouncedSearch(e.target.value);
            });

            if (this.searchBtn) {
                this.searchBtn.addEventListener('click', () => {
                    this.performSearch(this.searchInput.value);
                });
            }

            // Allow Enter key for search
            this.searchInput.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    this.performSearch(this.searchInput.value);
                }
            });
        }

        // Sort functionality
        if (this.sortSelect) {
            this.sortSelect.addEventListener('change', (e) => {
                this.sortProducts(e.target.value);
            });
        }

        // Modal close
        if (this.closeModalBtn) {
            this.closeModalBtn.addEventListener('click', () => {
                this.hideQuickView();
            });
        }

        // Close modal on outside click
        if (this.quickViewModal) {
            this.quickViewModal.addEventListener('click', (e) => {
                if (e.target === this.quickViewModal) {
                    this.hideQuickView();
                }
            });
        }

        // Close modal with ESC key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && this.quickViewModal.style.display === 'block') {
                this.hideQuickView();
            }
        });

        // Infinite scroll
        window.addEventListener('scroll', () => {
            this.handleInfiniteScroll();
        });

        // Price Range Filter
        if (this.priceRange && this.priceValue) {
            this.priceRange.addEventListener('input', () => {
                this.priceValue.textContent = `Up to ₹${this.priceRange.value}`;
            });

            this.priceRange.addEventListener('change', () => {
                this.filterByPrice(this.priceRange.value);
            });
        }
    }

    // Debounced search to prevent too many requests
    debouncedSearch(query) {
        clearTimeout(this.debounceTimer);
        this.debounceTimer = setTimeout(() => {
            this.performSearch(query);
        }, 500); // 500ms delay
    }

    async performSearch(query) {
        if (query.trim().length < 2) {
            // If search query is too short, reload original page
            if (window.location.search.includes('search=')) {
                window.location.href = 'featured.php';
            }
            return;
        }

        try {
            this.showLoading();

            const response = await fetch(`search_books.php?q=${encodeURIComponent(query)}`);

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();

            if (data.success) {
                this.updateProductsGrid(data.books);
                this.updateResultsCount(data.books.length, query);
            } else {
                throw new Error(data.message || 'Search failed');
            }
        } catch (error) {
            console.error('Search error:', error);
            this.showNotification('Search failed. Please try again.', 'error');
        } finally {
            this.hideLoading();
        }
    }

    async addToCart(button) {
        if (this.isLoading) return;

        const bookId = button.dataset.bookId;
        const originalHTML = button.innerHTML;
        const originalBg = button.style.backgroundColor;

        // Show loading state
        button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding...';
        button.disabled = true;
        this.isLoading = true;

        try {
            const response = await fetch('add_to_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    book_id: bookId,
                    quantity: 1
                })
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();

            if (data.success) {
                // Success animation
                button.innerHTML = '<i class="fas fa-check"></i> Added!';
                button.style.backgroundColor = '#10b981';

                // Update cart counter
                this.updateCartCount(data.cart_count);

                // Show notification
                const productTitle = button.closest('.product-card').querySelector('.product-title').textContent;
                this.showNotification(`${productTitle} added to cart!`, 'success');

                // Reset button after delay
                setTimeout(() => {
                    button.innerHTML = originalHTML;
                    button.style.backgroundColor = originalBg;
                    button.disabled = false;
                    this.isLoading = false;
                }, 1500);
            } else {
                throw new Error(data.message || 'Failed to add to cart');
            }
        } catch (error) {
            console.error('Add to cart error:', error);

            button.innerHTML = '<i class="fas fa-exclamation-circle"></i> Error';
            button.style.backgroundColor = '#ef4444';

            setTimeout(() => {
                button.innerHTML = originalHTML;
                button.style.backgroundColor = originalBg;
                button.disabled = false;
                this.isLoading = false;
            }, 2000);

            this.showNotification('Failed to add to cart. Please try again.', 'error');
        }
    }

    async buyNow(button) {
        if (this.isLoading) return;
        const bookId = button.dataset.bookId;
        const originalHTML = button.innerHTML;

        button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        button.disabled = true;
        this.isLoading = true;

        try {
            const response = await fetch('add_to_cart.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ book_id: bookId, quantity: 1 })
            });
            const data = await response.json();

            if (data.success) {
                window.location.href = 'checkout.php';
            } else {
                throw new Error(data.message);
            }
        } catch (error) {
            console.error('Buy Now error:', error);
            this.showNotification('Failed to process. Please try again.', 'error');
            button.innerHTML = originalHTML;
            button.disabled = false;
            this.isLoading = false;
        }
    }

    async showQuickView(button) {
        const productCard = button.closest('.product-card');
        const bookId = productCard.querySelector('.add-to-cart-btn').dataset.bookId;

        try {
            this.showLoading();

            const response = await fetch(`quick_view.php?id=${bookId}`);

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const html = await response.text();

            if (this.modalContent) {
                this.modalContent.innerHTML = html;

                // Add event listener to add to cart button in modal
                const modalAddToCart = this.modalContent.querySelector('.add-to-cart-btn');
                if (modalAddToCart) {
                    modalAddToCart.addEventListener('click', (e) => {
                        e.preventDefault();
                        this.addToCart(modalAddToCart);
                    });
                }

                // Buy Now listener
                const modalBuyNow = this.modalContent.querySelector('.buy-now-btn');
                if (modalBuyNow) {
                    modalBuyNow.addEventListener('click', (e) => {
                        e.preventDefault();
                        this.buyNow(modalBuyNow);
                    });
                }
            }

            if (this.quickViewModal) {
                this.quickViewModal.style.display = 'block';
                document.body.style.overflow = 'hidden'; // Prevent scrolling
            }
        } catch (error) {
            console.error('Quick view error:', error);
            this.showNotification('Failed to load product details', 'error');
        } finally {
            this.hideLoading();
        }
    }

    hideQuickView() {
        if (this.quickViewModal) {
            this.quickViewModal.style.display = 'none';
            document.body.style.overflow = ''; // Restore scrolling
        }
    }

    async toggleWishlist(button) {
        const heartIcon = button.querySelector('i');
        const productCard = button.closest('.product-card');
        const bookId = productCard.querySelector('.add-to-cart-btn').dataset.bookId;

        // Optimistic UI update
        const wasInWishlist = heartIcon.classList.contains('fas');

        if (wasInWishlist) {
            heartIcon.classList.remove('fas');
            heartIcon.classList.add('far');
            heartIcon.style.color = '';
        } else {
            heartIcon.classList.remove('far');
            heartIcon.classList.add('fas');
            heartIcon.style.color = '#ef4444';
        }

        try {
            const endpoint = wasInWishlist ? 'remove_from_wishlist.php' : 'add_to_wishlist.php';

            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ book_id: bookId })
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();

            if (!data.success) {
                // Revert optimistic update if failed
                if (wasInWishlist) {
                    heartIcon.classList.remove('far');
                    heartIcon.classList.add('fas');
                    heartIcon.style.color = '#ef4444';
                } else {
                    heartIcon.classList.remove('fas');
                    heartIcon.classList.add('far');
                    heartIcon.style.color = '';
                }
                throw new Error(data.message || 'Wishlist update failed');
            }

            const message = wasInWishlist ? 'Removed from wishlist' : 'Added to wishlist!';
            this.showNotification(message, wasInWishlist ? 'info' : 'success');
        } catch (error) {
            console.error('Wishlist error:', error);
            this.showNotification('Wishlist update failed', 'error');
        }
    }

    addToCompare(button) {
        // Local compare functionality (max 4 items)
        const productCard = button.closest('.product-card');
        const bookId = productCard.querySelector('.add-to-cart-btn').dataset.bookId;

        let compareItems = JSON.parse(localStorage.getItem('compare_items') || '[]');

        if (compareItems.length >= 4) {
            this.showNotification('You can compare up to 4 items only', 'warning');
            return;
        }

        if (!compareItems.includes(bookId)) {
            compareItems.push(bookId);
            localStorage.setItem('compare_items', JSON.stringify(compareItems));

            // Add visual indicator
            const badge = document.createElement('div');
            badge.className = 'compare-badge';
            badge.textContent = compareItems.length;
            badge.style.cssText = `
                position: absolute;
                top: 5px;
                right: 5px;
                background: #3b82f6;
                color: white;
                padding: 2px 6px;
                border-radius: 10px;
                font-size: 0.7rem;
                z-index: 2;
            `;
            productCard.appendChild(badge);

            this.showNotification(`Added to compare (${compareItems.length}/4)`, 'info');
            this.updateCompareButton(compareItems.length);
        }
    }

    updateCompareButton(count) {
        let compareBtn = document.getElementById('compareBtn');

        if (count > 0) {
            if (!compareBtn) {
                compareBtn = document.createElement('button');
                compareBtn.id = 'compareBtn';
                compareBtn.innerHTML = `<i class="fas fa-balance-scale"></i> Compare (${count})`;
                compareBtn.style.cssText = `
                    position: fixed;
                    bottom: 20px;
                    right: 20px;
                    background: #3b82f6;
                    color: white;
                    padding: 12px 20px;
                    border: none;
                    border-radius: 25px;
                    cursor: pointer;
                    box-shadow: 0 4px 12px rgba(0,0,0,0.2);
                    z-index: 1000;
                    display: flex;
                    align-items: center;
                    gap: 8px;
                `;
                compareBtn.onclick = () => {
                    const items = JSON.parse(localStorage.getItem('compare_items') || '[]');
                    if (items.length > 0) {
                        window.location.href = `compare.php?ids=${items.join(',')}`;
                    }
                };
                document.body.appendChild(compareBtn);
            } else {
                compareBtn.innerHTML = `<i class="fas fa-balance-scale"></i> Compare (${count})`;
            }
        } else if (compareBtn) {
            compareBtn.remove();
        }
    }

    async sortProducts(sortValue) {
        try {
            this.showLoading();

            const response = await fetch(`sort_books.php?sort=${sortValue}&page=1`);

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();

            if (data.success) {
                this.updateProductsGrid(data.books);
                // Update URL without reloading page
                window.history.pushState({}, '', `featured.php?sort=${sortValue}&page=1`);
            } else {
                throw new Error(data.message || 'Sort failed');
            }
        } catch (error) {
            console.error('Sort error:', error);
            this.showNotification('Failed to sort products', 'error');
        } finally {
            this.hideLoading();
        }
    }

    handleInfiniteScroll() {
        const { scrollTop, scrollHeight, clientHeight } = document.documentElement;
        const currentPage = parseInt(new URLSearchParams(window.location.search).get('page')) || 1;

        if (scrollTop + clientHeight >= scrollHeight - 100 && !this.isLoading) {
            this.loadMoreBooks(currentPage + 1);
        }
    }

    async loadMoreBooks(nextPage) {
        if (this.isLoading) return;

        this.isLoading = true;

        const loadingIndicator = document.createElement('div');
        loadingIndicator.className = 'loading-more';
        loadingIndicator.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading more books...';
        this.productsGrid.appendChild(loadingIndicator);

        try {
            const response = await fetch(`featured.php?page=${nextPage}&ajax=1`);

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const html = await response.text();
            loadingIndicator.remove();

            const tempDiv = document.createElement('div');
            tempDiv.innerHTML = html;
            const newBooksHTML = tempDiv.querySelector('.products-grid').innerHTML;

            this.productsGrid.innerHTML += newBooksHTML;

            // Update URL without reloading
            const url = new URL(window.location);
            url.searchParams.set('page', nextPage);
            window.history.pushState({}, '', url);

            // Initialize lazy loading for new images
            this.initLazyLoading();
        } catch (error) {
            console.error('Load more error:', error);
            loadingIndicator.innerHTML = '<span style="color: #ef4444;">Failed to load more books</span>';
            setTimeout(() => loadingIndicator.remove(), 2000);
        } finally {
            this.isLoading = false;
        }
    }

    filterByPrice(maxPrice) {
        const productCards = document.querySelectorAll('.product-card');

        productCards.forEach(card => {
            const priceText = card.querySelector('.current-price').textContent;
            // Remove non-numeric characters except for the decimal point
            const price = parseFloat(priceText.replace(/[^0-9.]/g, ''));

            if (price <= maxPrice) {
                card.style.display = 'block';
            } else {
                card.style.display = 'none';
            }
        });
    }

    initLazyLoading() {
        // Native lazy loading is supported in modern browsers
        const images = document.querySelectorAll('.product-image img');
        images.forEach(img => {
            img.loading = 'lazy';
            img.classList.add('loaded');
        });
    }

    updateProductsGrid(books) {
        if (!this.productsGrid) return;

        // Clear existing content
        this.productsGrid.innerHTML = '';

        if (books.length === 0) {
            this.productsGrid.innerHTML = `
                <div class="no-products">
                    <i class="fas fa-book-open fa-3x"></i>
                    <h3>No books found</h3>
                    <p>Try a different search term or filter.</p>
                </div>
            `;
            return;
        }

        // Generate HTML for each book
        books.forEach(book => {
            const bookCard = this.createBookCard(book);
            this.productsGrid.appendChild(bookCard);
        });
    }

    createBookCard(book) {
        const card = document.createElement('div');
        card.className = 'product-card';
        card.innerHTML = `
            ${book.discount > 0 ? `<div class="discount-badge">-${book.discount}%</div>` : ''}
            <div class="product-image">
                <img src="${book.image_url}" alt="${book.title}" loading="lazy"
                     onerror="this.src='https://via.placeholder.com/200x250/cccccc/666666?text=No+Image'">
                <div class="quick-view">Quick View</div>
            </div>
            <div class="product-info">
                <h3 class="product-title" title="${book.title}">
                    ${book.title.length > 50 ? book.title.substring(0, 50) + '...' : book.title}
                </h3>
                <p class="product-author">by ${book.author}</p>
                <div class="product-rating">
                    <div class="stars">
                        ${this.generateStarRating(book.rating)}
                    </div>
                    <span class="review-count">(${book.review_count || Math.floor(Math.random() * 451) + 50})</span>
                </div>
                <div class="product-price">
                    ${book.discount > 0 ? `<span class="original-price">₹${book.original_price}</span>` : ''}
                    <span class="current-price">₹${book.price}</span>
                    ${book.discount > 0 ? `<span class="save-amount">Save ₹${(book.original_price - book.price).toFixed(2)}</span>` : ''}
                </div>
                <button class="add-to-cart-btn" data-book-id="${book.id}">
                    <i class="fas fa-cart-plus"></i> Add to Cart
                </button>
                <div class="product-actions">
                    <button class="wishlist-btn" title="Add to Wishlist">
                        <i class="far fa-heart"></i>
                    </button>
                    <button class="compare-btn" title="Add to Compare">
                        <i class="fas fa-balance-scale"></i>
                    </button>
                </div>
            </div>
        `;
        return card;
    }

    generateStarRating(rating) {
        const fullStars = Math.floor(rating);
        const hasHalfStar = (rating - fullStars) >= 0.5;
        const emptyStars = 5 - fullStars - (hasHalfStar ? 1 : 0);

        let starsHTML = '';

        for (let i = 0; i < fullStars; i++) {
            starsHTML += '<i class="fas fa-star"></i>';
        }

        if (hasHalfStar) {
            starsHTML += '<i class="fas fa-star-half-alt"></i>';
        }

        for (let i = 0; i < emptyStars; i++) {
            starsHTML += '<i class="far fa-star"></i>';
        }

        starsHTML += `<span class="rating-number">${rating.toFixed(1)}</span>`;

        return starsHTML;
    }

    updateResultsCount(count, query = '') {
        const resultsElement = document.querySelector('.results-count');
        if (resultsElement) {
            const totalBooks = parseInt(resultsElement.getAttribute('data-total-books'));
            if (query) {
                resultsElement.textContent = `Showing ${count} results for "${query}"`;
            } else {
                resultsElement.textContent = `Showing ${count} of ${totalBooks} results`;
            }
        }
    }

    updateCartCount(count) {
        if (this.cartCount) {
            this.cartCount.textContent = count;
            this.cartCount.style.display = count > 0 ? 'flex' : 'none';
        }
    }

    updateCartCountFromSession() {
        // Try to get cart count from session
        fetch('get_cart_count.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.updateCartCount(data.cart_count);
                }
            })
            .catch(console.error);
    }

    showLoading() {
        let overlay = document.getElementById('loadingOverlay');
        if (!overlay) {
            overlay = document.createElement('div');
            overlay.id = 'loadingOverlay';
            overlay.style.cssText = `
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(255, 255, 255, 0.9);
                display: flex;
                justify-content: center;
                align-items: center;
                z-index: 9999;
                backdrop-filter: blur(3px);
            `;
            overlay.innerHTML = `
                <div class="loading-spinner" style="text-align: center;">
                    <i class="fas fa-spinner fa-spin fa-3x" style="color: #6366f1;"></i>
                    <p style="margin-top: 20px; color: #64748b; font-weight: 500;">Loading...</p>
                </div>
            `;
            document.body.appendChild(overlay);
        }
        overlay.style.display = 'flex';
    }

    hideLoading() {
        const overlay = document.getElementById('loadingOverlay');
        if (overlay) {
            overlay.style.display = 'none';
        }
    }

    showNotification(message, type = 'info') {
        // Remove existing notifications
        const existing = document.querySelector('.notification');
        if (existing) existing.remove();

        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            background: ${type === 'success' ? '#10b981' : type === 'error' ? '#ef4444' : type === 'warning' ? '#f59e0b' : '#3b82f6'};
            color: white;
            border-radius: 12px;
            box-shadow: 0 10px 25px -5px rgba(0,0,0,0.2);
            z-index: 10000;
            animation: slideIn 0.3s ease;
            max-width: 350px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 500;
        `;

        const icon = type === 'success' ? 'fa-check-circle' :
            type === 'error' ? 'fa-exclamation-circle' :
                type === 'warning' ? 'fa-exclamation-triangle' : 'fa-info-circle';

        notification.innerHTML = `
            <i class="fas ${icon}"></i>
            <span>${message}</span>
        `;

        document.body.appendChild(notification);

        // Auto remove after 3 seconds
        setTimeout(() => {
            notification.style.animation = 'slideOut 0.3s ease';
            setTimeout(() => notification.remove(), 300);
        }, 3000);

        // Add animation styles if not already present
        if (!document.querySelector('#notification-styles')) {
            const style = document.createElement('style');
            style.id = 'notification-styles';
            style.textContent = `
                @keyframes slideIn {
                    from {
                        transform: translateX(100%);
                        opacity: 0;
                    }
                    to {
                        transform: translateX(0);
                        opacity: 1;
                    }
                }
                @keyframes slideOut {
                    from {
                        transform: translateX(0);
                        opacity: 1;
                    }
                    to {
                        transform: translateX(100%);
                        opacity: 0;
                    }
                }
            `;
            document.head.appendChild(style);
        }
    }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.bookStore = new BookStore();
});