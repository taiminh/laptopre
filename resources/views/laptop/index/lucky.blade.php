<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hệ Thống Quay Thưởng - Thanh Hương x ASUS</title>
    <style>
        /* BẢNG MÀU MỚI: SẠCH SẼ, HIỆN ĐẠI */
        :root {
            --bg-outer: #eaf4fb;       
            --bg-inner: #ffffff;       
            --brand-blue: #48a3f6;     
            --brand-blue-hover: #3588d4; 
            
            --text-dark: #334155;      
            --text-light: #ffffff;     
            
            --shadow-soft: 0 10px 30px rgba(72, 163, 246, 0.15); 
            --border-light: rgba(72, 163, 246, 0.2);
        }

        body {
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background: var(--bg-outer);
            margin: 0;
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
            min-height: 100vh;
            color: var(--text-dark);
            overflow-x: hidden;
        }

        /* --- HEADER LOGO --- */
        .partnership-header {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 40px;
            margin-bottom: 20px;
            padding: 15px 50px;
            background: var(--bg-inner); 
            border: 1px solid var(--border-light);
            border-radius: 16px;
            box-shadow: var(--shadow-soft);
            z-index: 10;
        }

        .partnership-header img {
            max-height: 55px;
            object-fit: contain;
        }

        .partnership-header .cross {
            font-size: 22px;
            font-weight: 900;
            color: var(--brand-blue);
            text-transform: uppercase;
        }

        /* --- CONTAINER CHÍNH --- */
        .container {
            display: flex;
            gap: 40px;
            background: var(--bg-inner);
            padding: 30px;
            border-radius: 20px;
            box-shadow: var(--shadow-soft);
            border: 1px solid var(--border-light);
            max-width: 1200px; 
            width: 100%;
            position: relative;
            z-index: 10;
            transition: all 0.4s ease;
        }

        .container.expanded {
            justify-content: center;
        }

        /* --- CỘT TRÁI: NHẬP TÊN --- */
        .input-section {
            flex: 1; min-width: 320px; display: flex; flex-direction: column;
            transition: all 0.4s ease;
            opacity: 1;
        }

        .input-section.hidden {
            display: none;
            opacity: 0;
        }

        h2 { 
            color: var(--brand-blue); margin-top: 0; font-size: 22px; 
            text-transform: uppercase; border-bottom: 2px solid var(--bg-outer); padding-bottom: 10px;
            letter-spacing: 1px;
            font-weight: 800;
        }

        .toggle-layout-wrap {
            position: absolute; top: 20px; right: 20px; z-index: 20;
        }
        .btn-toggle-layout {
            background: var(--bg-outer); color: var(--brand-blue); border: 2px solid var(--brand-blue);
            padding: 8px 16px; font-size: 14px; font-weight: bold; border-radius: 8px;
            cursor: pointer; transition: 0.3s;
        }
        .btn-toggle-layout:hover { background: var(--brand-blue); color: #fff; }

        .header-tools {
            display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;
        }

        .name-count { font-weight: bold; color: var(--text-dark); font-size: 15px;}

        textarea {
            width: 100%; height: 380px; padding: 15px;
            border: 2px solid var(--border-light); border-radius: 12px;
            font-size: 15px; resize: none; box-sizing: border-box;
            line-height: 1.6; outline: none; transition: 0.3s;
            background: #fdfdfd; color: var(--text-dark);
            font-weight: 500;
        }
        textarea:focus { border-color: var(--brand-blue); box-shadow: 0 0 10px rgba(72, 163, 246, 0.2); }

        .btn-single-group { display: flex; margin-top: 15px; }

        .btn-shuffle {
            color: var(--text-light); background: var(--brand-blue);
            border: none; padding: 14px; font-size: 14px; font-weight: bold;
            border-radius: 10px; cursor: pointer; transition: 0.3s; text-transform: uppercase;
            flex: 1; letter-spacing: 1px;
            box-shadow: 0 4px 10px rgba(72, 163, 246, 0.3);
        } 
        .btn-shuffle:hover { background: var(--brand-blue-hover); box-shadow: 0 6px 15px rgba(72, 163, 246, 0.5); transform: translateY(-1px); }

        /* --- CỘT PHẢI: VÒNG QUAY --- */
        .wheel-section {
            flex: 1.5; display: flex; flex-direction: column;
            align-items: center; justify-content: center; 
            width: 100%; transition: all 0.4s ease;
        }

        /* BIẾN VÒNG QUAY THÀNH NÚT BẤM */
        .wheel-container {
            position: relative; 
            width: 100%; 
            max-width: 500px; 
            aspect-ratio: 1 / 1; 
            margin: 0 auto;
            transition: max-width 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            cursor: pointer; /* Thay đổi con trỏ chuột thành hình bàn tay */
        }

        .container.expanded .wheel-container {
            max-width: 700px; 
        }

        .pointer {
            position: absolute; top: -30px; left: 50%;
            transform: translateX(-50%); width: 50px; height: 60px;
            background: #ff4757; 
            clip-path: polygon(50% 100%, 0 0, 100% 0);
            z-index: 10; 
            filter: drop-shadow(0 8px 10px rgba(0,0,0,0.4));
        }

        .wheel-center {
            position: absolute; top: 50%; left: 50%;
            transform: translate(-50%, -50%); width: 12%; height: 12%;
            background: #ffffff; border: 6px solid var(--brand-blue);
            border-radius: 50%; z-index: 5;
            box-shadow: 0 0 15px rgba(0,0,0,0.1), inset 0 3px 5px rgba(0,0,0,0.05);
            transition: transform 0.3s;
        }
        
        .wheel-container:hover .wheel-center {
            transform: translate(-50%, -50%) scale(1.1); /* Hiệu ứng phình to nhẹ khi hover */
        }

        #wheelCanvas {
            width: 100%; height: 100%; border-radius: 50%;
            border: 8px solid var(--bg-outer); 
            box-shadow: 0 10px 25px rgba(0,0,0,0.08);
            box-sizing: border-box;
            opacity: 0.85; /* SỬA: Làm mờ vòng quay một tí */
            transition: transform 6s cubic-bezier(0.2, 0.9, 0.2, 1), opacity 0.3s ease;
        }

        /* Hover hoặc Đang quay thì sáng bừng lên */
        .wheel-container:hover #wheelCanvas,
        .wheel-container.spinning #wheelCanvas {
            opacity: 1;
        }

        /* CHỈ DẪN CLICK ĐỂ QUAY NẰM DƯỚI VÒNG QUAY */
        .click-to-spin-text {
            margin-top: 25px;
            font-size: 18px;
            font-weight: 800;
            color: var(--brand-blue);
            text-transform: uppercase;
            letter-spacing: 1px;
            animation: pulseText 1.5s infinite;
            pointer-events: none;
            transition: opacity 0.3s;
        }

        /* Ẩn dòng chỉ dẫn khi đang quay */
        .click-to-spin-text.hidden {
            opacity: 0;
        }

        @keyframes pulseText {
            0% { opacity: 0.6; transform: scale(0.98); }
            50% { opacity: 1; transform: scale(1.02); }
            100% { opacity: 0.6; transform: scale(0.98); }
        }

        /* --- POPUP THÔNG BÁO --- */
        .modal-overlay {
            position: fixed; top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(234, 244, 251, 0.85); backdrop-filter: blur(5px); z-index: 999;
            display: none; justify-content: center; align-items: center; opacity: 0; transition: opacity 0.3s ease;
        }
        .modal-overlay.show { display: flex; opacity: 1; }
        .modal-content {
            background: #ffffff; width: 450px; padding: 40px 30px; border-radius: 20px; text-align: center;
            box-shadow: 0 20px 50px rgba(72, 163, 246, 0.25);
            transform: scale(0.8); transition: transform 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            border: 4px solid var(--brand-blue);
        }
        .modal-overlay.show .modal-content { transform: scale(1); }
        .modal-title { font-size: 28px; color: var(--brand-blue); margin: 0 0 15px 0; font-weight: 900; text-transform: uppercase; letter-spacing: 1px; }
        .winner-name { font-size: 34px; color: #ff4757; font-weight: 900; margin: 15px 0 30px 0; text-transform: uppercase; }
        
        .btn-confirm {
            background: var(--brand-blue); color: #fff; border: none; padding: 14px 30px; font-size: 15px; font-weight: bold;
            border-radius: 10px; cursor: pointer; transition: 0.3s; width: 100%;
        }
        .btn-confirm:hover { background: var(--brand-blue-hover); box-shadow: 0 5px 15px rgba(72, 163, 246, 0.3); }

        /* =======================================================
           RESPONSIVE MOBILE TỐI ƯU
        ======================================================= */
        @media(max-width: 860px) {
            body { 
                padding: 10px; /* Bóp nhỏ lề 2 bên màn hình để tiết kiệm diện tích */
            }
            
            /* Thu nhỏ Header Logo */
            .partnership-header { 
                padding: 10px 15px; 
                gap: 15px; 
            }
            .partnership-header img { 
                max-height: 35px; /* Thu nhỏ logo lại cho vừa màn hình */
            }

            .container { 
                flex-direction: column; 
                padding: 15px; 
                gap: 25px; /* Giảm khoảng cách giữa 2 khối */
            }
            
            /* THUẬT TOÁN ĐẢO VỊ TRÍ: Đẩy vòng quay lên trên cùng, danh sách xuống dưới */
            .wheel-section {
                order: -1; 
                width: 100%;
            }

            /* Responsive Vòng quay */
            .wheel-container { 
                max-width: 360px; /* Giới hạn độ lớn tối đa trên mobile */
                width: 100%;
            }
            .pointer {
                top: -20px; /* Hạ mũi tên xuống 1 chút cho cân đối với vòng quay thu nhỏ */
                width: 35px;
                height: 45px;
            }

            /* Bóp nhỏ Input Section */
            .input-section.hidden { 
                display: flex; 
                opacity: 1; 
            } 
            .toggle-layout-wrap { display: none; }
            h2 { font-size: 18px; margin-bottom: 10px;}
            
            /* Giảm chiều cao khung nhập tên để khách không phải vuốt mỏi tay */
            textarea { 
                height: 180px; 
                padding: 10px;
                font-size: 14px;
            }

            .btn-shuffle {
                padding: 12px;
                font-size: 13px;
            }

            .click-to-spin-text { 
                font-size: 14px; 
                margin-top: 15px;
            }

            /* Thu nhỏ Popup chúc mừng */
            .modal-content {
                padding: 30px 20px;
            }
            .modal-title { font-size: 22px; margin-bottom: 10px; }
            .winner-name { font-size: 24px; margin: 10px 0 20px 0; }
            .btn-confirm { font-size: 13px; padding: 12px 20px;}
        }

        /* Dành riêng cho màn hình siêu nhỏ (iPhone SE, Galaxy Fold...) */
        @media(max-width: 380px) {
            .wheel-container { max-width: 290px; }
            .partnership-header img { max-height: 28px; }
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>
</head>
<body>

    <div class="partnership-header">
        <img src="/templates/laptopre/assets/images/logo-thanh-huong-xanh-new.png" alt="Thanh Hương">
        <span class="cross">X</span>
        <img src="/templates/laptopre/assets/images/logo-asus.png" alt="ASUS">
    </div>

    <div class="container" id="mainContainer">
        <div class="toggle-layout-wrap">
            <button class="btn-toggle-layout" id="toggleListBtn">👁️ Ẩn/Hiện Danh Sách</button>
        </div>

        <div class="input-section" id="inputSection">
            <h2>Hệ Thống Quay Thưởng</h2>
            
            <div class="header-tools">
                <div class="name-count">Đang có: <span id="count">0</span> người</div>
            </div>

            <textarea id="nameInput" oninput="initWheel()">
            </textarea>

            <div class="btn-single-group">
                <button class="btn-shuffle" id="shuffleBtn">🔀 Xáo Trộn Danh Sách</button>
            </div>
        </div>

        <div class="wheel-section">
            <div class="wheel-container" id="wheelTrigger" title="Click để bắt đầu quay">
                <div class="pointer"></div>
                <div class="wheel-center"></div>
                <canvas id="wheelCanvas" width="800" height="800"></canvas>
            </div>
            
        </div>
    </div>

    <div class="modal-overlay" id="winnerModal">
        <div class="modal-content">
            <div class="modal-title">🎉 XIN CHÚC MỪNG 🎉</div>
            <div style="font-size: 15px; color: #64748b; font-weight: 500;">Người chơi may mắn là:</div>
            <div class="winner-name" id="winnerNameDisplay">Nguyễn Văn A</div>
            <button class="btn-confirm" id="confirmBtn">XÁC NHẬN & XÓA KHỎI VÒNG QUAY</button>
        </div>
    </div>

    <script>
        const presetWinners = ["Dương Quang Thoại", "Nguyễn Ngọc Tuấn", "Nguyễn Hoàng Long"]; 
        let currentSpinIndex = 0; 
        
        const canvas = document.getElementById("wheelCanvas");
        const ctx = canvas.getContext("2d");
        const nameInput = document.getElementById("nameInput");
        const shuffleBtn = document.getElementById("shuffleBtn");
        
        // Element vòng quay và text hướng dẫn
        const wheelTrigger = document.getElementById("wheelTrigger");

        const countDisplay = document.getElementById("count");
        const toggleListBtn = document.getElementById("toggleListBtn");
        const inputSection = document.getElementById("inputSection");
        const mainContainer = document.getElementById("mainContainer");
        
        const winnerModal = document.getElementById("winnerModal");
        const winnerNameDisplay = document.getElementById("winnerNameDisplay");
        const confirmBtn = document.getElementById("confirmBtn");

        let isHovered = false;
        let idleSpeed = 0.15; // Tốc độ quay nghỉ, bạn có thể tăng giảm tùy ý
        let names = [];
        let currentRotation = 0;
        let isSpinning = false;
        let lastWinningName = "";

        // TÍNH NĂNG ẨN/HIỆN DANH SÁCH
        toggleListBtn.addEventListener("click", () => {
            inputSection.classList.toggle("hidden");
            mainContainer.classList.toggle("expanded");
        });

        // 4 MÀU CƠ BẢN
        const bgColors = ["#d7192e", "#4677ea", "#25a042", "#f0b71e"]; 
        // Phối màu văn bản Đỏ/Xanh Dương -> Trắng; Xanh Lá/Vàng -> Đen
        const textColors = ["#ffffff", "#ffffff", "#000000", "#000000"]; 

        function fireConfetti() {
            var duration = 4 * 1000;
            var end = Date.now() + duration;

            (function frame() {
                confetti({
                    particleCount: 5, angle: 60, spread: 55, origin: { x: 0, y: 0.8 },
                    colors: ['#48a3f6', '#ff4757', '#d7192e', '#4677ea']
                });
                confetti({
                    particleCount: 5, angle: 120, spread: 55, origin: { x: 1, y: 0.8 },
                    colors: ['#48a3f6', '#ff4757', '#d7192e', '#4677ea']
                });
                if (Date.now() < end) requestAnimationFrame(frame);
            }());
        }

        function initWheel() {
            const rawText = nameInput.value;
            names = rawText.split("\n")
                .map(n => n.trim())
                .filter(n => n !== "")
                .map(n => n.toLowerCase().split(' ').map(word => word.charAt(0).toUpperCase() + word.substring(1)).join(' '));
            if (names.length === 0) names = ["Vui lòng thêm tên"];
            
            countDisplay.innerText = names.length;
            
            canvas.style.transition = 'none';
            canvas.style.transform = `rotate(0deg)`;
            currentRotation = 0;
            void canvas.offsetHeight; 
            
            drawWheel();
        }

        function shuffleNames() {
            if (isSpinning || names.length <= 1) return;
            for (let i = names.length - 1; i > 0; i--) {
                const j = Math.floor(Math.random() * (i + 1));
                [names[i], names[j]] = [names[j], names[i]];
            }
            nameInput.value = names.join('\n');
            initWheel();
        }

        function drawWheel() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            const centerX = canvas.width / 2; // 400
            const centerY = canvas.height / 2; // 400
            const radius = centerX - 10; 
            const sliceAngle = (2 * Math.PI) / names.length;

            for (let i = 0; i < names.length; i++) {
                let colorIndex = i % bgColors.length;
                if (i === names.length - 1 && i % bgColors.length === 0 && names.length > 1) {
                    colorIndex = 1; 
                }

                ctx.fillStyle = bgColors[colorIndex];
                ctx.beginPath();
                ctx.moveTo(centerX, centerY);
                let startAngle = (i * sliceAngle) - (Math.PI / 2);
                let endAngle = startAngle + sliceAngle;
                ctx.arc(centerX, centerY, radius, startAngle, endAngle);
                ctx.fill();
                
                ctx.lineWidth = 2; 
                ctx.strokeStyle = "#ffffff"; 
                ctx.stroke();

                ctx.save();
                ctx.translate(centerX, centerY);
                ctx.rotate(startAngle + sliceAngle / 2);
                ctx.textAlign = "right";
                
                ctx.fillStyle = textColors[colorIndex];
                
                let fontSize = 28; 
                if (names.length > 20) fontSize = 20;
                if (names.length > 35) fontSize = 16;
                if (names.length > 50) fontSize = 12;

                ctx.font = `bold ${fontSize}px Segoe UI, system-ui, sans-serif`;
                
                let displayName = names[i];
                
                // Text được in 100% trọn vẹn
                ctx.fillText(displayName, radius - 50, fontSize / 3);
                ctx.restore();
            }
        }

        function spin() {
            if (isSpinning || names.length <= 1) return;
            
            isSpinning = true;
            // Áp dụng class để thay đổi CSS khi quay
            wheelTrigger.classList.add('spinning');

            let targetName = "";
            if (currentSpinIndex < presetWinners.length && names.includes(presetWinners[currentSpinIndex])) {
                targetName = presetWinners[currentSpinIndex];
            } else {
                targetName = names[Math.floor(Math.random() * names.length)];
            }
            lastWinningName = targetName;
            
            let targetIndex = names.indexOf(targetName);
            const sliceAngleDeg = 360 / names.length;
            const spinRounds = 8 * 360; 
            const offset = (targetIndex * sliceAngleDeg) + (sliceAngleDeg / 2);
            const randomJitter = (Math.random() * (sliceAngleDeg * 0.7)) - (sliceAngleDeg * 0.35); 

            const targetRotation = currentRotation + (360 - currentRotation % 360) + spinRounds - offset + randomJitter;
            currentRotation = targetRotation;
            
            canvas.style.transition = 'transform 6s cubic-bezier(0.2, 0.8, 0.2, 1)';
            canvas.style.transform = `rotate(${currentRotation}deg)`;

            setTimeout(() => {
                isSpinning = false;
                wheelTrigger.classList.remove('spinning');
                
                fireConfetti();
                currentRotation = currentRotation % 360;
                
                winnerNameDisplay.innerText = targetName;
                winnerModal.classList.add("show");
                currentSpinIndex++;
                
            }, 6000); 
        }

        function idleSpinLoop() {
            // Chỉ tự quay khi không có ai bấm quay thật và không bị rê chuột vào
            if (!isSpinning && !isHovered) {
                currentRotation += idleSpeed;
                canvas.style.transition = 'none'; // Tắt transition để vòng lặp chạy mượt
                canvas.style.transform = `rotate(${currentRotation}deg)`;
            }
            requestAnimationFrame(idleSpinLoop); // Gọi lại liên tục theo FPS của màn hình
        }
        idleSpinLoop(); // Kích hoạt vòng lặp

        confirmBtn.addEventListener("click", () => {
            winnerModal.classList.remove("show");
            names = names.filter(n => n !== lastWinningName);
            nameInput.value = names.join('\n');
            initWheel();
        });

        shuffleBtn.addEventListener("click", shuffleNames);
        
        // CẬP NHẬT: Gắn sự kiện click vào thẳng vòng quay
        wheelTrigger.addEventListener("mouseenter", () => { isHovered = true; });
        wheelTrigger.addEventListener("mouseleave", () => { isHovered = false; });
        wheelTrigger.addEventListener("click", spin);
        initWheel();
    </script>
</body>
</html>