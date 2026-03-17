<?php require_once 'config.php'; ?>

<!DOCTYPE html>
<html lang="en" class="scroll-smooth">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CSV PDF Downloader</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link rel="stylesheet" href="assets/styles.css">
</head>

<body class="bg-zinc-950 text-zinc-200 min-h-screen">

    <div class="tail-container p-8 max-w-6xl mx-auto">

        <!-- HEADER -->
        <div class="flex justify-between items-center mb-12">
            <div class="flex items-center gap-3">
                <div
                    class="w-12 h-12 bg-emerald-500 rounded-2xl flex items-center justify-center text-white text-3xl shadow-lg">
                    📥</div>
                <div>
                    <h1 class="text-4xl font-bold tracking-tight text-white">CSV PDF Downloader</h1>
                    <p class="text-emerald-400 text-lg">Bulk • Smart • Realtime</p>
                </div>
            </div>
            <div class="flex gap-3">
                <a href="https://github.com/yanikkumar/pdf-downloader" target="_blank"
                    class="px-6 py-3 bg-emerald-600 hover:bg-emerald-700 rounded-2xl font-medium flex items-center gap-2 transition">
                    <i class="fas fa-star"></i>Project On Github
                </a>
                <button onclick="openHowToUseModal()"
                    class="px-6 py-3 border border-emerald-500 text-emerald-400 hover:text-emerald-300 rounded-2xl font-medium flex items-center gap-2 transition">
                    <i class="fas fa-question-circle"></i> How to use?
                </button>
                <button id="theme-toggle" onclick="toggleTheme()"
                    class="px-6 py-3 border border-emerald-500 text-emerald-400 hover:text-emerald-300 rounded-2xl font-medium flex items-center gap-2 transition">
                    <i class="fas fa-sun"></i>
                </button>
            </div>
        </div>

        <!-- HERO -->
        <div class="text-center mb-16">
            <div
                class="inline-flex items-center gap-2 bg-zinc-900 border border-emerald-500/30 rounded-3xl px-6 py-2 mb-6">
                <div class="w-3 h-3 bg-emerald-500 rounded-full animate-pulse"></div>
                <span class="text-emerald-400 font-medium text-sm">NEW: Real-time Progress + Smart Naming</span>
            </div>
            <h2 class="text-6xl font-bold leading-none mb-4">Download <span class="text-emerald-400">100s of
                    PDFs</span><br>from CSV in seconds</h2>
            <p class="text-xl text-zinc-400 max-w-2xl mx-auto">
                Just upload your CSV with PDF links → Watch realtime progress → All files saved with clean
                names
            </p>
        </div>

        <!-- UPLOAD SECTION -->
        <div id="upload-section" class="bg-zinc-900 rounded-3xl p-10 border border-zinc-800">
            <div class="text-center mb-8">
                <h3 class="text-2xl font-semibold mb-2">Upload Your CSV</h3>
                <p class="text-zinc-400">Only one column — direct PDF links (no header needed)</p>
            </div>

            <!-- Drop Zone -->
            <div id="drop-zone"
                class="drop-zone border-2 border-dashed border-zinc-700 hover:border-emerald-500 rounded-3xl p-16 text-center cursor-pointer bg-zinc-950">
                <i class="fas fa-cloud-upload-alt text-6xl text-zinc-500 mb-6"></i>
                <p class="text-2xl font-medium mb-2">Drop your CSV here</p>
                <p class="text-zinc-400 mb-6">or</p>
                <label
                    class="inline-flex items-center gap-3 bg-zinc-800 hover:bg-zinc-700 px-8 py-4 rounded-2xl cursor-pointer transition">
                    <i class="fas fa-folder-open"></i>
                    <span class="font-medium">Choose CSV File</span>
                    <input type="file" id="file-input" accept=".csv" class="hidden">
                </label>
                <p class="text-xs text-zinc-500 mt-8">Max 5MB • Only URLs ending with .pdf</p>
            </div>

            <!-- Sample -->
            <div class="flex justify-center mt-6">
                <button onclick="downloadSampleCSV()"
                    class="flex items-center gap-2 text-emerald-400 hover:text-emerald-300 text-sm font-medium">
                    <i class="fas fa-download"></i>
                    Download Sample CSV (8 links)
                </button>
            </div>
        </div>

        <!-- PREVIEW & DOWNLOAD SECTION -->
        <div id="preview-section" class="hidden mt-12">
            <div class="flex justify-between items-center mb-6">
                <div>
                    <span id="total-links" class="text-3xl font-bold text-white"></span>
                    <span class="text-zinc-400 ml-3">PDF links ready</span>
                </div>
                <div class="flex gap-3">
                    <button onclick="resetApp()"
                        class="px-6 py-3 border border-zinc-700 hover:border-zinc-500 rounded-2xl flex items-center gap-2">
                        <i class="fas fa-redo"></i> New CSV
                    </button>
                    <button onclick="startDownloads()" id="start-btn"
                        class="px-8 py-3 bg-emerald-600 hover:bg-emerald-700 rounded-2xl font-semibold flex items-center gap-3 shadow-xl shadow-emerald-500/30">
                        <i class="fas fa-download"></i>
                        START DOWNLOAD ALL
                    </button>
                </div>
            </div>

            <!-- Progress -->
            <div class="bg-zinc-900 rounded-3xl p-6 mb-6 border border-zinc-800">
                <div class="flex justify-between text-sm mb-3">
                    <span class="font-medium">Overall Progress</span>
                    <span id="progress-text" class="font-mono">0%</span>
                </div>
                <div class="h-2 bg-zinc-800 rounded-2xl overflow-hidden">
                    <div id="overall-progress"
                        class="progress-bar h-2 bg-gradient-to-r from-emerald-400 to-teal-500 w-0"></div>
                </div>
                <div id="current-file"
                    class="mt-4 text-sm text-emerald-300 font-medium flex items-center gap-2 min-h-[24px]">
                </div>
            </div>

            <!-- Completed Section -->
            <div id="completed-section" class="hidden my-6 bg-zinc-900 rounded-3xl p-8 border border-emerald-500/30">
                <div class="flex items-center gap-4 text-emerald-400 mb-6">
                    <i class="fas fa-check-circle text-4xl"></i>
                    <div>
                        <p class="text-2xl font-semibold">All downloads completed!</p>
                        <p id="summary-text" class="text-zinc-400"></p>
                    </div>
                </div>
                <button onclick="downloadZipFile()"
                    class="w-full py-5 bg-zinc-800 hover:bg-zinc-700 rounded-2xl flex items-center justify-center gap-3 text-lg font-medium">
                    <i class="fas fa-download"></i>
                    DOWNLOAD ALL FILES AS ZIP
                </button>
            </div>

            <!-- Live Table -->
            <div class="bg-zinc-900 rounded-3xl overflow-hidden border border-zinc-800">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-zinc-800">
                            <th class="py-5 px-3 text-left font-medium text-zinc-400">Filename</th>
                            <th class="py-5 px-3 text-left font-medium text-zinc-400">Original Link</th>
                            <th class="py-5 px-3 w-40 text-center font-medium text-zinc-400">Status</th>
                        </tr>
                    </thead>
                    <tbody id="file-table" class="divide-y divide-zinc-800 text-sm"></tbody>
                </table>
            </div>
        </div>

        <!-- DOWNLOAD ZIP LOADING SPINNER -->
        <div id="zip-loading-modal" class="hidden fixed inset-0 bg-black/80 flex items-center justify-center z-50">
            <div class="flex flex-col items-center gap-4">
                <div class="w-16 h-16 border-4 border-emerald-500 border-t-transparent rounded-full animate-spin"></div>
                <p class="text-xl font-medium text-white">Preparing your ZIP... Please wait</p>
            </div>
        </div>

        <!-- HOW TO USE MODAL -->
        <div id="how-to-use-modal" class="hidden fixed inset-0 bg-black/80 flex items-center justify-center z-50">
            <div class="bg-zinc-900 rounded-3xl max-w-2xl w-full mx-4 max-h-[85vh] overflow-hidden">
                <div class="p-6 border-b border-zinc-700 flex justify-between items-center">
                    <div class="font-semibold text-xl">📖 How to Use</div>
                    <button onclick="closeHowToUseModal()" class="text-3xl text-zinc-500 hover:text-white">×</button>
                </div>
                <div class="p-8 max-h-[60vh] overflow-auto">
                    <div class="space-y-6">
                        <div>
                            <h3 class="text-lg font-semibold text-emerald-400 mb-3">📋 Step 1: Prepare Your CSV</h3>
                            <p class="text-zinc-300">Create a CSV file with one PDF link per line. No headers needed,
                                just direct URLs.</p>
                            <p class="text-zinc-400 text-sm mt-2">Example:</p>
                            <div class="bg-zinc-800 rounded-lg p-3 mt-2 text-xs font-mono text-zinc-200">
                                https://example.com/document1.pdf<br>
                                https://example.com/document2.pdf<br>
                                https://example.com/document3.pdf
                            </div>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-emerald-400 mb-3">📤 Step 2: Upload CSV</h3>
                            <p class="text-zinc-300">Upload your CSV file using drag & drop or file picker.</p>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-emerald-400 mb-3">⬇️ Step 3: Download All PDFs</h3>
                            <p class="text-zinc-300">Click "START DOWNLOAD ALL" and watch real-time progress as files
                                are downloaded and compressed.</p>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-emerald-400 mb-3">📦 Step 4: Get Your ZIP</h3>
                            <p class="text-zinc-300">Once complete, click "DOWNLOAD ALL FILES AS ZIP" to get all PDFs in
                                a single compressed file.</p>
                        </div>
                        <div class="bg-zinc-800 border border-zinc-700 rounded-lg p-4 mt-6">
                            <p class="text-zinc-300 text-sm"><i
                                    class="fas fa-info-circle text-emerald-400 mr-2"></i><strong>Privacy First:</strong>
                                We don't store your files. They're downloaded, zipped, and cleaned up automatically
                                after you download.</p>
                        </div>
                    </div>
                </div>
                <div class="p-6 border-t border-zinc-700 bg-zinc-950">
                    <div class="text-center text-sm">
                        <p class="text-zinc-400 mb-4">Crafted with ❤️ by <span
                                class="text-emerald-400 font-semibold">Yanik
                                Kumar</span> a.k.a <a href="https://believemaster.com" target="_blank"
                                class="text-white  font-semibold">Believe
                                Master</a></p>
                        <div class="flex justify-center gap-6 flex-wrap">
                            <a href="https://www.yanikkumar.com" target="_blank"
                                class="text-emerald-400 hover:text-emerald-300 text-xs">
                                <i class="fas fa-globe mr-1"></i>www.yanikkumar.com
                            </a>
                            <a href="https://github.com/yanikkumar" target="_blank"
                                class="text-emerald-400 hover:text-emerald-300 text-xs">
                                <i class="fa-brands fa-github mr-1"></i>@yanikkumar
                            </a>
                            <a href="https://yanikkumar.feedinweb.com" target="_blank"
                                class="text-emerald-400 hover:text-emerald-300 text-xs">
                                <i class="fas fa-blog mr-1"></i>FW Blog
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- DOWNLOADED FILES MODAL -->
        <div id="files-modal" class="hidden fixed inset-0 bg-black/80 flex items-center justify-center z-50">
            <div class="bg-zinc-900 rounded-3xl max-w-3xl w-full mx-4 max-h-[85vh] overflow-hidden">
                <div class="p-6 border-b border-zinc-700 flex justify-between items-center">
                    <div class="font-semibold text-xl">📁 downloads/ Folder</div>
                    <button onclick="hideModal()" class="text-3xl text-zinc-500 hover:text-white">×</button>
                </div>
                <div class="p-6 max-h-[60vh] overflow-auto">
                    <table class="w-full" id="downloaded-table">
                        <thead class="sticky top-0 bg-zinc-900">
                            <tr>
                                <th class="text-left py-4 px-6">Filename</th>
                                <th class="text-left py-4 px-6">Size</th>
                                <th class="w-32"></th>
                            </tr>
                        </thead>
                        <tbody class="text-sm"></tbody>
                    </table>
                </div>
                <div class="p-6 border-t border-zinc-700 text-center text-xs text-zinc-500">
                    All files saved permanently in the <span
                        class="font-mono text-emerald-400">downloads_sessionId/</span> folder
                    on server
                </div>
            </div>
        </div>

    </div>
    <footer class="p-6 border-t border-zinc-700 bg-zinc-950">
        <div class="text-center text-sm">
            <p class="text-zinc-400 mb-4">Crafted with ❤️ by <span class="text-emerald-400 font-semibold">Yanik
                    Kumar</span> a.k.a <a href="https://believemaster.com" target="_blank"
                    class="text-white  font-semibold">Believe
                    Master</a></p>
            <div class="flex justify-center gap-6 flex-wrap">
                <a href="https://www.yanikkumar.com" target="_blank"
                    class="text-emerald-400 hover:text-emerald-300 text-xs">
                    <i class="fas fa-globe mr-1"></i>www.yanikkumar.com
                </a>
                <a href="https://github.com/yanikkumar" target="_blank"
                    class="text-emerald-400 hover:text-emerald-300 text-xs">
                    <i class="fa-brands fa-github mr-1"></i>@yanikkumar
                </a>
                <a href="https://yanikkumar.feedinweb.com" target="_blank"
                    class="text-emerald-400 hover:text-emerald-300 text-xs">
                    <i class="fas fa-blog mr-1"></i>FW Blog
                </a>
            </div>
        </div>
    </footer>

    <script src="assets/script.js"></script>

</body>

</html>