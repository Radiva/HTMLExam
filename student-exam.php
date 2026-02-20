<?php
require_once 'config.php';

// Handle logout first
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit;
}

// Check if logged in
if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

// Check if session is set
if (!isset($_SESSION['session_id'])) {
    // Redirect back to login to input token
    unset($_SESSION['nis']);
    unset($_SESSION['nama']);
    unset($_SESSION['kelas']);
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ujian Praktik HTML</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f0f0f0; }
        .header { background: #007bff; color: white; padding: 15px 20px; display: flex; justify-content: space-between; align-items: center; }
        .header h1 { font-size: 20px; }
        .header-info { font-size: 14px; }
        .timer { background: #ff5722; padding: 10px 20px; border-radius: 5px; font-weight: bold; font-size: 18px; }
        @keyframes pulse { 0%,100%{opacity:1} 50%{opacity:.55} }
        .main-container { display: none; }
        .main-container.active { display: flex; height: calc(100vh - 60px); }
        .sidebar { width: 280px; background: white; padding: 20px; overflow-y: auto; border-right: 2px solid #ddd; }
        .content { flex: 1; display: flex; flex-direction: column; }
        .editor-preview { display: flex; height: 100%; }
        .editor-section { flex: 1; display: flex; flex-direction: column; background: white; border-right: 1px solid #ddd; }
        .preview-section { flex: 1; display: flex; flex-direction: column; background: white; }
        .section-header { background: #f8f9fa; padding: 10px 15px; border-bottom: 1px solid #ddd; font-weight: bold; display: flex; justify-content: space-between; align-items: center; }
        textarea { flex: 1; border: none; padding: 15px; font-family: 'Courier New', monospace; font-size: 14px; resize: none; }
        iframe { flex: 1; border: none; background: white; transition: opacity 0.2s; }
        .btn { padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 14px; }
        .btn:hover { background: #0056b3; }
        .btn-danger { background: #dc3545; }
        .btn-danger:hover { background: #c82333; }
        .btn-success { background: #28a745; }
        .btn-success:hover { background: #218838; }
        .btn-sm { padding: 5px 10px; font-size: 12px; }
        .file-item { background: #f8f9fa; padding: 10px; margin: 5px 0; border-radius: 5px; cursor: pointer; border: 2px solid transparent; }
        .file-item:hover { border-color: #007bff; }
        .file-item.active { border-color: #007bff; background: #e7f3ff; }
        .image-item { background: #fff; padding: 12px; margin: 8px 0; border-radius: 5px; border: 1px solid #dee2e6; }
        .image-item:hover { background: #f8f9fa; }
        .image-name { font-weight: bold; color: #333; font-size: 13px; margin-bottom: 5px; display: flex; align-items: center; }
        .image-name::before { content: '🖼️'; margin-right: 5px; }
        .image-url { font-family: 'Courier New', monospace; font-size: 11px; color: #666; background: #f8f9fa; padding: 6px 8px; border-radius: 3px; word-break: break-all; cursor: pointer; user-select: all; }
        .image-url:hover { background: #e9ecef; }
        .copy-hint { font-size: 10px; color: #999; margin-top: 3px; font-style: italic; }
        .question-info { background: #e7f3ff; padding: 15px; margin-bottom: 15px; border-radius: 5px; }
        .question-info h3 { margin-bottom: 10px; color: #007bff; }
        .question-info p { color: #666; font-size: 14px; line-height: 1.5; }
        .actions { padding: 15px; background: #f8f9fa; border-top: 1px solid #ddd; text-align: center; }
        .select-screen { display: flex; justify-content: center; align-items: center; min-height: calc(100vh - 60px); padding: 20px; background: #f5f5f5; }
        .select-container { background: white; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); max-width: 1400px; width: 100%; padding: 30px; }
        .select-header { text-align: center; margin-bottom: 30px; }
        .select-header h2 { font-size: 28px; color: #333; margin-bottom: 10px; }
        .select-header p { color: #666; font-size: 16px; margin-bottom: 15px; }
        .countdown { font-size: 18px; color: #dc3545; font-weight: bold; text-align: center; padding: 12px; background: #fff3cd; border-radius: 8px; display: inline-block; }
        .question-choices-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin: 30px 0; }
        .question-choice { background: #f8f9fa; padding: 25px; border-radius: 10px; cursor: pointer; border: 3px solid #dee2e6; transition: all 0.3s; display: flex; flex-direction: column; min-height: 400px; }
        .question-choice:hover { border-color: #007bff; transform: translateY(-5px); box-shadow: 0 8px 16px rgba(0,123,255,0.2); }
        .question-choice.selected { border-color: #28a745; background: #d4edda; box-shadow: 0 8px 20px rgba(40,167,69,0.3); position: relative; }
        .question-choice.selected::before { content: '✓'; position: absolute; top: 15px; right: 15px; font-size: 32px; color: #28a745; font-weight: bold; }
        .choice-number { font-size: 16px; font-weight: bold; color: #6c757d; margin-bottom: 10px; }
        .choice-title { font-size: 20px; font-weight: bold; color: #333; margin-bottom: 15px; line-height: 1.3; }
        .choice-desc { color: #666; font-size: 14px; margin-bottom: 20px; line-height: 1.6; flex: 1; }
        .choice-meta { border-top: 2px solid #dee2e6; padding-top: 15px; }
        .choice-type { display: inline-block; background: #007bff; color: white; padding: 6px 12px; border-radius: 5px; font-size: 13px; font-weight: bold; margin-bottom: 10px; }
        .choice-files { margin-top: 10px; }
        .choice-files-title { font-size: 13px; font-weight: bold; color: #495057; margin-bottom: 8px; }
        .choice-file-item { display: inline-block; background: #e9ecef; color: #495057; padding: 4px 10px; border-radius: 4px; font-size: 12px; margin: 3px; font-family: 'Courier New', monospace; }
        .select-footer { text-align: center; margin-top: 30px; padding-top: 20px; border-top: 2px solid #dee2e6; }
        .btn-large { font-size: 18px; padding: 15px 40px; font-weight: bold; }
        
        /* Responsive untuk layar kecil */
        @media (max-width: 1200px) {
            .question-choices-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 768px) {
            .question-choices-grid { grid-template-columns: 1fr; }
            .select-container { padding: 20px; }
        }
        .result-screen { display: none; justify-content: center; align-items: center; height: calc(100vh - 60px); background: white; }
        .result-box { max-width: 800px; padding: 40px; }
        .result-box h2 { color: #28a745; margin-bottom: 20px; }
        .score-display { font-size: 48px; font-weight: bold; color: #007bff; margin: 20px 0; text-align: center; }
        .detail-table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        .detail-table th, .detail-table td { padding: 10px; border: 1px solid #ddd; text-align: left; }
        .detail-table th { background: #f8f9fa; }
    </style>
</head>
<body>
    <div class="header">
        <div>
            <h1>Ujian Praktik HTML</h1>
            <div style="font-size: 12px; margin-top: 5px;">
                <?= htmlspecialchars($_SESSION['nama']) ?> - <?= htmlspecialchars($_SESSION['kelas']) ?>
            </div>
        </div>
        <div class="header-info">
            <div><?= htmlspecialchars($_SESSION['session_name']) ?></div>
            <div class="timer" id="timer">00:00:00</div>
        </div>
    </div>

    <div class="select-screen" id="selectScreen">
        <div class="select-container">
            <div class="select-header">
                <h2>Pilih Soal Anda</h2>
                <p>Pilih 1 soal dari 3 pilihan di bawah ini</p>
                <div class="countdown" id="selectCountdown">Waktu memilih: 60 detik</div>
            </div>
            <div class="question-choices-grid" id="questionChoices"></div>
            <div class="select-footer">
                <button class="btn btn-success btn-large" onclick="confirmSelection()">Mulai Mengerjakan</button>
            </div>
        </div>
    </div>

    <div class="main-container" id="mainContainer">
        <div class="sidebar">
            <div class="question-info" id="questionInfo"></div>
            <h3 style="margin-top: 20px;">File yang Dikerjakan</h3>
            <div id="fileList"></div>
            <h3 style="margin-top: 20px;">Gambar Tersedia</h3>
            <div id="imageList"></div>
            <div class="actions">
                <button class="btn btn-success" onclick="submitExam()">Submit Ujian</button>
            </div>
        </div>
        <div class="content">
            <div class="editor-preview">
                <div class="editor-section">
                    <div class="section-header">
                        <span>Editor - <span id="currentFile">index.html</span></span>
                    </div>
                    <textarea id="codeEditor" spellcheck="false"></textarea>
                </div>
                <div class="preview-section">
                    <div class="section-header">
                        <span>Preview - <span id="previewFile">index.html</span></span>
                        <div>
                            <label style="font-size: 12px; margin-right: 10px;">
                                <input type="checkbox" id="previewCurrentFile" onchange="togglePreviewMode()" style="margin-right: 5px;">
                                Preview file ini
                            </label>
                            <button class="btn btn-sm" onclick="resetPreview()">Reset</button>
                            <button class="btn btn-sm" onclick="updatePreview()">Refresh</button>
                        </div>
                    </div>
                    <iframe id="preview" sandbox="allow-same-origin allow-scripts"></iframe>
                </div>
            </div>
        </div>
    </div>

    <div class="result-screen" id="resultScreen">
        <div class="result-box">
            <h2>✓ Ujian Selesai!</h2>
            <div>Nilai Anda:</div>
            <div class="score-display" id="scoreDisplay">-</div>
            <div id="detailsTable"></div>
            <div style="text-align: center; margin-top: 30px;">
                <p>Silakan logout untuk mengakhiri sesi</p>
                <a href="?logout=1" class="btn btn-danger" style="display: inline-block; margin-top: 10px; text-decoration: none;">Logout</a>
            </div>
        </div>
    </div>

    <script>
        let availableQuestions = [];
        let selectedQuestion = null;
        let examStartTime = 0;
        let examDuration = <?= $_SESSION['durasi'] ?>;
        let timerInterval = null;
        let selectCountdown = 60;
        let selectInterval = null;
        let codeData = {};
        let currentFileIndex = 0;

        // Load 3 questions for selection
        async function loadQuestionChoices() {
            const response = await fetch('api/exam.php?action=get_question_choices');
            const data = await response.json();
            
            if (data.success) {
                availableQuestions = data.questions;
                renderQuestionChoices();
                startSelectCountdown();
            }
        }

        function renderQuestionChoices() {
            const container = document.getElementById('questionChoices');
            container.innerHTML = availableQuestions.map((q, i) => {
                const icons = {
                    'basic_html': '📝',
                    'form': '📋',
                    'table': '📊',
                    'css_internal': '🎨',
                    'multi_page': '🌐',
                    'list_link': '🔗'
                };
                const icon = icons[q.tipe] || '📄';
                const imageCount = q.images ? q.images.length : 0;
                const desc = q.deskripsi
                                .replace(/&/g, '&amp;')
                                .replace(/</g, '&lt;')
                                .replace(/>/g, '&gt;')
                                .replace(/\r?\n/g, '<br>');
                
                return `
                <div class="question-choice" onclick="selectQuestion(${i})" id="choice_${i}">
                    <div class="choice-number">${icon} Soal ${i + 1}</div>
                    <div class="choice-title">${q.judul}</div>
                    <div class="choice-desc">${desc}</div>
                    <div class="choice-meta">
                        <span class="choice-type">${q.tipe.replace(/_/g, ' ').toUpperCase()}</span>
                        <div class="choice-files">
                            <div class="choice-files-title">📄 File yang harus dikerjakan (${q.files.length}):</div>
                            ${q.files.map(f => `<span class="choice-file-item">${f.name}</span>`).join('')}
                        </div>
                        ${imageCount > 0 ? `
                        <div class="choice-files" style="margin-top: 10px;">
                            <div class="choice-files-title">🖼️ Gambar tersedia (${imageCount}):</div>
                            ${q.images.map(img => `<span class="choice-file-item">${img.name}</span>`).join('')}
                        </div>
                        ` : ''}
                    </div>
                </div>
            `;
            }).join('');
        }

        function selectQuestion(index) {
            // Remove previous selection
            document.querySelectorAll('.question-choice').forEach(el => {
                el.classList.remove('selected');
            });
            
            // Add selection
            document.getElementById('choice_' + index).classList.add('selected');
            selectedQuestion = availableQuestions[index];
        }

        function startSelectCountdown() {
            selectInterval = setInterval(() => {
                selectCountdown--;
                document.getElementById('selectCountdown').textContent = 
                    `Waktu memilih: ${selectCountdown} detik`;
                
                if (selectCountdown <= 0) {
                    clearInterval(selectInterval);
                    // Auto select random if not selected
                    if (!selectedQuestion) {
                        const randomIndex = Math.floor(Math.random() * availableQuestions.length);
                        selectQuestion(randomIndex);
                    }
                    confirmSelection();
                }
            }, 1000);
        }

        async function confirmSelection() {
            if (!selectedQuestion) {
                alert('Pilih soal terlebih dahulu!');
                return;
            }
            
            clearInterval(selectInterval);
            
            // Save selection to server
            const response = await fetch('api/exam.php?action=confirm_question', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({ question_id: selectedQuestion.id })
            });
            
            const data = await response.json();
            if (data.success) {
                startExam();
            }
        }

        function startExam() {
            examStartTime = Date.now();
            
            // Initialize code data for all files
            codeData = {};
            selectedQuestion.files.forEach(f => {
                codeData[f.name] = f.template;
            });
            
            document.getElementById('selectScreen').style.display = 'none';
            document.getElementById('mainContainer').classList.add('active');
            
            renderQuestionInfo();
            renderFileList();
            renderImageList();
            loadFile(0);
            startTimer();
        }

        function renderQuestionInfo() {
            const info = document.getElementById('questionInfo');
            const desc = selectedQuestion.deskripsi
                                .replace(/&/g, '&amp;')
                                .replace(/</g, '&lt;')
                                .replace(/>/g, '&gt;')
                                .replace(/\r?\n/g, '<br>');

            info.innerHTML = `
                <h3>${selectedQuestion.judul}</h3>
                <p>${desc}</p>
            `;
        }

        function renderFileList() {
            const list = document.getElementById('fileList');
            list.innerHTML = selectedQuestion.files.map((f, i) => `
                <div class="file-item ${i === 0 ? 'active' : ''}" onclick="loadFile(${i})">
                    📄 ${f.name}
                </div>
            `).join('');
        }
        
        function renderImageList() {
            const list = document.getElementById('imageList');
            if (!selectedQuestion.images || selectedQuestion.images.length === 0) {
                list.innerHTML = '<p style="color: #999; font-size: 13px; font-style: italic;">Tidak ada gambar tersedia</p>';
                return;
            }
            
            list.innerHTML = selectedQuestion.images.map(img => `
                <div class="image-item">
                    <div class="image-name">${img.name}</div>
                    <div class="image-url" onclick="copyImageUrl(this)" title="Klik untuk copy">${img.url}</div>
                    <div class="copy-hint">💡 Klik URL untuk copy</div>
                </div>
            `).join('');
        }
        
        function copyImageUrl(element) {
            const url = element.textContent;
            navigator.clipboard.writeText(url).then(() => {
                const originalBg = element.style.background;
                element.style.background = '#d4edda';
                element.style.color = '#155724';
                setTimeout(() => {
                    element.style.background = originalBg;
                    element.style.color = '';
                }, 500);
            }).catch(err => {
                // Fallback for older browsers
                element.select();
                document.execCommand('copy');
            });
        }

        function loadFile(index) {
            // Save current file
            if (currentFileIndex !== null && selectedQuestion.files[currentFileIndex]) {
                const currentFileName = selectedQuestion.files[currentFileIndex].name;
                codeData[currentFileName] = document.getElementById('codeEditor').value;
            }
            
            currentFileIndex = index;
            const file = selectedQuestion.files[index];
            
            // Update active state
            document.querySelectorAll('.file-item').forEach((el, i) => {
                el.classList.toggle('active', i === index);
            });
            
            // Load code
            document.getElementById('currentFile').textContent = file.name;
            document.getElementById('codeEditor').value = codeData[file.name];
            
            // Auto update preview if "Preview file ini" is checked
            const previewCurrentFile = document.getElementById('previewCurrentFile')?.checked;
            if (previewCurrentFile) {
                updatePreview();
            }
        }

        function updatePreview() {
            // Save current editor content
            const currentFileName = selectedQuestion.files[currentFileIndex].name;
            codeData[currentFileName] = document.getElementById('codeEditor').value;
            
            // Determine which file to preview
            let fileToPreview;
            const previewCurrentFileCheckbox = document.getElementById('previewCurrentFile');
            
            if (previewCurrentFileCheckbox && previewCurrentFileCheckbox.checked) {
                // Preview the file currently being edited
                fileToPreview = currentFileName;
                document.getElementById('previewFile').textContent = currentFileName + ' (current)';
            } else {
                // Use getCurrentViewFile (for navigation or default)
                fileToPreview = getCurrentViewFile();
                document.getElementById('previewFile').textContent = fileToPreview || 'index.html';
            }
            
            let htmlContent = '';
            
            if (fileToPreview && fileToPreview.endsWith('.html')) {
                htmlContent = codeData[fileToPreview];
                
                // Inject CSS files
                selectedQuestion.files.forEach(f => {
                    if (f.name.endsWith('.css')) {
                        const cssContent = codeData[f.name];
                        if (!htmlContent.includes(cssContent)) {
                            if (htmlContent.includes('</head>')) {
                                htmlContent = htmlContent.replace('</head>', 
                                    `<style>\n${cssContent}\n</style>\n</head>`);
                            } else if (htmlContent.includes('<head>')) {
                                htmlContent = htmlContent.replace('<head>', 
                                    `<head>\n<style>\n${cssContent}\n</style>`);
                            }
                        }
                    }
                });
                
                // Inject JS files
                selectedQuestion.files.forEach(f => {
                    if (f.name.endsWith('.js')) {
                        const jsContent = codeData[f.name];
                        if (!htmlContent.includes(jsContent)) {
                            if (htmlContent.includes('</body>')) {
                                htmlContent = htmlContent.replace('</body>', 
                                    `<script>\n${jsContent}\n<\/script>\n</body>`);
                            } else {
                                htmlContent += `<script>\n${jsContent}\n<\/script>`;
                            }
                        }
                    }
                });
                
                // Only add navigation script if NOT in preview current file mode
                if (!previewCurrentFileCheckbox || !previewCurrentFileCheckbox.checked) {
                    // Handle internal navigation - intercept clicks on links
                    const navScript = `
                    <script>
                        window.addEventListener('DOMContentLoaded', function() {
                            // Intercept all link clicks
                            document.addEventListener('click', function(e) {
                                if (e.target.tagName === 'A' && e.target.href) {
                                    e.preventDefault();
                                    const href = e.target.getAttribute('href');
                                    
                                    // Check if it's an internal link (not starting with http/https/mailto/tel)
                                    if (href && !href.match(/^(https?:|mailto:|tel:|#)/)) {
                                        // Send message to parent to change file
                                        window.parent.postMessage({
                                            type: 'navigate',
                                            file: href
                                        }, '*');
                                    } else if (href.startsWith('#')) {
                                        // Handle anchor links normally
                                        const target = document.querySelector(href);
                                        if (target) {
                                            target.scrollIntoView({behavior: 'smooth'});
                                        }
                                    }
                                }
                            });
                        });
                    <\/script>
                    `;
                    
                    // Insert navigation script before </body>
                    if (htmlContent.includes('</body>')) {
                        htmlContent = htmlContent.replace('</body>', navScript + '</body>');
                    } else {
                        htmlContent += navScript;
                    }
                }
            }
            
            const preview = document.getElementById('preview');
            preview.srcdoc = htmlContent;
        }
        
        function getCurrentViewFile() {
            // Check preview mode
            const previewCurrentFile = document.getElementById('previewCurrentFile')?.checked;
            
            if (previewCurrentFile) {
                // Preview file yang sedang diedit
                return selectedQuestion.files[currentFileIndex].name;
            }
            
            // Check if there's a manually selected view file (from navigation)
            if (window.currentPreviewFile) {
                return window.currentPreviewFile;
            }
            
            // Default to index.html or first HTML file
            let mainFile = selectedQuestion.files.find(f => f.name === 'index.html');
            if (!mainFile) {
                mainFile = selectedQuestion.files.find(f => f.name.endsWith('.html'));
            }
            return mainFile ? mainFile.name : null;
        }
        
        function togglePreviewMode() {
            const previewCurrentFile = document.getElementById('previewCurrentFile').checked;
            
            if (previewCurrentFile) {
                // Preview current file being edited
                window.currentPreviewFile = null;
                updatePreview();
            } else {
                // Back to navigation mode
                resetPreview();
            }
        }
        
        function resetPreview() {
            // Reset to index.html
            window.currentPreviewFile = null;
            document.getElementById('previewCurrentFile').checked = false;
            updatePreview();
        }
        
        // Listen for navigation messages from iframe
        window.addEventListener('message', function(e) {
            if (e.data.type === 'navigate' && e.data.file) {
                const targetFile = e.data.file;
                
                // Check if file exists
                const fileExists = selectedQuestion.files.find(f => f.name === targetFile);
                if (fileExists) {
                    // Set current preview file and update
                    window.currentPreviewFile = targetFile;
                    document.getElementById('previewFile').textContent = targetFile;
                    updatePreview();
                    
                    // Visual indicator that we navigated
                    const preview = document.getElementById('preview');
                    preview.style.opacity = '0.5';
                    setTimeout(() => {
                        preview.style.opacity = '1';
                    }, 200);
                } else {
                    console.warn('File not found:', targetFile);
                }
            }
        });

        // Auto-update preview
        document.getElementById('codeEditor').addEventListener('input', () => {
            clearTimeout(window.previewTimeout);
            window.previewTimeout = setTimeout(updatePreview, 500);
        });

        function startTimer() {
            timerInterval = setInterval(() => {
                const elapsed = Math.floor((Date.now() - examStartTime) / 1000);
                const remaining = examDuration - elapsed;
                
                if (remaining <= 0) {
                    clearInterval(timerInterval);
                    document.getElementById('timer').textContent = '00:00:00';
                    document.getElementById('timer').style.background = '#6c757d';
                    // Tampilkan notif waktu habis lalu langsung force submit
                    showTimesUpOverlay();
                    return;
                }
                
                const hours   = Math.floor(remaining / 3600);
                const minutes = Math.floor((remaining % 3600) / 60);
                const seconds = remaining % 60;
                
                document.getElementById('timer').textContent = 
                    `${String(hours).padStart(2,'0')}:${String(minutes).padStart(2,'0')}:${String(seconds).padStart(2,'0')}`;
                
                if (remaining <= 60) {
                    document.getElementById('timer').style.background = '#dc3545';
                    document.getElementById('timer').style.animation = 'pulse 1s infinite';
                } else if (remaining < 300) {
                    document.getElementById('timer').style.background = '#dc3545';
                }
            }, 1000);
        }

        // Overlay "Waktu Habis" — tampil 3 detik lalu auto-submit
        function showTimesUpOverlay() {
            const overlay = document.createElement('div');
            overlay.id = 'timesUpOverlay';
            overlay.style.cssText = `
                position: fixed; inset: 0; z-index: 9999;
                background: rgba(0,0,0,.75);
                display: flex; flex-direction: column;
                align-items: center; justify-content: center;
                color: white; font-family: Arial, sans-serif;
            `;
            overlay.innerHTML = `
                <div style="font-size:80px; margin-bottom:16px;">⏰</div>
                <div style="font-size:32px; font-weight:bold; margin-bottom:8px;">Waktu Habis!</div>
                <div style="font-size:16px; color:#ffd; margin-bottom:24px;">Jawaban Anda sedang dikumpulkan...</div>
                <div id="timesUpBar" style="width:260px; height:8px; background:rgba(255,255,255,.2); border-radius:4px; overflow:hidden;">
                    <div id="timesUpFill" style="height:100%; width:100%; background:#fff; border-radius:4px; transition:width 3s linear;"></div>
                </div>
            `;
            document.body.appendChild(overlay);

            // Jalankan animasi bar mundur dan submit setelah 3 detik
            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    document.getElementById('timesUpFill').style.width = '0%';
                });
            });
            setTimeout(() => {
                doSubmit();

                const overlay = document.getElementById('timesUpOverlay');
                if (overlay) overlay.remove();
            }, 3000);
        }

        // Tombol submit manual — tampilkan konfirmasi
        async function submitExam() {
            if (!selectedQuestion) {
                alert('Tidak ada soal yang dipilih!');
                return;
            }
            if (!confirm('Apakah Anda yakin ingin submit ujian?')) {
                return;
            }
            doSubmit();
        }

        // Proses submit inti — dipanggil baik manual maupun force
        async function doSubmit() {
            clearInterval(timerInterval);

            // Disable tombol submit agar tidak double-submit
            const submitBtn = document.querySelector('button[onclick="submitExam()"]');
            if (submitBtn) { submitBtn.disabled = true; submitBtn.textContent = 'Mengumpulkan...'; }
            
            // Save current file
            const currentFileName = selectedQuestion.files[currentFileIndex].name;
            codeData[currentFileName] = document.getElementById('codeEditor').value;
            
            // Prepare files
            const files = [];
            selectedQuestion.files.forEach(f => {
                files.push({
                    name: f.name,
                    content: codeData[f.name]
                });
            });
            
            // Submit
            try {
                const submitResponse = await fetch('api/exam.php?action=submit', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ files: files })
                });
                
                const submitData = await submitResponse.json();
                
                if (submitData.success) {
                    // Grade
                    const gradeResponse = await fetch('api/grading.php?action=grade', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json'},
                        body: JSON.stringify({ submission_id: submitData.submission_id })
                    });
                    
                    const gradeData = await gradeResponse.json();
                    
                    if (gradeData.success) {
                        showResults(gradeData);
                    } else {
                        alert('Error grading: ' + (gradeData.message || 'Unknown error'));
                    }
                } else {
                    alert('Error submitting: ' + (submitData.message || 'Unknown error'));
                }
            } catch (error) {
                alert('Error: ' + error.message);
                console.error('Submit error:', error);
            }
        }

        function showResults(data) {
            document.getElementById('mainContainer').classList.remove('active');
            document.getElementById('resultScreen').style.display = 'flex';
            document.getElementById('scoreDisplay').textContent = data.score.toFixed(2);
            
            let tableHTML = '<table class="detail-table"><thead><tr><th>Soal</th><th>Nilai</th><th>Maksimal</th></tr></thead><tbody>';
            data.details.forEach(d => {
                tableHTML += `<tr><td>${d.question_title}</td><td>${d.score}</td><td>${d.max_score}</td></tr>`;
            });
            tableHTML += `<tr style="font-weight: bold;"><td>Total</td><td>${data.total_score}</td><td>${data.max_score}</td></tr></tbody></table>`;
            
            document.getElementById('detailsTable').innerHTML = tableHTML;
        }

        // Initialize
        loadQuestionChoices();
    </script>
</body>
</html>