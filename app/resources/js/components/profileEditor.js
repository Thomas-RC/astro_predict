/**
 * Profile Editor Alpine.js Component
 * Manages user profile editing with validation, API communication, and account deletion.
 */
export default (userData) => ({
    // Original data (for change detection)
    originalUser: userData,

    // Editable fields
    name: userData.name || "",
    birthDate: userData.birth_date || "",

    // UI State
    saving: false,
    errors: {},

    // Delete account state
    showModal: false,
    confirmationText: "",
    deleting: false,

    /**
     * Computed: Check if form has unsaved changes
     */
    get hasChanges() {
        return (
            this.name !== (this.originalUser.name || "") ||
            this.birthDate !== (this.originalUser.birth_date || "")
        );
    },

    /**
     * Computed: Calculate age from birth date
     */
    get age() {
        if (!this.birthDate) return null;

        const today = new Date();
        const birth = new Date(this.birthDate);

        if (isNaN(birth.getTime())) return null;

        let age = today.getFullYear() - birth.getFullYear();
        const monthDiff = today.getMonth() - birth.getMonth();

        if (
            monthDiff < 0 ||
            (monthDiff === 0 && today.getDate() < birth.getDate())
        ) {
            age--;
        }

        return age;
    },

    /**
     * Computed: Check if user is at least 18 years old
     */
    get isAtLeast18() {
        return this.age === null || this.age >= 18;
    },

    /**
     * Computed: Check if form is valid for submission
     */
    get isValid() {
        return (
            this.name.trim().length > 0 &&
            this.birthDate !== "" &&
            this.isAtLeast18
        );
    },

    /**
     * Computed: Check if delete confirmation is valid
     */
    get canDelete() {
        return this.confirmationText.toUpperCase() === "USUŃ";
    },

    /**
     * Save profile changes via API
     */
    async save() {
        if (!this.hasChanges || !this.isValid || this.saving) return;

        this.saving = true;
        this.errors = {};

        try {
            const response = await fetch("/api/user", {
                method: "PUT",
                headers: {
                    "Content-Type": "application/json",
                    Accept: "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                    "X-CSRF-TOKEN":
                        document.querySelector('meta[name="csrf-token"]')
                            ?.content || "",
                },
                credentials: "same-origin",
                body: JSON.stringify({
                    name: this.name.trim(),
                    birth_date: this.birthDate,
                }),
            });

            const data = await response.json();

            if (!response.ok) {
                // Handle validation errors (422)
                if (response.status === 422 && data.errors) {
                    this.errors = data.errors;
                    this.$dispatch("toast", {
                        type: "error",
                        message: "Popraw błędy w formularzu.",
                    });
                    return;
                }

                throw new Error(
                    data.message || `HTTP error! status: ${response.status}`,
                );
            }

            // Update original data after successful save
            this.originalUser = {
                ...this.originalUser,
                name: this.name.trim(),
                birth_date: this.birthDate,
            };

            // Success toast
            this.$dispatch("toast", {
                type: "success",
                message: "Profil został zaktualizowany.",
            });
        } catch (error) {
            console.error("Error saving profile:", error);

            this.$dispatch("toast", {
                type: "error",
                message:
                    error.message ||
                    "Nie udało się zapisać zmian. Spróbuj ponownie.",
            });
        } finally {
            this.saving = false;
        }
    },

    /**
     * Confirm and execute account deletion
     */
    async confirmDelete() {
        if (!this.canDelete || this.deleting) return;

        this.deleting = true;

        try {
            const response = await fetch("/api/user", {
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
                message: "Konto zostało usunięte.",
            });

            // Close modal
            this.showModal = false;

            // Redirect after short delay
            setTimeout(() => {
                window.location.href = "/";
            }, 1500);
        } catch (error) {
            console.error("Error deleting account:", error);

            this.$dispatch("toast", {
                type: "error",
                message:
                    error.message ||
                    "Nie udało się usunąć konta. Spróbuj ponownie.",
            });
        } finally {
            this.deleting = false;
        }
    },

    /**
     * Close delete modal and reset confirmation
     */
    closeDeleteModal() {
        this.showModal = false;
        this.confirmationText = "";
    },
});
