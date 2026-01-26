import Alpine from "alpinejs";

/**
 * Alpine.js component for mobile basket navigation
 * Handles Intersection Observer for sticky navigation dots
 */
Alpine.data("basketScroller", () => ({
    activeBasketIndex: 0,

    init() {
        // Intersection Observer for sticky header navigation
        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        const basketId = entry.target.id.replace("basket-", "");
                        const index = ["core", "shadow", "astro"].indexOf(
                            basketId,
                        );
                        if (index !== -1) {
                            this.activeBasketIndex = index;
                        }
                    }
                });
            },
            {
                threshold: 0.5,
                rootMargin: "-50px 0px -50px 0px",
            },
        );

        // Observe basket elements once they're rendered
        this.$nextTick(() => {
            document.querySelectorAll('[id^="basket-"]').forEach((el) => {
                observer.observe(el);
            });
        });
    },

    // Smooth scroll to basket by index
    scrollToBasket(index) {
        const basketIds = ["basket-core", "basket-shadow", "basket-astro"];
        const element = document.getElementById(basketIds[index]);
        if (element) {
            element.scrollIntoView({
                behavior: "smooth",
                block: "start",
            });
        }
    },
}));
