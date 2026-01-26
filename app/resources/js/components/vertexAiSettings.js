/**
 * Vertex AI Settings Alpine.js Component
 * Manages Vertex AI configuration with form validation, API communication, and connection testing.
 */
export default (existingConfig) => ({
    // Form Data
    projectId: existingConfig?.project_id || "",
    serviceAccountKey: "",
    region: existingConfig?.region || "europe-west1",
    modelId: existingConfig?.model_id || "gemini-2.0-flash",
    enabled: existingConfig?.enabled ?? true,

    // UI State
    saving: false,
    testing: false,
    deleting: false,
    showModal: false,
    errors: {},
    testResult: null,

    // Config state
    hasExistingConfig: !!existingConfig,
    hasKey: existingConfig?.has_key || false,

    /**
     * Computed: Check if form is valid for submission
     */
    get isFormValid() {
        // Project ID is always required
        if (!this.projectId.trim()) return false;

        // Service Account Key is required only for new configs
        if (!this.hasExistingConfig && !this.serviceAccountKey.trim())
            return false;

        // Region is always required
        if (!this.region) return false;

        // Model is always required
        if (!this.modelId) return false;

        return true;
    },

    /**
     * Test connection to Vertex AI
     */
    async testConnection() {
        if (this.testing || !this.projectId) return;

        this.testing = true;
        this.testResult = null;

        try {
            const response = await fetch("/api/settings/vertex-ai/test", {
                method: "POST",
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
                    project_id: this.projectId.trim(),
                    service_account_key: this.serviceAccountKey.trim() || null,
                    region: this.region,
                }),
            });

            const data = await response.json();

            this.testResult = {
                success: data.success,
                message: data.message,
                model: data.model_available,
            };

            if (data.success) {
                this.$dispatch("toast", {
                    type: "success",
                    message: "Połączenie działa poprawnie!",
                });
            }
        } catch (error) {
            console.error("Error testing connection:", error);

            this.testResult = {
                success: false,
                message: "Błąd podczas testowania połączenia.",
            };

            this.$dispatch("toast", {
                type: "error",
                message: "Nie udało się przetestować połączenia.",
            });
        } finally {
            this.testing = false;
        }
    },

    /**
     * Save Vertex AI configuration
     */
    async save() {
        if (!this.isFormValid || this.saving) return;

        this.saving = true;
        this.errors = {};

        try {
            const payload = {
                project_id: this.projectId.trim(),
                region: this.region,
                model_id: this.modelId,
                enabled: this.enabled,
            };

            // Only include service account key if provided
            if (this.serviceAccountKey.trim()) {
                payload.service_account_key = this.serviceAccountKey.trim();
            }

            const response = await fetch("/settings/vertex-ai", {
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
                body: JSON.stringify(payload),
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

            // Update state after successful save
            this.hasExistingConfig = true;
            this.hasKey = true;
            this.serviceAccountKey = ""; // Clear key field after save

            this.$dispatch("toast", {
                type: "success",
                message: "Ustawienia zostały zapisane.",
            });
        } catch (error) {
            console.error("Error saving settings:", error);

            this.$dispatch("toast", {
                type: "error",
                message: error.message || "Nie udało się zapisać ustawień.",
            });
        } finally {
            this.saving = false;
        }
    },

    /**
     * Delete Vertex AI configuration
     */
    async deleteConfig() {
        if (this.deleting) return;

        this.deleting = true;

        try {
            const response = await fetch("/settings/vertex-ai", {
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

            // Reset form state
            this.hasExistingConfig = false;
            this.hasKey = false;
            this.projectId = "";
            this.serviceAccountKey = "";
            this.region = "europe-west1";
            this.modelId = "gemini-2.0-flash";
            this.enabled = true;
            this.testResult = null;

            // Close modal
            this.showModal = false;

            this.$dispatch("toast", {
                type: "success",
                message: "Konfiguracja została usunięta.",
            });
        } catch (error) {
            console.error("Error deleting config:", error);

            this.$dispatch("toast", {
                type: "error",
                message: error.message || "Nie udało się usunąć konfiguracji.",
            });
        } finally {
            this.deleting = false;
        }
    },

    /**
     * Close delete modal
     */
    closeDeleteModal() {
        this.showModal = false;
    },
});
