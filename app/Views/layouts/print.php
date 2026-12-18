<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $this->renderSection('title', true) ?> - Traffic System</title>
    <link rel="icon" type="image/png" href="<?= base_url('img/pic-1.png') ?>">
    <link href="<?= base_url('vendor/bootstrap/bootstrap.min.css') ?>" rel="stylesheet" media="screen">
    <style>
        /* A printed receipt is the whole document: no app shell. The page is
           fixed to A4 width so a print driver that snapshots the screen
           (Android/WebView) scales the form, not a desktop layout. */
        html, body {
            width: 210mm;
            max-width: 100%;
            margin: 0 auto;
            padding: 0;
            background: #ffffff;
        }
        @media print {
            html, body { width: auto; }
        }
    </style>
</head>
<body>
<?= $this->renderSection('content') ?>
<script src="<?= base_url('js/mobile-print.js') ?>?v=<?= filemtime(FCPATH . 'js/mobile-print.js') ?>"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
