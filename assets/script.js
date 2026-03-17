// Global variables
let allLinks = [];
let downloadedCount = 0;
let failedCount = 0;
let hasDownloadedFiles = false;

/**
 * Download sample CSV file
 */
function downloadSampleCSV() {
  const csvContent = `https://www.princexml.com/samples/icelandic/dictionary.pdf
https://www.princexml.com/samples/invoice-colorful/invoicesample.pdf
https://www.princexml.com/samples/textbook/somatosensory.pdf
https://www.princexml.com/samples/newsletter/drylab.pdf
https://www.princexml.com/samples/usenix/example.pdf
https://www.princexml.com/samples/magic8/index.pdf
https://www.princexml.com/samples/essay.pdf
https://www.princexml.com/samples/catalogue/PrinceCatalogue.pdf`;

  const blob = new Blob([csvContent], { type: "text/csv" });
  const url = URL.createObjectURL(blob);
  const a = document.createElement("a");
  a.href = url;
  a.download = "sample_pdf_links.csv";
  a.click();
  URL.revokeObjectURL(url);
}

/**
 * Initialize Drag & Drop functionality
 */
function initDragDrop() {
  const dropZone = document.getElementById("drop-zone");
  const fileInput = document.getElementById("file-input");

  dropZone.addEventListener("dragover", (e) => {
    e.preventDefault();
    dropZone.classList.add("dragover");
  });

  dropZone.addEventListener("dragleave", () =>
    dropZone.classList.remove("dragover"),
  );

  dropZone.addEventListener("drop", (e) => {
    e.preventDefault();
    dropZone.classList.remove("dragover");
    handleFile(e.dataTransfer.files[0]);
  });

  fileInput.addEventListener("change", (e) => {
    if (e.target.files[0]) handleFile(e.target.files[0]);
  });
}

/**
 * Handle CSV file upload and processing
 */
function handleFile(file) {
  if (!file.name.toLowerCase().endsWith(".csv")) {
    alert("Please select a CSV file");
    return;
  }

  if (file.size > 5 * 1024 * 1024) {
    alert("File too large (max 5MB)");
    return;
  }

  const dropZone = document.getElementById("drop-zone");
  const formData = new FormData();
  formData.append("csv", file);
  formData.append("action", "upload_csv");

  // Show spinner
  dropZone.innerHTML = `
        <div class="flex flex-col items-center">
            <div class="w-12 h-12 border-4 border-emerald-500 border-t-transparent rounded-full animate-spin mb-6"></div>
            <p class="text-lg">Processing CSV...</p>
        </div>
    `;

  fetch(window.location.href, { method: "POST", body: formData })
    .then((res) => res.json())
    .then((data) => {
      if (data.success) {
        allLinks = data.links;
        showPreview(data);
      } else {
        alert(data.error || "Upload failed");
        resetUploadArea();
      }
    })
    .catch((e) => {
      console.log(e);
      resetUploadArea();
    });
}

/**
 * Reset upload area to initial state
 */
function resetUploadArea() {
  const dropZone = document.getElementById("drop-zone");
  dropZone.innerHTML = `
        <i class="fas fa-cloud-upload-alt text-6xl text-zinc-500 mb-6"></i>
        <p class="text-2xl font-medium mb-2">Drop your CSV here</p>
        <p class="text-zinc-400 mb-6">or</p>
        <label class="inline-flex items-center gap-3 bg-zinc-800 hover:bg-zinc-700 px-8 py-4 rounded-2xl cursor-pointer transition">
            <i class="fas fa-folder-open"></i>
            <span class="font-medium">Choose CSV File</span>
            <input type="file" id="file-input" accept=".csv" class="hidden">
        </label>
        <p class="text-xs text-zinc-500 mt-8">Max 5MB • Only URLs ending with .pdf</p>
    `;

  // Re-attach listener
  document.getElementById("file-input").addEventListener("change", (e) => {
    if (e.target.files[0]) handleFile(e.target.files[0]);
  });
}

/**
 * Show preview of uploaded links
 */
function showPreview(data) {
  document.getElementById("upload-section").classList.add("hidden");
  const preview = document.getElementById("preview-section");
  preview.classList.remove("hidden");

  document.getElementById("total-links").textContent = data.total;

  const tbody = document.getElementById("file-table");
  tbody.innerHTML = "";

  allLinks.forEach((item, index) => {
    const tr = document.createElement("tr");
    tr.className = "file-row hover:bg-zinc-800";
    tr.innerHTML = `
            <td class="py-5 px-2 font-medium">${item.filename}</td>
            <td class="py-5 px-2 text-zinc-500 text-xs font-mono truncate max-w-md">${item.url}</td>
            <td class="py-5 px-2 text-center">
                <span id="status-${index}" class="inline-flex items-center gap-2 text-amber-400">
                    <i class="fas fa-clock"></i> Pending
                </span>
            </td>
        `;
    tbody.appendChild(tr);
  });
}

/**
 * Start downloading all PDFs
 */
async function startDownloads() {
  const startBtn = document.getElementById("start-btn");
  startBtn.disabled = true;
  startBtn.innerHTML = `Processing... <span class="animate-pulse">↓</span>`;

  downloadedCount = 0;
  failedCount = 0;

  for (let i = 0; i < allLinks.length; i++) {
    const item = allLinks[i];

    // Highlight current
    document.getElementById("current-file").innerHTML = `
            <i class="fas fa-arrow-down animate-bounce"></i>
            Downloading: <span class="font-medium text-white">${item.filename}</span>
        `;

    const statusEl = document.getElementById(`status-${i}`);
    statusEl.innerHTML = `<i class="fas fa-spinner animate-spin"></i> Downloading...`;

    const formData = new FormData();
    formData.append("action", "download_file");
    formData.append("url", item.url);

    const res = await fetch(window.location.href, {
      method: "POST",
      body: formData,
    });
    const result = await res.json();

    if (result.success) {
      statusEl.innerHTML = `<span class="text-emerald-400"><i class="fas fa-check-circle"></i> Done</span>`;
      downloadedCount++;
    } else {
      statusEl.innerHTML = `<span class="text-red-400"><i class="fas fa-times-circle"></i> Failed</span>`;
      failedCount++;
    }

    // Update overall progress
    const percent = Math.round(((i + 1) / allLinks.length) * 100);
    document.getElementById("overall-progress").style.width = percent + "%";
    document.getElementById("progress-text").textContent = percent + "%";
  }

  // Finish
  document.getElementById("current-file").innerHTML =
    `<span class="text-emerald-400">✅ All done!</span>`;
  document.getElementById("completed-section").classList.remove("hidden");
  document.getElementById("summary-text").innerHTML = `
        ${downloadedCount} downloaded • ${failedCount} failed<br>
        Click on <span class="font-mono text-emerald-400">New CSV</span> button to clear your files
    `;

  hasDownloadedFiles = true;

  // Auto show files after 800ms
  setTimeout(() => {
    showDownloadedFiles();
  }, 800);
}

/**
 * Reset app and delete all downloaded files
 */
async function resetApp() {
  const formData = new FormData();
  formData.append("action", "delete_all_files");
  try {
    await fetch(window.location.href, { method: "POST", body: formData });
  } catch (e) {
    console.log("Error deleting files:", e);
  }
  location.reload();
}

/**
 * Download all PDFs as ZIP
 */
function downloadZipFile() {
  const formData = new FormData();
  formData.append("action", "download_zip");

  // Show loading spinner
  document.getElementById("zip-loading-modal").classList.remove("hidden");

  fetch(window.location.href, { method: "POST", body: formData })
    .then((res) => {
      // Handle error status codes
      if (res.status === 508) {
        throw new Error("Bandwidth exhausted. Please try after sometime.");
      }
      if (res.status === 503) {
        throw new Error("Bandwidth exhausted. Please try after sometime.");
      }
      if (!res.ok) {
        throw new Error(`Server error: ${res.status}`);
      }
      return res.blob();
    })
    .then((blob) => {
      const url = URL.createObjectURL(blob);
      const a = document.createElement("a");
      a.href = url;
      a.download =
        "pdfs_" +
        new Date().toISOString().slice(0, 19).replace(/:/g, "-") +
        ".zip";
      a.click();
      URL.revokeObjectURL(url);

      // Hide loading spinner
      document.getElementById("zip-loading-modal").classList.add("hidden");

      // After download, ask to delete files from server
      setTimeout(() => {
        if (confirm("Delete all downloaded files from the server?")) {
          resetApp();
        }
      }, 500);
    })
    .catch((e) => {
      // Hide loading spinner on error
      document.getElementById("zip-loading-modal").classList.add("hidden");

      const errorMsg = e.message || "Unknown error";
      if (errorMsg.includes("Bandwidth exhausted")) {
        alert(errorMsg);
      } else {
        alert("Failed to download ZIP: " + errorMsg);
      }
      console.log(e);
    });
}

/**
 * Show downloaded files modal
 */
async function showDownloadedFiles() {
  const res = await fetch(window.location.href, {
    method: "POST",
    body: new FormData().append("action", "list_files"),
  });
  const data = await res.json();

  if (!data.success || data.files.length === 0) {
    console.log("No files yet");
    return;
  }

  const tbody = document
    .getElementById("downloaded-table")
    .querySelector("tbody");
  tbody.innerHTML = "";

  data.files.forEach((file) => {
    const tr = document.createElement("tr");
    tr.className = "border-b border-zinc-800 last:border-none";
    tr.innerHTML = `
            <td class="py-5 px-6 font-medium">${file.name}</td>
            <td class="py-5 px-6 text-zinc-400">${file.size}</td>
            <td class="py-5 px-6 text-right">
                <a href="${file.url}" download class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 px-5 py-2 rounded-2xl text-xs font-medium">
                    <i class="fas fa-download"></i> DOWNLOAD
                </a>
            </td>
        `;
    tbody.appendChild(tr);
  });

  document.getElementById("files-modal").classList.remove("hidden");
}

/**
 * Open How to Use Modal
 */
function openHowToUseModal() {
  document.getElementById("how-to-use-modal").classList.remove("hidden");
}

/**
 * Close How to Use Modal
 */
function closeHowToUseModal() {
  document.getElementById("how-to-use-modal").classList.add("hidden");
}

/**
 * Hide modal
 */
function hideModal() {
  document.getElementById("files-modal").classList.add("hidden");
}

/**
 * Initialize theme based on localStorage
 */
function initializeTheme() {
  const savedTheme = localStorage.getItem("theme") || "dark";
  const body = document.body;
  const themeToggle = document.getElementById("theme-toggle");

  if (savedTheme === "light") {
    body.classList.add("light-mode");
    themeToggle.querySelector("i").className = "fas fa-moon";
  } else {
    body.classList.remove("light-mode");
    themeToggle.querySelector("i").className = "fas fa-sun";
  }
}

/**
 * Toggle theme between dark and light mode
 */
function toggleTheme() {
  const body = document.body;
  const themeToggle = document.getElementById("theme-toggle");
  const icon = themeToggle.querySelector("i");

  if (body.classList.contains("light-mode")) {
    // Switch to dark mode
    body.classList.remove("light-mode");
    icon.className = "fas fa-sun";
    localStorage.setItem("theme", "dark");
  } else {
    // Switch to light mode
    body.classList.add("light-mode");
    icon.className = "fas fa-moon";
    localStorage.setItem("theme", "light");
  }
}

/**
 * Initialize event listeners on page load
 */
document.addEventListener("DOMContentLoaded", function () {
  // Clean up previous downloads first
  const formData = new FormData();
  formData.append("action", "delete_all_files");
  fetch(window.location.href, { method: "POST", body: formData }).catch(
    () => {},
  );

  initializeTheme();
  initDragDrop();

  // Warn before closing/refreshing if files were downloaded
  window.addEventListener("beforeunload", (e) => {
    if (hasDownloadedFiles) {
      const message = "Delete all downloaded files before closing?";
      e.returnValue = message;
      return message;
    }
  });

  // Keyboard ESC for modals
  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") {
      const howToUseModal = document.getElementById("how-to-use-modal");
      const filesModal = document.getElementById("files-modal");

      if (!howToUseModal.classList.contains("hidden")) closeHowToUseModal();
      if (!filesModal.classList.contains("hidden")) hideModal();
    }
  });
});
