<?php
/**
 * StockSync - Landing page
 *
 * This is the front door of the application. It is what somebody sees
 * before they sign in, and it sits at the project root so the plain
 * address http://localhost/stocksync/ opens it.
 *
 * It is session aware: if you are already signed in, the header and the
 * main button take you straight to your own dashboard instead of asking
 * you to log in again.
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$currentUser = current_user();

// Where the buttons should point depends on who is looking at the page.
if ($currentUser) {
    $primaryLink  = is_manager()
        ? 'admin side/admin-dashboard.php'
        : 'staff side/dashboard.php';
    $primaryLabel = 'GO TO DASHBOARD';
} else {
    $primaryLink  = 'staff side/userlogin.php';
    $primaryLabel = 'DISCOVER STOCKSYNC';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StockSync - Universal Inventory System</title>
    <style>
        :root {
            /* Light theme: white page, black type, mustard accent */
            --bg-page:    #fbfbf9;   /* page background - near white */
            --text-dark:  #14140f;   /* main type - near black */
            --text-gray: #6b6a5e;        /* secondary type */
            --gold-accent: #c9a227;      /* mustard */
            --gold-deep: #9a7b18;        /* darker mustard, for text on white */
            --glass-bg: rgba(255, 255, 255, 0.72);
            --glass-border: rgba(201, 162, 39, 0.22);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: var(--bg-page);
            color: var(--text-dark);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow-x: hidden;
            /* The same blurry spheres, now a soft mustard wash on white */
            background-image:
                radial-gradient(circle at 80% 20%, rgba(201, 162, 39, 0.20) 0%, transparent 42%),
                radial-gradient(circle at 20% 80%, rgba(201, 162, 39, 0.16) 0%, transparent 52%),
                radial-gradient(circle at 50% 50%, rgba(201, 162, 39, 0.08) 0%, transparent 62%);
            background-attachment: fixed;
        }

        /* --- Header / Navigation --- */
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 30px 80px;
            width: 100%;
            max-width: 1440px;
            margin: 0 auto;
            box-sizing: border-box;
        }

        .logo-area {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .logo-icon {
            width: 32px;
            height: 32px;
            background: linear-gradient(135deg, var(--gold-accent), var(--gold-deep));
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: #fff;
        }

        .logo-text {
            font-weight: 700;
            font-size: 1.2rem;
            letter-spacing: 1px;
        }

        .logo-tagline {
            color: var(--text-gray);
            font-weight: 300;
            font-size: 0.95rem;
            margin-left: 5px;
        }

        nav {
            display: flex;
            align-items: center;
            gap: 30px;
        }

        nav a {
            color: var(--text-dark);
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 500;
            letter-spacing: 1px;
            opacity: 0.8;
            transition: opacity 0.3s;
        }

        nav a:hover {
            opacity: 1;
        }

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-left: 20px;
        }

        .icon-btn {
            background: none;
            border: none;
            color: var(--text-dark);
            cursor: pointer;
            opacity: 0.8;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .icon-btn:hover {
            opacity: 1;
        }

        .avatar {
            width: 32px;
            height: 32px;
            background-color: rgba(201, 162, 39, 0.25);
            border: 1px solid rgba(201, 162, 39, 0.45);
            border-radius: 50%;
        }

        /* --- Main Glass Container --- */
        main {
            flex-grow: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px 80px;
            max-width: 1440px;
            margin: 0 auto;
            width: 100%;
            box-sizing: border-box;
        }

        .glass-card {
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            padding: 60px;
            width: 100%;
            display: grid;
            grid-template-columns: 1.2fr 0.8fr;
            gap: 40px;
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            box-shadow: 0 30px 70px rgba(20, 20, 15, 0.10);
        }

        /* --- Left Content Area --- */
        .content-left {
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .sub-headline {
            font-size: 2.2rem;
            font-weight: 400;
            letter-spacing: 1px;
            color: #3d3b30;
            margin-bottom: 15px;
            line-height: 1.2;
        }

        .main-headline {
            font-size: 3.5rem;
            font-weight: 800;
            letter-spacing: 2px;
            line-height: 1.1;
            margin-bottom: 30px;
        }

        .description-paragraph {
            font-size: 1.8rem;
            font-weight: 300;
            color: #4a483c;
            line-height: 1.4;
            margin-bottom: 40px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .description-paragraph span {
            display: block;
            margin-bottom: 15px;
        }

        .cta-btn {
            align-self: flex-start;
            background: linear-gradient(var(--gold-accent), var(--gold-deep));
            border: 1px solid var(--gold-deep);
            color: #ffffff;
            padding: 14px 28px;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 600;
            letter-spacing: 1px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s ease;
            backdrop-filter: blur(5px);
            text-decoration: none;
        }

        .cta-btn:hover {
            background: linear-gradient(var(--gold-deep), var(--gold-deep));
            border-color: var(--gold-deep);
            transform: translateY(-2px);
            box-shadow: 0 8px 18px rgba(201, 162, 39, 0.28);
        }

        /* Secondary button, same language as the main one but quieter.
           Used for the second door into the system. */
        .cta-row {
            display: flex;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
        }

        .cta-btn.secondary {
            background: #ffffff;
            border-color: rgba(20, 20, 15, 0.15);
            color: var(--text-dark);
        }

        .cta-btn.secondary:hover {
            color: var(--gold-deep);
            border-color: var(--gold-accent);
            background: rgba(201, 162, 39, 0.08);
            box-shadow: none;
        }

        /* Greeting shown when somebody is already signed in */
        .signed-in-note {
            color: var(--text-gray);
            font-size: 0.9rem;
            font-weight: 300;
            letter-spacing: 0.5px;
            margin-bottom: 18px;
        }

        .signed-in-note strong {
            color: var(--gold-deep);
            font-weight: 600;
        }

        /* --- Right Illustration Area --- */
        .content-right {
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        /* Placeholder SVG styling mimicking the neon/glow line art */
        .illustration-svg {
            width: 100%;
            max-width: 420px;
            height: auto;
            filter: drop-shadow(0 4px 14px rgba(154, 123, 24, 0.22));
        }

        /* --- Footer --- */
        footer {
            padding: 30px 80px;
            max-width: 1440px;
            margin: 0 auto;
            width: 100%;
            box-sizing: border-box;
            color: var(--text-gray);
            font-size: 0.85rem;
            font-weight: 300;
            letter-spacing: 0.5px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        footer a {
            color: var(--text-gray);
            text-decoration: none;
            transition: color 0.3s;
        }

        footer a:hover {
            color: var(--gold-deep);
        }

        /* Responsive styling */
        @media (max-width: 1024px) {
            .glass-card {
                grid-template-columns: 1fr;
                padding: 40px;
            }
            .content-right {
                margin-top: 40px;
            }
            header, main, footer {
                padding: 20px 40px;
            }
        }

        @media (max-width: 720px) {
            header {
                flex-direction: column;
                gap: 20px;
                align-items: flex-start;
            }
            nav {
                gap: 18px;
                flex-wrap: wrap;
            }
            .main-headline { font-size: 2.4rem; }
            .sub-headline { font-size: 1.5rem; }
            .description-paragraph { font-size: 1.2rem; }
            header, main, footer { padding: 20px; }
            .glass-card { padding: 28px; }
        }
    </style>
</head>
<body>

    <header>
        <div class="logo-area">
            <div class="logo-icon">S</div>
            <div class="logo-text">STOCKSYNC <span class="logo-tagline">| Universal Inventory System</span></div>
        </div>
        <nav>
            <div class="nav-actions">
                <a class="icon-btn avatar"
                   href="<?php echo $currentUser ? $primaryLink : 'staff side/userlogin.php'; ?>"
                   title="<?php echo $currentUser ? e($currentUser['name']) . ' - go to dashboard' : 'Sign in'; ?>"
                   aria-label="Profile"></a>
                <button class="icon-btn search" aria-label="Search">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                </button>
            </div>
        </nav>
    </header>

    <main>
        <div class="glass-card">
            <div class="content-left">
                <h2 class="sub-headline">PERFECT MULTI-CHANNEL<br>STOCKSYNC</h2>
                <h1 class="main-headline">ONE PLATFORM.<br>TOTAL CONTROL.</h1>
                <div class="description-paragraph">
                    <span>SEAMLESS SYNC.<br>UNMATCHED VISIBILITY.</span>
                    <span>PREVENT OVERSELLING.<br>OPTIMIZE GROWTH.</span>
                </div>

                <?php if ($currentUser): ?>
                    <p class="signed-in-note">
                        Signed in as <strong><?php echo e($currentUser['name']); ?></strong>
                        &middot; <?php echo e(role_label($currentUser['role'])); ?>
                    </p>
                <?php endif; ?>

                <div class="cta-row">
                    <a class="cta-btn" href="<?php echo $primaryLink; ?>">
                        <?php echo $primaryLabel; ?>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                    </a>

                    <?php if ($currentUser): ?>
                        <a class="cta-btn secondary" href="<?php echo is_manager() ? 'admin side/admin-logout.php' : 'staff side/logout.php'; ?>">
                            SIGN OUT
                        </a>
                    <?php else: ?>
                        <a class="cta-btn secondary" href="admin side/admin-login.php">
                            MANAGEMENT PORTAL
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="content-right">
                <!-- Recreated line art illustration using clean CSS/SVG structures -->
                <svg class="illustration-svg" viewBox="0 0 400 400" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <linearGradient id="gold-glow" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="#c9a227" stop-opacity="1"/>
                            <stop offset="100%" stop-color="#8a6d14" stop-opacity="0.9"/>
                        </linearGradient>
                    </defs>

                    <!-- Central Warehouse Structure -->
                    <g transform="translate(0, 20)">
                        <path d="M 200,140 L 290,180 L 290,270 L 110,270 L 110,180 Z" fill="none" stroke="url(#gold-glow)" stroke-width="2.5"/>
                        <path d="M 200,140 L 200,180 M 110,180 L 290,180" fill="none" stroke="url(#gold-glow)" stroke-width="1.5"/>
                        <!-- Garage Door/Boxes inside -->
                        <rect x="150" y="210" width="100" height="60" fill="none" stroke="url(#gold-glow)" stroke-width="2"/>
                        <rect x="160" y="235" width="22" height="22" fill="none" stroke="url(#gold-glow)" stroke-width="1.5"/>
                        <rect x="187" y="235" width="22" height="22" fill="none" stroke="url(#gold-glow)" stroke-width="1.5"/>
                        <rect x="173" y="213" width="22" height="22" fill="none" stroke="url(#gold-glow)" stroke-width="1.5"/>
                    </g>

                    <!-- Base Platform Ovals -->
                    <ellipse cx="200" cy="305" rx="75" ry="15" fill="none" stroke="url(#gold-glow)" stroke-width="2" stroke-dasharray="4 2"/>
                    <ellipse cx="200" cy="315" rx="90" ry="18" fill="none" stroke="url(#gold-glow)" stroke-width="1.5"/>

                    <!-- Clock Asset right side -->
                    <circle cx="310" cy="250" r="22" fill="rgba(255,255,255,0.9)" stroke="url(#gold-glow)" stroke-width="2"/>
                    <polyline points="310,236 310,250 320,255" fill="none" stroke="url(#gold-glow)" stroke-width="2"/>

                    <!-- Connecting rays -->
                    <line x1="200" y1="145" x2="235" y2="90" stroke="url(#gold-glow)" stroke-width="1" opacity="0.5" />
                    <line x1="170" y1="160" x2="105" y2="120" stroke="url(#gold-glow)" stroke-width="1" opacity="0.5" />
                    <line x1="150" y1="180" x2="60" y2="170" stroke="url(#gold-glow)" stroke-width="1" opacity="0.5" />
                    <line x1="240" y1="165" x2="335" y2="125" stroke="url(#gold-glow)" stroke-width="1" opacity="0.5" />
                    <line x1="260" y1="185" x2="370" y2="165" stroke="url(#gold-glow)" stroke-width="1" opacity="0.5" />

                    <!-- Floating Node 1: Clipboard Top -->
                    <g transform="translate(210, 30)">
                        <rect x="0" y="0" width="50" height="65" rx="4" fill="rgba(201,162,39,0.10)" stroke="url(#gold-glow)" stroke-width="2"/>
                        <line x1="10" y1="25" x2="40" y2="25" stroke="url(#gold-glow)" stroke-width="1.5"/>
                        <line x1="10" y1="35" x2="40" y2="35" stroke="url(#gold-glow)" stroke-width="1.5"/>
                        <line x1="10" y1="45" x2="40" y2="45" stroke="url(#gold-glow)" stroke-width="1.5"/>
                        <line x1="10" y1="55" x2="30" y2="55" stroke="url(#gold-glow)" stroke-width="1.5"/>
                    </g>

                    <!-- Floating Node 2: Global/Cart Left -->
                    <g transform="translate(35, 135)">
                        <rect x="0" y="0" width="45" height="45" rx="8" fill="rgba(201,162,39,0.10)" stroke="url(#gold-glow)" stroke-width="2"/>
                        <circle cx="22" cy="20" r="10" fill="none" stroke="url(#gold-glow)" stroke-width="1.5"/>
                        <path d="M 12,20 L 32,20 M 22,10 A 15,10 0 0,0 22,30" fill="none" stroke="url(#gold-glow)" stroke-width="1"/>
                    </g>

                    <!-- Floating Node 3: Tree Left-Top -->
                    <g transform="translate(95, 80)">
                        <rect x="0" y="0" width="40" height="40" rx="8" fill="rgba(201,162,39,0.10)" stroke="url(#gold-glow)" stroke-width="2"/>
                        <path d="M 20,32 L 20,25 M 20,25 L 12,20 M 20,25 L 28,20 M 20,20 L 20,10" stroke="url(#gold-glow)" stroke-width="1.5"/>
                    </g>

                    <!-- Floating Node 4: Shopping Bag Right-Top -->
                    <g transform="translate(305, 85)">
                        <rect x="0" y="0" width="40" height="40" rx="8" fill="rgba(201,162,39,0.10)" stroke="url(#gold-glow)" stroke-width="2"/>
                        <path d="M 13,15 L 27,15 L 30,32 L 10,32 Z" fill="none" stroke="url(#gold-glow)" stroke-width="1.5"/>
                    </g>

                    <!-- Floating Node 5: Shopping Bag Far Right -->
                    <g transform="translate(355, 135)">
                        <rect x="0" y="0" width="40" height="40" rx="8" fill="rgba(201,162,39,0.10)" stroke="url(#gold-glow)" stroke-width="2"/>
                        <path d="M 13,15 L 27,15 L 30,32 L 10,32 Z" fill="none" stroke="url(#gold-glow)" stroke-width="1.5"/>
                    </g>
                </svg>
            </div>
        </div>
    </main>

    <footer>
        <span>*Your Single Source of Truth for Inventory*.</span>
        <span>
            <a href="staff side/userlogin.php">Staff Portal</a>
            &nbsp;&middot;&nbsp;
            <a href="admin side/admin-login.php">Management Portal</a>
        </span>
    </footer>

</body>
</html>
