<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ELLRAN ONLINE - Coming Soon</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&family=Rajdhani:wght@400;500;600;700&family=Teko:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html { scroll-behavior: smooth; }

        body {
            font-family: 'Inter', 'Rajdhani', sans-serif;
            background-color: #0a0e17;
            color: #e0e4ea;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow-x: hidden;
            font-size: 16px;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }

        /* Video background */
        .video-bg-container {
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            z-index: -2;
            overflow: hidden;
            background: #060a10;
        }

        .video-bg-container video {
            position: absolute;
            top: 0; left: 0;
            width: 100%; height: 100%;
            object-fit: cover;
            filter: contrast(1.15) saturate(1.1) sharpen(1);
            -webkit-filter: contrast(1.15) saturate(1.1);
            image-rendering: -webkit-optimize-contrast;
            image-rendering: crisp-edges;
        }

        .video-overlay {
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: linear-gradient(180deg, rgba(10,14,23,0.88) 0%, rgba(10,14,23,0.93) 40%, rgba(10,14,23,0.97) 100%);
            z-index: -1;
        }

        /* Scan-line overlay */
        .video-overlay::after {
            content: '';
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: repeating-linear-gradient(
                0deg, transparent, transparent 2px, rgba(255,255,255,0.015) 2px, rgba(255,255,255,0.015) 4px
            );
            mix-blend-mode: overlay;
            pointer-events: none;
        }

        /* Animations */
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        @keyframes tacReveal {
            from { width: 0; }
            to { width: 80px; }
        }

        /* Main card */
        .maintenance-card {
            position: relative;
            z-index: 1;
            background: rgba(12,18,30,0.95);
            width: 90%;
            max-width: 680px;
            padding: 50px 45px;
            clip-path: polygon(0 0, calc(100% - 20px) 0, 100% 20px, 100% 100%, 20px 100%, 0 calc(100% - 20px));
            box-shadow: 0 15px 50px rgba(0,0,0,0.08);
            backdrop-filter: blur(15px);
            animation: slideUp 0.7s ease-out both;
        }

        /* Corner accents */
        .maintenance-card::before {
            content: '';
            position: absolute;
            top: 6px; left: 6px;
            width: 20px; height: 20px;
            border-top: 2px solid #ff6b00;
            border-left: 2px solid #ff6b00;
            opacity: 0.5;
        }

        .maintenance-card::after {
            content: '';
            position: absolute;
            bottom: 6px; right: 6px;
            width: 20px; height: 20px;
            border-bottom: 2px solid #ff6b00;
            border-right: 2px solid #ff6b00;
            opacity: 0.5;
        }

        /* Logo */
        .m-logo {
            font-family: 'Teko', sans-serif;
            font-size: 4.5rem;
            font-weight: 700;
            color: #e0e4ea;
            text-transform: uppercase;
            letter-spacing: 12px;
            text-align: center;
            text-shadow: 0 4px 20px rgba(0,0,0,0.5);
            margin-bottom: 2px;
            animation: slideUp 0.7s ease-out 0.1s both;
        }

        .m-sub {
            text-align: center;
            font-family: 'Rajdhani', sans-serif;
            font-size: 0.85rem;
            color: #7a8490;
            text-transform: uppercase;
            letter-spacing: 6px;
            font-weight: 600;
            margin-bottom: 30px;
            animation: slideUp 0.7s ease-out 0.2s both;
        }

        /* Tactical line divider */
        .tac-line {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 25px;
            animation: slideUp 0.7s ease-out 0.3s both;
        }

        .tac-line::before,
        .tac-line::after {
            content: '';
            flex: 1;
            height: 1px;
            background: rgba(255,255,255,0.1);
        }

        .tac-line .badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255,107,0,0.15);
            border: 1px solid rgba(255,107,0,0.4);
            padding: 6px 18px;
            clip-path: polygon(0 0, calc(100% - 6px) 0, 100% 6px, 100% 100%, 6px 100%, 0 calc(100% - 6px));
        }

        .tac-line .badge .dot {
            width: 8px; height: 8px;
            background: #ff6b00;
            border-radius: 50%;
            animation: pulse 2s infinite;
            box-shadow: 0 0 8px rgba(255,107,0,0.5);
        }

        .tac-line .badge span {
            font-family: 'Rajdhani', sans-serif;
            font-size: 0.7rem;
            font-weight: 700;
            color: #8a94a2;
            text-transform: uppercase;
            letter-spacing: 3px;
        }

        /* Title */
        .m-title {
            font-family: 'Teko', sans-serif;
            font-size: 1.8rem;
            font-weight: 600;
            color: #e0e4ea;
            text-transform: uppercase;
            letter-spacing: 3px;
            text-align: center;
            margin-bottom: 25px;
            animation: slideUp 0.7s ease-out 0.35s both;
        }

        /* Body text */
        .m-body {
            animation: slideUp 0.7s ease-out 0.4s both;
        }

        .m-body p {
            font-size: 0.92rem;
            line-height: 1.85;
            color: #b0b8c4;
            margin-bottom: 14px;
        }

        .m-body strong {
            color: #e0e4ea;
            font-weight: 700;
        }

        .m-body .highlight {
            color: #e0e4ea;
            font-weight: 700;
            background: rgba(255,107,0,0.25);
            padding: 1px 6px;
        }

        /* Divider */
        .m-divider {
            height: 1px;
            background: rgba(255,255,255,0.1);
            margin: 20px 0;
            position: relative;
        }

        .m-divider::before {
            content: '';
            position: absolute;
            left: 0; top: 0;
            width: 80px; height: 1px;
            background: #ff6b00;
            animation: tacReveal 1s ease-out 0.8s both;
        }

        /* Footer */
        .m-footer {
            text-align: center;
            margin-top: 30px;
            animation: slideUp 0.7s ease-out 0.5s both;
        }

        .m-footer a {
            display: inline-block;
            padding: 12px 40px;
            background: #ff6b00;
            color: #000;
            text-decoration: none;
            font-family: 'Rajdhani', sans-serif;
            font-weight: 700;
            font-size: 0.9rem;
            letter-spacing: 3px;
            text-transform: uppercase;
            clip-path: polygon(0 0, calc(100% - 10px) 0, 100% 10px, 100% 100%, 10px 100%, 0 calc(100% - 10px));
            transition: all 0.3s ease;
        }

        .m-footer a:hover {
            background: transparent;
            color: #ff6b00;
            box-shadow: inset 0 0 0 2px #ff6b00;
        }

        /* Discord float */
        .discord-float {
            position: fixed;
            top: 15px;
            left: 20px;
            background: #5865F2;
            width: 46px; height: 46px;
            clip-path: polygon(0 0, calc(100% - 8px) 0, 100% 8px, 100% 100%, 8px 100%, 0 calc(100% - 8px));
            display: flex;
            justify-content: center;
            align-items: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            z-index: 10;
            transition: 0.3s ease;
            text-decoration: none;
        }

        .discord-float:hover {
            transform: scale(1.08);
            box-shadow: 0 0 20px rgba(88,101,242,0.4);
        }

        .discord-float svg { width: 24px; fill: white; }

        /* Responsive */
        @media (max-width: 600px) {
            .maintenance-card { padding: 35px 25px; }
            .m-logo { font-size: 3rem; letter-spacing: 8px; }
            .m-title { font-size: 1.4rem; letter-spacing: 2px; }
            .m-body p { font-size: 0.85rem; }
            .tac-line .badge span { font-size: 0.6rem; letter-spacing: 2px; }
        }
    </style>
</head>
<body>

    <!-- Video Background -->
    <div class="video-bg-container">
        <video autoplay muted loop playsinline>
            <source src="loop.mp4" type="video/mp4">
        </video>
    </div>
    <div class="video-overlay"></div>

    <!-- Discord Float -->
    <a href="https://discord.com/invite/CUyUmM7VF" target="_blank" class="discord-float" title="Join our Discord">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 127.14 96.36" aria-label="Discord">
            <path d="M107.7,8.07A105.15,105.15,0,0,0,81.47,0a72.06,72.06,0,0,0-3.36,6.83A97.68,97.68,0,0,0,49,6.83,72.37,72.37,0,0,0,45.64,0,105.89,105.89,0,0,0,19.39,8.09C2.71,32.65-1.82,56.6.48,80.21h0A105.73,105.73,0,0,0,32.47,96.36,77.7,77.7,0,0,0,39,85.25a68.42,68.42,0,0,1-10.85-5.18c.91-.66,1.8-1.34,2.66-2a75.57,75.57,0,0,0,64.32,0c.87.71,1.76,1.39,2.66,2a68.68,68.68,0,0,1-10.87,5.19,77,77,0,0,0,6.58,11.09,105.26,105.26,0,0,0,32-16.15h0C129.46,50.71,121,27.1,107.7,8.07ZM42.45,65.69C36.18,65.69,31,60,31,53s5.07-12.7,11.43-12.7S54,46,53.87,53,48.83,65.69,42.45,65.69Zm42.24,0C78.41,65.69,73.25,60,73.25,53s5.07-12.7,11.43-12.7S96.22,46,96.09,53,91.05,65.69,84.69,65.69Z"/>
        </svg>
    </a>

    <!-- Maintenance Card -->
    <div class="maintenance-card">
        <div class="m-logo">ELLRAN</div>
        <div class="m-sub">Epic Episode 9/11 &bull; Asura Engine</div>

        <div class="tac-line">
            <div class="badge">
                <div class="dot"></div>
                <span>Official Server Update</span>
            </div>
        </div>

        <div class="m-title">🚨 We Are Almost Ready! 🚨</div>

        <div class="m-body">
            <p>Hello, <strong>ELLRAN Community!</strong></p>

            <p>We have been receiving a lot of messages asking if the server is already live and when you can start playing. It is incredibly exciting to see so much enthusiasm and support from all of you!</p>

            <p>We want to give you a quick update: <span class="highlight">We are very close to our official launch.</span> 🔥</p>

            <p>Right now, we are in the final stages of polishing the server. We are taking the necessary time to thoroughly test all features, balance the gameplay, and fix any remaining bugs in the system.</p>

            <div class="m-divider"></div>

            <p><strong>Why the wait?</strong> Our ultimate goal is to provide you with a seamless and stable gaming experience right from Day 1. We want to avoid a situation where we launch prematurely, only to constantly interrupt your gameplay with emergency maintenances, bug fixes, or rollbacks. When our doors open, we want you to enjoy a smooth, high-quality, and uninterrupted journey.</p>

            <div class="m-divider"></div>

            <p>We promise that the wait will be <span class="highlight">absolutely worth it.</span> Thank you so much for your incredible patience and continuous support. Start gathering your friends and preparing your guilds because the real battle is about to begin! ⚔️</p>

            <p>Please stay tuned to our page and keep an eye on <strong>ellran.online</strong> for the official Grand Opening announcement.</p>

            <p><strong>See you all in-game very soon!</strong> 🎮</p>
        </div>

        <div class="m-footer">
            <a href="https://discord.com/invite/CUyUmM7VF" target="_blank">Join Our Discord</a>
        </div>
    </div>

</body>
</html>
