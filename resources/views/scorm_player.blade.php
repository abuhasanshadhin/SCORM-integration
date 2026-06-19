<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $package->title }} - SCORM Player</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            background: #f0f2f5;
            height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 16px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .header h1 {
            font-size: 1.25rem;
            font-weight: 600;
        }

        .status-badge {
            background: rgba(255, 255, 255, 0.2);
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 0.85rem;
            backdrop-filter: blur(10px);
        }

        .content-wrapper {
            flex: 1;
            padding: 20px;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .iframe-container {
            width: 100%;
            max-width: 1200px;
            height: calc(100vh - 120px);
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }

        iframe {
            width: 100%;
            height: 100%;
            border: none;
        }
    </style>
</head>

<body>
    <div class="header">
        <h1>{{ $package->title }}</h1>
        <div class="status-badge" id="lessonStatus">
            Status: {{ $track->cmi_core_lesson_status ?? 'not attempted' }}
        </div>
    </div>

    <div class="content-wrapper">
        <div class="iframe-container">
            <iframe id="scormContent" src="{{ $contentUrl }}"></iframe>
        </div>
    </div>

    <script>
        window.API = {
            _data: {
                'cmi.core.lesson_status': '{{ $track->cmi_core_lesson_status ?? 'not attempted' }}',
                'cmi.core.score.raw': '{{ $track->cmi_core_score_raw ?? '' }}',
                'cmi.core.lesson_location': '{{ $track->cmi_core_lesson_location ?? '' }}',
                'cmi.core.student_id': '{{ auth()->id() ?? 1 }}',
                'cmi.core.student_name': '{{ auth()->user()->name ?? 'Guest' }}',
                'cmi.core.lesson_mode': 'normal',
                'cmi.core.credit': 'credit',
                'cmi.core.entry': 'ab-initio',
                'cmi.core.exit': '',
                'cmi.core.session_time': '00:00:00',
                'cmi.core.total_time': '00:00:00',
                'cmi.suspend_data': '',
                'cmi.launch_data': ''
            },
            _initialized: false,
            _errorCode: '0',
            _errorString: '',

            LMSInitialize: function(parameter) {
                console.log('[SCORM] LMSInitialize called', parameter);
                if (this._initialized) {
                    this._errorCode = '101';
                    this._errorString = 'Already initialized';
                    return 'false';
                }
                this._initialized = true;
                this._errorCode = '0';
                this._errorString = '';
                return 'true';
            },

            LMSFinish: function(parameter) {
                console.log('[SCORM] LMSFinish called', parameter);
                if (!this._initialized) {
                    this._errorCode = '301';
                    this._errorString = 'Not initialized';
                    return 'false';
                }
                this._initialized = false;
                this._errorCode = '0';
                this._errorString = '';
                return 'true';
            },

            LMSGetValue: function(element) {
                console.log('[SCORM] LMSGetValue', element, '=', this._data[element]);
                if (!this._initialized) {
                    this._errorCode = '301';
                    this._errorString = 'Not initialized';
                    return '';
                }
                this._errorCode = '0';
                this._errorString = '';
                return this._data[element] || '';
            },

            LMSSetValue: function(element, value) {
                console.log('[SCORM] LMSSetValue', element, '=', value);
                if (!this._initialized) {
                    this._errorCode = '301';
                    this._errorString = 'Not initialized';
                    return 'false';
                }
                this._data[element] = value;
                this._errorCode = '0';
                this._errorString = '';

                if (element === 'cmi.core.lesson_status') {
                    document.getElementById('lessonStatus').textContent = 'Status: ' + value;
                }

                return 'true';
            },

            LMSCommit: function(parameter) {
                console.log('[SCORM] LMSCommit called', parameter);
                if (!this._initialized) {
                    this._errorCode = '301';
                    this._errorString = 'Not initialized';
                    return 'false';
                }

                fetch('{{ route('scorm.progress', $package->id) }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            'cmi.core.lesson_status': this._data['cmi.core.lesson_status'],
                            'cmi.core.score.raw': this._data['cmi.core.score.raw'],
                            'cmi.core.lesson_location': this._data['cmi.core.lesson_location']
                        })
                    })
                    .then(response => response.json())
                    .then(data => console.log('[SCORM] Progress saved:', data))
                    .catch(error => console.error('[SCORM] Error saving progress:', error));

                this._errorCode = '0';
                this._errorString = '';
                return 'true';
            },

            LMSGetLastError: function() {
                return this._errorCode;
            },

            LMSGetErrorString: function(errorCode) {
                const errors = {
                    '0': 'No error',
                    '101': 'General exception',
                    '201': 'Invalid argument error',
                    '202': 'Element cannot have children',
                    '203': 'Element not an array - cannot have count',
                    '301': 'Not initialized',
                    '401': 'Not implemented error',
                    '402': 'Invalid set value, element is a keyword',
                    '403': 'Element is read only',
                    '404': 'Element is write only',
                    '405': 'Incorrect data type'
                };
                return errors[errorCode] || 'Unknown error';
            },

            LMSGetDiagnostic: function(errorCode) {
                return this.LMSGetErrorString(errorCode);
            }
        };

        console.log('[SCORM] API object initialized on window');
    </script>
</body>

</html>
