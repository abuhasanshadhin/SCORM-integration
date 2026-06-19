<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Upload SCORM Package</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .container {
            background: white;
            border-radius: 16px;
            padding: 40px;
            width: 100%;
            max-width: 500px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }

        h1 {
            color: #333;
            margin-bottom: 8px;
            font-size: 1.75rem;
        }

        p {
            color: #666;
            margin-bottom: 30px;
        }

        .upload-zone {
            border: 2px dashed #667eea;
            border-radius: 12px;
            padding: 40px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: #f8f9ff;
        }

        .upload-zone:hover {
            background: #eef0ff;
            border-color: #764ba2;
        }

        .upload-zone.has-file {
            background: #e8f5e9;
            border-color: #4caf50;
        }

        .upload-icon {
            font-size: 48px;
            margin-bottom: 16px;
        }

        .file-name {
            color: #333;
            font-weight: 500;
            margin-top: 12px;
        }

        input[type="file"] {
            display: none;
        }

        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 14px 32px;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            margin-top: 24px;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
        }

        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }

        .message {
            padding: 12px 16px;
            border-radius: 8px;
            margin-top: 16px;
            display: none;
        }

        .message.success {
            background: #e8f5e9;
            color: #2e7d32;
            display: block;
        }

        .message.error {
            background: #ffebee;
            color: #c62828;
            display: block;
        }

        .packages-list {
            margin-top: 30px;
            border-top: 1px solid #eee;
            padding-top: 20px;
        }

        .packages-list h3 {
            color: #333;
            margin-bottom: 16px;
        }

        .package-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 16px;
            background: #f8f9ff;
            border-radius: 8px;
            margin-bottom: 8px;
        }

        .package-item a {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
        }

        .package-item a:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>
    <div class="container">
        <h1>📦 SCORM Player</h1>
        <p>Upload a SCORM 1.2 package (.zip) to get started</p>

        <form id="uploadForm">
            <div class="upload-zone" id="uploadZone" onclick="document.getElementById('fileInput').click()">
                <div class="upload-icon">📁</div>
                <div>Click to select a .zip file</div>
                <div class="file-name" id="fileName"></div>
            </div>
            <input type="file" id="fileInput" accept=".zip">
            <button type="submit" class="btn" id="submitBtn" disabled>Upload Package</button>
        </form>

        <div class="message" id="message"></div>

        @if (isset($packages) && count($packages) > 0)
            <div class="packages-list">
                <h3>📚 Available Packages</h3>
                @foreach ($packages as $package)
                    <div class="package-item">
                        <span>{{ $package->title }}</span>
                        <a href="{{ route('scorm.player', $package->id) }}">Launch →</a>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <script>
        const fileInput = document.getElementById('fileInput');
        const uploadZone = document.getElementById('uploadZone');
        const fileName = document.getElementById('fileName');
        const submitBtn = document.getElementById('submitBtn');
        const message = document.getElementById('message');

        fileInput.addEventListener('change', function(e) {
            if (this.files.length > 0) {
                fileName.textContent = this.files[0].name;
                uploadZone.classList.add('has-file');
                submitBtn.disabled = false;
            }
        });

        document.getElementById('uploadForm').addEventListener('submit', async function(e) {
            e.preventDefault();

            const formData = new FormData();
            formData.append('file', fileInput.files[0]);

            submitBtn.disabled = true;
            submitBtn.textContent = 'Uploading...';

            try {
                const response = await fetch('{{ route('scorm.upload') }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: formData
                });

                const data = await response.json();

                if (response.ok) {
                    message.className = 'message success';
                    message.textContent = 'Package uploaded successfully! Redirecting...';
                    setTimeout(() => {
                        window.location.href = '/scorm/player/' + data.package.id;
                    }, 1000);
                } else {
                    message.className = 'message error';
                    message.textContent = data.error || data.message || 'Upload failed';
                }
            } catch (error) {
                message.className = 'message error';
                message.textContent = 'An error occurred: ' + error.message;
            } finally {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Upload Package';
            }
        });
    </script>
</body>

</html>
