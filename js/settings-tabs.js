(function() {
    'use strict';
    const shared = window.OCA && window.OCA.BrTop && window.OCA.BrTop.Shared;
    if (!shared || !shared.ui || !shared.ui.Tabs) return;
    // Tab-Verhalten (Klick, ArrowLeft/Right/Home/End, aria-selected, roving
    // tabindex, Panel-Umschaltung ueber aria-controls) kommt aus shared.ui.Tabs.
    new shared.ui.Tabs({ tabSelector: '[data-brtop-tab]' });
})();
