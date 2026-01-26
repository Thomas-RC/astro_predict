import Alpine from "alpinejs";

/**
 * Session History Alpine.js Component
 * Manages the history view with pagination, session display, and deletion.
 */
Alpine.data("sessionHistory", () => ({
    // Data state
    sessions: [],
    currentPage: 1,
    lastPage: 1,
    loading: true,

    // Delete modal state
    showModal: false,
    sessionToDelete: null,
    deleting: false,

    /**
     * Initialize component - fetch first page of sessions
     */
    async init() {
        await this.fetchSessions();
    },

    /**
     * Fetch sessions from API with pagination
     */
    async fetchSessions(page = 1) {
        this.loading = true;

        try {
            const response = await fetch(`/api/sessions?page=${page}`, {
                method: "GET",
                headers: {
                    Accept: "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                },
                credentials: "same-origin",
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();

            if (page === 1) {
                this.sessions = data.data || [];
            } else {
                // Append new sessions for pagination
                this.sessions = [...this.sessions, ...(data.data || [])];
            }

            this.currentPage =
                data.meta?.current_page || data.current_page || 1;
            this.lastPage = data.meta?.last_page || data.last_page || 1;
        } catch (error) {
            console.error("Error fetching sessions:", error);
            this.$dispatch("toast", {
                type: "error",
                message:
                    "Nie udało się załadować historii sesji. Spróbuj ponownie.",
            });
        } finally {
            this.loading = false;
        }
    },

    /**
     * Load more sessions (next page)
     */
    async loadMore() {
        if (this.currentPage < this.lastPage && !this.loading) {
            await this.fetchSessions(this.currentPage + 1);
        }
    },

    /**
     * Open delete confirmation modal
     */
    openDeleteModal(session) {
        this.sessionToDelete = session;
        this.showModal = true;
    },

    /**
     * Close delete confirmation modal
     */
    closeDeleteModal() {
        this.showModal = false;
        this.sessionToDelete = null;
    },

    /**
     * Confirm and execute session deletion
     */
    async confirmDelete() {
        if (!this.sessionToDelete || this.deleting) return;

        this.deleting = true;
        const sessionId = this.sessionToDelete.id;

        // Optimistic UI update - remove from list immediately
        const originalSessions = [...this.sessions];
        this.sessions = this.sessions.filter((s) => s.id !== sessionId);

        try {
            const response = await fetch(`/api/sessions/${sessionId}`, {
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
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            this.$dispatch("toast", {
                type: "success",
                message: "Sesja została usunięta.",
            });
        } catch (error) {
            console.error("Error deleting session:", error);

            // Rollback on error
            this.sessions = originalSessions;

            this.$dispatch("toast", {
                type: "error",
                message: "Nie udało się usunąć sesji. Spróbuj ponownie.",
            });
        } finally {
            this.deleting = false;
            this.closeDeleteModal();
        }
    },

    /**
     * Format date for display
     */
    formatDate(dateString) {
        if (!dateString) return "";

        const date = new Date(dateString);
        return date.toLocaleDateString("pl-PL", {
            day: "numeric",
            month: "long",
            year: "numeric",
            hour: "2-digit",
            minute: "2-digit",
        });
    },

    /**
     * Format target draw date
     */
    formatTargetDraw(targetDraw) {
        if (!targetDraw) return "Brak daty losowania";

        const date = new Date(targetDraw);
        return `Losowanie: ${date.toLocaleDateString("pl-PL", {
            day: "numeric",
            month: "long",
            year: "numeric",
        })}`;
    },

    /**
     * Get status CSS classes
     */
    getStatusClasses(session) {
        const status = session.status || "pending";

        const classes = {
            pending: "bg-yellow-100 text-yellow-800",
            verified:
                session.hit_summary?.total_hits > 0
                    ? "bg-green-100 text-green-800"
                    : "bg-gray-100 text-gray-800",
            expired: "bg-gray-100 text-gray-500",
        };

        return classes[status] || classes["pending"];
    },

    /**
     * Get status label text
     */
    getStatusLabel(session) {
        const status = session.status || "pending";

        const labels = {
            pending: "Oczekuje",
            verified:
                session.hit_summary?.total_hits > 0
                    ? "Trafienia!"
                    : "Zweryfikowana",
            expired: "Wygasła",
        };

        return labels[status] || "Oczekuje";
    },

    /**
     * Get coupon count text with proper Polish grammar
     */
    getCouponCountText(count) {
        if (!count || count === 0) return "0 kuponów";
        if (count === 1) return "1 kupon";
        if (count >= 2 && count <= 4) return `${count} kupony`;
        return `${count} kuponów`;
    },

    /**
     * Get hits text for verified sessions
     */
    getHitsText(hitSummary) {
        if (!hitSummary) return "Brak danych";

        const total = hitSummary.total_hits || 0;

        if (total === 0) return "Brak trafień";
        if (total === 1) return "1 trafienie";
        if (total >= 2 && total <= 4) return `${total} trafienia`;
        return `${total} trafień`;
    },
}));

export default {};
