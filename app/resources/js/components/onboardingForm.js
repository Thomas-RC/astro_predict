/**
 * Alpine.js component for onboarding form
 * Handles birth date input, age calculation, validation, and API submission
 */
export default function onboardingForm(config) {
    return {
        // Configuration
        minDate: config.minDate,
        maxDate: config.maxDate,
        csrfToken: config.csrfToken,

        // Form state
        formData: {
            birth_date: "",
        },
        age: null,
        ageYearsText: "",

        // UI state
        isSubmitting: false,
        errors: {},

        /**
         * Initialize component
         */
        init() {
            // Component is ready
            console.log("Onboarding form initialized");
        },

        /**
         * Calculate age from birth date
         */
        calculateAge() {
            this.errors = {}; // Clear errors on input change

            if (!this.formData.birth_date) {
                this.age = null;
                this.ageYearsText = "";
                return;
            }

            const birthDate = new Date(this.formData.birth_date);
            const today = new Date();

            let age = today.getFullYear() - birthDate.getFullYear();
            const monthDiff = today.getMonth() - birthDate.getMonth();

            // Adjust if birthday hasn't occurred this year
            if (
                monthDiff < 0 ||
                (monthDiff === 0 && today.getDate() < birthDate.getDate())
            ) {
                age--;
            }

            this.age = age;
            this.ageYearsText = this.pluralizeYears(age);

            // Client-side validation
            if (age < 18) {
                this.errors.birth_date = "Musisz mieć ukończone 18 lat.";
            } else if (age > 100) {
                this.errors.birth_date = "Nieprawidłowa data urodzenia.";
            }
        },

        /**
         * Polish pluralization for "years"
         * @param {number} count - Number of years
         * @returns {string} - Pluralized form
         */
        pluralizeYears(count) {
            if (count === 1) {
                return "rok";
            } else if (
                count % 10 >= 2 &&
                count % 10 <= 4 &&
                (count % 100 < 10 || count % 100 >= 20)
            ) {
                return "lata";
            } else {
                return "lat";
            }
        },

        /**
         * Submit form via AJAX
         */
        async submitForm() {
            // Prevent double submission
            if (this.isSubmitting) {
                return;
            }

            // Validate before submission
            if (this.errors.birth_date) {
                return;
            }

            this.isSubmitting = true;
            this.errors = {};

            try {
                const response = await fetch("/api/user", {
                    method: "PATCH",
                    headers: {
                        "Content-Type": "application/json",
                        Accept: "application/json",
                        "X-CSRF-TOKEN": this.csrfToken,
                    },
                    credentials: "same-origin",
                    body: JSON.stringify(this.formData),
                });

                const data = await response.json();

                // Debug logging
                console.log("API Response:", {
                    status: response.status,
                    ok: response.ok,
                    data: data,
                });

                if (response.ok) {
                    // Success - redirect to dashboard
                    window.location.href = "/dashboard";
                } else if (response.status === 422) {
                    // Validation errors from backend
                    this.errors = data.errors || {};

                    // Show toast notification
                    if (window.Alpine && window.Alpine.store("toasts")) {
                        window.Alpine.store("toasts").add({
                            message: "Popraw błędy w formularzu.",
                            type: "error",
                        });
                    }
                } else if (response.status === 401) {
                    // Unauthenticated - redirect to login
                    throw new Error("Sesja wygasła. Zaloguj się ponownie.");
                } else if (response.status === 419) {
                    // CSRF token mismatch
                    throw new Error(
                        "Token CSRF nieprawidłowy. Odśwież stronę i spróbuj ponownie.",
                    );
                } else {
                    // Other errors
                    throw new Error(
                        data.message ||
                            `Błąd ${response.status}: Wystąpił błąd podczas zapisywania.`,
                    );
                }
            } catch (error) {
                console.error("Form submission error:", error);

                // Show toast notification
                if (window.Alpine && window.Alpine.store("toasts")) {
                    window.Alpine.store("toasts").add({
                        message:
                            error.message || "Wystąpił błąd. Spróbuj ponownie.",
                        type: "error",
                    });
                }
            } finally {
                this.isSubmitting = false;
            }
        },
    };
}
