<button type="button"
        onclick="(function(btn){var dark=document.documentElement.classList.toggle('dark');localStorage.setItem('theme',dark?'dark':'light');var label=dark?'Switch to light mode':'Switch to dark mode';btn.setAttribute('aria-label',label);btn.setAttribute('title',label);window.dispatchEvent(new CustomEvent('theme-changed',{detail:{dark:dark}}));})(this)"
        class="w-11 h-11 sm:w-9 sm:h-9 inline-flex items-center justify-center rounded-full hover:bg-surface-soft dark:hover:bg-slate-700 text-ink dark:text-slate-200 transition-colors"
        aria-label="Switch color theme"
        title="Switch color theme">
    <svg class="w-5 h-5 hidden dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
        <circle cx="12" cy="12" r="4"/>
        <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41"/>
    </svg>
    <svg class="w-5 h-5 block dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79Z"/>
    </svg>
</button>
