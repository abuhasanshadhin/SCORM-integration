# SCORM 1.2 Integration for Laravel

A complete, self-contained SCORM 1.2 integration built with Laravel.

## 🚀 Quick Start

```bash
# Install dependencies
composer install

# Generate application key
php artisan key:generate

# Configure database in .env (SQLite is pre-configured)

# Run migrations
php artisan migrate

# Create storage link
php artisan storage:link

# Start development server
php artisan serve
```

Visit `http://localhost:8000` to upload SCORM packages.

## 📦 Features

- **Upload SCORM packages** (.zip files) via web interface
- **Automatic extraction** and detection of main HTML file
- **Full SCORM 1.2 API** implementation (`window.API`)
- **Progress tracking** with automatic save to database
- **Clean, modern UI** with responsive design

## 🎯 SCORM API Implementation

The `window.API` object implements all required SCORM 1.2 methods:

| Method                | Description                |
| --------------------- | -------------------------- |
| `LMSInitialize()`     | Initialize the API session |
| `LMSFinish()`         | Finish the session         |
| `LMSSetValue()`       | Set tracking data          |
| `LMSGetValue()`       | Get tracking data          |
| `LMSCommit()`         | Save data to server        |
| `LMSGetLastError()`   | Get last error code        |
| `LMSGetErrorString()` | Get error description      |

## 🔌 API Endpoints

| Method | Endpoint               | Description                   |
| ------ | ---------------------- | ----------------------------- |
| `GET`  | `/`                    | Upload form with package list |
| `POST` | `/scorm/upload`        | Upload SCORM package          |
| `GET`  | `/scorm/player/{id}`   | View SCORM player             |
| `POST` | `/scorm/progress/{id}` | Save tracking progress        |

## 📊 Database Schema

### scorm_packages

- `id` - Primary key
- `title` - Package title
- `uuid` - Unique identifier
- `index_path` - Path to main HTML file
- `timestamps`

### scorm_tracks

- `id` - Primary key
- `user_id` - User ID
- `scorm_package_id` - Foreign key to packages
- `cmi_core_lesson_status` - Lesson status
- `cmi_core_score_raw` - Raw score
- `cmi_core_lesson_location` - Last location
- `timestamps`

## 📁 File Structure

```
app/
├── Http/Controllers/
│   └── ScormController.php
├── Models/
│   ├── ScormPackage.php
│   └── ScormTrack.php
database/
├── migrations/
│   ├── 2026_06_19_000001_create_scorm_packages_table.php
│   └── 2026_06_19_000002_create_scorm_tracks_table.php
resources/
└── views/
    ├── scorm_player.blade.php
    └── scorm_upload.blade.php
routes/
└── web.php
```

## 🧪 Testing

Create a simple SCORM package for testing:

1. Create a folder with an `index.html` file
2. Add basic SCORM API calls (see example below)
3. Zip the folder and upload it

### Example SCORM Content

```html
<!DOCTYPE html>
<html>
    <head>
        <title>Test SCORM</title>
    </head>
    <body>
        <h1>SCORM Test Content</h1>
        <button onclick="startLesson()">Start Lesson</button>
        <button onclick="completeLesson()">Complete Lesson</button>
        <p id="status">Status: Not Started</p>

        <script>
            var API = parent.API;

            function startLesson() {
                API.LMSInitialize("");
                API.LMSSetValue("cmi.core.lesson_status", "incomplete");
                API.LMSCommit("");
                document.getElementById("status").textContent =
                    "Status: Incomplete";
            }

            function completeLesson() {
                API.LMSSetValue("cmi.core.lesson_status", "completed");
                API.LMSSetValue("cmi.core.score.raw", "100");
                API.LMSCommit("");
                API.LMSFinish("");
                document.getElementById("status").textContent =
                    "Status: Completed";
            }
        </script>
    </body>
</html>
```

## 📝 Notes

- For testing without authentication, the system uses a default user ID of 1
- All SCORM data is automatically saved when `LMSCommit` is called
- The player displays current lesson status in the header
- SCORM packages are stored in `storage/app/public/scorm/{uuid}/`

## 📄 License

This integration is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
