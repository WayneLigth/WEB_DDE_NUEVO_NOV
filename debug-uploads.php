<?php
// Debug file to check uploads directory structure
echo "=== DEBUG UPLOADS STRUCTURE ===\n\n";

$base_path = "/home/ddecocha/public_html/web_dde/uploads";

echo "Base path: $base_path\n";
echo "Base path exists: " . (is_dir($base_path) ? 'YES' : 'NO') . "\n\n";

// Check PDF directory
$pdf_path = "$base_path/pdf";
echo "PDF directory: $pdf_path\n";
echo "PDF directory exists: " . (is_dir($pdf_path) ? 'YES' : 'NO') . "\n";
if (is_dir($pdf_path)) {
    $pdf_files = scandir($pdf_path);
    echo "PDF files:\n";
    foreach ($pdf_files as $file) {
        if ($file !== '.' && $file !== '..') {
            echo "  - $file\n";
        }
    }
}

echo "\n";

// Check Images directory
$images_path = "$base_path/images";
echo "Images directory: $images_path\n";
echo "Images directory exists: " . (is_dir($images_path) ? 'YES' : 'NO') . "\n";
if (is_dir($images_path)) {
    $image_files = scandir($images_path);
    echo "Image files:\n";
    foreach ($image_files as $file) {
        if ($file !== '.' && $file !== '..') {
            echo "  - $file\n";
        }
    }
} else {
    echo "Creating images directory...\n";
    if (mkdir($images_path, 0755, true)) {
        echo "Images directory created successfully!\n";
    } else {
        echo "Failed to create images directory!\n";
    }
}
?>