import Alpine from "alpinejs";

/**
 * Global Toast Notification Store
 * Usage: this.$dispatch('toast', { type: 'success', message: '...' })
 */
Alpine.store("toasts", {
    items: [],
    nextId: 1,

    add(toast) {
        const id = this.nextId++;
        const item = {
            id,
            type: toast.type || "info", // success, warning, error, info
            message: toast.message,
            duration: toast.duration || 5000,
        };

        this.items.push(item);

        // Auto-dismiss after duration
        if (item.duration > 0) {
            setTimeout(() => this.remove(id), item.duration);
        }
    },

    remove(id) {
        this.items = this.items.filter((t) => t.id !== id);
    },

    clear() {
        this.items = [];
    },
});

// Global event listener for toast events
document.addEventListener("alpine:init", () => {
    document.addEventListener("toast", (e) => {
        Alpine.store("toasts").add(e.detail);
    });
});
