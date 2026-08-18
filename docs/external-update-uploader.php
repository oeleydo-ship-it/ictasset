<?php

$defaultConfig = [
    'update_api_url' => 'https://updates.yourdomain.com/api/updates/releases/upload',
    'api_token' => 'YOUR_UPDATE_RELEASE_API_TOKEN',
    'product' => 'ictasset',
    'channel' => 'stable',
    'min_php_version' => '8.2',
    'type' => 'minor',
    'publish' => true,
];

$configFile = __DIR__ . DIRECTORY_SEPARATOR . 'external-update-uploader.config.php';
if (file_exists($configFile)) {
    $customConfig = require $configFile;
    if (is_array($customConfig)) {
        $defaultConfig = array_merge($defaultConfig, $customConfig);
    }
}

$config = $defaultConfig;
$result = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $apiUrl = trim($_POST['update_api_url'] ?? $config['update_api_url']);
    $apiToken = trim($_POST['api_token'] ?? $config['api_token']);
    $product = trim($_POST['product'] ?? $config['product']);
    $version = trim($_POST['version'] ?? '');
    $channel = trim($_POST['channel'] ?? $config['channel']);
    $type = trim($_POST['type'] ?? $config['type']);
    $description = trim($_POST['description'] ?? '');
    $changelog = trim($_POST['changelog'] ?? '');
    $minPhpVersion = trim($_POST['min_php_version'] ?? $config['min_php_version']);
    $publish = isset($_POST['publish']) ? '1' : '0';

    if ($apiUrl === '' || $apiToken === '' || $product === '' || $version === '' || $channel === '' || $type === '' || $minPhpVersion === '') {
        $error = 'Please complete all required fields.';
    } elseif (!isset($_FILES['release_file']) || ($_FILES['release_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $error = 'Please choose a ZIP file to upload.';
    } else {
        $uploadedPath = $_FILES['release_file']['tmp_name'];
        $originalName = $_FILES['release_file']['name'] ?? 'release.zip';
        $mimeType = $_FILES['release_file']['type'] ?? 'application/zip';

        if (!function_exists('curl_init')) {
            $error = 'cURL is not enabled on this server.';
        } else {
            $postFields = [
                'release_file' => new CURLFile($uploadedPath, $mimeType, $originalName),
                'product' => $product,
                'version' => $version,
                'channel' => $channel,
                'type' => $type,
                'description' => $description,
                'changelog' => $changelog,
                'min_php_version' => $minPhpVersion,
                'publish' => $publish,
            ];

            $ch = curl_init($apiUrl);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $postFields,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => [
                    'Accept: application/json',
                    'Authorization: Bearer ' . $apiToken,
                ],
                CURLOPT_TIMEOUT => 120,
            ]);

            $responseBody = curl_exec($ch);
            $curlError = curl_error($ch);
            $statusCode = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            curl_close($ch);

            if ($responseBody === false || $curlError) {
                $error = 'Upload request failed: ' . $curlError;
            } else {
                $decoded = json_decode($responseBody, true);
                $result = [
                    'status' => $statusCode,
                    'raw' => $responseBody,
                    'json' => is_array($decoded) ? $decoded : null,
                ];

                if ($statusCode >= 400) {
                    $error = 'Update API returned HTTP ' . $statusCode . '.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>External Update Uploader</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f5f7fb; margin: 0; padding: 30px; color: #1f2937; }
        .container { max-width: 860px; margin: 0 auto; background: #ffffff; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,.08); overflow: hidden; }
        .header { padding: 24px 28px; background: #1d4ed8; color: #fff; }
        .body { padding: 24px 28px; }
        .grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        .full { grid-column: 1 / -1; }
        label { display: block; font-size: 13px; font-weight: 700; margin-bottom: 6px; }
        input, select, textarea { width: 100%; box-sizing: border-box; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; }
        textarea { min-height: 120px; resize: vertical; }
        .checkbox { display: flex; align-items: center; gap: 8px; margin-top: 8px; }
        .checkbox input { width: auto; }
        .actions { margin-top: 20px; display: flex; gap: 12px; align-items: center; }
        button { background: #2563eb; color: white; border: 0; border-radius: 8px; padding: 12px 18px; font-weight: 700; cursor: pointer; }
        .note, .error, .success { border-radius: 8px; padding: 12px 14px; margin-bottom: 18px; font-size: 14px; }
        .note { background: #eff6ff; color: #1e40af; }
        .error { background: #fef2f2; color: #b91c1c; }
        .success { background: #ecfdf5; color: #047857; }
        pre { background: #0f172a; color: #e2e8f0; padding: 14px; border-radius: 8px; overflow: auto; font-size: 12px; }
        @media (max-width: 700px) { .grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h2 style="margin:0;">External Update Uploader</h2>
        <p style="margin:8px 0 0; opacity:.9;">Upload a release ZIP from a control panel hosted page to your remote update API server.</p>
    </div>
    <div class="body">
        <div class="note">
            Upload this file to your control panel host, optionally create <code>external-update-uploader.config.php</code> beside it, then open it in your browser.
        </div>

        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

        <?php if ($result && !$error): ?>
            <div class="success">Release uploaded successfully.</div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="grid">
                <div class="full">
                    <label for="update_api_url">Update API URL</label>
                    <input id="update_api_url" type="url" name="update_api_url" value="<?php echo htmlspecialchars($_POST['update_api_url'] ?? $config['update_api_url'], ENT_QUOTES, 'UTF-8'); ?>" required>
                </div>
                <div class="full">
                    <label for="api_token">API Token</label>
                    <input id="api_token" type="text" name="api_token" value="<?php echo htmlspecialchars($_POST['api_token'] ?? $config['api_token'], ENT_QUOTES, 'UTF-8'); ?>" required>
                </div>
                <div>
                    <label for="product">Product</label>
                    <input id="product" type="text" name="product" value="<?php echo htmlspecialchars($_POST['product'] ?? $config['product'], ENT_QUOTES, 'UTF-8'); ?>" required>
                </div>
                <div>
                    <label for="version">Version</label>
                    <input id="version" type="text" name="version" placeholder="1.1.0" value="<?php echo htmlspecialchars($_POST['version'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
                </div>
                <div>
                    <label for="channel">Channel</label>
                    <input id="channel" type="text" name="channel" value="<?php echo htmlspecialchars($_POST['channel'] ?? $config['channel'], ENT_QUOTES, 'UTF-8'); ?>" required>
                </div>
                <div>
                    <label for="type">Type</label>
                    <select id="type" name="type" required>
                        <?php $selectedType = $_POST['type'] ?? $config['type']; ?>
                        <?php foreach (['patch', 'minor', 'major', 'hotfix'] as $option): ?>
                            <option value="<?php echo $option; ?>" <?php echo $selectedType === $option ? 'selected' : ''; ?>><?php echo ucfirst($option); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="min_php_version">Min PHP Version</label>
                    <input id="min_php_version" type="text" name="min_php_version" value="<?php echo htmlspecialchars($_POST['min_php_version'] ?? $config['min_php_version'], ENT_QUOTES, 'UTF-8'); ?>" required>
                </div>
                <div class="full">
                    <label for="description">Description</label>
                    <input id="description" type="text" name="description" value="<?php echo htmlspecialchars($_POST['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                <div class="full">
                    <label for="changelog">Changelog</label>
                    <textarea id="changelog" name="changelog"><?php echo htmlspecialchars($_POST['changelog'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                </div>
                <div class="full">
                    <label for="release_file">Release ZIP File</label>
                    <input id="release_file" type="file" name="release_file" accept=".zip" required>
                </div>
                <div class="full checkbox">
                    <input id="publish" type="checkbox" name="publish" value="1" <?php echo isset($_POST['publish']) || (!$_POST && !empty($config['publish'])) ? 'checked' : ''; ?>>
                    <label for="publish" style="margin:0; font-weight:600;">Publish immediately after upload</label>
                </div>
            </div>
            <div class="actions">
                <button type="submit">Upload Release</button>
            </div>
        </form>

        <?php if ($result): ?>
            <h3 style="margin-top: 28px;">API Response</h3>
            <pre><?php echo htmlspecialchars($result['json'] ? json_encode($result['json'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : $result['raw'], ENT_QUOTES, 'UTF-8'); ?></pre>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
