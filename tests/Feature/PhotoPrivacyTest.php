<?php

use App\Support\ImageSanitizer;
use Illuminate\Http\UploadedFile;

test('the server re-saves photos without hidden location data, and shrinks huge ones', function () {
    // A JPEG with an EXIF block containing a GPS marker, 3000px wide.
    $image = imagecreatetruecolor(3000, 1500);
    ob_start();
    imagejpeg($image);
    $jpeg = ob_get_clean();
    $exif = "Exif\0\0" . 'GPSLatitude=40.4093;GPSLongitude=49.8671';
    $app1 = "\xFF\xE1" . pack('n', strlen($exif) + 2) . $exif;
    $withGps = substr($jpeg, 0, 2) . $app1 . substr($jpeg, 2);
    $path = tempnam(sys_get_temp_dir(), 'gps') . '.jpg';
    file_put_contents($path, $withGps);
    expect(file_get_contents($path))->toContain('GPSLatitude');

    $file = new UploadedFile($path, 'holiday.jpg', 'image/jpeg', null, true);
    [$w, $h] = ImageSanitizer::clean($file);

    expect($w)->toBe(2048)->and($h)->toBe(1024)
        ->and(file_get_contents($path))->not->toContain('GPSLatitude')
        ->and(filesize($path))->toBeLessThan(strlen($withGps));
});
