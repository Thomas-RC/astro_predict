import Alpine from "alpinejs";

/**
 * Main Alpine.js component for Dashboard Generator
 * Handles form state, validation, API communication, and result display
 */
Alpine.data("sessionGenerator", (config) => ({
    // Configuration injected from Blade
    config: config, // { minBudget, couponPrice, today, maxDate }

    // Form data (with persistence for drafts)
    dreamText: Alpine.$persist("").as("draft_dream"),
    budget: Alpine.$persist(7.5).as("draft_budget"),
    targetDate: "",
    timeSlot: "evening",

    // UI state
    loading: false,
    result: null,
    error: null,
    loadingMessageIndex: 0,
    loadingMessages: [
        "Analiza symboli snu...",
        "Konsultacja z modelem ML...",
        "Obliczanie prawdopodobieństw...",
        "Przygotowywanie strategii CORE...",
        "Identyfikacja zimnych liczb...",
        "Obliczanie numerologii ASTRO...",
        "Finalizacja kuponów...",
    ],

    // Field-level errors
    dreamTextError: null,
    budgetError: null,

    // Flag for empty state
    isFirstLoad: true,

    // Initialization
    init() {
        // Set default target date (tomorrow)
        if (!this.targetDate) {
            const tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);
            this.targetDate = tomorrow.toISOString().split("T")[0];
        }

        // Rotate loading messages every 800ms
        setInterval(() => {
            if (this.loading) {
                this.loadingMessageIndex =
                    (this.loadingMessageIndex + 1) %
                    this.loadingMessages.length;
            }
        }, 800);

        // Watch for field changes to validate
        this.$watch("dreamText", (value) => {
            if (value.length === 0) {
                this.dreamTextError = null;
            } else if (value.length < 10) {
                this.dreamTextError = "Opis snu musi mieć minimum 10 znaków";
            } else if (value.length > 500) {
                this.dreamTextError =
                    "Opis snu może mieć maksymalnie 500 znaków";
            } else {
                this.dreamTextError = null;
            }
        });

        this.$watch("budget", (value) => {
            if (value < this.config.minBudget) {
                this.budgetError = `Minimalny budżet to ${this.config.minBudget} PLN`;
            } else if (value > 1000) {
                this.budgetError = "Maksymalny budżet to 1000 PLN";
            } else {
                this.budgetError = null;
            }
        });
    },

    // Computed: Current loading message
    get currentLoadingMessage() {
        return this.loadingMessages[this.loadingMessageIndex];
    },

    // Computed: Estimated coupon count
    get estimatedCouponCount() {
        if (this.budget < this.config.minBudget) return 0;
        return Math.floor(this.budget / this.config.couponPrice);
    },

    // Computed: Form validation
    get isFormValid() {
        // Dream text (optional, but if provided must be 10-500 chars)
        if (this.dreamText.length > 0 && this.dreamText.length < 10) {
            return false;
        }
        if (this.dreamText.length > 500) {
            return false;
        }

        // Budget
        if (this.budget < this.config.minBudget || this.budget > 1000) {
            return false;
        }

        // Target date
        if (!this.targetDate) {
            return false;
        }

        // Time slot
        if (!["afternoon", "evening"].includes(this.timeSlot)) {
            return false;
        }

        return true;
    },

    // Method: Generate session (API call)
    async generateSession() {
        if (!this.isFormValid) return;

        this.loading = true;
        this.error = null;
        this.loadingMessageIndex = 0;
        this.isFirstLoad = false;

        // Smooth scroll to results placeholder
        this.$nextTick(() => {
            const resultsEl = document.getElementById("results");
            if (resultsEl) {
                resultsEl.scrollIntoView({
                    behavior: "smooth",
                    block: "start",
                });
            }
        });

        try {
            const response = await fetch("/api/sessions", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    Accept: "application/json",
                    "X-CSRF-TOKEN": document.querySelector(
                        'meta[name="csrf-token"]',
                    ).content,
                },
                credentials: "same-origin",
                body: JSON.stringify({
                    dream_text: this.dreamText || null,
                    budget: this.budget,
                    target_draw_date: this.targetDate,
                    target_time_slot: this.timeSlot,
                }),
            });

            const data = await response.json();

            if (!response.ok) {
                // Handle errors
                if (response.status === 422) {
                    // Validation errors
                    this.handleValidationErrors(data.errors);
                } else if (response.status === 503) {
                    throw new Error(
                        "Serwis tymczasowo niedostępny. Spróbuj ponownie za chwilę.",
                    );
                } else if (response.status === 429) {
                    const retryAfter =
                        response.headers.get("Retry-After") || 60;
                    throw new Error(
                        `Zbyt wiele żądań. Spróbuj ponownie za ${retryAfter} sekund.`,
                    );
                } else {
                    throw new Error(data.message || "Wystąpił błąd");
                }
                return;
            }

            // Success
            this.result = data.data;

            // Clear drafts on success
            localStorage.removeItem("draft_dream");
            localStorage.removeItem("draft_budget");

            // Success toast
            this.$dispatch("toast", {
                type: "success",
                message: "Strategia wygenerowana pomyślnie! 🎉",
            });

            // Warning if Gemini fallback
            if (!data.data.ai_available) {
                this.$dispatch("toast", {
                    type: "warning",
                    message:
                        "Interpretacja snu tymczasowo niedostępna. Używam analizy statystycznej.",
                });
            }
        } catch (e) {
            this.error = e.message;
            this.$dispatch("toast", {
                type: "error",
                message: this.error,
            });
        } finally {
            this.loading = false;
        }
    },

    // Method: Handle validation errors (422)
    handleValidationErrors(errors) {
        if (errors.dream_text) {
            this.dreamTextError = errors.dream_text[0];
        }
        if (errors.budget) {
            this.budgetError = errors.budget[0];
        }
        // targetDate and timeSlot errors shown in toast
        if (errors.target_draw_date || errors.target_time_slot) {
            const errorMsg =
                errors.target_draw_date?.[0] || errors.target_time_slot?.[0];
            this.$dispatch("toast", {
                type: "error",
                message: errorMsg,
            });
        }
    },

    // Method: Reset form
    resetForm() {
        if (
            confirm(
                "Czy na pewno chcesz zresetować formularz i wygenerować nową strategię?",
            )
        ) {
            this.dreamText = "";
            this.budget = 7.5;
            const tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);
            this.targetDate = tomorrow.toISOString().split("T")[0];
            this.timeSlot = "evening";
            this.result = null;
            this.error = null;
            this.dreamTextError = null;
            this.budgetError = null;

            // Scroll to top
            window.scrollTo({ top: 0, behavior: "smooth" });
        }
    },
}));
