import './bootstrap';
import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import persist from '@alpinejs/persist';

// Import Alpine components
import onboardingForm from './components/onboardingForm';
import './components/sessionGenerator';
import './components/basketScroller';
import './components/sessionHistory';
import './components/sessionDetail';
import './components/profileEditor';

// Import stores
import './stores/toasts';

// Register Alpine plugins
Alpine.plugin(collapse);
Alpine.plugin(persist);

// Register Alpine components
Alpine.data('onboardingForm', onboardingForm);

// FAQ Accordion Component
Alpine.data('faqAccordion', () => ({
    activeIndex: null,

    toggle(index) {
        this.activeIndex = this.activeIndex === index ? null : index;
    }
}));

// Start Alpine
window.Alpine = Alpine;
Alpine.start();
