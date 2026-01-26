import Alpine from "alpinejs";

/**
 * Session Detail Alpine.js Component
 * Manages the session detail view with tabs, scroll tracking, and deletion.
 */
Alpine.data("sessionDetail", (sessionId, baskets) => ({
    // Props (injected from Blade)
    sessionId: sessionId,
    baskets: baskets,

    // UI State
    activeTab: "core", // Desktop tabs
    activeBasketIndex: 0, // Mobile scroll tracking
    deleting: false, // Delete modal state

    /**
     * Initialize component
     */
    init() {
        // Set initial active tab to first basket with coupons
        this.setInitialActiveTab();
    },

    /**
     * Set initial active tab to first non-empty basket
     */
    setInitialActiveTab() {
        const strategies = ["core", "shadow", "astro"];

        for (const strategy of strategies) {
            if (this.baskets[strategy] && this.baskets[strategy].length > 0) {
                this.activeTab = strategy;
                this.activeBasketIndex = strategies.indexOf(strategy);
                break;
            }
        }
    },

    /**
     * Desktop: Switch tab
     */
    switchTab(tab) {
        this.activeTab = tab;
    },

    /**
     * Mobile: Scroll to basket
     */
    scrollToBasket(strategy) {
        const index = ["core", "shadow", "astro"].indexOf(strategy);
        this.activeBasketIndex = index;

        const element = document.getElementById(`basket-${strategy}`);
        if (element) {
            element.scrollIntoView({
                behavior: "smooth",
                block: "start",
            });
        }
    },

    /**
     * Mobile: Setup Intersection Observer for scroll tracking
     */
    setupScrollTracking() {
        // Only setup on mobile
        if (window.innerWidth >= 768) return;

        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        const index = parseInt(
                            entry.target.dataset.basketIndex,
                            10,
                        );
                        if (!isNaN(index)) {
                            this.activeBasketIndex = index;
                        }
                    }
                });
            },
            {
                threshold: 0.5,
                rootMargin: "-20% 0px -20% 0px",
            },
        );

        // Observe all basket elements
        document.querySelectorAll('[id^="basket-"]').forEach((el) => {
            observer.observe(el);
        });
    },

    /**
     * Confirm and execute session deletion
     */
    async confirmDelete() {
        if (this.deleting) return;

        this.deleting = true;

        try {
            const response = await fetch(`/api/sessions/${this.sessionId}`, {
                method: "DELETE",
                headers: {
                    Accept: "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                    "X-CSRF-TOKEN":
                        document.querySelector('meta[name="csrf-token"]')
                            ?.content || "",
                },
                credentials: "same-origin",
            });

            if (!response.ok) {
                const data = await response.json().catch(() => ({}));
                throw new Error(
                    data.message || `HTTP error! status: ${response.status}`,
                );
            }

            // Success toast
            this.$dispatch("toast", {
                type: "success",
                message: "Sesja została usunięta.",
            });

            // Close modal
            this.$dispatch("close-modal", "delete-session");

            // Redirect after short delay
            setTimeout(() => {
                window.location.href = "/history";
            }, 1500);
        } catch (error) {
            console.error("Error deleting session:", error);

            this.$dispatch("toast", {
                type: "error",
                message:
                    error.message ||
                    "Nie udało się usunąć sesji. Spróbuj ponownie.",
            });
        } finally {
            this.deleting = false;
        }
    },

    /**
     * Get basket count for a strategy
     */
    getBasketCount(strategy) {
        return this.baskets[strategy]?.length || 0;
    },

    /**
     * Check if basket is empty
     */
    isBasketEmpty(strategy) {
        return this.getBasketCount(strategy) === 0;
    },
}));

export default {};
