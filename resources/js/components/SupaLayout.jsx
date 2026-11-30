import { Link } from '@inertiajs/react';
import { ChevronRight, LayoutDashboard, Menu } from 'lucide-react';
import { useState } from 'react';
import logo from '../../images/supa_logo.png';

function Navbar({ url, userName, expanded, toggle }) {
    return <header className="topbar">
        <button type="button" className="mobile-sidebar-toggle" onClick={toggle}
            aria-label="Menu navigasi" aria-controls="appSidebar" aria-expanded={expanded}><Menu /></button>
        <Link className="topbar-company" href={url}>
            <img className="topbar-logo" src={logo} alt="Logo SUPA" />
            <span className="topbar-company-copy">
                <strong>PT SUPA SURYA NIAGA</strong>
                <small>Production System</small>
            </span>
        </Link>
        <div className="topbar-trailing">
            <span className="topbar-name">{userName}</span>
            <div className="avatar" aria-hidden="true">{userName.slice(0, 1).toUpperCase()}</div>
        </div>
    </header>;
}

function Sidebar({ url, expanded, toggle }) {
    return <aside className="side" id="appSidebar">
        <div className="side-inner">
            <nav className="sidebar-nav" aria-label="Navigasi utama">
                <Link className="nav-item active" href={url} aria-current="page" aria-label="Lot Number Generator">
                    <LayoutDashboard aria-hidden="true" />
                    <span className="nav-label">Lot Number Generator</span>
                </Link>
            </nav>
        </div>
        <button type="button" className="sidebar-float-toggle" aria-label="Ubah ukuran sidebar"
            aria-controls="appSidebar" aria-expanded={expanded} onClick={toggle}>
            <ChevronRight style={{ transform: expanded ? 'rotate(180deg)' : undefined }} />
        </button>
    </aside>;
}
 
export default function SupaLayout({ children, url, userName }) {
    const [expanded, setExpanded] = useState(false);
    const toggle = () => setExpanded((previous) => !previous);

    return <div className={`shell ${expanded ? 'sidebar-expanded' : ''}`}
        onKeyDown={(event) => { if (event.key === 'Escape') setExpanded(false); }}>
        <Navbar {...{ url, userName, expanded, toggle }} />
        <Sidebar {...{ url, expanded, toggle }} />
        <button className="mobile-backdrop" type="button" aria-label="Tutup sidebar" onClick={() => setExpanded(false)} />
        <div className="page-area"><main className="page-main">{children}</main></div>
    </div>;
}
