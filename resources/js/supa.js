import { createIcons, Hash, ClipboardList, Truck, ChevronRight, LayoutDashboard, Menu } from 'lucide';

// Impor ikon yang dipakai saja agar Vite bisa tree-shake bundle.
createIcons({ icons: { Hash, ClipboardList, Truck, ChevronRight, LayoutDashboard, Menu } });

const shell = document.getElementById('appShell');
const toggle = document.getElementById('sidebarToggle');
const backdrop = document.getElementById('sidebarBackdrop');
const mobileToggle = document.getElementById('mobileSidebarToggle');
const mobileQuery = window.matchMedia('(max-width: 740px)');

if (shell && toggle) {
  // Selalu collapsed saat halaman baru dibuka, tidak disimpan di storage.
  const updateSidebar = (isOpen) => {
    shell.classList.toggle('sidebar-expanded', isOpen);
    toggle.setAttribute('aria-expanded', String(isOpen));
    toggle.setAttribute('aria-label', isOpen ? 'Tutup sidebar' : 'Buka sidebar');
    if (backdrop) backdrop.setAttribute('aria-hidden', String(!isOpen));
    mobileToggle?.setAttribute('aria-expanded', String(isOpen));
    mobileToggle?.setAttribute('aria-label', isOpen ? 'Tutup sidebar' : 'Buka sidebar');
    const arrow = toggle.querySelector('svg');
    if (arrow) arrow.style.transform = isOpen ? 'rotate(180deg)' : 'rotate(0deg)';
  };
  updateSidebar(false);
  toggle.addEventListener('click', () => updateSidebar(!shell.classList.contains('sidebar-expanded')));
  mobileToggle?.addEventListener('click', () => updateSidebar(!shell.classList.contains('sidebar-expanded')));
  backdrop?.addEventListener('click', () => updateSidebar(false));
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && mobileQuery.matches) updateSidebar(false);
  });
  mobileQuery.addEventListener('change', () => updateSidebar(false));
}


import './lot-spreadsheet.js';
