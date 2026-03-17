# PDF Downloader

![License](https://img.shields.io/badge/license-MIT-green)

![PHP](https://img.shields.io/badge/PHP-7.4%2B-blue)

![Status](https://img.shields.io/badge/status-Active-brightgreen)

A powerful, real-time bulk PDF downloader that converts CSV files with PDF URLs into a single compressed ZIP archive. Built with PHP, Tailwind CSS, and vanilla JavaScript.

## 🎯 Features

- **Bulk Download**: Download hundreds of PDFs from a CSV file in seconds
- **Real-time Progress**: Watch live progress as files are being downloaded
- **Smart Naming**: Automatically generates clean, organized filenames from URL structure
- **ZIP Archive**: Get all PDFs in a single compressed file for easy distribution
- **Privacy First**: No file storage - PDFs are downloaded, zipped, and cleaned up automatically
- **Drag & Drop**: Intuitive drag-and-drop interface for CSV upload
- **Responsive Design**: Works seamlessly on desktop and tablet devices
- **No Dependencies**: Uses only Tailwind CSS and Font Awesome CDN
- **Duplicate Handling**: Automatically deduplicates URLs while allowing repeated downloads
- **Error Handling**: Graceful error handling with user-friendly messages

## 📋 Requirements

- PHP 7.4 or higher
- PHP ZipArchive extension enabled
- PHP cURL extension (optional, but recommended for better reliability)
- Write permissions for downloads folder
- Web server with PHP support

## 🚀 Installation

### Quick Start

1. **Clone or Download the repository**

   ```bash
   git clone https://github.com/yanikkumar/csv-pdf-downloader.git
   cd csv-pdf-downloader
   ```

2. **Upload to your server**
   - Upload all files to your web server root or any subdirectory
   - Ensure the `downloads/` folder has write permissions

3. **Set Permissions**

   ```bash
   chmod 755 downloads/
   chmod 644 index.php
   chmod 644 config.php
   chmod 644 assets/styles.css
   chmod 644 assets/script.js
   ```

4. **Access the Application**
   - Open `http://your-domain.com/csv-pdf-downloader/` in your browser
   - Or navigate to where you uploaded the files

## 📁 Project Structure

```
csv-pdf-downloader/
├── index.php              # Main HTML entry point
├── config.php             # PHP backend logic & AJAX handlers
├── assets/
│   ├── styles.css         # Custom CSS styles
│   └── script.js          # Frontend JavaScript
├── downloads/             # Directory for temporary PDF storage
├── README.md              # Documentation (this file)
└── links.csv              # Example CSV file
```

## 💻 Usage

### Prepare Your CSV File

Create a CSV file with one PDF URL per line. No headers needed:

```csv
https://example.com/documents/report1.pdf
https://example.com/documents/report2.pdf
https://example.com/documents/report3.pdf
```

**Supported formats:**

- One URL per line
- HTTP/HTTPS protocols only
- URLs containing `.pdf`
- Handles spaces and special characters in file names

### Upload & Download

1. Click **"Project On Github"** to visit the repository
2. Click **"How to use?"** to see detailed instructions
3. Upload your CSV file using drag-and-drop or file picker
4. Click **"START DOWNLOAD ALL"** to begin downloading
5. Watch real-time progress as files download
6. Once complete, click **"DOWNLOAD ALL FILES AS ZIP"**
7. Click **"New CSV"** to start over (automatically cleans up previous downloads)

### Generated Filenames

Files are automatically named using the structure: `{candidateName}_{filename}`

Example:

- URL: `https://example.com/john-doe-folder/assessment.pdf`
- Generated: `john-doe-folder_assessment.pdf`

Special characters are removed, and spaces are replaced with underscores for maximum compatibility.

## 🔧 Configuration

### Modify Download Directory

Edit `config.php`:

```php
$downloadDir = 'downloads/';  // Change this path if needed
```

### Adjust File Size Limits

In HTML (index.php), modify the upload form:

```html
<input type="file" id="file-input" accept=".csv" />
```

In PHP (config.php), adjust:

```php
ini_set('upload_max_filesize', '20M');
ini_set('post_max_size', '20M');
```

## 🔒 Security Features

- **AJAX-Only Backend**: No direct file access
- **File Validation**: Only accepts PDF URLs (checks for `.pdf` extension)
- **URL Validation**: Only accepts HTTP/HTTPS protocols
- **Temporary Storage**: Downloads are temporary only
- **Automatic Cleanup**: Files deleted when "New CSV" is clicked or session ends
- **Error Suppression**: Display errors disabled in production

## 📊 API Endpoints

### Upload CSV

```
POST /index.php
Parameters:
  - action=upload_csv
  - csv={file}

Response:
{
  "success": true,
  "total": 77,
  "links": [
    {"url": "...", "filename": "..."},
    ...
  ]
}
```

### Download File

```
POST /index.php
Parameters:
  - action=download_file
  - url={url}

Response:
{
  "success": true,
  "filename": "candidate_assessment.pdf"
}
```

### Download ZIP

```
POST /index.php
Parameters:
  - action=download_zip

Response: Binary ZIP file
```

### Delete All Files

```
POST /index.php
Parameters:
  - action=delete_all_files

Response:
{
  "success": true,
  "message": "All files deleted"
}
```

## 🎨 Customization

### Change Colors

Edit `assets/styles.css` or modify Tailwind classes in `index.php`:

- Primary color: Change `emerald-*` to any Tailwind color
- Background: Update `bg-zinc-*` classes
- Text color: Modify `text-zinc-*` classes

### Modify Styling

The project uses:

- **Tailwind CSS** for utility-first styling
- **Font Awesome 6** for icons
- **Custom CSS** in `assets/styles.css` for animations and transitions

## 🐛 Troubleshooting

### Downloads folder not found

- Solution: The app creates the folder automatically on first use

### ZIP extension not available

- Solution: Enable PHP ZipArchive extension in `php.ini`
- Uncomment: `extension=zip`

### Files not downloading

- Check server logs for errors
- Verify URLs are valid and accessible
- Check network connectivity
- Ensure CSV format is correct (one URL per line)

### File permissions error

- Set `downloads/` to 755: `chmod 755 downloads/`
- Set files to 644: `chmod 644 *.php`

### Large file download timeout

- Increase PHP timeout: `set_time_limit(300);` in config.php
- Split CSV into smaller batches

## 📈 Performance Tips

1. **For Large Batches**: Process 50-100 URLs at a time
2. **Network Optimization**: Use stable internet connection
3. **Server Memory**: Monitor server if processing 1000+ files
4. **Cleanup**: Regularly delete the `downloads/` folder contents

## 🤝 Contributing

Contributions are welcome! Please feel free to submit issues and pull requests.

## 📄 License

MIT License - see [LICENSE](LICENSE) file for details

## 👤 Author

**Yanik Kumar**

- Website: [yanikkumar.com](https://www.yanikkumar.com)
- GitHub: [@yanikkumar](https://github.com/yanikkumar)
- Blog: [yanikkumar.feedinweb.com](https://yanikkumar.feedinweb.com)

## ⭐ Support

If you find this project helpful, please consider:

- Giving it a star on GitHub ⭐
- Sharing it with others
- Contributing improvements
- Reporting bugs and suggestions

## 📝 Changelog

### v1.0.0 (Current)

- Initial release
- CSV upload functionality
- Bulk PDF downloading
- ZIP archive generation
- Real-time progress tracking
- Privacy-first design
- Clean modular code structure

## 🔐 Privacy Policy

This application:

- Does NOT store uploaded files permanently
- Does NOT track user data
- Downloads are temporary only
- All processing happens on your server
- No data is sent to third parties

## ⚠️ Disclaimer

This tool is provided as-is. Users are responsible for:

- Respecting copyright and intellectual property rights
- Ensuring downloaded content is legal to access
- Complying with website terms of service
- Not using this tool for unauthorized access

---

**Made with ❤️ by Yanik Kumar**

For issues, feature requests, or contributions, please visit the [GitHub repository](https://github.com/yanikkumar/csv-pdf-downloader).
